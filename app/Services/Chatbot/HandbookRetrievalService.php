<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class HandbookRetrievalService
{
    /**
     * Minimum relevance confidence threshold.
     */
    public const RELEVANCE_THRESHOLD = 0.10;

    protected HandbookIngestionService $ingestionService;
    protected ?array $indexData = null;

    public function __construct(HandbookIngestionService $ingestionService)
    {
        $this->ingestionService = $ingestionService;
    }

    /**
     * Retrieve the most relevant chunks from the CCA Handbook for a user query.
     * Insensitive to punctuation marks, special characters, and diacritics.
     * Supports optional role-aware portal_scope affinity boosting.
     */
    public function retrieve(string $query, int $topK = 4, ?string $userRole = null): array
    {
        // Enforce top_k strictly between 3 and 5 per conversational RAG specifications
        $topK = max(3, min(5, $topK));

        $index = $this->getIndexData();
        if (empty($index['chunks'])) {
            return [
                'has_match' => false,
                'max_score' => 0.0,
                'chunks'    => [],
            ];
        }

        $expandedQuery = $this->expandSynonymsAndTypos($query);
        $queryTokens = $this->ingestionService->tokenize($expandedQuery);

        if (empty($queryTokens)) {
            return [
                'has_match' => false,
                'max_score' => 0.0,
                'chunks'    => [],
            ];
        }

        // Build query vector with TF-IDF weighting
        $queryCounts = array_count_values($queryTokens);
        $queryVector = [];
        $queryMagnitudeSq = 0.0;
        $totalChunks = $index['total_chunks'] ?? count($index['chunks']);
        $docFreq = $index['document_frequency'] ?? [];

        foreach ($queryCounts as $token => $count) {
            $tf = $count / count($queryTokens);
            $df = $docFreq[$token] ?? 1;
            $idf = log(($totalChunks + 1) / ($df + 1)) + 1.0;
            $weight = $tf * $idf;

            $queryVector[$token] = $weight;
            $queryMagnitudeSq += ($weight * $weight);
        }

        $queryMagnitude = sqrt($queryMagnitudeSq);
        if ($queryMagnitude <= 0) {
            return [
                'has_match' => false,
                'max_score' => 0.0,
                'chunks'    => [],
            ];
        }

        $scoredChunks = [];
        $normalizedExpanded = HandbookRAGService::normalizeQuery($expandedQuery);

        foreach ($index['chunks'] as $chunkId => $chunk) {
            $chunkVector = $chunk['vector'] ?? [];
            $chunkMagnitude = $chunk['magnitude'] ?? 0;

            if ($chunkMagnitude <= 0 || empty($chunkVector)) {
                continue;
            }

            // Cosine similarity
            $dotProduct = 0.0;
            foreach ($queryVector as $term => $qWeight) {
                if (isset($chunkVector[$term])) {
                    $dotProduct += ($qWeight * $chunkVector[$term]);
                }
            }

            $cosineSim = $dotProduct / ($queryMagnitude * $chunkMagnitude);

            // Keyword boost for high-value handbook keywords (punctuation-insensitive)
            $keywordBonus = 0.0;
            $keywords = $chunk['keywords'] ?? [];
            foreach ($keywords as $kw) {
                $cleanKw = HandbookRAGService::normalizeQuery($kw);
                if (
                    stripos($expandedQuery, $kw) !== false ||
                    (!empty($cleanKw) && mb_stripos($normalizedExpanded, $cleanKw) !== false)
                ) {
                    $keywordBonus += 0.15;
                }
            }

            // Exact section title match bonus (punctuation-insensitive)
            if (!empty($chunk['section_title'])) {
                $cleanSection = HandbookRAGService::normalizeQuery($chunk['section_title']);
                if (
                    stripos($expandedQuery, $chunk['section_title']) !== false ||
                    (!empty($cleanSection) && mb_stripos($normalizedExpanded, $cleanSection) !== false)
                ) {
                    $keywordBonus += 0.25;
                }
            }

            $finalScore = $cosineSim + $keywordBonus;

            // Role-aware portal scope affinity & teacher-guide suppression for non-faculty
            $chunkScope = $chunk['portal_scope'] ?? 'public';
            if ($userRole !== null && $userRole !== 'guest' && $userRole !== 'admin') {
                if ($chunkScope === $userRole) {
                    $finalScore += 0.12;
                } elseif (
                    $chunkScope === 'teacher' &&
                    in_array($userRole, ['student', 'parent'], true) &&
                    !preg_match('/\b(teacher|teachers|faculty|guro)\b/i', $normalizedExpanded)
                ) {
                    $finalScore -= 0.15;
                }
            }

            if ($finalScore > 0.05) {
                $scoredChunks[] = [
                    'id'            => $chunk['id'],
                    'page'          => $chunk['page'],
                    'page_title'    => $chunk['page_title'],
                    'section_title' => $chunk['section_title'],
                    'portal_scope'  => $chunkScope,
                    'content'       => $chunk['content'],
                    'score'         => round($finalScore, 4),
                    'cosine'        => round($cosineSim, 4),
                ];
            }
        }

        // Sort descending by relevance score
        usort($scoredChunks, fn($a, $b) => $b['score'] <=> $a['score']);

        $topChunks = array_slice($scoredChunks, 0, $topK);
        $maxScore  = !empty($topChunks) ? $topChunks[0]['score'] : 0.0;

        return [
            'has_match' => $maxScore >= self::RELEVANCE_THRESHOLD,
            'max_score' => $maxScore,
            'chunks'    => $topChunks,
        ];
    }

    /**
     * Expand query with synonyms, typos, and multilingual concepts (Tagalog, Spanish, Japanese, Chinese, etc.).
     * Handles punctuation, hyphens, slashes, and special characters cleanly.
     */
    protected function expandSynonymsAndTypos(string $rawQuery): string
    {
        $normalized = HandbookRAGService::normalizeQuery($rawQuery);
        $searchSpace = mb_strtolower($rawQuery . ' ' . $normalized, 'UTF-8');

        $replacements = [
            // English Typos
            'admision'     => 'admission',
            'admisions'    => 'admission',
            'requirment'   => 'requirement',
            'requirments'  => 'requirements',
            'acadmic'      => 'academic',
            'tution'       => 'tuition',
            'sched'        => 'schedule',
            'offfer'       => 'offer',
            'ofers'        => 'offers',
            'curiculm'     => 'curriculum',

            // Common English Concepts
            'courses'      => 'programs academic curriculum grade levels kindergarten elementary',
            'course'       => 'program academic curriculum',
            'classes'      => 'programs grade levels schedule',
            'levels'       => 'kindergarten grades elementary programs',
            'how much'     => 'tuition fees payment osf downpayment installment',
            'price'        => 'tuition fees payment osf downpayment',
            'cost'         => 'tuition fees payment osf downpayment',
            'discount'     => 'discounts sibling early enrollee referral financial privilege',
            'discounts'    => 'discounts sibling early enrollee referral financial privilege',
            'drop'         => 'refund withdrawal policy cancellation',
            'hours'        => 'campus hours gate schedule curfew drop-off pick-up',
            'time'         => 'campus hours schedule dismissal drop-off',
            'clothes'      => 'uniform grooming haircut attire dress code',
            'honors'       => 'academic honors awards highest honors high honors general average',
            'top'          => 'academic honors graduation valedictorian awards',
            'suspension'   => 'class cancellation weather typhoon deped lipa emergency',
            'president'    => 'organizational chart president philemon alejandro board of trustees leadership administrator',
            'principal'    => 'organizational chart school head principal ma venus alejandro leadership administration',
            'administrator'=> 'organizational chart president school administrator philemon alejandro leadership',
            'founder'      => 'history founding founder consultant pastor filemon alejandro beginnings origin',
            'sports'       => 'sports program intramurals sports day athlete of the year athletic physical education mapeh',
            'athlete'      => 'sports program athlete of the year intramurals sports day physical education',
            'basketball'   => 'sports program intramurals sports day physical education',
            'history'      => 'history founding humble beginnings origin inosluban established',
            'motto'        => 'slogan we do what we love we love what we do name scripture luke 2:52',
            'verse'        => 'bible verse scripture luke 2:52 proverbs 1:7',
            'logo'         => 'seal symbolism cross bible torch wreath colors',
            'creed'        => 'vision mission core values institutional goal',

            // Portal System Workflows & Security Synonyms
            'assignment'      => 'assignments homework coursework tasks submit unsubmit graded missing',
            'assignments'     => 'assignments homework coursework tasks submit unsubmit graded missing',
            'homework'        => 'assignments homework coursework submit unsubmit',
            'takdang aralin'  => 'assignments homework coursework submit unsubmit',
            'unsubmit'        => 'assignments unsubmit replace upload homework student',
            'attendance'      => 'attendance daily present absent late excused roll call',
            'absent'          => 'attendance absent present late excused',
            'late'            => 'attendance late present absent excused',
            'pagliban'        => 'attendance absent late excused',
            'schedule'        => 'schedule timetable weekly grid list view routine class hours',
            'timetable'       => 'schedule timetable weekly grid list view teaching schedule',
            'accounting file' => 'pupil accounting file view-only billing ledger printing disabled',
            'soa'             => 'statement of account tuition billing accounting file ledger',
            'document request'=> 'document requests good moral form 137 sf10 certificate enrollment',
            'good moral'      => 'document requests good moral certificate of enrollment parent documents',
            'form 137'        => 'document requests form 137 sf10 permanent record',
            'gcash'           => 'gcash qr code payment channel reference number document requests',
            'bank transfer'   => 'bank transfer qr code payment channel reference number document requests',
            'qr code'         => 'gcash bank transfer qr code payment reference number document requests',
            'reference number'=> 'payment reference number gcash bank transfer cashier verification',
            'feedback'        => 'parent feedback support category star rating pending review resolved',
            'rating'          => 'parent feedback 1-5 star rating categories support',
            'mungkahi'        => 'parent feedback support suggestions',
            'passkey'         => 'passkey 2fa biometric touch id face id windows hello webauthn settings',
            '2fa'             => 'passkey 2fa two factor biometric touch id face id windows hello settings',
            'biometrics'      => 'passkey 2fa biometric touch id face id windows hello settings',
            'touch id'        => 'passkey 2fa biometric touch id face id windows hello settings',
            'face id'         => 'passkey 2fa biometric touch id face id windows hello settings',
            'quiet hours'     => 'quiet hours 6pm 7am direct messages dnd do not disturb faculty parent',
            'dnd'             => 'do not disturb dnd mute push alerts direct messages',
            'substitute'      => 'relief substitution schedule teacher lesson endorsement',
            'relief teacher'  => 'relief substitution schedule teacher lesson endorsement',
            'child switcher'  => 'child switcher parent portal switch linked children grades attendance',
            'mobile menu'     => 'mobile bottom navigation bar more button quick services sheet',
            'mobile nav'      => 'mobile bottom navigation bar more button quick services sheet',

            // Tagalog / Filipino
            'ano ano'      => 'programs academic curriculum grade levels requirements admission',
            'programa'     => 'programs academic curriculum grade levels kindergarten elementary',
            'kurso'        => 'programs academic curriculum grade levels',
            'baitang'      => 'grades grade levels elementary kindergarten',
            'kailangan'    => 'requirements admission enrollment documents birth certificate form 138',
            'dokumento'    => 'requirements admission documents birth certificate form 138 137',
            'rekisito'     => 'requirements admission enrollment',
            'magkano'      => 'tuition fees payment osf downpayment installment',
            'matrikula'    => 'tuition fees payment osf installment',
            'bayad'        => 'tuition payment cashier installment osf',
            'singil'       => 'tuition fees assessment payment',
            'hulog'        => 'installment monthly payment schedule',
            'bawas'        => 'discount discounts sibling early bird referral',
            'diskwento'    => 'discounts sibling early enrollee referral financial privilege',
            'kapatid'      => 'sibling discount 20 percent 30 percent tuition',
            'oras'         => 'campus hours schedule dismissal time 6:30 5:30',
            'pasok'        => 'campus hours gate schedule drop-off pick-up',
            'sundo'        => 'pick-up drop-off fetchers id dismissal safety',
            'marka'        => 'grading system 3 term trimester term 1 term 2 term 3 written work performance task term assessment',
            'grado'        => 'grading system 3 term trimester assessment honors criteria',
            'trimester'    => '3 term term 1 term 2 term 3 grading system sf9 final rating',
            'term'         => '3 term grading system term 1 term 2 term 3 final rating sf9',
            'parangal'     => 'academic honors awards with highest honors with high honors',
            'karangalan'   => 'academic honors awards highest honors',
            'uniporme'     => 'uniform grooming haircut dress code footwear',
            'damit'        => 'uniform dress code attire footwear',
            'bagyo'        => 'class cancellation suspension weather emergency deped',
            'kasaysayan'   => 'history founding humble beginnings origin inosluban',

            // Spanish
            'requisitos'   => 'requirements admission enrollment documents birth certificate',
            'admision'     => 'admission requirements registration enrollment',
            'admisión'     => 'admission requirements registration enrollment',
            'inscripcion'  => 'admission registration enrollment form',
            'inscripción'  => 'admission registration enrollment form',
            'colegiatura'  => 'tuition fees payment osf downpayment installment',
            'cuanto'       => 'tuition fees payment cost how much',
            'cuánto'       => 'tuition fees payment cost how much',
            'descuento'    => 'discounts sibling early enrollee referral financial privilege',
            'horario'      => 'campus hours gate schedule dismissal drop-off pick-up',
            'calificaciones' => 'grading system academic honors assessment',
            'uniforme'     => 'uniform grooming dress code attire',

            // Japanese
            'プログラム'   => 'programs academic curriculum kindergarten elementary',
            'コース'       => 'programs academic curriculum',
            '入学'         => 'admission requirements enrollment registration',
            '要件'         => 'requirements admission documents birth certificate',
            '学費'         => 'tuition fees payment osf downpayment installment',
            '授業料'       => 'tuition fees payment installment',
            '割引'         => 'discounts sibling early enrollee referral',
            '時間'         => 'campus hours schedule dismissal drop-off pick-up',
            '制服'         => 'uniform grooming dress code',
            '成績'         => 'grading system academic honors awards',

            // Chinese (Simplified & Traditional)
            '课程'         => 'programs academic curriculum kindergarten elementary',
            '課程'         => 'programs academic curriculum kindergarten elementary',
            '入学'         => 'admission requirements enrollment registration',
            '入學'         => 'admission requirements enrollment registration',
            '要求'         => 'requirements admission documents birth certificate',
            '学费'         => 'tuition fees payment osf downpayment installment',
            '學費'         => 'tuition fees payment osf downpayment installment',
            '折扣'         => 'discounts sibling early enrollee referral',
            '优惠'         => 'discounts sibling early enrollee referral',
            '時間'         => 'campus hours gate schedule drop-off pick-up',
            '时间'         => 'campus hours gate schedule drop-off pick-up',
            '校服'         => 'uniform grooming dress code attire',
            '成绩'         => 'grading system academic honors awards',
            '成績'         => 'grading system academic honors awards',

            // Korean
            '프로그램'     => 'programs academic curriculum kindergarten elementary',
            '입학'         => 'admission requirements enrollment registration',
            '요건'         => 'requirements admission documents birth certificate',
            '학비'         => 'tuition fees payment osf downpayment installment',
            '수업료'       => 'tuition fees payment osf installment',
            '할인'         => 'discounts sibling early enrollee referral',
            '시간'         => 'campus hours schedule drop-off pick-up',
            '교복'         => 'uniform grooming dress code',
            '성적'         => 'grading system academic honors awards',

            // French
            'programmes'   => 'programs academic curriculum kindergarten elementary',
            'conditions'   => 'requirements admission enrollment documents',
            'frais'        => 'tuition fees payment osf downpayment installment',
            'scolarite'    => 'tuition fees academic programs',
            'scolarité'    => 'tuition fees academic programs',
            'reduction'    => 'discounts sibling early enrollee referral',
            'réduction'    => 'discounts sibling early enrollee referral',
            'horaires'     => 'campus hours gate schedule drop-off pick-up',

            // German
            'programme'    => 'programs academic curriculum kindergarten elementary',
            'anforderungen' => 'requirements admission enrollment documents',
            'schulgeld'    => 'tuition fees payment osf downpayment installment',
            'rabatt'       => 'discounts sibling early enrollee referral',

            // Arabic
            'برامج'        => 'programs academic curriculum kindergarten elementary',
            'برنامج'       => 'programs academic curriculum',
            'متطلبات'      => 'requirements admission enrollment documents',
            'قبول'         => 'admission requirements enrollment',
            'تسجيل'        => 'admission registration enrollment',
            'رسوم'         => 'tuition fees payment osf downpayment installment',
            'اقساط'        => 'tuition installment monthly payment schedule',
            'أقساط'        => 'tuition installment monthly payment schedule',
            'خصم'          => 'discounts sibling early enrollee referral',
            'ساعات'        => 'campus hours gate schedule dismissal drop-off pick-up 6:30 5:30',
            'دوام'         => 'campus hours gate schedule dismissal drop-off pick-up 6:30 5:30',
            'وقت'          => 'campus hours schedule dismissal drop-off pick-up',
        ];

        $appends = '';
        foreach ($replacements as $pattern => $expansion) {
            if (mb_stripos($searchSpace, $pattern) !== false) {
                $appends .= ' ' . $expansion;
            }
        }

        return $rawQuery . ' ' . $normalized . ' ' . $appends;
    }

    /**
     * Get or build the cached index data.
     */
    public function getIndexData(): array
    {
        if ($this->indexData !== null) {
            return $this->indexData;
        }

        $filePath = storage_path(HandbookIngestionService::INDEX_PATH);
        if (File::exists($filePath)) {
            $json = File::get($filePath);
            $this->indexData = json_decode($json, true) ?: [];
        }

        if (empty($this->indexData)) {
            $this->indexData = $this->ingestionService->indexHandbook();
        }

        return $this->indexData;
    }
}
