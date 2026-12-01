<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Hybrid Grounded AI Prescriptive Advisor.
 *
 * Accepts strictly anonymized, aggregate school telemetry computed by
 * RoomExpansionService + RubixRoomExpansionEngine and asks Gemini for
 * schema-validated executive synthesis and grade-specific action wording.
 * Never transmits PII (names, LRNs, emails, raw feedback text) and falls
 * back gracefully to deterministic cards on timeout, error, or invalid JSON.
 */
class GeminiPrescriptiveAdvisor
{
    public function isConfigured(): bool
    {
        return (bool) config('analytics.prescriptive_ai.enabled', true)
            && !empty(config('gemini.api_key'));
    }

    public function cacheKey(array $snapshot): string
    {
        return 'analytics_gemini_brief:' . md5((string) json_encode($snapshot));
    }

    public function getCachedBrief(array $snapshot): ?array
    {
        if (!$this->isConfigured() && !config('gemini.fake_in_tests', false)) {
            return null;
        }

        $cached = Cache::get($this->cacheKey($snapshot));
        return is_array($cached) && ($cached['source'] ?? '') === 'gemini' ? $cached : null;
    }

    public function coldStatusPayload(array $snapshot): array
    {
        $configured = $this->isConfigured() || (bool) config('gemini.fake_in_tests', false);
        return $this->fallbackBrief(
            $snapshot,
            $configured ? 'cold' : 'unavailable'
        );
    }

    /**
     * Retrieve cached Gemini brief or generate a fresh structured JSON brief via Gemini.
     */
    public function generateOrFetchBrief(array $snapshot, bool $forceRefresh = false): array
    {
        $cacheKey = $this->cacheKey($snapshot);

        if (!$forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ($cached['source'] ?? '') === 'gemini') {
                $cached['cache_hit'] = true;
                return $cached;
            }
        }

        if (app()->runningUnitTests() && !config('gemini.fake_in_tests', false)) {
            return $this->fallbackBrief($snapshot, 'unit_test_skipped');
        }

        $apiKey = (string) config('gemini.api_key', '');
        if (!(bool) config('analytics.prescriptive_ai.enabled', true) || ($apiKey === '' && !config('gemini.fake_in_tests', false))) {
            return $this->fallbackBrief($snapshot, 'unavailable');
        }

        if ($apiKey === '' && config('gemini.fake_in_tests', false)) {
            $apiKey = 'test-fake-key';
        }

        $primaryModel = (string) config('gemini.model', 'gemini-3.5-flash');
        $fallbackModels = (array) config('gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest']);
        $modelsToTry = array_values(array_unique(array_filter(array_merge([$primaryModel], $fallbackModels))));
        $timeoutSec = max(3, (int) config('analytics.prescriptive_ai.timeout', 8));

        [$systemInstruction, $userPrompt] = $this->buildPrompts($snapshot);

        $rawResult = $this->invokeGeminiJson($modelsToTry, $apiKey, $systemInstruction, $userPrompt, $timeoutSec);
        if ($rawResult === null) {
            return $this->fallbackBrief($snapshot, 'api_fallback');
        }

        $validated = $this->validateAndSanitizeBrief($rawResult['payload'], $snapshot, $rawResult['model']);
        if ($validated === null) {
            Log::warning('Gemini prescriptive advisor returned invalid JSON schema; falling back to deterministic cards.');
            return $this->fallbackBrief($snapshot, 'schema_fallback');
        }

        $ttlMinutes = max(15, (int) config('analytics.prescriptive_ai.cache_ttl_minutes', 360));
        Cache::put($cacheKey, $validated, now()->addMinutes($ttlMinutes));

        return $validated;
    }

    /**
     * Merge validated Gemini synthesis into deterministic prescriptive cards without altering
     * verified metrics, CapEx estimates, severity borders, or CTA route targets.
     */
    public function mergeIntoPrescriptions(array $prescriptions, array $aiBrief): array
    {
        $prescriptions['ai_brief'] = $aiBrief;

        if (($aiBrief['source'] ?? '') !== 'gemini' || empty($aiBrief['grade_insights'])) {
            return $prescriptions;
        }

        $insightsByGrade = $aiBrief['grade_insights'];

        foreach (['high_surge', 'low_enrollment'] as $bucket) {
            if (empty($prescriptions[$bucket]) || !is_array($prescriptions[$bucket])) {
                continue;
            }

            foreach ($prescriptions[$bucket] as $idx => $card) {
                $grade = (string) ($card['grade'] ?? '');
                if ($grade === '' || !isset($insightsByGrade[$grade])) {
                    continue;
                }

                $aiGrade = $insightsByGrade[$grade];
                if (!empty($aiGrade['summary'])) {
                    $prescriptions[$bucket][$idx]['description'] = $aiGrade['summary'];
                }
                if (!empty($aiGrade['action_items']) && count($aiGrade['action_items']) >= 2) {
                    $prescriptions[$bucket][$idx]['action_items'] = $aiGrade['action_items'];
                }
                $prescriptions[$bucket][$idx]['ai_enhanced'] = true;
            }
        }

        return $prescriptions;
    }

    /**
     * Build zero-PII system + user prompts constrained to aggregate SIS telemetry.
     */
    protected function buildPrompts(array $snapshot): array
    {
        $systemInstruction = <<<'PROMPT'
You are an institutional planning & enrollment strategist for Christ-Centered Academy of Lipa City (CCA), a K–6 Christian elementary school in the Philippines.
Your job is to synthesize verified, aggregate enrollment, capacity, billing, retention, and feedback metrics into crisp, executive-ready recommendations.

STRICT RULES:
1. NEVER invent or alter numbers, headcounts, utilization percentages, peso amounts, discount names, or installment plans. Cite ONLY values present in the provided JSON snapshot.
2. NEVER mention individual students, parents, or personal identities.
3. Pay attention to feedback sample size (`sample_size`): when `is_statistically_reliable` is false (sample < 5), explicitly caution against treating low-sample scores as campus-wide dissatisfaction.
4. Distinguish genuine retention risk (high overdue counts, dropped/transferred attrition, or reliable negative sentiment) from simple admissions growth opportunities (healthy retention with open seats).
5. Return ONLY valid JSON matching the exact schema requested. No markdown formatting outside JSON, no HTML, no URLs.

REQUIRED JSON SCHEMA:
{
  "executive_brief": "2-3 sentences summarizing campus-wide priorities, cross-grade pipeline flow, and biggest financial/enrollment leverage point.",
  "confidence_note": "1 concise sentence assessing data reliability (specifically noting feedback sample size n and retention data confidence).",
  "top_priorities": [
    "Priority 1 (specific metric + grade or campus scope)",
    "Priority 2",
    "Priority 3"
  ],
  "grade_insights": {
    "<Exact Grade Name from snapshot.grades>": {
      "summary": "1-2 crisp sentences grounded strictly in that grade's utilization, seats, retention, and billing metrics.",
      "action_items": [
        "Specific action citing exact seats/accounts and eligible promotional discount or installment plan for this grade from snapshot",
        "Second specific action",
        "Third specific action"
      ]
    }
  }
}
PROMPT;

        $userPrompt = 'Analyze this verified, anonymized CCA institutional telemetry JSON and generate the executive brief and per-grade recommendations for every grade whose strategy is not OPTIMAL_BALANCED_CAPACITY:' . "\n"
            . json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return [$systemInstruction, $userPrompt];
    }

    protected function invokeGeminiJson(
        array $modelsToTry,
        string $apiKey,
        string $systemInstruction,
        string $userPrompt,
        int $timeoutSec
    ): ?array {
        $baseUrl = rtrim((string) config('gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');

        foreach ($modelsToTry as $model) {
            try {
                $url = "{$baseUrl}/{$model}:generateContent?key={$apiKey}";
                $response = Http::timeout($timeoutSec)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemInstruction]],
                        ],
                        'contents' => [
                            [
                                'role'  => 'user',
                                'parts' => [['text' => $userPrompt]],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature'      => 0.2,
                            'maxOutputTokens'  => 1400,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                if ($response->successful()) {
                    $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    $decoded = $this->decodeJsonText($rawText);
                    if (is_array($decoded)) {
                        return [
                            'model'   => $model,
                            'payload' => $decoded,
                        ];
                    }
                    Log::warning("Gemini prescriptive advisor model {$model} returned non-JSON text.");
                } else {
                    Log::warning("Gemini prescriptive advisor model {$model} HTTP error", [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Gemini prescriptive advisor model {$model} exception: " . $e->getMessage());
            }
        }

        return null;
    }

    protected function decodeJsonText(string $rawText): ?array
    {
        $trimmed = trim($rawText);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^```(?:json)?\s*(.+?)\s*```$/is', $trimmed, $m)) {
            $trimmed = trim($m[1]);
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    protected function validateAndSanitizeBrief(array $payload, array $snapshot, string $model): ?array
    {
        $execBrief = $this->cleanText((string) ($payload['executive_brief'] ?? ''), 650);
        if ($execBrief === '') {
            return null;
        }

        $confidenceNote = $this->cleanText((string) ($payload['confidence_note'] ?? ''), 400);

        $priorities = [];
        foreach ((array) ($payload['top_priorities'] ?? []) as $item) {
            if (is_string($item)) {
                $clean = $this->cleanText($item, 240);
                if ($clean !== '') {
                    $priorities[] = $clean;
                }
            }
            if (count($priorities) >= 4) {
                break;
            }
        }

        $allowedGrades = array_keys((array) ($snapshot['grades'] ?? []));
        $gradeInsights = [];
        foreach ((array) ($payload['grade_insights'] ?? []) as $gradeKey => $insight) {
            if (!is_array($insight) || !in_array($gradeKey, $allowedGrades, true)) {
                continue;
            }
            $summary = $this->cleanText((string) ($insight['summary'] ?? ''), 500);
            $actions = [];
            foreach ((array) ($insight['action_items'] ?? []) as $act) {
                if (is_string($act)) {
                    $cleanAct = $this->cleanText($act, 280);
                    if ($cleanAct !== '') {
                        $actions[] = $cleanAct;
                    }
                }
                if (count($actions) >= 4) {
                    break;
                }
            }

            if ($summary !== '' || !empty($actions)) {
                $gradeInsights[$gradeKey] = [
                    'summary'      => $summary,
                    'action_items' => $actions,
                ];
            }
        }

        return [
            'source'          => 'gemini',
            'status'          => 'warm',
            'cache_hit'       => false,
            'model_used'      => $model,
            'generated_at'    => now()->toIso8601String(),
            'executive_brief' => $execBrief,
            'confidence_note' => $confidenceNote,
            'top_priorities'  => $priorities,
            'grade_insights'  => $gradeInsights,
        ];
    }

    protected function fallbackBrief(array $snapshot, string $reason): array
    {
        $status = in_array($reason, ['cold', 'unavailable'], true) ? $reason : 'fallback';
        $campus = $snapshot['campus'] ?? [];
        $sample = $snapshot['sentiment'] ?? [];

        $util = $campus['overall_utilization_pct'] ?? 0;
        $enrolled = $campus['total_active_students'] ?? 0;
        $capacity = $campus['total_seating_capacity'] ?? 0;
        $retention = $campus['campus_retention_rate'] ?? 100;
        $sampleN = (int) ($sample['sample_size'] ?? 0);
        $reliable = (bool) ($sample['is_statistically_reliable'] ?? false);

        return [
            'source'          => 'fallback',
            'status'          => $status,
            'cache_hit'       => false,
            'model_used'      => null,
            'generated_at'    => now()->toIso8601String(),
            'executive_brief' => "Campus utilization is currently {$util}% ({$enrolled}/{$capacity} seats) with {$retention}% student retention. Recommendations below are driven by CCA's verified Rubix ML & cohort telemetry rules.",
            'confidence_note' => $reliable
                ? "Feedback monitoring is statistically reliable with n={$sampleN} parent submissions."
                : "Current parent feedback sample is n={$sampleN} (minimum recommended n=5); treat satisfaction index shifts as directional only.",
            'top_priorities'  => [],
            'grade_insights'  => [],
        ];
    }

    protected function cleanText(string $value, int $maxLength): string
    {
        $stripped = trim(strip_tags($value));
        $stripped = preg_replace('/https?:\/\/\S+/i', '[link removed]', $stripped) ?? $stripped;
        $stripped = preg_replace('/\s+/u', ' ', $stripped) ?? $stripped;
        $stripped = trim($stripped);

        if (mb_strlen($stripped) > $maxLength) {
            return rtrim(mb_substr($stripped, 0, $maxLength - 1)) . '…';
        }

        return $stripped;
    }
}

