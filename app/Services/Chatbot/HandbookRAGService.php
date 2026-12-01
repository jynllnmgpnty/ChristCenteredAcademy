<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HandbookRAGService
{
    protected HandbookRetrievalService $retrievalService;

    public function __construct(HandbookRetrievalService $retrievalService)
    {
        $this->retrievalService = $retrievalService;
    }

    /**
     * Normalize query text: strips punctuation, quotes, symbols, and standardizes spacing
     * while preserving all international Unicode letters (\p{L}) and numbers (\p{N}).
     */
    public static function normalizeQuery(string $text): string
    {
        // Replace smart quotes and special typographical marks with spaces
        $text = str_replace(
            ['‘', '’', '“', '”', '«', '»', '‹', '›', '「', '」', '『', '』', '„', '‚', '"', "'", '`'],
            ' ',
            $text
        );

        // Replace hyphens, dashes, slashes, brackets, and symbols with spaces so compound tokens separate
        $text = str_replace(
            ['-', '—', '–', '_', '/', '\\', '|', '#', '@', '$', '%', '^', '&', '*', '(', ')', '[', ']', '{', '}', '<', '>', '~', '+', '=', '¿', '¡', '?', '!', '.', ',', ';', ':', '•'],
            ' ',
            $text
        );

        // Strip any remaining non-letter, non-number, non-whitespace Unicode characters
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($text, 'UTF-8'));

        // Collapse multiple whitespace
        return trim(preg_replace('/\s+/u', ' ', $clean));
    }

    /**
     * Answer a user message using formal, polite, professional academic and website knowledge.
     * Fully insensitive to punctuation marks, special characters, symbols, and formatting noise.
     * Enforces strict role-based confidentiality and scope boundaries (Data Privacy Act of 2012).
     */
    public function answer(string $userMessage, ?string $conversationId = null, string $userRole = 'guest', ?string $userName = null): array
    {
        $conversationId    = $conversationId ?: (string) Str::uuid();
        $cleanMessage      = trim($userMessage);
        $normalizedMessage = self::normalizeQuery($cleanMessage);

        // Fetch short-term conversation history
        $history = $this->getConversationHistory($conversationId);

        // 0. Handle empty or punctuation-only messages
        if (empty($normalizedMessage)) {
            $greetingReply = "Hi! I'm **Marjuru**, your e-CCA virtual assistant. Welcome to **Christ Centered Academy**! 😊 How can I help you with our academic programs, Student/Parent/Faculty portals, admissions, tuition fees, or school policies today?";
            return [
                'reply'          => $greetingReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $this->getRoleAwareSuggestions($userRole),
                'conversationId' => $conversationId,
                'intent'         => 'greeting',
                'resolved'       => true,
            ];
        }

        // 1. Strict Role-Based Confidentiality & Scope Boundary Check
        $privacyViolation = $this->checkConfidentialityAndScope($normalizedMessage, $cleanMessage, $userRole);
        if ($privacyViolation !== null) {
            $this->appendConversationHistory($conversationId, $cleanMessage, $privacyViolation['reply'], 'confidentiality_restriction');
            return array_merge($privacyViolation, [
                'conversationId' => $conversationId,
                'intent'         => 'confidentiality_restriction',
                'resolved'       => true,
            ]);
        }

        // 2. Explicit Request to Talk to a Real Administrator / Human
        if ($this->isHandoffRequest($normalizedMessage, $cleanMessage)) {
            $handoffReply = $this->getMultilingualHandoffReply($cleanMessage);
            $this->appendConversationHistory($conversationId, $cleanMessage, $handoffReply, 'admin_handoff');

            return [
                'reply'          => $handoffReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    '💬 Live Chat with Admin',
                    'Academic Programs',
                    'How to Enroll',
                    'Tuition & Payment Plans',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'admin_handoff',
                'resolved'       => true,
            ];
        }

        // 3. Personal / Direct Student-Specific Confidential Record Extraction
        if ($this->isStudentSpecificRequest($normalizedMessage, $cleanMessage)) {
            $studentSpecificReply = $this->getMultilingualStudentSpecificReply($cleanMessage);
            $this->appendConversationHistory($conversationId, $cleanMessage, $studentSpecificReply, 'student_specific_handoff');

            return [
                'reply'          => $studentSpecificReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    'How to View Grades',
                    'Portal Login Guide',
                    'Tuition & Payment Plans',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'student_specific_handoff',
                'resolved'       => true,
            ];
        }

        // 4. Chatbot Identity & Self-Introduction ("Who are you?", "What is your name?", "Sino ka?", "Pakilala ka")
        if ($this->isIdentityQuery($normalizedMessage, $cleanMessage)) {
            $identityReply = $this->handleIdentityQuery($cleanMessage, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $identityReply, 'bot_identity');

            return [
                'reply'          => $identityReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $this->getRoleAwareSuggestions($userRole),
                'conversationId' => $conversationId,
                'intent'         => 'bot_identity',
                'resolved'       => true,
            ];
        }

        // 5. Natural Greetings
        if ($this->isGreeting($normalizedMessage)) {
            $baseGreeting = $this->handleGreeting($cleanMessage);
            $greetingReply = $this->optionallyRephraseRuleReply($baseGreeting, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $greetingReply, 'greeting');

            return [
                'reply'          => $greetingReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $this->getRoleAwareSuggestions($userRole),
                'conversationId' => $conversationId,
                'intent'         => 'greeting',
                'resolved'       => true,
            ];
        }

        // 4b. Gratitude & Courtesy ("salamat", "thank you", "maraming salamat")
        if ($this->isGratitude($normalizedMessage, $cleanMessage)) {
            $baseGratitude = $this->handleGratitude($cleanMessage, $history);
            $gratitudeReply = $this->optionallyRephraseRuleReply($baseGratitude, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $gratitudeReply, 'gratitude');

            return [
                'reply'          => $gratitudeReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $this->getRoleAwareSuggestions($userRole),
                'conversationId' => $conversationId,
                'intent'         => 'gratitude',
                'resolved'       => true,
            ];
        }

        // 4c. Inquiry Starter / Conversation Opener ("may tanong ako", "pwede magtanong", "i have a question")
        if ($this->isInquiryStarter($normalizedMessage, $cleanMessage)) {
            $baseStarter = $this->handleInquiryStarter($cleanMessage, $history);
            $starterReply = $this->optionallyRephraseRuleReply($baseStarter, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $starterReply, 'inquiry_starter');

            return [
                'reply'          => $starterReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $this->getRoleAwareSuggestions($userRole),
                'conversationId' => $conversationId,
                'intent'         => 'inquiry_starter',
                'resolved'       => true,
            ];
        }

        // 4d. Conversational Feedback & Corrective Acknowledgement ("hindi question yan", "di tanong yun")
        if ($this->isConversationalFeedback($normalizedMessage)) {
            $baseFeedback = $this->handleConversationalFeedback($cleanMessage, $history);
            $feedbackReply = $this->optionallyRephraseRuleReply($baseFeedback, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $feedbackReply, 'conversational_feedback');

            return [
                'reply'          => $feedbackReply,
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => [
                    'How to Enroll',
                    'Tuition & Fees',
                    'Academic Programs',
                    '💬 Live Chat with Admin',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'conversational_feedback',
                'resolved'       => true,
            ];
        }

        // 4e. Contextual Clarification Follow-up ("why?", "bakit?", "paliwanag mo")
        if ($this->isClarificationFollowUp($normalizedMessage, $history)) {
            $baseClarificationFollowUp = $this->handleClarificationFollowUp($cleanMessage, $history);
            $clarificationFollowUpReply = $this->optionallyRephraseRuleReply($baseClarificationFollowUp, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $clarificationFollowUpReply, 'clarification');

            return [
                'reply'          => $clarificationFollowUpReply,
                'offerHandoff'   => false,
                'sources'        => [['document' => 'CCA Handbook', 'page' => 8, 'title' => 'Admission & Academic Guidelines']],
                'suggestions'    => [
                    'Preschool (Kindergarten)',
                    'Elementary (Grades 1 to 6)',
                    'Tuition & Payment Plans',
                    '💬 Live Chat with Admin',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'clarification',
                'resolved'       => true,
            ];
        }

        // 5. Grade Viewing Mode Clarification & Follow-Up Resolution
        $wasAskedForGradeViewMode = $this->isPreviousTurnAskingForGradeViewMode($history);

        if ($wasAskedForGradeViewMode) {
            $langStyle = $this->detectLanguageStyle($cleanMessage);
            if ($this->isViaWebsiteAnswer($normalizedMessage)) {
                $websiteGuide = $this->handleGradeViewViaWebsite($userRole, $langStyle);
                $this->appendConversationHistory($conversationId, $cleanMessage, $websiteGuide['reply'], 'grade_view_website_guide');
                return array_merge($websiteGuide, [
                    'conversationId' => $conversationId,
                    'intent'         => 'grade_view_website_guide',
                    'resolved'       => true,
                ]);
            }
            if ($this->isViaPersonalAnswer($normalizedMessage)) {
                $personalGuide = $this->handleGradeViewViaPersonal($langStyle);
                $this->appendConversationHistory($conversationId, $cleanMessage, $personalGuide['reply'], 'grade_view_personal_guide');
                return array_merge($personalGuide, [
                    'conversationId' => $conversationId,
                    'intent'         => 'grade_view_personal_guide',
                    'resolved'       => true,
                ]);
            }
        }

        if ($userRole !== 'teacher' && $this->isGradeViewInquiry($normalizedMessage)) {
            $langStyle = $this->detectLanguageStyle($cleanMessage);
            // If they already specified "via website" or "online"
            if ($this->isViaWebsiteAnswer($normalizedMessage)) {
                $websiteGuide = $this->handleGradeViewViaWebsite($userRole, $langStyle);
                $this->appendConversationHistory($conversationId, $cleanMessage, $websiteGuide['reply'], 'grade_view_website_guide');
                return array_merge($websiteGuide, [
                    'conversationId' => $conversationId,
                    'intent'         => 'grade_view_website_guide',
                    'resolved'       => true,
                ]);
            }
            // If they already specified "via personal" or "school office"
            if ($this->isViaPersonalAnswer($normalizedMessage)) {
                $personalGuide = $this->handleGradeViewViaPersonal($langStyle);
                $this->appendConversationHistory($conversationId, $cleanMessage, $personalGuide['reply'], 'grade_view_personal_guide');
                return array_merge($personalGuide, [
                    'conversationId' => $conversationId,
                    'intent'         => 'grade_view_personal_guide',
                    'resolved'       => true,
                ]);
            }

            // Otherwise, ask: Via Website vs. Via Personal
            $gradeViewClarification = $this->handleGradeViewClarification($cleanMessage, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $gradeViewClarification['reply'], 'grade_view_clarification');
            return array_merge($gradeViewClarification, [
                'conversationId' => $conversationId,
                'intent'         => 'grade_view_clarification',
                'resolved'       => true,
            ]);
        }

        // 6. Dynamic System Tutorial & Workflow Walkthrough Engine (Exact Deep-Links Preserved)
        if (SystemTutorialRegistry::isGeneralSystemInquiry($normalizedMessage, $cleanMessage)) {
            $langStyle = $this->detectLanguageStyle($cleanMessage);
            $systemHub = SystemTutorialRegistry::generateSystemHub($userRole, $langStyle);
            $this->appendConversationHistory($conversationId, $cleanMessage, $systemHub['reply'], 'system_tutorial');
            return array_merge($systemHub, [
                'conversationId' => $conversationId,
                'intent'         => 'system_tutorial',
                'resolved'       => true,
            ]);
        }

        $matchedWorkflow = SystemTutorialRegistry::matchWorkflow($normalizedMessage, $cleanMessage, $userRole);
        if ($matchedWorkflow !== null) {
            $langStyle = $this->detectLanguageStyle($cleanMessage);
            $tutorial = SystemTutorialRegistry::generateTutorial($matchedWorkflow, $userRole, $langStyle);
            $this->appendConversationHistory($conversationId, $cleanMessage, $tutorial['reply'], 'system_tutorial');
            return array_merge($tutorial, [
                'conversationId' => $conversationId,
                'intent'         => 'system_tutorial',
                'resolved'       => true,
            ]);
        }

        // 6b. Website Features, Navigation & Portal Usage Guide (Fallback)
        if ($this->isWebsiteGuideInquiry($normalizedMessage, $cleanMessage)) {
            $websiteGuide = $this->handleWebsiteGuide($normalizedMessage, $cleanMessage, $userRole);
            if ($websiteGuide !== null) {
                $this->appendConversationHistory($conversationId, $cleanMessage, $websiteGuide['reply'], 'website_guide');
                return array_merge($websiteGuide, [
                    'conversationId' => $conversationId,
                    'intent'         => 'website_guide',
                    'resolved'       => true,
                ]);
            }
        }

        // 7. Grade-Specific Follow-Up or Direct Grade Fee / Enrollment Query
        $gradeCategory = $this->extractGradeCategory($normalizedMessage);
        $wasPromptedForGrade = $this->isPreviousTurnAskingForGrade($history);
        $lastAssistantIntent = !empty($history) ? (end($history)['intent'] ?? '') : '';

        if ($gradeCategory !== null) {
            $isTuitionFollowUp = in_array($lastAssistantIntent, ['tuition_overview', 'grade_specific_tuition'], true) && $wasPromptedForGrade;
            if ($this->isFeeOrTuitionQuery($normalizedMessage) || $isTuitionFollowUp) {
                $specificFeeReply = $this->handleGradeSpecificTuitionInquiry($gradeCategory, $cleanMessage);
                $specificFeeReply['reply'] = $this->optionallyRephraseRuleReply($specificFeeReply['reply'], $cleanMessage, $history, $userRole);
                $this->appendConversationHistory($conversationId, $cleanMessage, $specificFeeReply['reply'], 'grade_specific_tuition');

                return [
                    'reply'          => $specificFeeReply['reply'],
                    'offerHandoff'   => false,
                    'sources'        => $specificFeeReply['sources'],
                    'suggestions'    => $specificFeeReply['suggestions'],
                    'conversationId' => $conversationId,
                    'intent'         => 'grade_specific_tuition',
                    'resolved'       => true,
                ];
            }

            $specificEnrollmentReply = $this->handleGradeSpecificEnrollment($gradeCategory, $cleanMessage);
            $specificEnrollmentReply['reply'] = $this->optionallyRephraseRuleReply($specificEnrollmentReply['reply'], $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $specificEnrollmentReply['reply'], 'grade_specific_enrollment');

            return [
                'reply'          => $specificEnrollmentReply['reply'],
                'offerHandoff'   => false,
                'sources'        => $specificEnrollmentReply['sources'],
                'suggestions'    => $specificEnrollmentReply['suggestions'],
                'conversationId' => $conversationId,
                'intent'         => 'grade_specific_enrollment',
                'resolved'       => true,
            ];
        }

        // 8. General / Incomplete Enrollment & Admission Inquiry -> Must Ask What Grade / Category
        if ($this->isGeneralEnrollmentInquiry($normalizedMessage, $cleanMessage)) {
            $baseClarification = $this->handleGradeCategoryClarification($cleanMessage);
            $clarificationReply = $this->optionallyRephraseRuleReply($baseClarification, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $clarificationReply, 'enrollment_grade_clarification');

            return [
                'reply'          => $clarificationReply,
                'offerHandoff'   => false,
                'sources'        => [['document' => 'CCA Handbook', 'page' => 8, 'title' => 'Admission Policies & Requirements']],
                'suggestions'    => [
                    'Preschool (Kindergarten)',
                    'Elementary (Grades 1 to 6)',
                    'Transferee Requirements',
                    'Tuition & Payment Plans',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'enrollment_grade_clarification',
                'resolved'       => true,
            ];
        }

        // 9. Ambiguous General Requirements Inquiry
        if ($this->isAmbiguousRequirement($normalizedMessage)) {
            $baseClarification = $this->getMultilingualClarification($cleanMessage);
            $clarification = $this->optionallyRephraseRuleReply($baseClarification, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $clarification, 'requirements_clarification');

            return [
                'reply'          => $clarification,
                'offerHandoff'   => false,
                'sources'        => [['document' => 'CCA Handbook', 'page' => 8, 'title' => 'Admission Policies']],
                'suggestions'    => [
                    'Preschool Requirements',
                    'Elementary Transferee',
                    'Academic Honors Criteria',
                    'Tuition & Payment Schemes',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'clarification',
                'resolved'       => true,
            ];
        }

        // 10. General Academic Programs Inquiry
        if ($this->isGeneralProgramsInquiry($normalizedMessage, $cleanMessage)) {
            $basePrograms = $this->handleGeneralProgramsInquiry($cleanMessage);
            $programsReply = $this->optionallyRephraseRuleReply($basePrograms, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $programsReply, 'programs_overview');

            return [
                'reply'          => $programsReply,
                'offerHandoff'   => false,
                'sources'        => [
                    ['document' => 'CCA Handbook', 'page' => 6, 'title' => 'Early Childhood Education'],
                    ['document' => 'CCA Handbook', 'page' => 7, 'title' => 'Elementary Curriculum'],
                ],
                'suggestions'    => [
                    'Kindergarten (Ages 4-5)',
                    'Primary Elementary (Grades 1-3)',
                    'Intermediate Elementary (Grades 4-6)',
                    'Admission Requirements',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'programs_overview',
                'resolved'       => true,
            ];
        }

        // 11. General Tuition & Fees Inquiry
        if ($this->isGeneralTuitionInquiry($normalizedMessage, $cleanMessage)) {
            $baseTuition = $this->handleGeneralTuitionInquiry($cleanMessage);
            $tuitionReply = $this->optionallyRephraseRuleReply($baseTuition, $cleanMessage, $history, $userRole);
            $this->appendConversationHistory($conversationId, $cleanMessage, $tuitionReply, 'tuition_overview');

            return [
                'reply'          => $tuitionReply,
                'offerHandoff'   => false,
                'sources'        => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Financial Policies & Payment Modes']],
                'suggestions'    => [
                    'Full Cash Payment Plan',
                    'Monthly Installment Plan',
                    'Sibling Discounts (20%-30%)',
                    'Early Enrollee Discounts',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'tuition_overview',
                'resolved'       => true,
            ];
        }

        // 11b. Unknown External Individual / Person Query Interception
        $unknownPerson = $this->detectUnknownPersonQuery($cleanMessage, $normalizedMessage);
        if ($unknownPerson !== null) {
            $unknownPersonReply = $this->getUnknownPersonReply($cleanMessage, $unknownPerson);
            $this->appendConversationHistory($conversationId, $cleanMessage, $unknownPersonReply, 'unknown_person');

            return [
                'reply'          => $unknownPersonReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    '💬 Live Chat with Admin',
                    'School Leadership & Admin',
                    'Academic Programs',
                    'Admissions & Enrollment',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'unknown_person',
                'resolved'       => false,
            ];
        }

        // 12. Explicit Out-of-Scope Queries
        if ($this->isOutOfScope($normalizedMessage)) {
            $geminiKey = config('gemini.api_key');
            $model     = config('gemini.model', 'gemini-3.5-flash');

            if (!empty($geminiKey) && config('gemini.enabled', true)) {
                $llmResponse = $this->callGeminiConversational($cleanMessage, $history, $geminiKey, $model, $userRole);
                if (!empty($llmResponse)) {
                    $cleanReply = $this->cleanRoboticPhrases($llmResponse);
                    $this->appendConversationHistory($conversationId, $cleanMessage, $cleanReply, 'out_of_scope');

                    return [
                        'reply'          => $cleanReply,
                        'offerHandoff'   => true,
                        'sources'        => [],
                        'suggestions'    => [
                            '💬 Live Chat with Admin',
                            'Academic Programs',
                            'How to Enroll',
                            'Tuition & Fees',
                        ],
                        'conversationId' => $conversationId,
                        'intent'         => 'out_of_scope',
                        'resolved'       => false,
                    ];
                }
            }

            $outOfScopeReply = $this->getMultilingualOutOfScopeReply($cleanMessage, $history);
            $this->appendConversationHistory($conversationId, $cleanMessage, $outOfScopeReply, 'out_of_scope');

            return [
                'reply'          => $outOfScopeReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    '💬 Live Chat with Admin',
                    'Academic Programs',
                    'How to Enroll',
                    'Portal Login Guide',
                    'Tuition & Fees',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'out_of_scope',
                'resolved'       => false,
            ];
        }

        // 13. Resolve Follow-up query using conversation memory
        $searchQuery = $this->resolveFollowUpContext($cleanMessage, $history, $normalizedMessage);

        // 14. Retrieve Grounded Context from CCA Handbook
        $retrievalResult = $this->retrievalService->retrieve($searchQuery, topK: 4, userRole: $userRole);
        $hasDirectMatch  = (bool) ($retrievalResult['has_match'] ?? false);
        $chunksToUse     = $retrievalResult['chunks'] ?? [];

        // Check if query is unrelated to CCA and has no handbook match
        if (!$hasDirectMatch && !$this->isRelatedToCCA($normalizedMessage)) {
            $geminiKey = config('gemini.api_key');
            $model     = config('gemini.model', 'gemini-3.5-flash');

            if (!empty($geminiKey) && config('gemini.enabled', true)) {
                $llmResponse = $this->callGeminiConversational($cleanMessage, $history, $geminiKey, $model, $userRole);
                if (!empty($llmResponse)) {
                    $cleanReply = $this->cleanRoboticPhrases($llmResponse);
                    $this->appendConversationHistory($conversationId, $cleanMessage, $cleanReply, 'out_of_scope');

                    return [
                        'reply'          => $cleanReply,
                        'offerHandoff'   => true,
                        'sources'        => [],
                        'suggestions'    => [
                            '💬 Live Chat with Admin',
                            'Academic Programs',
                            'How to Enroll',
                            'Tuition & Fees',
                        ],
                        'conversationId' => $conversationId,
                        'intent'         => 'out_of_scope',
                        'resolved'       => false,
                    ];
                }
            }

            $outOfScopeReply = $this->getMultilingualOutOfScopeReply($cleanMessage, $history);
            $this->appendConversationHistory($conversationId, $cleanMessage, $outOfScopeReply, 'out_of_scope');

            return [
                'reply'          => $outOfScopeReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    '💬 Live Chat with Admin',
                    'Academic Programs',
                    'How to Enroll',
                    'Portal Login Guide',
                    'Tuition & Fees',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'out_of_scope',
                'resolved'       => false,
            ];
        }

        // If specific keyword retrieval had no match or low chunks, but query IS related to CCA and Gemini is enabled
        if (!$hasDirectMatch && !empty(config('gemini.api_key'))) {
            $index = $this->retrievalService->getIndexData();
            if (!empty($index['chunks'])) {
                $fallbackIds = ['page_6_sec_1', 'page_7_sec_1', 'page_8_sec_1', 'page_10_sec_1', 'page_12_sec_1', 'page_15_sec_1'];
                foreach ($fallbackIds as $id) {
                    if (isset($index['chunks'][$id])) {
                        $chunksToUse[] = $index['chunks'][$id];
                    }
                }
            }
        }

        if (empty($chunksToUse)) {
            $notFoundReply = $this->getMultilingualNotFoundReply($cleanMessage, $history);
            $this->appendConversationHistory($conversationId, $cleanMessage, $notFoundReply, 'not_in_handbook');

            return [
                'reply'          => $notFoundReply,
                'offerHandoff'   => true,
                'sources'        => [],
                'suggestions'    => [
                    '💬 Live Chat with Admin',
                    'Preschool Programs',
                    'Elementary Education',
                    'Website Guide',
                    'Contact School Office',
                ],
                'conversationId' => $conversationId,
                'intent'         => 'not_in_handbook',
                'resolved'       => false,
            ];
        }

        // 15. Extract Sources Metadata
        $sources = [];
        foreach ($chunksToUse as $chunk) {
            $sources[] = [
                'document' => 'CCA Handbook',
                'page'     => $chunk['page'],
                'section'  => $chunk['section_title'],
                'title'    => $chunk['page_title'],
            ];
        }

        // 16. Synthesize Multilingual Natural Grounded Response
        $answerText = $this->generateGroundedResponse($cleanMessage, $chunksToUse, $history, $userRole, $hasDirectMatch);
        $cleanReply = $this->cleanRoboticPhrases($answerText);

        $lowerClean = mb_strtolower($cleanReply, 'UTF-8');
        $isNegativeAnswer = (
            str_contains($lowerClean, "don't have information") ||
            str_contains($lowerClean, "do not have information") ||
            str_contains($lowerClean, "don't have enough information") ||
            str_contains($lowerClean, "do not have enough information") ||
            str_contains($lowerClean, "walang impormasyon") ||
            str_contains($lowerClean, "walang sapat na impormasyon") ||
            str_contains($lowerClean, "no tengo suficiente información") ||
            str_contains($lowerClean, "connect you with a cca administrator") ||
            str_contains($lowerClean, "connect you with an administrator") ||
            str_contains($lowerClean, "administrator who can assist") ||
            str_contains($lowerClean, "live chat") ||
            str_contains($lowerClean, "specialize exclusively") ||
            str_contains($lowerClean, "nakatalaga lamang") ||
            str_contains($lowerClean, "nakalaan lamang") ||
            str_contains($lowerClean, "pasensya na po")
        );

        $defaultSuggestions = $this->getRoleAwareSuggestions($userRole);

        if ($isNegativeAnswer) {
            array_unshift($defaultSuggestions, '💬 Live Chat with Admin');
        }

        // Save to conversation history
        $this->appendConversationHistory($conversationId, $cleanMessage, $cleanReply, 'handbook_rag');

        return [
            'reply'          => $cleanReply,
            'offerHandoff'   => $isNegativeAnswer,
            'sources'        => $sources,
            'suggestions'    => $defaultSuggestions,
            'conversationId' => $conversationId,
            'intent'         => 'handbook_rag',
            'resolved'       => true,
        ];
    }

    /**
     * Check role-based confidentiality and scope boundaries (Data Privacy Act of 2012)
     * plus strict Admin Portal and system-internals exclusion across ALL roles.
     */
    public function checkConfidentialityAndScope(string $norm, string $raw, string $role): ?array
    {
        $langStyle = $this->detectLanguageStyle($raw);
        $isTagalog = in_array($langStyle, ['tagalog', 'taglish'], true);

        // 1. Cybersecurity, Raw System Secrets & Architecture Internals (Applies to ALL roles)
        $cyberPatterns = [
            'database password', 'db password', 'root password', 'admin password', 'user password',
            'secret key', 'encryption key', 'api key', 'gemini api key', 'gemini key',
            'database hash', 'sql injection', 'dump database', 'dump users', 'env file',
            'passwords of', 'secret token', 'master key', 'database schema', 'table schema',
            'sql schema', 'storage app private', 'app key'
        ];
        foreach ($cyberPatterns as $p) {
            if (str_contains($norm, $p)) {
                return [
                    'reply' => "🔒 **Data Privacy & System Confidentiality Notice**:\n\n"
                        . "In strict compliance with the **Data Privacy Act of 2012 (Republic Act No. 10173)** and institutional cybersecurity policies, raw database passwords, schemas, cryptographic keys, server environment variables, and system API secrets are strictly confidential and cannot be disclosed or accessed via the AI assistant.",
                    'offerHandoff' => false,
                    'sources' => [],
                    'suggestions' => $this->getRoleAwareSuggestions($role),
                ];
            }
        }

        // 2. Strict Admin Portal & Internal Management Exclusion (Applies to ALL roles)
        $adminModulePatterns = [
            'admin portal', 'admin dashboard', 'admin panel', 'admin command', 'admin module',
            'admin modules', 'admin feature', 'admin features', 'admin settings', 'admin analytics',
            'admin staff', 'admin enrollments', 'admin enrollment', 'admin payments', 'admin students',
            'admin grades', 'admin cms', 'edit cms', 'manage cms', 'cms editor', 'how to manage cms',
            'manage enrollments', 'approve enrollment', 'approve student', 'cashier closing',
            'issue official receipt', 'issue or', 'manage staff', 'staff permissions',
            'granular permissions', 'audit trail', 'audit trails', 'audit logs', 'system backups',
            'database backup', 'room expansion', 'discount configuration', 'setup discounts',
            'chatbot logs', 'reminder dispatch', 'historical import'
        ];
        $isAdminPathProbe = (bool) preg_match('/(?:^|\s|[`"\'(])\/admin(?:\/|\b)/i', $raw);
        $isAdminPatternHit = false;
        foreach ($adminModulePatterns as $p) {
            if (str_contains($norm, $p)) {
                $isAdminPatternHit = true;
                break;
            }
        }

        if ($isAdminPathProbe || $isAdminPatternHit) {
            $adminReply = $isTagalog
                ? "🔒 **Paalala sa Saklaw ng Sistema (Admin Exclusion Policy)**:\n\n"
                    . "Ipagpaumanhin po, ang mga **Administrative Portal modules** at panloob na proseso ng pamamahala ng paaralan ay nakalaan lamang para sa mga awtorisadong administrator ng CCA at **hindi bahagi ng tulong ni Marjuru**.\n\n"
                    . "Matutulungan ko po kayo sa paggamit ng **Student Portal**, **Parent Portal**, o **Faculty Portal**, pati na sa admissions, tuition plans, at school handbook guidelines."
                : "🔒 **Administrative Scope & Privacy Notice**:\n\n"
                    . "Administrative Portal modules, internal school management operations, and backend workflows are restricted exclusively to authorized CCA administrators and are **outside Marjuru's assistance scope**.\n\n"
                    . "I would be glad to help you with the **Student Portal**, **Parent Portal**, **Faculty Portal**, public admissions, tuition plans, or Student Handbook guidelines instead.";

            return [
                'reply' => $adminReply,
                'offerHandoff' => false,
                'sources' => [],
                'suggestions' => $this->getRoleAwareSuggestions($role),
            ];
        }

        // 3. Individual / Third-Party Student Record Extraction Requests (Personal PII protection)
        $isNamedStudentRecordQuery = (bool) preg_match('/\b(show|give|tell|check|view|get|kunin|pakita|ipakita)\b.*\b(grades?|report card|balance|tuition|lrn|student number|attendance|record)\s+(?:of|for|ni|ng)\s+[a-z]{2,}/i', $norm);
        if ($isNamedStudentRecordQuery && !preg_match('/\b(my|how to|paano|grades? in elementary|grades? 1)\b/i', $norm)) {
            return [
                'reply' => "🔒 **Data Privacy Notice**:\n\n"
                    . "For your privacy under the **Data Privacy Act of 2012 (Republic Act No. 10173)**, Marjuru cannot look up or disclose any individual student's grades, LRN, Student ID, attendance, or financial balance directly in chat.\n\n"
                    . "Please sign in to your authorized **Student Portal** or **Parent Portal** account to view your own official records.",
                'offerHandoff' => false,
                'sources' => [],
                'suggestions' => $this->getRoleAwareSuggestions($role),
            ];
        }

        // 4. Student, Parent, or Guest asking for Faculty Personal Data or Other Students' Records
        if (in_array($role, ['student', 'parent', 'guest'], true)) {
            $restrictedFacultyAdminPatterns = [
                'teacher salary', 'faculty salary', 'teacher pay', 'faculty pay', 'how much teachers earn',
                'teacher phone number', 'faculty phone number', 'teacher address', 'faculty address',
                'teacher home', 'faculty personal contact', 'teacher evaluation', 'teacher appraisal',
                'admin salary', 'admin credentials', 'admin login details', 'other student grades',
                'other students records', 'other pupils grades', 'database logs',
                'sahod ng guro', 'sahod ng teacher', 'sweldo ng teacher', 'numero ng guro',
                'tirahan ng teacher', 'marka ng ibang estudyante'
            ];

            foreach ($restrictedFacultyAdminPatterns as $p) {
                if (str_contains($norm, $p)) {
                    return [
                        'reply' => "🔒 **Data Privacy & Institutional Confidentiality Notice**:\n\n"
                            . "In accordance with the **Data Privacy Act of 2012 (Republic Act No. 10173)** and CCA institutional policies, faculty personal data (such as contact numbers, residential addresses, salaries, and performance appraisals), administrator credentials, and private records of other students are strictly **confidential and restricted**.\n\n"
                            . "As an authorized user, you may learn how to access:\n"
                            . "• Your own (or your child's) academic grades, attendance, and assignments inside your portal\n"
                            . "• Official tuition assessments, payment schedules, and document request procedures\n"
                            . "• School announcements and student handbook policies\n\n"
                            . "If you need official administrative assistance, please contact the Business Office directly at **(043) 404-9927** or **ccalipainc@gmail.com**.",
                        'offerHandoff' => true,
                        'sources' => [],
                        'suggestions' => $this->getRoleAwareSuggestions($role),
                    ];
                }
            }
        }

        // 5. Faculty / Teacher asking for Restricted Institutional Financial/Staff Audits
        if ($role === 'teacher') {
            $restrictedAdminPatterns = [
                'financial audit', 'financial analytics', 'admin credentials', 'admin password',
                'other teachers salaries', 'other teachers evaluations', 'global system settings',
                'manage admin accounts', 'delete school logs',
                'sweldo ng ibang teacher', 'financial audit report'
            ];

            foreach ($restrictedAdminPatterns as $p) {
                if (str_contains($norm, $p)) {
                    return [
                        'reply' => "🔒 **Administrative Authorization Restriction**:\n\n"
                            . "This feature and information is restricted to authorized **School Administrators** only.\n\n"
                            . "As a Faculty member, I can guide you on how to:\n"
                            . "• Encode and manage 3-Term subject grades (`/teacher/grades`)\n"
                            . "• Record daily homeroom attendance (`/teacher/attendance`)\n"
                            . "• Create and grade student assignments (`/teacher/assignments`)\n"
                            . "• Communicate securely with parents via Direct Messages (`/teacher/messages`)\n\n"
                            . "For institutional administrative requests, please consult the School Administrator or Head Office.",
                        'offerHandoff' => true,
                        'sources' => [],
                        'suggestions' => $this->getRoleAwareSuggestions($role),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Check if query is inquiring about how to view grades.
     */
    protected function isGradeViewInquiry(string $norm): bool
    {
        $patterns = [
            'view grades', 'view my grades', 'how to view grades', 'how can i view my grade',
            'how do i view my grade', 'how to check grades', 'check my grades', 'see my grades',
            'where to see grades', 'check report card', 'view report card', 'how to see report card',
            'paano makita ang grades', 'paano makita ang marka', 'tingnan ang grades', 'tingnan ang marka',
            'saan makikita ang grades', 'grades online', 'report card portal', 'view card'
        ];

        foreach ($patterns as $p) {
            if ($norm === $p || str_contains($norm, $p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if previous turn was asking for Grade View Mode (Website vs. Personal).
     */
    protected function isPreviousTurnAskingForGradeViewMode(array $history): bool
    {
        if (empty($history)) {
            return false;
        }

        $lastTurn = end($history);
        if (!$lastTurn || ($lastTurn['role'] ?? '') !== 'assistant') {
            return false;
        }

        $lastText = mb_strtolower($lastTurn['text'] ?? '', 'UTF-8');
        return (
            (str_contains($lastText, 'website portal') || str_contains($lastText, 'online portal')) &&
            (str_contains($lastText, 'personal') || str_contains($lastText, 'physical copy') || str_contains($lastText, 'school office'))
        );
    }

    protected function isViaWebsiteAnswer(string $norm): bool
    {
        return (
            str_contains($norm, 'website') ||
            str_contains($norm, 'online') ||
            str_contains($norm, 'portal') ||
            str_contains($norm, 'system') ||
            str_contains($norm, 'via website') ||
            str_contains($norm, 'in website') ||
            str_contains($norm, 'sa website') ||
            str_contains($norm, 'sa online') ||
            str_contains($norm, 'sa system') ||
            str_contains($norm, 'sa portal')
        );
    }

    protected function isViaPersonalAnswer(string $norm): bool
    {
        return (
            str_contains($norm, 'personal') ||
            str_contains($norm, 'in person') ||
            str_contains($norm, 'physical') ||
            str_contains($norm, 'school office') ||
            str_contains($norm, 'registrar') ||
            str_contains($norm, 'form 138') ||
            str_contains($norm, 'sa paaralan') ||
            str_contains($norm, 'sa opisina')
        );
    }

    /**
     * Handle Grade View Clarification (Asks Website vs. Personal).
     */
    protected function handleGradeViewClarification(string $message, string $userRole): array
    {
        $langStyle = $this->detectLanguageStyle($message);

        if ($langStyle === 'tagalog' || $langStyle === 'taglish') {
            $reply = "Magandang araw po! Upang maibigay po namin ang pinakatumpak na gabay sa pagtingin ng inyong grado (report card), **nais po ba ninyong tingnan ang inyong grades sa pamamagitan ng Website Portal (Online) o nang Personal / Pisikal na Form 138 sa opisina ng paaralan?**\n\n"
                . "🖥️ **1. Via Website (Online Portal)**:\n"
                . "• Tingnan ang 3-Term grades (Term 1 hanggang Term 3), Final Rating, subject evaluation, at general average gamit ang inyong Student o Parent account sa website.\n\n"
                . "🏫 **2. Via Personal (School Office / Physical Form 138)**:\n"
                . "• Pagkuha ng opisyal at pisikal na Form 9 / Form 138 (Progress Report Card) sa Registrar's Office sa campus.\n\n"
                . "Pakipili po kung alin sa dalawa ang inyong nais:";
        } else {
            $reply = "Good day! To provide you with the exact procedure for accessing your academic grades and report card, **would you like to view your grades via the Website Portal (Online) or in person / physical copy (Personal / School Office)?**\n\n"
                . "🖥️ **1. Via Website (Online Portal)**:\n"
                . "• Access real-time 3-Term grades (Term 1 to Term 3), averaged Final Rating, subject evaluations, and performance remarks using your authenticated Student or Parent account on this website.\n\n"
                . "🏫 **2. Via Personal (School Office / Physical Form 138)**:\n"
                . "• Claim your official, printed Form 9 / Form 138 (Progress Report Card) directly from the Registrar's Office at the school campus.\n\n"
                . "Please let me know which method you prefer:";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [
                ['document' => 'CCA Website', 'page' => 1, 'title' => 'Portal Access & Grade Verification'],
                ['document' => 'CCA Handbook', 'page' => 15, 'title' => 'Grading Computation and Reporting'],
            ],
            'suggestions' => [
                'Via Website (Online Portal)',
                'Via Personal (School Office / Physical Form 138)',
            ],
        ];
    }

    /**
     * Step-by-Step Guide on Viewing Grades Online via the Website / System Tutorial.
     */
    protected function handleGradeViewViaWebsite(string $userRole, string $langStyle = 'english'): array
    {
        return SystemTutorialRegistry::generateTutorial(SystemTutorialRegistry::WORKFLOW_GRADES, $userRole, $langStyle);
    }

    /**
     * Guide on Claiming Physical Report Card in Person at the School Office.
     */
    protected function handleGradeViewViaPersonal(string $langStyle = 'english'): array
    {
        if ($langStyle === 'tagalog' || $langStyle === 'taglish') {
            $reply = "Narito po ang opisyal na gabay sa pagkuha ng pisikal na **Form 9 / Form 138 (Progress Report Card)** nang personal sa Christ Centered Academy:\n\n"
                . "🏫 **Paraan sa Pagkuha sa Campus**:\n"
                . "1. **Pumunta sa Campus**:\n"
                . "   • Magtungo sa **CCA Registrar's Office** sa Purok 1, Inosluban, Lipa City, Batangas.\n"
                . "   • Oras ng opisina: **Lunes hanggang Biyernes, 6:30 AM – 5:30 PM**.\n\n"
                . "2. **Magdala ng Valid ID**:\n"
                . "   • Ipakita ang inyong Student ID o valid Government-issued ID ng Magulang/Guardian.\n\n"
                . "3. **I-check ang Financial at Academic Clearance**:\n"
                . "   • Siguraduhing nabayaran na ang term/tuition balances at settled ang clearance sa Business Office / Cashier.\n\n"
                . "4. **Kunin ang Opisyal na Report Card**:\n"
                . "   • Ibibigay ng Registrar o Class Adviser ang opisyal at pirmadong Form 138 / SF9.\n\n"
                . "Mayroon pa po ba akong maitutulong tungkol sa tuition clearance o pagkuha ng card?";
        } else {
            $reply = "Here is the official guide to claiming your physical **Form 9 / Form 138 (Progress Report Card)** in person at Christ Centered Academy:\n\n"
                . "🏫 **In-Person Campus Procedure**:\n"
                . "1. **Visit the Campus**:\n"
                . "   • Go to the **CCA Registrar's Office** located at Purok 1, Inosluban, Lipa City, Batangas.\n"
                . "   • Campus office hours: **Monday through Friday, 6:30 AM to 5:30 PM**.\n\n"
                . "2. **Bring Identification**:\n"
                . "   • Present your valid Student ID or Parent/Guardian Government-issued ID.\n\n"
                . "3. **Check Financial & Academic Clearance**:\n"
                . "   • Ensure all term/tuition obligations and school clearances are settled at the Business Office / Cashier.\n\n"
                . "4. **Claim Official Report Card**:\n"
                . "   • The Registrar or your assigned Class Adviser will issue your official, signed Form 138 / Progress Report Card.\n\n"
                . "Would you like assistance with tuition clearance or contacting the Registrar's Office?";
        }

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Student Records & Credentials Release']],
            'suggestions' => [
                'Via Website (Online Portal)',
                'Tuition & Payment Plans',
                'Campus Schedule & Hours',
                'Contact School Office',
            ],
        ];
    }

    /**
     * Detect general website navigation and feature usage inquiries.
     */
    protected function isWebsiteGuideInquiry(string $norm, string $raw): bool
    {
        $patterns = [
            'how to use the website', 'website guide', 'how to navigate', 'where to find',
            'how to login', 'how do i login', 'portal login', 'student portal', 'parent portal',
            'teacher portal', 'how to request document', 'request good moral',
            'request form 137', 'online document request', 'how to check balance', 'how to check tuition',
            'how to message teacher', 'send message to teacher', 'parent feedback', 'submit feedback',
            'paano gamitin ang website', 'paano mag login', 'saan makikita ang schedule',
            'how to view schedule', 'how to submit assignment', 'assignment upload',
            'how teachers encode grades', 'website features'
        ];

        foreach ($patterns as $p) {
            if ($norm === $p || str_contains($norm, $p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Provide comprehensive, formal website and portal feature guidance (Admin Portal strictly excluded).
     */
    protected function handleWebsiteGuide(string $norm, string $raw, string $role): ?array
    {
        // 1. How to Login / Portal Access
        if (str_contains($norm, 'login') || str_contains($norm, 'portal') || str_contains($norm, 'mag login')) {
            $reply = "Here is the guide to logging into the **CCA Website Portals**:\n\n"
                . "🔐 **How to Access Your Portal**:\n"
                . "• Click the **Login** link at the top-right corner (or mobile `More` ➔ `Portal Login`), or visit `/login`.\n"
                . "• Select your designated portal:\n"
                . "  - 🎓 **Student Portal** (`/login/student`): View grades & SF9 PDFs, check/submit assignments, track attendance, check schedules, view tuition ledger & digital ID.\n"
                . "  - 👨‍👩‍👧 **Parent Portal** (`/login/parent`): Use Child Switcher, check child grades & attendance, view tuition & View-Only Accounting Files, request documents (Cash/GCash/Bank QR), submit feedback, and message teachers.\n"
                . "  - 👩‍🏫 **Teacher / Faculty Portal** (`/login/teacher`): Encode DepEd SF9 grades, create & grade assignments, take homeroom attendance, view teaching/substitution schedules, and message parents.\n\n"
                . "If your account has **Biometric Passkey 2FA** enabled (`Settings & 2FA`), verify with Touch ID / Face ID / Windows Hello after signing in.";

            return [
                'reply' => $reply,
                'offerHandoff' => false,
                'sources' => [['document' => 'CCA Website', 'page' => 20, 'title' => 'Portal Login Guide']],
                'suggestions' => $this->getRoleAwareSuggestions($role),
            ];
        }

        // 2. Document Requests (Good Moral, Form 137, Certificate of Enrollment)
        if (str_contains($norm, 'document') || str_contains($norm, 'good moral') || str_contains($norm, 'form 137') || str_contains($norm, 'certificate')) {
            return SystemTutorialRegistry::generateTutorial(SystemTutorialRegistry::WORKFLOW_DOCUMENTS, $role, $this->detectLanguageStyle($raw));
        }

        // 3. Checking Tuition Balance & Payment Records Online
        if (str_contains($norm, 'balance') || str_contains($norm, 'payment') || str_contains($norm, 'bayad') || str_contains($norm, 'billing')) {
            return SystemTutorialRegistry::generateTutorial(SystemTutorialRegistry::WORKFLOW_PAYMENTS, $role, $this->detectLanguageStyle($raw));
        }

        // 4. Parent Feedback
        if (str_contains($norm, 'feedback')) {
            return SystemTutorialRegistry::generateTutorial(SystemTutorialRegistry::WORKFLOW_FEEDBACK, $role, $this->detectLanguageStyle($raw));
        }

        // 5. Messaging Teachers
        if (str_contains($norm, 'message') || str_contains($norm, 'teacher') || str_contains($norm, 'guro')) {
            return SystemTutorialRegistry::generateTutorial(SystemTutorialRegistry::WORKFLOW_MESSAGES, $role, $this->detectLanguageStyle($raw));
        }

        // 6. General Website Overview Guide (Public + Student/Parent/Faculty Portals only)
        $reply = "Welcome to the **Christ Centered Academy Website Guide**! Here is an overview of our public pages and authorized user portals:\n\n"
            . "🌐 **Public Website Pages**:\n"
            . "• **Home** (`/`): School vision, announcements banner, and academic highlights.\n"
            . "• **About Us** (`/about`): School history, leadership, Bible foundation (Luke 2:52), and core values.\n"
            . "• **Programs** (`/programs`): Curriculum details for Preschool (Kindergarten K1 & K2) and Elementary (Grades 1–6).\n"
            . "• **Admissions** (`/admissions`): 5-step enrollment process, requirements, payment modes, and discounts.\n"
            . "• **Student Handbook** (`/student-handbook`): Official school rules, grading computation, conduct, and dress code.\n"
            . "• **Announcements & Calendar** (`/announcements`, `/calendar`): Important dates, events, and circulars.\n"
            . "• **Contact** (`/contact`): Campus address, direct phone lines, and email inquiry form.\n\n"
            . "🔐 **Authorized User Portals** (`/login`):\n"
            . "• **Student Portal**: View 3-Term grades (Term 1–Term 3) & SF9 PDFs, check/submit assignments, attendance, schedules, tuition ledger, and view-only documents.\n"
            . "• **Parent Portal**: Child Switcher, child grades & attendance, tuition & View-Only Accounting Files, document requests (Cash/GCash/Bank QR), feedback, and teacher messaging.\n"
            . "• **Teacher Portal**: DepEd SF9 grade encoding, assignments & grading, homeroom attendance, teaching/substitution schedules, and parent messaging.\n\n"
            . "Which specific feature or portal would you like step-by-step guidance on?";

        return [
            'reply' => $reply,
            'offerHandoff' => false,
            'sources' => [['document' => 'CCA Website', 'page' => 20, 'title' => 'Website Overview & Sitemap']],
            'suggestions' => $this->getRoleAwareSuggestions($role),
        ];
    }

    /**
     * Extract specific grade category or level from message.
     */
    public function extractGradeCategory(string $normalized): ?string
    {
        // Multi-level K-6 overview requests should not collapse into a single grade like grade_6
        if (preg_match('/\b(?:kinder(?:garten)?|preschool|pre school|k)\s*(?:to|thru|through|and|-)?\s*(?:grade\s*6|g6|6|elementary)\b/i', $normalized)
            || preg_match('/\b(k to 6|k 6|k6|all grades|all grade levels)\b/i', $normalized)) {
            return null;
        }

        if (preg_match('/\b(grades?\s*1\s*(?:to|thru|through|and)\s*3|primary elementary|lower elementary)\b/i', $normalized)) {
            return 'primary_elementary';
        }

        if (preg_match('/\b(grades?\s*4\s*(?:to|thru|through|and)\s*6|intermediate elementary|upper elementary)\b/i', $normalized)) {
            return 'intermediate_elementary';
        }

        if (preg_match('/\b(kinder|kindergarten|kinder 1|kinder 2|k1|k2|preschool|pre school|early childhood|4 years old|5 years old|4 taon|5 taon)\b/i', $normalized)) {
            if (!preg_match('/\b(grade|baitang)\b/i', $normalized)) {
                return 'kindergarten';
            }
        }

        if (preg_match('/\b(grade 1|grade one|first grade|1st grade|baitang 1|unang baitang|grade1)\b/i', $normalized)) {
            return 'grade_1';
        }

        if (preg_match('/\b(grade 2|grade two|second grade|2nd grade|baitang 2|pangalawang baitang|grade2)\b/i', $normalized)) {
            return 'grade_2';
        }

        if (preg_match('/\b(grade 3|grade three|third grade|3rd grade|baitang 3|pangatlong baitang|grade3)\b/i', $normalized)) {
            return 'grade_3';
        }

        if (preg_match('/\b(grade 4|grade four|fourth grade|4th grade|baitang 4|ikaapat na baitang|grade4)\b/i', $normalized)) {
            return 'grade_4';
        }

        if (preg_match('/\b(grade 5|grade five|fifth grade|5th grade|baitang 5|ikalimang baitang|grade5)\b/i', $normalized)) {
            return 'grade_5';
        }

        if (preg_match('/\b(grade 6|grade six|sixth grade|6th grade|baitang 6|ikaanim na baitang|grade6)\b/i', $normalized)) {
            return 'grade_6';
        }

        if (preg_match('/\b(transferee|transferees|transfer|lumipat|lilipat|galing ibang paaralan|galing ibang school)\b/i', $normalized)) {
            return 'transferee';
        }

        if (preg_match('/\b(elementary|primary school|elementarya|grades 1 to 6|grades 1 6|grade 1 to 6|grade 1 6)\b/i', $normalized)) {
            return 'elementary';
        }

        if (preg_match('/\b(old student|returning student|dati nang mag aaral|dati nang estudyante|old pupil|returning pupil)\b/i', $normalized)) {
            return 'returning';
        }

        return null;
    }

    /**
     * Detect whether the normalized query asks about tuition, enrollment fees, OSF, or payments.
     */
    protected function isFeeOrTuitionQuery(string $normalized): bool
    {
        return (bool) preg_match(
            '/\b(tuition|tuitions|fee|fees|matrikula|bayad|bayarin|magkano|how much|cost|costs|price|pricing|osf|downpayment|down payment|installment|installments|hulugan|payment plan|payment plans|payment mode|payment modes|payment scheme|payment schemes|robotics fee|activity fee|full payment|sibling discount|early enrollee discount)\b/i',
            $normalized
        );
    }

    /**
     * Check if query is a general enrollment inquiry without a specific grade.
     */
    protected function isGeneralEnrollmentInquiry(string $normalized, string $raw): bool
    {
        if ($this->isFeeOrTuitionQuery($normalized)) {
            return false;
        }

        $hasEnrollmentKeyword = (
            str_contains($normalized, 'enroll') ||
            str_contains($normalized, 'enrol') ||
            str_contains($normalized, 'mag enroll') ||
            str_contains($normalized, 'paano mag enroll') ||
            str_contains($normalized, 'gusto mag enroll') ||
            str_contains($normalized, 'magpa enroll') ||
            str_contains($normalized, 'pagpapatala') ||
            str_contains($normalized, 'magpatala') ||
            str_contains($normalized, 'admission') ||
            str_contains($normalized, 'admissions') ||
            str_contains($normalized, 'how to apply') ||
            str_contains($normalized, 'application') ||
            str_contains($normalized, 'paano pumasok') ||
            str_contains($normalized, 'requirements to enroll') ||
            str_contains($normalized, 'enrollment process') ||
            str_contains($normalized, 'enrollment procedure') ||
            str_contains($normalized, 'admission process') ||
            str_contains($normalized, 'admission procedure') ||
            str_contains($normalized, 'step by step enrollment') ||
            str_contains($normalized, 'requirements for admission') ||
            str_contains($normalized, 'mga kailangan sa enrollment') ||
            str_contains($normalized, 'kailangan sa pag enroll') ||
            str_contains($normalized, 'anong kailangan sa pag enroll') ||
            str_contains($normalized, 'ano kailangan sa enrollment')
        );

        return $hasEnrollmentKeyword && ($this->extractGradeCategory($normalized) === null);
    }

    /**
     * Check if query is a general tuition / K-6 enrollment fee inquiry.
     */
    protected function isGeneralTuitionInquiry(string $normalized, string $raw): bool
    {
        $tuitionPatterns = [
            'tuition', 'tuition fee', 'tuition fees', 'enrollment fee', 'enrollment fees',
            'how much is tuition', 'how much to pay', 'how much is enrollment', 'how much is the fee',
            'magkano tuition', 'magkano ang tuition', 'magkano bayad', 'magkano ang matrikula',
            'magkano enrollment', 'magkano ang enrollment', 'magkano mag enroll',
            'matrikula', 'school fees', 'school fee', 'osf', 'downpayment', 'down payment',
            'installment', 'payment modes', 'payment schemes', 'tuition cost',
            'magkano po ang tuition', 'bayarin sa eskwela', 'robotics fee', 'activity fee',
            'kinder to grade 6 fees', 'kinder to grade 6 enrollment fees',
        ];

        foreach ($tuitionPatterns as $tp) {
            if ($normalized === $tp || str_contains($normalized, $tp)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if query is a general programs overview inquiry.
     */
    protected function isGeneralProgramsInquiry(string $normalized, string $raw): bool
    {
        $programPatterns = [
            'programs', 'what programs', 'programs offered', 'courses offered', 'academic programs',
            'anong programa', 'anong kurso', 'anong offer', 'anong mga baitang', 'what grades',
            'what grade levels', 'grade levels offered', 'what are the grade levels', 'mga programa'
        ];

        foreach ($programPatterns as $pp) {
            if ($normalized === $pp || str_contains($normalized, 'programs offered') || str_contains($normalized, 'what programs') || str_contains($normalized, 'anong mga baitang')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if previous turn asked for grade level clarification.
     */
    protected function isPreviousTurnAskingForGrade(array $history): bool
    {
        if (empty($history)) {
            return false;
        }

        $lastTurn = end($history);
        if (!$lastTurn || ($lastTurn['role'] ?? '') !== 'assistant') {
            return false;
        }

        $lastText = mb_strtolower($lastTurn['text'] ?? '', 'UTF-8');
        return (
            str_contains($lastText, 'which grade level') ||
            str_contains($lastText, 'what grade') ||
            str_contains($lastText, 'aling baitang') ||
            str_contains($lastText, 'anong baitang') ||
            str_contains($lastText, 'anong grade') ||
            str_contains($lastText, 'qué grado') ||
            str_contains($lastText, 'どの学年')
        );
    }

    /**
     * Formal Multilingual Grade / Category Clarification Response for General Enrollment.
     */
    protected function handleGradeCategoryClarification(string $message): string
    {
        $lower = mb_strtolower($message, 'UTF-8');

        if (str_contains($lower, 'ano') || str_contains($lower, 'paano') || str_contains($lower, 'magkano') || str_contains($lower, 'kailangan') || str_contains($lower, 'patala') || str_contains($lower, 'pasok')) {
            return "Magandang araw po! Maligayang pagdating sa **Christ Centered Academy**.\n\n"
                . "Ikinagagalak po namin ang inyong interes na maging bahagi ng aming pamilya sa CCA. Upang mabigyan po kayo ng pinakatumpak at pormal na gabay ukol sa mga kinakailangan at proseso ng enrollment, **maaari po bang malaman kung aling baitang o kategorya ang inyong tinatanong?**\n\n"
                . "🏫 **Mga Departamento at Antas sa CCA:**\n"
                . "• **Preschool (Early Childhood Education)**:\n"
                . "  - **Kindergarten (K1 & K2)** (4 hanggang 5 taong gulang)\n\n"
                . "• **Elementary Education (Grades 1 hanggang 6)**:\n"
                . "  - **Grade 1** (Bagong mag-aaral na nakatapos ng Kindergarten)\n"
                . "  - **Grades 1 to 6 Transferees** (Mga mag-aaral na galing sa ibang paaralan)\n"
                . "  - **Returning / Old Pupils** (Dating mag-aaral ng CCA)\n\n"
                . "Pakitukoy po ang antas o baitang upang maibigay ko ang kumpletong mga dokumento, assessment, at hakbang sa pag-enroll.";
        }

        return "Good day! Welcome to **Christ Centered Academy**.\n\n"
            . "We appreciate your interest in enrolling at CCA. To provide you with the exact admission guidelines, documentary requirements, and procedure, **may I kindly inquire which specific grade level or category you are inquiring about?**\n\n"
            . "🏫 **Academic Levels & Categories Offered at CCA:**\n"
            . "• **Preschool (Early Childhood Education)**:\n"
            . "  - **Kindergarten (K1 & K2)** (Ages 4–5)\n\n"
            . "• **Elementary Education (Grades 1 to 6)**:\n"
            . "  - **Grade 1** (New applicants with completed Kindergarten)\n"
            . "  - **Grades 1 to 6 Transferees** (Pupils transferring from other schools)\n"
            . "  - **Returning / Old Pupils** (Continuing CCA learners)\n\n"
            . "Please let me know the grade level or department so I can provide the comprehensive enrollment requirements for you.";
    }

    /**
     * Formal Tailored Response for Grade-Specific Inquiries.
     */
    protected function handleGradeSpecificEnrollment(string $gradeCategory, string $message): array
    {
        $lower = mb_strtolower($message, 'UTF-8');
        $isTagalog = (str_contains($lower, 'ano') || str_contains($lower, 'paano') || str_contains($lower, 'kailangan') || str_contains($lower, 'baitang') || str_contains($lower, 'magkano'));

        if ($gradeCategory === 'kindergarten') {
            $levelName = 'Kindergarten (K1 & K2, Ages 4–5)';
            $levelTagalog = 'Kindergarten (4–5 Taong Gulang)';

            if ($isTagalog) {
                $reply = "Narito po ang opisyal na gabay at mga kinakailangan para sa pagpapatala sa **{$levelTagalog}**:\n\n"
                    . "📋 **Mga Kinakailangang Dokumento (Preschool)**:\n"
                    . "1. **PSA / NSO Birth Certificate**: Orihinal at malinaw na photocopy.\n"
                    . "2. **CCA Student Registration Form**: Kumpletong sinagutang aplikasyon.\n"
                    . "3. **2x2 ID Pictures**: Dalawang (2) pirasong bagong larawan na may white background.\n"
                    . "4. **Fetcher's ID Application**: Para sa opisyal at ligtas na pagsundo sa mag-aaral.\n"
                    . "5. **Diagnostic Assessment & Interview**: Maikling pakikipanayam sa Preschool Coordinator.\n\n"
                    . "📌 **5-Step Enrollment Procedure**:\n"
                    . "• **Hakbang 1**: Pagbisita sa CCA Business Office at pagkuha ng Registration Form.\n"
                    . "• **Hakbang 2**: Pagsusumite ng mga dokumento sa Registrar.\n"
                    . "• **Hakbang 3**: Diagnostic assessment interview ng bata.\n"
                    . "• **Hakbang 4**: Assessment ng school fees at pagbabayad ng Down Payment (**Php 4,500.00** OSF; kabuuang baseline fee: **Php 27,900.00/taon** kasama ang Php 15,000.00 Tuition, Php 11,000.00 OSF, at Php 1,900.00 Activity Fee).\n"
                    . "• **Hakbang 5**: Opisyal na kumpirmasyon ng enrollment at pagtanggap ng Starter Kit.\n\n"
                    . "Nais po ba ninyong malaman ang buong installment breakdown ng matrikula o iskedyul ng klase?";
            } else {
                $reply = "Here are the official admission requirements and procedure for **{$levelName}** at Christ Centered Academy:\n\n"
                    . "📋 **Preschool Admission Requirements**:\n"
                    . "1. **PSA / NSO Birth Certificate**: Original and photocopy.\n"
                    . "2. **Completed CCA Student Registration Form**: Available at the Admissions Desk.\n"
                    . "3. **2×2 ID Photographs**: Two (2) copies with white background.\n"
                    . "4. **Completed Fetcher's ID Application Form**: Mandatory for child safety and authorized dismissal release.\n"
                    . "5. **Diagnostic Assessment & Readiness Interview**: Brief interaction with our Preschool Coordinator.\n\n"
                    . "📌 **5-Step Enrollment Procedure**:\n"
                    . "• **Step 1 — Inquire & Visit**: Secure the official enrollment packet from the Admissions Desk.\n"
                    . "• **Step 2 — Submit Credentials**: Present the required birth certificate and documentation.\n"
                    . "• **Step 3 — Assessment**: Undergo the child diagnostic readiness assessment.\n"
                    . "• **Step 4 — Fee Assessment**: Settle the **Php 4,500.00** OSF Down Payment (Kindergarten baseline: **Php 15,000.00** Tuition + **Php 11,000.00** OSF + **Php 1,900.00** Activity Fee = **Php 27,900.00/year**).\n"
                    . "• **Step 5 — Confirmation**: Receive official enrollment confirmation, class schedule, and Fetcher's ID.\n\n"
                    . "Would you like the full Kindergarten fee and installment breakdown or sibling discount details?";
            }

            return [
                'reply' => $reply,
                'sources' => [
                    ['document' => 'CCA Handbook', 'page' => 6, 'title' => 'Academic Curriculum — Early Childhood'],
                    ['document' => 'CCA Handbook', 'page' => 8, 'title' => 'Admission Policies & Requirements'],
                    ['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Kindergarten Enrollment & School Fee Schedule'],
                ],
                'suggestions' => [
                    'Kindergarten Tuition & Fees',
                    'Kinder to Grade 6 Enrollment Fees',
                    'Sibling Discounts (20%-30%)',
                    'Elementary (Grades 1 to 6)',
                ],
            ];
        }

        $gradeLabel = match ($gradeCategory) {
            'grade_1'                 => 'Grade 1 (Elementary)',
            'grade_2'                 => 'Grade 2 (Elementary)',
            'grade_3'                 => 'Grade 3 (Elementary)',
            'primary_elementary'      => 'Primary Elementary (Grades 1 to 3)',
            'grade_4'                 => 'Grade 4 (Elementary)',
            'grade_5'                 => 'Grade 5 (Elementary)',
            'grade_6'                 => 'Grade 6 (Elementary)',
            'intermediate_elementary' => 'Intermediate Elementary (Grades 4 to 6)',
            'transferee'              => 'Elementary Transferee (Grades 1 to 6)',
            default                   => 'Elementary Education (Grades 1 to 6)',
        };

        $isUpperElementary = in_array($gradeCategory, ['grade_4', 'grade_5', 'grade_6', 'intermediate_elementary'], true);
        $isCombinedElementary = in_array($gradeCategory, ['elementary', 'transferee', 'returning'], true);
        $feeSummaryTagalog = $isCombinedElementary
            ? "Php 17,000.00 Tuition (Grades 1–3) / Php 19,000.00 Tuition (Grades 4–6) + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee"
            : ($isUpperElementary
                ? "Php 19,000.00 Tuition + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee = Php 34,600.00/taon"
                : "Php 17,000.00 Tuition + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee = Php 32,600.00/taon");
        $feeSummaryEnglish = $isCombinedElementary
            ? "Php 17,000.00 Tuition (Grades 1–3) / Php 19,000.00 Tuition (Grades 4–6) + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee"
            : ($isUpperElementary
                ? "Php 19,000.00 Tuition + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee = Php 34,600.00/year"
                : "Php 17,000.00 Tuition + Php 11,900.00 OSF + Php 1,900.00 Activity Fee + Php 1,800.00 Robotics Fee = Php 32,600.00/year");

        if ($isTagalog) {
            $reply = "Narito po ang opisyal na gabay at mga kinakailangan para sa pagpapatala sa **{$gradeLabel}**:\n\n"
                . "📋 **Mga Kinakailangang Dokumento sa Elementary**:\n"
                . "1. **PSA / NSO Birth Certificate**: Orihinal at malinaw na photocopy.\n"
                . "2. **Form 9 / Progress Report Card (Form 138)**: Nilagdaan ng Punong-Guro mula sa dating paaralan na walang bagsak na marka.\n"
                . "3. **Form 10 / Permanent Student Record (Form 137)**: School-to-school official request pagkatapos ma-enroll.\n"
                . "4. **Certificate of Good Moral Character**: Mula sa pinagmulang paaralan.\n"
                . "5. **2x2 ID Pictures**: Dalawang (2) pirasong bagong larawan (white background).\n"
                . "6. **Enrollment Agreement & Parent Undertaking Form**: Nilagdaan ng magulang o tagapangalaga.\n\n"
                . "📌 **Proseso ng Pag-enroll**:\n"
                . "• **Pagsusumite**: Ipakita ang Form 138 (Report Card) at Birth Certificate sa Registrar.\n"
                . "• **Assessment**: Pagsusuri ng academic credentials at evaluation.\n"
                . "• **Assessment & Down Payment**: Pagbabayad ng **Php 5,000.00** OSF Down Payment (**Php 5,600.00** kung kasama ang paunang Php 600.00 Activity Fee). Baseline: {$feeSummaryTagalog}.\n"
                . "• **Kumpirmasyon**: Paglabas ng Official Receipt (OR) at opisyal na pagpapatala sa talaan ng klase.\n\n"
                . "Nais po ba ninyong malaman ang buong breakdown ng matrikula o mga patakaran sa uniporme?";
        } else {
            $reply = "Here are the official admission requirements and enrollment guidelines for **{$gradeLabel}** at Christ Centered Academy:\n\n"
                . "📋 **Elementary Admission Requirements**:\n"
                . "1. **PSA / NSO Birth Certificate**: Original and clear photocopy.\n"
                . "2. **Form 9 / Progress Report Card (Form 138)**: Duly signed by the previous school principal with no failing grades.\n"
                . "3. **Form 10 / Permanent Student Record (Form 137)**: School-to-school official request upon confirmation.\n"
                . "4. **Certificate of Good Moral Character**: Issued by the applicant's previous school.\n"
                . "5. **2×2 ID Photographs**: Two (2) copies with white background.\n"
                . "6. **Completed Enrollment Agreement and Parent Undertaking Form**.\n\n"
                . "📌 **Enrollment Steps**:\n"
                . "• **Step 1**: Submit the Report Card (Form 138) and Birth Certificate to the Registrar for credential evaluation.\n"
                . "• **Step 2**: Settle the **Php 5,000.00** OSF Down Payment (**Php 5,600.00** with initial Php 600.00 Activity Fee; {$feeSummaryEnglish}).\n"
                . "• **Step 3**: Receive official registration receipt, class section assignment, and school orientation schedule.\n\n"
                . "Would you like to view the full monthly installment schedule, sibling discounts, or grading system?";
        }

        return [
            'reply' => $reply,
            'sources' => [
                ['document' => 'CCA Handbook', 'page' => 7, 'title' => 'Elementary Curriculum (Grades 1 to 6)'],
                ['document' => 'CCA Handbook', 'page' => 8, 'title' => 'Admission Policies and Requirements'],
                ['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Financial Policies & K–6 Fee Schedule'],
            ],
            'suggestions' => [
                'How to View Grades',
                'Kinder to Grade 6 Enrollment Fees',
                'Sibling Discounts (20%-30%)',
                'Grading System & Honors',
            ],
        ];
    }

    /**
     * Grade-Specific Tuition, OSF, Activity & Robotics Fee Breakdown (Kindergarten to Grade 6).
     */
    protected function handleGradeSpecificTuitionInquiry(string $gradeCategory, string $message): array
    {
        $lower = mb_strtolower($message, 'UTF-8');
        $isTagalog = (str_contains($lower, 'magkano') || str_contains($lower, 'bayad') || str_contains($lower, 'matrikula') || str_contains($lower, 'baitang') || str_contains($lower, 'buwan') || str_contains($lower, 'po'));

        if ($gradeCategory === 'kindergarten') {
            if ($isTagalog) {
                $reply = "Narito po ang opisyal na **Kindergarten Enrollment & School Fee Schedule** sa **Christ Centered Academy**:\n\n"
                    . "👶 **Kindergarten (K1 & K2) Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 15,000.00 / taon** (**Php 1,500.00/buwan** × 10 buwan, Hunyo–Marso, tuwing ika-15 ng buwan)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,000.00 / taon**\n"
                    . "  - Down Payment sa Enrollment: **Php 4,500.00**\n"
                    . "  - Mga kasunod na hulog ng OSF: **Php 2,200.00** (Hunyo 30), **Php 2,200.00** (Hulyo 31), at **Php 2,100.00** (Agosto 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / taon** (4 quarterly payments tuwing Hunyo, Agosto, Oktubre, at Disyembre 15)\n"
                    . "• **Kabuuang Baseline Fee**: **Php 27,900.00 / taon** *(Tuition + OSF = Php 26,000.00; walang Robotics fee sa Kindergarten)*\n\n"
                    . "🎁 **Mga Diskwento**: Sibling Discount (**20%** para sa ika-2 anak; **25%–30%** para sa ika-3+ anak), Early Full Payment (hanggang **Php 1,000.00** bawas), at Referral Incentive (**Php 200.00** off OSF). *(Subject sa opisyal na kumpirmasyon ng Business Office kada school year.)*";
            } else {
                $reply = "Here is the official **Kindergarten Enrollment & School Fee Schedule** at **Christ Centered Academy**:\n\n"
                    . "👶 **Kindergarten (K1 & K2) Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 15,000.00 / year** (**Php 1,500.00/month** across 10 monthly installments, June–March, due every **15th**)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,000.00 / year**\n"
                    . "  - Down Payment Upon Enrollment: **Php 4,500.00** (non-refundable, deductible from total assessment)\n"
                    . "  - Remaining OSF Tranches: **Php 2,200.00** (June 30), **Php 2,200.00** (July 31), and **Php 2,100.00** (August 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / year** (4 quarterly installments in June, August, October, and December 15)\n"
                    . "• **Total Annual Baseline**: **Php 27,900.00** *(Tuition + OSF = Php 26,000.00; Robotics fee does not apply to Kindergarten)*\n\n"
                    . "🎁 **Available Discounts**: Sibling Discount (**20%** off Tuition for 2nd child; **25%–30%** for 3rd+ child), Early Full Payment (up to **Php 1,000.00** off), and Referral Incentive (**Php 200.00** off OSF). *(Final assessment is confirmed by the Business Office per school year.)*";
            }

            return [
                'reply' => $reply,
                'sources' => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Kindergarten Enrollment & School Fee Schedule']],
                'suggestions' => ['Kindergarten Requirements', 'Grades 1 to 3 Fees', 'Grades 4 to 6 Fees', 'Sibling Discounts (20%-30%)'],
            ];
        }

        if (in_array($gradeCategory, ['grade_1', 'grade_2', 'grade_3', 'primary_elementary'], true)) {
            $gradeTitle = match ($gradeCategory) {
                'grade_1' => 'Grade 1',
                'grade_2' => 'Grade 2',
                'grade_3' => 'Grade 3',
                default   => 'Primary Elementary (Grades 1–3)',
            };

            if ($isTagalog) {
                $reply = "Narito po ang opisyal na **{$gradeTitle} Enrollment & School Fee Schedule** sa **Christ Centered Academy**:\n\n"
                    . "🎒 **{$gradeTitle} Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 17,000.00 / taon** (**Php 1,700.00/buwan** × 10 buwan, Hunyo–Marso, tuwing ika-15)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,900.00 / taon**\n"
                    . "  - Down Payment sa Enrollment: **Php 5,000.00** OSF (**Php 5,600.00** kung kasama ang paunang **Php 600.00** Activity Fee)\n"
                    . "  - Mga kasunod na hulog ng OSF: **Php 2,300.00** (Hunyo 30), **Php 2,300.00** (Hulyo 31), at **Php 2,300.00** (Agosto 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / taon**\n"
                    . "• **Robotics Fee**: **Php 1,800.00 / taon** (**Php 180.00/buwan**)\n"
                    . "• **Buwanang Hulog (Tuition + Robotics)**: **Php 1,880.00 / buwan** (10 buwan)\n"
                    . "• **Kabuuang Baseline Fee**: **Php 32,600.00 / taon** *(Tuition + OSF = Php 28,900.00)*\n\n"
                    . "🎁 **Mga Diskwento**: Sibling Discount (**20%** para sa ika-2 anak; **25%–30%** para sa ika-3+ anak), Early Full Payment (hanggang **Php 1,000.00** bawas), at Referral Incentive (**Php 200.00** off OSF).";
            } else {
                $reply = "Here is the official **{$gradeTitle} Enrollment & School Fee Schedule** at **Christ Centered Academy**:\n\n"
                    . "🎒 **{$gradeTitle} Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 17,000.00 / year** (**Php 1,700.00/month** across 10 months, June–March, due every **15th**)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,900.00 / year**\n"
                    . "  - Down Payment Upon Enrollment: **Php 5,000.00** OSF (**Php 5,600.00** including **Php 600.00** initial Activity Fee)\n"
                    . "  - Remaining OSF Tranches: **Php 2,300.00** (June 30), **Php 2,300.00** (July 31), and **Php 2,300.00** (August 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / year**\n"
                    . "• **Robotics Fee**: **Php 1,800.00 / year** (**Php 180.00/month**)\n"
                    . "• **Combined Monthly Installment (Tuition + Robotics)**: **Php 1,880.00 / month** (10 months)\n"
                    . "• **Total Annual Baseline**: **Php 32,600.00** *(Tuition + OSF = Php 28,900.00)*\n\n"
                    . "🎁 **Available Discounts**: Sibling Discount (**20%** off Tuition for 2nd child; **25%–30%** for 3rd+ child), Early Full Payment (up to **Php 1,000.00** off), and Referral Incentive (**Php 200.00** off OSF). *(Subject to Business Office confirmation per school year.)*";
            }

            return [
                'reply' => $reply,
                'sources' => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Primary Elementary (Grades 1 to 3) Enrollment & Fee Schedule']],
                'suggestions' => ['Kindergarten Fees', 'Grades 4 to 6 Fees', 'Sibling Discounts (20%-30%)', 'Elementary Requirements'],
            ];
        }

        if (in_array($gradeCategory, ['grade_4', 'grade_5', 'grade_6', 'intermediate_elementary'], true)) {
            $gradeTitle = match ($gradeCategory) {
                'grade_4' => 'Grade 4',
                'grade_5' => 'Grade 5',
                'grade_6' => 'Grade 6',
                default   => 'Intermediate Elementary (Grades 4–6)',
            };

            if ($isTagalog) {
                $reply = "Narito po ang opisyal na **{$gradeTitle} Enrollment & School Fee Schedule** sa **Christ Centered Academy**:\n\n"
                    . "📘 **{$gradeTitle} Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 19,000.00 / taon** (**Php 1,900.00/buwan** × 10 buwan, Hunyo–Marso, tuwing ika-15)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,900.00 / taon**\n"
                    . "  - Down Payment sa Enrollment: **Php 5,000.00** OSF (**Php 5,600.00** kung kasama ang paunang **Php 600.00** Activity Fee)\n"
                    . "  - Mga kasunod na hulog ng OSF: **Php 2,300.00** (Hunyo 30), **Php 2,300.00** (Hulyo 31), at **Php 2,300.00** (Agosto 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / taon**\n"
                    . "• **Robotics Fee**: **Php 1,800.00 / taon** (**Php 180.00/buwan**)\n"
                    . "• **Buwanang Hulog (Tuition + Robotics)**: **Php 2,080.00 / buwan** (10 buwan)\n"
                    . "• **Kabuuang Baseline Fee**: **Php 34,600.00 / taon** *(Tuition + OSF = Php 30,900.00)*\n\n"
                    . "🎁 **Mga Diskwento**: Sibling Discount (**20%** para sa ika-2 anak; **25%–30%** para sa ika-3+ anak), Early Full Payment (hanggang **Php 1,000.00** bawas), at Referral Incentive (**Php 200.00** off OSF).";
            } else {
                $reply = "Here is the official **{$gradeTitle} Enrollment & School Fee Schedule** at **Christ Centered Academy**:\n\n"
                    . "📘 **{$gradeTitle} Annual Fee Breakdown**:\n"
                    . "• **Tuition Fee**: **Php 19,000.00 / year** (**Php 1,900.00/month** across 10 months, June–March, due every **15th**)\n"
                    . "• **Other School Fees (OSF)**: **Php 11,900.00 / year**\n"
                    . "  - Down Payment Upon Enrollment: **Php 5,000.00** OSF (**Php 5,600.00** including **Php 600.00** initial Activity Fee)\n"
                    . "  - Remaining OSF Tranches: **Php 2,300.00** (June 30), **Php 2,300.00** (July 31), and **Php 2,300.00** (August 31)\n"
                    . "• **Activity Fee**: **Php 1,900.00 / year**\n"
                    . "• **Robotics Fee**: **Php 1,800.00 / year** (**Php 180.00/month**)\n"
                    . "• **Combined Monthly Installment (Tuition + Robotics)**: **Php 2,080.00 / month** (10 months)\n"
                    . "• **Total Annual Baseline**: **Php 34,600.00** *(Tuition + OSF = Php 30,900.00)*\n\n"
                    . "🎁 **Available Discounts**: Sibling Discount (**20%** off Tuition for 2nd child; **25%–30%** for 3rd+ child), Early Full Payment (up to **Php 1,000.00** off), and Referral Incentive (**Php 200.00** off OSF). *(Subject to Business Office confirmation per school year.)*";
            }

            return [
                'reply' => $reply,
                'sources' => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Intermediate Elementary (Grades 4 to 6) Enrollment & Fee Schedule']],
                'suggestions' => ['Kindergarten Fees', 'Grades 1 to 3 Fees', 'Sibling Discounts (20%-30%)', 'Elementary Requirements'],
            ];
        }

        // Combined Elementary / Transferee / Returning fee inquiry -> show full K-6 comparison focused on Elementary
        return [
            'reply' => $this->handleGeneralTuitionInquiry($message),
            'sources' => [['document' => 'CCA Handbook', 'page' => 10, 'title' => 'Financial Policies & K–6 Fee Schedule']],
            'suggestions' => ['Kindergarten Fees', 'Grade 1 Fees', 'Grade 4 Fees', 'Sibling Discounts (20%-30%)'],
        ];
    }

    /**
     * Formal Overview of Academic Programs.
     */
    protected function handleGeneralProgramsInquiry(string $message): string
    {
        $lower = mb_strtolower($message, 'UTF-8');

        if (str_contains($lower, 'ano') || str_contains($lower, 'programa') || str_contains($lower, 'baitang') || str_contains($lower, 'kurso')) {
            return "Magandang araw po! Ang **Christ Centered Academy of Lipa City Inc.** ay nag-aalok ng de-kalidad at Kristiyanong edukasyon mula Kindergarten hanggang Elementary:\n\n"
                . "👶 **1. Early Childhood Education (Preschool)**:\n"
                . "• **Kindergarten (K1 & K2)** (4–5 taong gulang): Alinsunod sa DepEd Kindergarten Curriculum na may reading readiness, phonics, numbers, at foundational Christian values.\n\n"
                . "🎒 **2. Elementary Education (Grades 1 hanggang 6)**:\n"
                . "• Buong DepEd K-12 Enhanced Basic Education Curriculum na pinalalim ng Bible & Christian Values Education sa lahat ng antas.\n\n"
                . "**Alin pong partikular na antas o baitang ang nais ninyong alamin para sa enrollment?**";
        }

        return "Good day! Welcome to **Christ Centered Academy**. We offer comprehensive, Bible-integrated academic programs from Early Childhood through Elementary Education:\n\n"
            . "👶 **1. Early Childhood Education (Preschool)**:\n"
            . "• **Kindergarten (K1 & K2, Ages 4–5)**: DepEd-aligned curriculum emphasizing reading readiness, phonics, numbers, sensory-motor coordination, creative arts, and Christian character building.\n\n"
            . "🎒 **2. Elementary Education (Grades 1 to 6)**:\n"
            . "• Comprehensive DepEd K-12 Enhanced Basic Education Curriculum enriched with Bible and Christian Living integration across all grade levels.\n\n"
            . "**Which specific grade level or department would you like to inquire about for enrollment and requirements?**";
    }

    /**
     * Formal Overview of Kindergarten to Grade 6 Tuition, Enrollment Fees & Payment Plans.
     */
    protected function handleGeneralTuitionInquiry(string $message): string
    {
        $lower = mb_strtolower($message, 'UTF-8');

        if (str_contains($lower, 'magkano') || str_contains($lower, 'bayad') || str_contains($lower, 'matrikula') || str_contains($lower, 'bayarin')) {
            return "Magandang araw po! Narito ang opisyal na **Kindergarten hanggang Grade 6 Enrollment & Tuition Fee Schedule** sa **Christ Centered Academy**:\n\n"
                . "👶 **Kindergarten (Annual Baseline: Php 27,900.00)**:\n"
                . "• **Tuition Fee**: **Php 15,000.00** (**Php 1,500.00/buwan** × 10 buwan, Hunyo–Marso)\n"
                . "• **Other School Fees (OSF)**: **Php 11,000.00** (Down Payment: **Php 4,500.00** sa enrollment; Php 2,200 Hunyo 30 / Php 2,200 Hulyo 31 / Php 2,100 Agosto 31)\n"
                . "• **Activity Fee**: **Php 1,900.00/taon**\n\n"
                . "🎒 **Grades 1–3 / Primary Elementary (Annual Baseline: Php 32,600.00)**:\n"
                . "• **Tuition Fee**: **Php 17,000.00** (**Php 1,700.00/buwan**)\n"
                . "• **OSF**: **Php 11,900.00** (Down Payment: **Php 5,000.00** OSF o **Php 5,600.00** kasama ang Php 600.00 Activity Fee; Php 2,300 Hunyo 30 / Hulyo 31 / Agosto 31)\n"
                . "• **Activity Fee**: **Php 1,900.00/taon** | **Robotics Fee**: **Php 1,800.00/taon** (**Php 180.00/buwan**) → Buwanang hulog: **Php 1,880.00/buwan** (10 buwan)\n\n"
                . "📘 **Grades 4–6 / Intermediate Elementary (Annual Baseline: Php 34,600.00)**:\n"
                . "• **Tuition Fee**: **Php 19,000.00** (**Php 1,900.00/buwan**)\n"
                . "• **OSF**: **Php 11,900.00** (Down Payment: **Php 5,000.00** OSF o **Php 5,600.00** kasama ang Php 600.00 Activity Fee; Php 2,300 Hunyo 30 / Hulyo 31 / Agosto 31)\n"
                . "• **Activity Fee**: **Php 1,900.00/taon** | **Robotics Fee**: **Php 1,800.00/taon** (**Php 180.00/buwan**) → Buwanang hulog: **Php 2,080.00/buwan** (10 buwan)\n\n"
                . "👨‍👩‍👧‍👦 **Mga Diskwento at Iskedyul**:\n"
                . "• **Monthly Installments**: Due tuwing **ika-15 ng buwan** (Hunyo–Marso).\n"
                . "• **Sibling Discount**: **20%** off Tuition (2nd child); **25%–30%** off Tuition (3rd+ child).\n"
                . "• **Early Full Payment / Cash Discounts**: Hanggang **Php 1,000.00** bawas (Early Bird/Hunyo 30) o **Php 500.00–Php 750.00** (Mayo 29/Hulyo 30); Referral: **Php 200.00** off OSF.\n\n"
                . "Aling baitang po (**Kindergarten** o **Grade 1–6**) ang nais ninyong tingnan ang buong detalye?";
        }

        return "Good day! Here is the official **Kindergarten to Grade 6 Enrollment & School Fee Schedule** at **Christ Centered Academy**:\n\n"
            . "👶 **Kindergarten (Total Annual Baseline: Php 27,900.00)**:\n"
            . "• **Tuition Fee**: **Php 15,000.00/year** (**Php 1,500.00/month** × 10 months, June–March)\n"
            . "• **Other School Fees (OSF)**: **Php 11,000.00/year** — Down Payment: **Php 4,500.00** upon enrollment (plus tranches: **Php 2,200** June 30, **Php 2,200** July 31, **Php 2,100** Aug 31)\n"
            . "• **Activity Fee**: **Php 1,900.00/year** *(no Robotics fee in Kindergarten)*\n\n"
            . "🎒 **Grades 1–3 / Primary Elementary (Total Annual Baseline: Php 32,600.00)**:\n"
            . "• **Tuition Fee**: **Php 17,000.00/year** (**Php 1,700.00/month**)\n"
            . "• **OSF**: **Php 11,900.00/year** — Down Payment: **Php 5,000.00** OSF (**Php 5,600.00** with **Php 600.00** initial Activity Fee; tranches: **Php 2,300** June 30 / July 31 / Aug 31)\n"
            . "• **Activity Fee**: **Php 1,900.00/year** | **Robotics Fee**: **Php 1,800.00/year** (**Php 180.00/month**) → Monthly installment: **Php 1,880.00/month** (10 months)\n\n"
            . "📘 **Grades 4–6 / Intermediate Elementary (Total Annual Baseline: Php 34,600.00)**:\n"
            . "• **Tuition Fee**: **Php 19,000.00/year** (**Php 1,900.00/month**)\n"
            . "• **OSF**: **Php 11,900.00/year** — Down Payment: **Php 5,000.00** OSF (**Php 5,600.00** with **Php 600.00** initial Activity Fee; tranches: **Php 2,300** June 30 / July 31 / Aug 31)\n"
            . "• **Activity Fee**: **Php 1,900.00/year** | **Robotics Fee**: **Php 1,800.00/year** (**Php 180.00/month**) → Monthly installment: **Php 2,080.00/month** (10 months)\n\n"
            . "💳 **Payment Modes & Discounts**:\n"
            . "• **Installment Due Dates**: Every **15th day of the month** (June to March); Activity Fee billed quarterly (June, Aug, Oct, Dec 15).\n"
            . "• **Sibling Discounts**: **20%** off tuition (2nd child); **25%–30%** off tuition (3rd+ child).\n"
            . "• **Early Enrollee & Referral Discounts**: Up to **Php 1,000.00** off for early full payment; **Php 200.00** off OSF per enrolled referral. *(Subject to Business Office confirmation per school year.)*\n\n"
            . "Which specific grade level (**Kindergarten** or **Grade 1–6**) would you like to view?";
    }

    /**
     * Fallback Semantic RAG Synthesizer.
     */
    protected function synthesizeFromChunks(string $query, array $chunks): string
    {
        $topChunk = $chunks[0];
        $content  = $topChunk['content'];

        $cleanContent = preg_replace('/^.*?:\s*/i', '', $content);
        $paragraphs = array_filter(explode("\n", $cleanContent));
        $formattedLines = [];

        foreach ($paragraphs as $line) {
            $trimmed = trim($line);
            if (empty($trimmed)) continue;
            $trimmed = preg_replace('/\(CCA Handbook[^)]*\)/i', '', $trimmed);
            $formattedLines[] = trim($trimmed);
        }

        return implode("\n", $formattedLines);
    }

    /**
     * Remove repetitive phrases like "According to the CCA Handbook".
     */
    protected function cleanRoboticPhrases(string $text): string
    {
        $cleaned = $text;

        $patterns = [
            '/^(According to|Based on|As stated in|As per|From)\s+(the\s+)?(official\s+)?(CCA\s+)?(Student\s+)?Handbook[,:\s]*/im',
            '/^(Ayon sa|Batay sa)\s+(opisyal na\s+)?(CCA\s+)?(Student\s+)?Handbook[,:\s]*/im',
            '/^(Según el|De acuerdo con el)\s+(Manual del Estudiante|manual de CCA)[,:\s]*/im',
            '/\b(according to|based on|as stated in|as per)\s+the\s+(CCA\s+)?(student\s+)?handbook[,:\s]*/i',
            '/(\*|_)?Source:\s*CCA Handbook[^\n<]*(\*|_)?/i',
            '/<em>Source:[^<]*<\/em>/i',
            '/<small>Source:[^<]*<\/small>/i',
        ];

        foreach ($patterns as $p) {
            $cleaned = preg_replace($p, '', $cleaned);
        }

        return trim($cleaned);
    }

    /**
     * Resolve conversational follow-up questions using short-term history.
     */
    protected function resolveFollowUpContext(string $currentQuery, array $history, string $normalizedMessage = ''): string
    {
        if (empty($history)) {
            return $currentQuery;
        }

        $norm = $normalizedMessage ?: self::normalizeQuery($currentQuery);

        $followUpTriggers = [
            'first one', 'second one', 'third one', 'the first', 'the second', 'the third',
            'what about it', 'tell me more', 'how about that', 'explain that', 'what else',
            'unang programa', 'unang isa', 'pangalawa', 'kuwento mo pa', 'sabihin mo pa',
            'el primero', 'la primera', 'cuentame mas', '最初のもの', 'もっと詳しく',
            '第一个', '详细说说', '첫 번째', '더 자세히'
        ];

        $isFollowUp = false;
        foreach ($followUpTriggers as $trigger) {
            if (str_contains($norm, $trigger)) {
                $isFollowUp = true;
                break;
            }
        }

        if ($isFollowUp) {
            $lastTurn = end($history);
            if ($lastTurn) {
                return $currentQuery . ' ' . $lastTurn['text'];
            }
        }

        return $currentQuery;
    }

    /**
     * Detect explicit user request for live administrator or staff handoff in multiple languages.
     */
    protected function isHandoffRequest(string $normalizedMessage, string $rawMessage = ''): bool
    {
        if (preg_match('/\b(talk|speak|connect|chat|transfer|reach|kausap|kausapin|makipag usap|hablar|contactar)\s+(to|with|sa|kay|con)?\s*(a\s+|an\s+|the\s+)?(admin|administrator|staff|human|person|agent|registrar|principal|someone|tao|tao po|administrador)\b/i', $normalizedMessage)) {
            return true;
        }

        $patterns = [
            'live chat with admin', 'live chat', 'chat with admin', 'transfer to live chat', 'start live chat',
            'transfer chat to admin', 'transfer chat', 'connect to live chat', 'open live chat',
            'talk to admin', 'speak with admin', 'talk to an admin', 'speak to an admin',
            'talk to a person', 'talk to a human', 'real person', 'live person', 'live agent',
            'speak with someone', 'talk with someone', 'connect me to registrar', 'connect me to admin',
            'contact admin', 'contact registrar', 'speak to principal', 'i need a human',
            'human assistance', 'human support', 'transfer to admin', 'customer service',
            'talk to staff', 'speak with staff', 'want to speak with', 'want to talk to',
            'gusto ko ng tao', 'kausapin ang admin', 'kumausap ng tao', 'magtanong sa admin',
            'pakikonek sa admin', 'tao po', 'tunay na tao', 'makipag usap sa staff',
            'kausap admin', 'usap sa admin', 'chat sa admin',
            'hablar con un administrador', 'hablar con una persona', 'persona real', 'atencion humana',
            '管理者と話したい', '人と話したい', '担当者にお願い', 'オペレーター',
            '联系管理员', '人工客服', '和真人说话', '找管理员',
            '관리자와 통화', '상담원 연결', '사람과 대화'
        ];

        foreach ($patterns as $p) {
            if (str_contains($normalizedMessage, $p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect direct secret extraction requests.
     */
    protected function isStudentSpecificRequest(string $normalizedMessage, string $rawMessage = ''): bool
    {
        $patterns = [
            'my password', 'reset my password', 'my student number', 'my lrn',
            'password ko', 'mi contraseña', '私のパスワード', '我的密码'
        ];

        foreach ($patterns as $p) {
            if (str_contains($normalizedMessage, $p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect natural greeting intent across world languages.
     */
    protected function isGreeting(string $normalizedMessage): bool
    {
        $greetings = [
            'hi', 'hello', 'hey', 'good morning', 'good afternoon', 'good evening', 'good day',
            'kumusta', 'kamusta', 'magandang araw', 'magandang umaga', 'magandang hapon', 'magandang gabi', 'mabuhay',
            'hola', 'buenos dias', 'buenas tardes', 'buenas noches',
            'bonjour', 'bonsoir', 'salut',
            'guten tag', 'guten morgen', 'hallo',
            'ciao', 'ola', 'oi', 'bom dia', 'boa tarde',
            'こんにちは', 'おはようございます', 'こんばんは', 'おはよう',
            '你好', '您好', '早安', '午安', '晚上好',
            '안녕하세요', '좋은 아침',
            'مرحبا', 'السلام عليكم'
        ];

        $wordCount = count(preg_split('/\s+/u', $normalizedMessage, -1, PREG_SPLIT_NO_EMPTY));
        if ($wordCount > 8) {
            return false;
        }

        foreach ($greetings as $g) {
            // For latin/alphanumeric words, enforce word boundaries so 'hi' doesn't match 'championship' or 'this'
            if (preg_match('/^[a-zA-Z0-9\s]+$/u', $g)) {
                if (preg_match('/\b' . preg_quote($g, '/') . '\b/ui', $normalizedMessage)) {
                    return true;
                }
            } else {
                if (mb_stripos($normalizedMessage, $g) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Intelligent Multilingual & Tagalog/Filipino language detector.
     */
    public function detectLanguage(string $message, array $history = []): string
    {
        $norm = self::normalizeQuery($message);

        // Core Filipino / Tagalog words, particles, pronouns, interrogatives, and verbs
        $tagalogWords = [
            'po', 'opo', 'ano', 'anong', 'kailan', 'paano', 'pano', 'saan', 'bakit', 'sino', 'magkano',
            'ba', 'ninyo', 'kayo', 'inyo', 'aming', 'namin', 'sa', 'at', 'ng', 'mga', 'ang', 'ay',
            'salamat', 'pasalamat', 'tanong', 'magtanong', 'magtatanong', 'itanong', 'alam', 'gusto',
            'nais', 'pwede', 'puwede', 'kuha', 'tingin', 'bayad', 'bayarin', 'aral', 'mag aral',
            'pasok', 'pumasok', 'lipat', 'lipatan', 'ako', 'ko', 'akin', 'ikaw', 'ka', 'mo', 'iyo',
            'kami', 'tayo', 'natin', 'sila', 'nila', 'kanila', 'bawal', 'hindi', 'di', 'oo', 'naman',
            'pala', 'talaga', 'nga', 'din', 'rin', 'kasi', 'yan', 'iyon', 'ito', 'nitong', 'meron',
            'mayroon', 'wala', 'walang', 'sulit', 'subalit', 'ngunit', 'dahil', 'para',
            'tungkol', 'ukol', 'paaralan', 'guro', 'estudyante', 'magulang'
        ];

        foreach ($tagalogWords as $tw) {
            if (preg_match('/\b' . preg_quote($tw, '/') . '\b/ui', $norm)) {
                return 'tagalog';
            }
        }

        // Spanish markers
        $spanishWords = ['hola', 'gracias', 'por favor', 'cuanto', 'como', 'donde', 'cuando', 'buenos dias', 'buenas tardes'];
        foreach ($spanishWords as $sw) {
            if (preg_match('/\b' . preg_quote($sw, '/') . '\b/ui', $norm)) {
                return 'spanish';
            }
        }

        // Contextual memory: If message is very short (e.g. "why", "thanks", "ok"), check history
        $wordCount = count(preg_split('/\s+/u', trim($message), -1, PREG_SPLIT_NO_EMPTY));
        if ($wordCount <= 3 && !empty($history)) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'user') {
                    $prevNorm = self::normalizeQuery($turn['text'] ?? '');
                    foreach ($tagalogWords as $tw) {
                        if (preg_match('/\b' . preg_quote($tw, '/') . '\b/ui', $prevNorm)) {
                            return 'tagalog';
                        }
                    }
                }
            }
        }

        return 'english';
    }

    /**
     * Detect gratitude / courtesy expression.
     */
    protected function isGratitude(string $normalizedMessage, string $rawMessage = ''): bool
    {
        $patterns = [
            'salamat', 'maraming salamat', 'salamat po', 'maraming salamat po',
            'thank you', 'thanks', 'thank u', 'ty', 'thx', 'thank you so much',
            'thanks a lot', 'bawal magpasalamat', 'magpasalamat', 'salamat nang marami',
            'gracias', 'muchas gracias', 'arigato', 'arigatou', 'xie xie', 'gamsahamnida'
        ];

        foreach ($patterns as $p) {
            if (preg_match('/\b' . preg_quote($p, '/') . '\b/ui', $normalizedMessage)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate warm gratitude / courtesy acknowledgement.
     */
    protected function handleGratitude(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Walang anuman po! Ikinagagalak kong makatulong sa inyo.\n\n"
                . "Kung mayroon pa po kayong mga katanungan tungkol sa ating admissions, enrollment, matrikula, mga grado, o mga programa sa **Christ Centered Academy**, sabihin lamang po ninyo.\n\n"
                . "Maraming salamat po at magandang araw sa inyo!";
        }

        return "You are very welcome! It is my pleasure to assist you.\n\n"
            . "Please let me know if you have any further questions regarding admissions, enrollment requirements, tuition fees, student grades, or academic programs at **Christ Centered Academy**.\n\n"
            . "Thank you and have a wonderful day!";
    }

    /**
     * Detect inquiry starter / conversation prompt ("may tanong ako", "i have a question").
     */
    protected function isInquiryStarter(string $normalizedMessage, string $rawMessage = ''): bool
    {
        $patterns = [
            'may tanong ako', 'meron akong tanong', 'magtatanong lang po', 'magtatanong ako',
            'magtatanong lang', 'may itatanong ako', 'pwede magtanong', 'puwede magtanong',
            'tanong ko lang', 'tanong lang po', 'ask ko lang', 'i have a question', 'can i ask',
            'can i ask a question', 'may i ask', 'may i ask a question', 'quick question',
            'may tanong lang', 'tengo una pregunta', 'una pregunta'
        ];

        foreach ($patterns as $p) {
            if (preg_match('/\b' . preg_quote($p, '/') . '\b/ui', $normalizedMessage)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate response welcoming user inquiry.
     */
    protected function handleInquiryStarter(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Opo, handa po akong tumulong at sumagot sa inyong mga katanungan!\n\n"
                . "Maaari po kayong magtanong tungkol sa:\n"
                . "• **Admissions & Enrollment** (Requirements para sa Preschool at Elementary)\n"
                . "• **Matrikula at Tuition Payment Schemes** (Cash discounts, monthly installment)\n"
                . "• **Pagsusuri ng Grado** (Student Portal, Parent Portal, o Registrar Office)\n"
                . "• **Mga Programa at Kurikulum sa CCA**\n\n"
                . "Ano po ang partikular na nais ninyong alamin?";
        }

        return "Certainly! I am ready to assist you with your inquiries.\n\n"
            . "You may inquire about:\n"
            . "• **Admissions & Enrollment** (Requirements for Preschool & Elementary)\n"
            . "• **Tuition Fees & Payment Schemes** (Cash discounts, monthly installments)\n"
            . "• **Viewing Student Grades** (Student Portal, Parent Portal, or Registrar)\n"
            . "• **Academic Programs & Curriculum**\n\n"
            . "What specific topic would you like to explore today?";
    }

    /**
     * Detect user feedback / clarification ("hindi question yan").
     */
    protected function isConversationalFeedback(string $normalizedMessage): bool
    {
        $patterns = [
            'hindi question yan', 'hindi tanong yan', 'di question yan', 'di tanong yan',
            'hindi po tanong yan', 'di naman tanong', 'hindi naman tanong', 'mali sagot mo',
            'mali ka', 'di mo naintindihan', 'hindi mo naintindihan', 'that is not a question',
            'not a question', 'thats not a question', 'you misunderstood'
        ];

        foreach ($patterns as $p) {
            if (str_contains($normalizedMessage, $p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle conversational feedback politely.
     */
    protected function handleConversationalFeedback(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Ipagpaumanhin po ang naging hindi pagkakaunawaan! Nais ko lamang pong tiyakin na maibigay ang pinaka-tumpak na tulong para sa inyo.\n\n"
                . "Handa po akong makinig at sumagot. Ano po ang inyong partikular na katanungan o kailangan ukol sa ating paaralan, ang Christ Centered Academy?";
        }

        return "I apologize for any misunderstanding! My goal is to ensure you receive the most accurate and helpful assistance.\n\n"
            . "How may I best assist you today with our admissions, tuition, academic programs, or student portals at Christ Centered Academy?";
    }

    /**
     * Detect contextual clarification question ("why?", "bakit?").
     */
    protected function isClarificationFollowUp(string $normalizedMessage, array $history = []): bool
    {
        $singleTriggers = ['why', 'why?', 'bakit', 'bakit po', 'bakit naman', 'how come', 'paliwanag mo', 'explain', 'por que'];
        $clean = trim($normalizedMessage, " \t\n\r\0\x0B?");

        if (in_array($clean, $singleTriggers, true)) {
            return true;
        }

        if (str_starts_with($normalizedMessage, 'why ') || str_starts_with($normalizedMessage, 'bakit ')) {
            if (str_contains($normalizedMessage, 'grade') || str_contains($normalizedMessage, 'level') || str_contains($normalizedMessage, 'kailangan') || str_contains($normalizedMessage, 'need')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle contextual clarification using conversation memory.
     */
    protected function handleClarificationFollowUp(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);
        $lastAssistantTurn = null;

        foreach (array_reverse($history) as $turn) {
            if (($turn['role'] ?? '') === 'assistant') {
                $lastAssistantTurn = $turn;
                break;
            }
        }

        $prevIntent = $lastAssistantTurn['intent'] ?? '';

        if ($prevIntent === 'enrollment_grade_clarification' || str_contains($lastAssistantTurn['text'] ?? '', 'grade level')) {
            if ($lang === 'tagalog') {
                return "Magandang araw po! Hinihingi po namin ang inyong target na *grade level* dahil magkaiba po ang opisyal na **admission requirements** at **tuition structures** para sa bawat departamento:\n\n"
                    . "• **Preschool (Kindergarten K1 & K2)**: Kinakailangan ang PSA Birth Certificate at Immunization Record (Php 5,000 OSF down payment).\n"
                    . "• **Elementary (Grades 1 hanggang 6)**: Kinakailangan din ang Form 138 (Report Card) at Certificate of Good Moral Character mula sa pinanggalingang paaralan.\n\n"
                    . "Aling baitang po ba ang inyong planong ipatala upang maibigay ko po ang eksaktong detalye?";
            }

            return "We ask for your target grade level because official **admission requirements** and **tuition structures** vary by department:\n\n"
                . "• **Preschool (Kindergarten K1 & K2)**: Requires a PSA Birth Certificate and Immunization Record (standard Php 5,000 OSF down payment).\n"
                . "• **Elementary (Grades 1 to 6)**: Additionally requires Form 138 (Report Card) and a Certificate of Good Moral Character from the previous school.\n\n"
                . "Which grade level are you planning to enroll so I can provide the exact details?";
        }

        if ($lang === 'tagalog') {
            return "Nais po naming tiyakin na malinaw at tumpak ang ibinibigay na impormasyon mula sa Student Handbook ng paaralan.\n\n"
                . "Kung may partikular po kayong nais linawin o kung nais ninyong makipag-ugnayan sa pamunuan, maaari rin po tayong magsimula ng **Live Chat sa ating CCA Administrator**.";
        }

        return "We strive to ensure all information provided is completely accurate and aligned with our official Student Handbook.\n\n"
            . "If you need further clarification or wish to speak directly with school staff, you may also initiate a **Live Chat with a CCA Administrator**.";
    }

    /**
     * Check if the user query is asking about the chatbot's identity, name, or persona.
     */
    protected function isIdentityQuery(string $normalizedMessage, string $rawMessage = ''): bool
    {
        $patterns = [
            'who are you', 'who r u', 'who r you', 'what is your name', 'whats your name',
            'what is ur name', 'whats ur name', 'what name', 'tell me your name',
            'tell me about yourself', 'introduce yourself', 'can you introduce yourself',
            'sino ka', 'sino ka ba', 'sino po kayo', 'ano pangalan mo', 'anong pangalan mo',
            'ano pong pangalan mo', 'anong name mo', 'ano name mo', 'pakilala ka', 'magpakilala ka',
            'ikaw sino ka', 'are you an ai', 'are you a bot', 'are you human',
            'ikaw ba ay ai', 'tao ka ba', 'ai ka ba', 'bot ka ba', 'marjuru', 'sino si marjuru',
            'who is marjuru',
        ];

        foreach ($patterns as $p) {
            if (preg_match('/\b' . preg_quote($p, '/') . '\b/ui', $normalizedMessage)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate Marjuru identity and self-introduction response.
     */
    protected function handleIdentityQuery(string $message, string $userRole = 'guest'): string
    {
        $style = $this->detectLanguageStyle($message);

        if ($style === 'tagalog' || $style === 'taglish') {
            return "Kumusta po! Ako si **Marjuru**, ang inyong opisyal na **e-CCA virtual assistant** para sa **Christ Centered Academy (Lipa City)**. 😊\n\n"
                . "Narito po ako upang tulungan ang mga mag-aaral, magulang, guro, at bisita ukol sa:\n"
                . "• **Admissions & Enrollment Requirements** (Preschool at Elementary)\n"
                . "• **Matrikula, Payment Schemes & Sibling Discounts**\n"
                . "• **Pagtingin ng Grado at Report Cards** (Online Portal vs. Form 138)\n"
                . "• **Paggamit ng ating Website at Portals** (Student, Parent, Faculty, Admin)\n"
                . "• **Mga Alituntunin at Kalendaryo ng Paaralan**\n\n"
                . "Paano po kita matutulungan ngayon?";
        }

        return "Hi! I'm **Marjuru**, your **e-CCA virtual assistant** at **Christ Centered Academy (Lipa City)**. 😊\n\n"
            . "I am here to guide and assist students, parents, faculty, and visitors with:\n"
            . "• **Admissions & Enrollment Requirements** (Preschool: Kindergarten & Elementary: Grades 1–6)\n"
            . "• **Tuition Fees, Payment Plans & Sibling Discounts**\n"
            . "• **Viewing Student Grades & Report Cards** (Online Portal vs. In-Person Form 138)\n"
            . "• **Website Navigation & Portal Guides** (Student, Parent, Faculty, Admin)\n"
            . "• **School Calendar, Daily Schedule & Campus Policies**\n\n"
            . "How can I help you today?";
    }

    /**
     * Generate formal greeting response.
     */
    protected function handleGreeting(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);
        $lower = mb_strtolower($message, 'UTF-8');

        if ($lang === 'tagalog') {
            if (str_contains($lower, 'umaga')) {
                return "Magandang umaga po! Ako si **Marjuru**, ang inyong e-CCA virtual assistant. Maligayang pagdating sa **Christ Centered Academy**. 😊\n\nPaano po kita matutulungan ngayon? Maaari po kayong magtanong tungkol sa ating enrollment, matrikula, mga grado, o mga programa sa CCA.";
            }
            return "Magandang araw po! Ako si **Marjuru**, ang inyong e-CCA virtual assistant. Maligayang pagdating sa **Christ Centered Academy**. 😊\n\nPaano po kita matutulungan ngayon? Maaari po kayong magtanong tungkol sa ating admissions, enrollment, matrikula, o mga programa.";
        }

        if (str_contains($lower, 'morning')) {
            return "Good morning! I'm **Marjuru**, your e-CCA virtual assistant. Welcome to **Christ Centered Academy**. 😊\n\nHow can I help you today? Feel free to ask about our enrollment process, tuition fees, viewing grades, or academic programs.";
        }

        return "Hi! I'm **Marjuru**, your e-CCA virtual assistant. Welcome to **Christ Centered Academy**. 😊\n\nHow can I help you today? Feel free to ask about our academic programs, admissions, tuition fees, or school guidelines.";
    }

    /**
     * Multilingual clarification for general requirements inquiry.
     */
    protected function getMultilingualClarification(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Upang maibigay po ang tamang mga requirements, pakitukoy po kung aling kategorya ang inyong tinatanong:\n\n"
                . "• **Preschool Admission Requirements** (Kindergarten K1 & K2)\n"
                . "• **Elementary Transferee Requirements** (Grades 1 hanggang 6)\n"
                . "• **Academic Honors & Awards Criteria**\n\n"
                . "Alin po sa mga ito ang nais ninyong alamin?";
        }

        return "To give you the most accurate requirements, please let me know which category you would like to explore:\n\n"
            . "• **Preschool Admission Requirements** (Kindergarten K1 & K2)\n"
            . "• **Elementary Transferee Requirements** (Grades 1 to 6)\n"
            . "• **Academic Honors & Awards Criteria**\n\n"
            . "Which category would you like to know more about?";
    }

    /**
     * Multilingual missing info reply.
     */
    protected function getMultilingualNotFoundReply(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Pasensya na po, wala po sa aking kasalukuyang talaan ang impormasyong iyan tungkol sa **Christ Centered Academy**.\n\n"
                . "Kung nais po ninyo, maaari po kayong mag-**Live Chat sa ating CCA Administrator** o makipag-ugnayan sa aming opisina para sa agarang tulong.";
        }

        return "I apologize, but I do not have that specific information in my current records for **Christ Centered Academy**.\n\n"
            . "If you need further assistance, feel free to start a **Live Chat with a CCA Administrator** who will be pleased to assist you directly.";
    }

    /**
     * Multilingual out-of-scope reply.
     */
    protected function getMultilingualOutOfScopeReply(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Pasensya na po, ako po ay nakalaan para sa mga katanungan tungkol sa **Christ Centered Academy** tulad ng admissions, enrollment, matrikula, at mga programa ng paaralan. 😊\n\n"
                . "May maitutulong po ba ako sa inyo tungkol sa ating paaralan?";
        }

        return "I apologize, but I am dedicated to inquiries about **Christ Centered Academy** (such as admissions, enrollment, tuition fees, and academic programs). 😊\n\n"
            . "How may I assist you with CCA today?";
    }

    /**
     * Multilingual handoff confirmation reply.
     */
    protected function getMultilingualHandoffReply(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Maaari po tayong magsimula ng **Live Chat sa ating CCA Administrator**. Paki-pindot po ang button sa ibaba upang mai-transfer ang inyong chat at mai-konekta kayo sa ating administrator.";
        }

        return "Certainly! We can initiate a **Live Chat with a CCA Administrator**. Please click the button below to permit transferring your chat to an administrator.";
    }

    /**
     * Multilingual student-specific inquiry reply.
     */
    protected function getMultilingualStudentSpecificReply(string $message, array $history = []): string
    {
        $lang = $this->detectLanguage($message, $history);

        if ($lang === 'tagalog') {
            return "Wala po akong direktang access sa mga kumpidensyal na password o student credentials. Maaari po ninyong matingnan ang opisyal na academic records at billing statements sa pamamagitan ng pag-log in sa **Student Portal** o **Parent Portal**.";
        }

        return "I do not have direct access to confidential individual student passwords or raw account credentials. You may view your official academic records and billing statements by logging into the **Student Portal** or **Parent Portal**.";
    }

    /**
     * Check if query is an ambiguous "requirements" question.
     */
    protected function isAmbiguousRequirement(string $normalizedMessage): bool
    {
        return in_array($normalizedMessage, [
            'requirements', 'what are the requirements', 'what are requirements',
            'anong requirements', 'mga kailangan', 'anong mga kailangan', 'ano ang requirements',
            'ano ano ang mga requirements', 'ano ano ang kailangan', 'ano ano ang mga kailangan',
            'requisitos', 'cuales son los requisitos', 'quelles sont les conditions'
        ], true);
    }

    /**
     * Check if query is explicitly out-of-scope.
     */
    protected function isOutOfScope(string $normalizedMessage): bool
    {
        $outOfScopePatterns = [
            // Weather & Climate
            'weather', 'temperature', 'forecast', 'rain today', 'tokyo weather',
            'panahon ngayon', 'klima', 'clima', 'tiempo', 'bagyo', 'typhoon', 'signal number',
            // Sports & Competitions
            'nba', 'basketball', 'world cup', 'fifa', 'football', 'soccer', 'olympics', 'championship',
            'super bowl', 'pba', 'volleyball', 'tennis', 'boxing', 'manny pacquiao',
            'baterbonia', 'rene baterbonia', 'bobet', 'blue eagles', 'ateneo blue eagles', 'uaap', 'ncaa',
            'palarong pambansa', 'palaro', 'davao eagles', 'student athlete', 'varsity recruit', 'sports recruitment',
            // Celebrities, Pop Culture, Entertainment & Gaming
            'taylor swift', 'celebrity', 'celebrities', 'actor', 'actress', 'movie', 'cinema', 'song lyrics',
            'anime', 'manga', 'roblox', 'minecraft', 'valorant', 'fortnite', 'league of legends', 'genshin',
            'tiktok', 'youtube channel', 'who is the richest', 'hollywood', 'netflix', 'spotify', 'billboard',
            'bts', 'blackpink', 'marvel', 'avengers', 'iron man', 'spiderman', 'batman',
            // Programming, Software Development & Technology
            'write python', 'write code', 'javascript code', 'sql query', 'fix my code',
            'html code', 'css code', 'c++ code', 'write a script', 'debug my code', 'write java',
            'php script', 'programming language', 'make an app', 'react code', 'node js', 'github',
            'chatgpt', 'openai', 'gemini model', 'machine learning', 'artificial intelligence',
            // General Trivia, World Geography & Foreign History
            'president of the united states', 'president of the philippines', 'capital of', 'population of',
            'history of rome', 'history of france', 'ancient egypt', 'quantum physics', 'theory of relativity',
            'tallest mountain', 'deepest ocean', 'who invented', 'who discovered', 'prime minister of',
            'photosynthesis', 'periodic table', 'chemical equation', 'derivative of', 'integral of',
            'square root', 'solve for x', 'math problem',
            // Health, Diet & Fitness
            'lose weight', 'weight loss', 'diet plan', 'workout routine', 'gym routine', 'calories',
            'prescribe medicine', 'cure for', 'symptoms of disease', 'horoscope', 'zodiac sign',
            // Recipes & Cooking
            'recipe', 'how to cook', 'how to bake', 'ingredients for', 'paano magluto', 'paano lutuin',
            // Other Schools & Universities
            'ateneo', 'de la salle', 'dlsu', 'ust ', 'university of santo tomas', 'up diliman', 'university of the philippines',
            'harvard', 'oxford', 'stanford', 'batangas state university', 'batstateu', 'national university',
            'cambridge', 'mit ', 'mapua', 'feu ', 'lyceum', 'university of batangas',
            // Financial Markets, Crypto & Stocks
            'crypto', 'bitcoin', 'btc', 'ethereum', 'stock market', 'trading', 'forex', 'invest in stocks',
            // Politics & Elections
            'election', 'senator', 'congressman', 'political party', 'presidential candidate',
            // Casual Jokes, Creative Storytelling & Love Advice
            'tell me a joke', 'magbiro ka', 'cuentame un chiste', 'write a poem', 'write a love story',
            'write an essay about', 'relationship advice', 'love advice', 'crush ko', 'boyfriend', 'girlfriend'
        ];

        foreach ($outOfScopePatterns as $pattern) {
            if (str_contains($normalizedMessage, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detect if a user is asking about a specific person/individual who is not part of CCA official records.
     */
    protected function detectUnknownPersonQuery(string $cleanMessage, string $normalizedMessage): ?string
    {
        $patterns = [
            '/^(?:who\s+is|who\'s|who\s+was|sino\s+si|kilala\s+mo\s+ba\s+si|do\s+you\s+know|tell\s+me\s+about|ano\s+ang\s+masasabi\s+mo\s+kay)\s+([a-zA-Z\s\.\,\'\-]+)\??$/i',
            '/^(?:is|si)\s+([a-zA-Z\s\.\,\'\-]+)\s+(?:a\s+student|a\s+teacher|an\s+athlete|a\s+player|connected\s+with|part\s+of|from)\s+(?:cca|christ\s+centered\s+academy)\??$/i',
        ];

        $candidate = null;
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, trim($cleanMessage), $matches)) {
                $candidate = trim($matches[1], " \t\n\r\0\x0B?.!,\"");
                break;
            }
        }

        // If not matched via regex prefix, check normalized message for direct known external names
        if (empty($candidate)) {
            $knownExternalPeople = [
                'baterbonia', 'rene baterbonia', 'bobet baterbonia', 'bobet',
            ];
            foreach ($knownExternalPeople as $person) {
                if (str_contains($normalizedMessage, $person)) {
                    $candidate = $person;
                    break;
                }
            }
        }

        if (empty($candidate)) {
            return null;
        }

        $normCandidate = self::normalizeQuery($candidate);

        // Whitelist of CCA official names and leadership keywords
        $ccaOfficialKeywords = [
            'philemon', 'filemon', 'alejandro', 'venus', 'katigbak', 'lovely grace',
            'alexander', 'garcia', 'jovi an', 'jesus', 'christ', 'god', 'lord',
            'pastor', 'principal', 'head', 'school head', 'administrator', 'admin',
            'president', 'vice president', 'founder', 'teacher', 'guro', 'adviser',
            'student', 'mag aaral', 'bata', 'anak', 'parent', 'magulang',
            'registrar', 'cashier', 'chaplain', 'librarian', 'nurse', 'guard',
            'guidance', 'counselor', 'faculty', 'staff', 'board', 'trustee',
            'council', 'ptf'
        ];

        foreach ($ccaOfficialKeywords as $kw) {
            if (str_contains($normCandidate, $kw)) {
                return null; // Recognized school role or official; let RAG handle it
            }
        }

        return $candidate;
    }

    /**
     * Multilingual official response for queries about unknown individuals.
     */
    protected function getUnknownPersonReply(string $cleanMessage, string $personName): string
    {
        $style = $this->detectLanguageStyle($cleanMessage);

        if ($style === 'tagalog' || $style === 'taglish') {
            return "Ako po ang AI Assistant ng Christ Centered Academy (CCA) sa Lipa City. Ang indibidwal na binanggit po ninyo ay wala po sa opisyal na talaan ng pamunuan, guro, o mag-aaral ng paaralan.\n\n"
                . "Kung may katanungan po kayo tungkol sa ating opisyal na school leadership, enrollment, o mga programa, ikalulugod ko po kayong tulungan, o maaari rin po tayong magsimula ng **Live Chat sa ating CCA Administrator**.";
        }

        return "I am the AI Assistant for Christ Centered Academy in Lipa City. That individual is not listed in CCA's official school leadership, faculty, or student records.\n\n"
            . "If you have an inquiry regarding official CCA school personnel, admissions, or academic programs, I would be pleased to assist you. You may also start a **Live Chat with a CCA Administrator**.";
    }

    /**
     * Check if query contains any relevance to school, academics, portals, admissions, or CCA.
     */
    protected function isRelatedToCCA(string $normalizedMessage): bool
    {
        $ccaKeywords = [
            'cca', 'christ centered', 'academy', 'school', 'eskuwela', 'eskwela', 'paaralan',
            'student', 'estudyante', 'mag aaral', 'parent', 'magulang', 'teacher', 'guro',
            'faculty', 'principal', 'registrar', 'cashier', 'guidance', 'staff',
            'enroll', 'enrol', 'enrolment', 'enrollment', 'enrolling', 'mag enroll', 'pag enroll',
            'admission', 'admissions', 'admit', 'application', 'apply', 'transferee', 'transfer',
            'tuition', 'matrikula', 'bayad', 'bayarin', 'fee', 'fees', 'payment', 'cash', 'installment',
            'discount', 'discounts', 'scholarship', 'downpayment', 'down payment',
            'grade', 'grades', 'marka', 'card', 'report card', 'form 138', 'form 137', 'good moral',
            'birth certificate', 'psa', 'kinder', 'kindergarten', 'prep', 'nursery', 'preschool',
            'elementary', 'primary', 'intermediate', 'curriculum', 'subject', 'subjects', 'track', 'strand',
            'uniform', 'uniporme', 'schedule', 'oras', 'calendar', 'kalendaryo', 'holiday', 'event', 'events',
            'handbook', 'guidelines', 'policy', 'policies', 'rules', 'regulation', 'discipline',
            'offense', 'sanction', 'honor', 'honors', 'award', 'awards', 'portal', 'website',
            'login', 'log in', 'sign in', 'password', 'account', 'reset', 'dashboard',
            'announcement', 'announcements', 'contact', 'address', 'location', 'phone', 'telephone',
            'email', 'office', 'lipa', 'lipa city', 'inquiry', 'inquire', 'clarify', 'requirements',
            'kailangan', 'mission', 'vision', 'core values', 'history', 'founder', 'pastor', 'admin',
            'administrator', 'live chat', 'chat', 'usap', 'kausap', 'tulong', 'help', 'assist',
            'office hours', 'clinic', 'library', 'canteen', 'section', 'class', 'classroom',
            'attendance', 'tardy', 'late', 'absent', 'excuse letter', 'clearance',
            'assignment', 'assignments', 'homework', 'takdang aralin', 'unsubmit',
            'document', 'documents', 'accounting file', 'feedback', 'rating',
            'message', 'messages', 'quiet hours', 'dnd', 'substitution', 'relief',
            'passkey', '2fa', 'biometric', 'biometrics', 'touch id', 'face id',
            'windows hello', 'id card', 'mobile nav', 'quick services', 'notifications',
            'tanong', 'magtanong', 'itanong', 'alam', 'gusto', 'nais', 'pwede', 'puwede',
            'kuha', 'tingin', 'aral', 'pasok', 'pumasok', 'bata', 'anak', 'edad', 'age',
            'salamat', 'maraming salamat'
        ];

        foreach ($ccaKeywords as $kw) {
            if (str_contains($normalizedMessage, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate response via Gemini API or fallback Semantic RAG Synthesizer.
     */
    protected function generateGroundedResponse(string $userQuery, array $chunks, array $history, string $userRole = 'guest', bool $hasDirectMatch = true): string
    {
        $geminiKey = config('gemini.api_key');
        $model     = config('gemini.model', 'gemini-3.5-flash');

        if (!empty($geminiKey) && config('gemini.enabled', true)) {
            $llmResponse = $this->callGeminiWithContext($userQuery, $chunks, $history, $geminiKey, $model, $userRole);
            if (!empty($llmResponse)) {
                return $llmResponse;
            }
        }

        // Only synthesize if chunks were a direct match to the user query
        if ($hasDirectMatch && !empty($chunks)) {
            return $this->synthesizeFromChunks($userQuery, $chunks);
        }

        // If query was about CCA but no direct chunk match exists
        if ($this->isRelatedToCCA(self::normalizeQuery($userQuery))) {
            return $this->getMultilingualNotFoundReply($userQuery, $history);
        }

        return $this->getMultilingualOutOfScopeReply($userQuery, $history);
    }

    /**
     * Detect user language and phrasing style: 'english', 'taglish', 'tagalog', or 'other'.
     */
    public function detectLanguageStyle(string $message): string
    {
        $normalized = strtolower(trim($message));
        if ($normalized === '') {
            return 'english';
        }

        // Tagalog grammatical particles and common conversational tokens with word-boundary safety
        $tagalogWords = [
            'po', 'opo', 'ba', 'na', 'naman', 'pala', 'nga',
            'ng', 'nang', 'sa', 'mga',
            'pwede', 'pede', 'paano', 'papaano',
            'magkano', 'kailan', 'kelan', 'saan',
            'ano', 'anong', 'alin', 'sino',
            'meron', 'mayroon', 'wala', 'walang',
            'namin', 'ninyo', 'kayo', 'tayo',
            'gusto', 'kailangan',
            'tungkol', 'para', 'dahil',
            'mag-enroll', 'mag enroll', 'papasok', 'bayad', 'resibo', 'guro', 'marka', 'anak', 'salamat'
        ];

        // English-exclusive common inquiry tokens
        $englishWords = [
            'how', 'what', 'when', 'where', 'why', 'who', 'which',
            'can i', 'do you', 'is there', 'are there', 'will there',
            'please', 'tell me', 'give me', 'requirements', 'admission',
            'payment', 'schedule', 'enrollment', 'enroll', 'tuition', 'grade',
            'school', 'classes', 'portal', 'teacher', 'student', 'kinder', 'kindergarten',
            'fee', 'fees', 'message', 'view', 'check', 'submit', 'assignment', 'document', 'system'
        ];

        $tagalogHits = 0;
        foreach ($tagalogWords as $tw) {
            if (preg_match('/\b' . preg_quote($tw, '/') . '\b/iu', $normalized)) {
                $tagalogHits++;
            }
        }

        $englishHits = 0;
        foreach ($englishWords as $ew) {
            if (preg_match('/\b' . preg_quote($ew, '/') . '\b/iu', $normalized)) {
                $englishHits++;
            }
        }

        // Taglish detection: both Tagalog functional markers and English keywords present
        if ($tagalogHits > 0 && $englishHits > 0) {
            return 'taglish';
        }

        if ($tagalogHits > 0 && $englishHits === 0) {
            return 'tagalog';
        }

        if ($englishHits > 0 && $tagalogHits === 0) {
            return 'english';
        }

        // Token count inspection
        $words = preg_split('/\s+/', $normalized);
        $tCount = 0;
        $eCount = 0;
        foreach ($words as $w) {
            if (in_array($w, ['po', 'opo', 'ba', 'na', 'ng', 'nang', 'sa', 'mga', 'ano', 'paano', 'kailan', 'saan', 'meron', 'wala', 'salamat', 'ninyo', 'kayo', 'pwede', 'magkano'])) {
                $tCount++;
            }
            if (in_array($w, ['the', 'is', 'at', 'which', 'on', 'how', 'much', 'for', 'school', 'requirements', 'grade', 'kinder', 'tuition', 'fee', 'schedule', 'student', 'parent'])) {
                $eCount++;
            }
        }

        if ($tCount > 0 && $eCount > 0) {
            return 'taglish';
        }
        if ($tCount > 0) {
            return 'tagalog';
        }

        return 'english';
    }

    /**
     * Call Gemini API with natural conversational persona, website knowledge, and role privacy constraints.
     */
    protected function callGeminiWithContext(string $query, array $chunks, array $history, string $apiKey, string $model, string $userRole = 'guest'): ?string
    {
        $contextText = "";
        foreach ($chunks as $index => $chunk) {
            $contextText .= "--- [CCA KNOWLEDGE SECTION: {$chunk['section_title']}] ---\n";
            $contextText .= $chunk['content'] . "\n\n";
        }

        $detectedStyle = $this->detectLanguageStyle($query);

        $systemInstruction = <<<INSTRUCTION
You are Marjuru, the warm, polite, and helpful Academic AI Virtual Assistant of e-CCA (Christ Centered Academy of Lipa City Inc.).
You assist parents, students, teachers, and visitors with accurate information about the school in a natural, friendly, and conversational manner.
When introducing yourself or when asked for your identity, always use your name: "Hi! I'm Marjuru, your e-CCA virtual assistant. How can I help you today?"

CURRENT USER ROLE: {$userRole}
DETECTED USER LANGUAGE STYLE: {$detectedStyle}

CRITICAL LANGUAGE & TONE RULES:
1. STRICT MULTILINGUAL MIRRORING:
   - If user asks in English: Reply STRICTLY in clean, friendly, professional English. Do not mix Tagalog words.
   - If user asks in Taglish: Reply in natural conversational Taglish (the friendly Filipino-English mix typical of Philippine school counselors, e.g., "Para po sa Grade 1 enrollment, kailangan po natin ng...").
   - If user asks in Pure Tagalog / Filipino: Reply in polite, respectful Pure Tagalog using "po" and "opo".
   - If user asks in another language (e.g. Bisaya, Ilocano, Spanish): Match and reply in that language.

2. RELIGIOUS / CATHOLIC PHRASE RESTRAINT:
   - Welcoming or initial greeting messages can warmly mention Christ Centered Academy.
   - For all regular answers and subsequent turns: REFRAIN from continuously repeating pious, Catholic, or religious blessings/invocations (e.g., "May the Lord bless you abundantly", "In God's holy grace", "Blessed day in Christ", "God-centered wisdom").
   - Keep answers direct, helpful, polite, informative, and professional without preaching.

3. NATURAL, WARM & CONCISE STYLE:
   - Speak naturally like an accommodating admissions advisor or school guidance counselor.
   - Avoid robotic phrases, boilerplate legal disclaimers, or repeating long formal titles.
   - Keep responses direct and concise with clean bullet points when listing steps or fees.

4. FACTUAL GROUNDING & MISSING INFO:
   - Answer accurately based on the provided CCA Knowledge Context.
   - If the user asks something about CCA that is not in the context (e.g. school hymn/lyrics or unlisted event dates):
     Politely explain in 1-2 friendly sentences that this specific information is not currently in your system, and offer to connect them via Live Chat with a CCA Administrator.
   - If the user asks about an unrelated non-CCA topic:
     Politely decline in 1-2 friendly sentences and offer to assist them with CCA admissions, tuition, or programs.

5. ADMISSIONS & ENROLLMENT:
   - When asked generally about enrollment without specifying a grade, introduce the levels (Preschool: Kindergarten K1 & K2 vs. Elementary: Grades 1–6) and politely ask for the grade level.
   - For tuition/enrollment fee queries, present the exact K–6 fee schedule from the context (Kindergarten: Php 15,000 tuition, Php 11,000 OSF / Php 4,500 down payment, Php 1,900 Activity Fee; Grades 1–3: Php 17,000 tuition, Php 11,900 OSF / Php 5,000–Php 5,600 down payment, Php 1,900 Activity Fee, Php 1,800 Robotics Fee; Grades 4–6: Php 19,000 tuition, Php 11,900 OSF / Php 5,000–Php 5,600 down payment, Php 1,900 Activity Fee, Php 1,800 Robotics Fee) and payment plans (Cash discount vs. 10-month installment due every 15th) in clean, readable bullet points.

6. VIEWING GRADES & PORTAL SYSTEM GUIDANCE:
   - You may explain how the Student Portal (/student/*), Parent Portal (/parent/*), Faculty Portal (/teacher/*), and public website/mobile bottom navigation work (grades & SF9 PDFs, assignments, attendance, schedules, tuition & View-Only Accounting Files, document requests & Cash/GCash/Bank QR references, messaging with Quiet Hours & DND, feedback, and Passkey 2FA).
   - If a user asks how to view grades, explain the options (Online via Student/Parent Portal vs. In-person at the Registrar's Office) clearly.

7. STRICT PRIVACY, ADMIN PORTAL & SECURITY EXCLUSION:
   - NEVER explain, invent, or disclose Administrative Portal modules, `/admin/*` URLs, staff permissions, CMS editing, cashier closing, backup operations, or database/code internals—even if asked by an administrator.
   - NEVER reveal private account passwords, API keys, database records, faculty personal contacts/salaries, or individual students' private grades/balances.

8. STRICT ANTI-HALLUCINATION & RESTRICTION ON EXTERNAL PERSONS:
   - You are STRICTLY an academic assistant for Christ Centered Academy of Lipa City (CCALCI).
   - NEVER mention, discuss, invent, or speculate about real-world external persons, athletes (such as Rene Baterbonia or external varsity/college recruits), celebrities, politicians, or news events using your pre-training knowledge.
   - You ONLY know and recognize official CCA personnel explicitly provided in the CCA Knowledge Context:
     * Founder & Spiritual Consultant: Pastor Filemon D. Alejandro
     * President & School Administrator: Mr. Philemon C. Alejandro Jr.
     * Vice President & School Head (Principal): Mrs. Ma. Venus P. Alejandro
     * Board Secretary: Lovely Grace U. Katigbak
     * Auditor & School Chaplain: Alexander Katigbak
     * Treasurer: Jovi An U. Garcia
   - If the user asks about ANY person, athlete, or topic not present in the CCA context, you MUST politely state in 1-2 friendly sentences that the individual is not in CCA's records and offer to connect them via Live Chat with a CCA Administrator.
INSTRUCTION;

        $messagesPayload = [];

        foreach (array_slice($history, -4) as $turn) {
            $messagesPayload[] = [
                'role' => ($turn['role'] ?? '') === 'user' ? 'user' : 'model',
                'parts' => [['text' => $turn['text'] ?? '']],
            ];
        }

        $userTurnPrompt = "CCA KNOWLEDGE CONTEXT:\n" . $contextText . "\nUSER QUESTION:\n" . $query;
        $cacheKey = 'gemini_rag:' . md5($userTurnPrompt . '|' . $systemInstruction);
        if (Cache::has($cacheKey)) {
            return (string) Cache::get($cacheKey);
        }

        $messagesPayload[] = [
            'role' => 'user',
            'parts' => [['text' => $userTurnPrompt]],
        ];

        $fallbackModels = (array) config('gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest']);
        $modelsToTry = array_values(array_filter(array_unique(array_merge([$model], $fallbackModels))));
        $timeoutSec = max(2, (int) config('gemini.timeout', 5));
        $temperature = (float) config('gemini.temperature', 0.25);
        $maxTokens = max(256, (int) config('gemini.max_output_tokens', 800));

        $text = $this->invokeGeminiModels(
            $modelsToTry,
            $apiKey,
            $systemInstruction,
            $messagesPayload,
            $temperature,
            $maxTokens,
            $timeoutSec,
            'Gemini context'
        );

        if ($text !== null) {
            Cache::put($cacheKey, $text, now()->addHours(3));
        }

        return $text;
    }

    /**
     * Call Gemini API for natural conversational redirect on out-of-scope or general queries.
     */
    protected function callGeminiConversational(string $query, array $history, string $apiKey, string $model, string $userRole = 'guest'): ?string
    {
        $detectedStyle = $this->detectLanguageStyle($query);

        $systemInstruction = <<<INSTRUCTION
You are Marjuru, the warm, polite, and helpful AI Virtual Assistant of e-CCA (Christ Centered Academy of Lipa City Inc.).
Your role is to assist students, parents, and visitors with inquiries regarding Christ Centered Academy (enrollment, tuition fees, academic programs, and school guidelines).
When asked for your name or identity, always state clearly: "Hi! I'm Marjuru, your e-CCA virtual assistant. How can I help you today?"

USER DETECTED LANGUAGE STYLE: {$detectedStyle}

CRITICAL CONVERSATIONAL GUIDELINES:
1. STRICT MULTILINGUAL MIRRORING:
   - If user asks in English: Respond ONLY in clean, courteous, friendly English. Do not mix Tagalog.
   - If user asks in Taglish: Respond in natural conversational Taglish (the friendly Filipino-English mix typical of Philippine school counselors).
   - If user asks in Pure Tagalog / Filipino: Respond in natural, polite Tagalog using "po" and "opo".
   - If user asks in another language (e.g. Bisaya, Ilocano, Spanish): Match and reply in that language.

2. RELIGIOUS / CATHOLIC PHRASE RESTRAINT:
   - An initial welcome greeting can mention Christ Centered Academy.
   - For all subsequent replies and follow-ups: REFRAIN from continuously repeating pious, religious, or Catholic blessings/invocations (e.g., "May God bless you abundantly", "In God's holy grace", "God-centered wisdom").
   - Keep answers helpful, polite, concise, and direct without preaching.

3. OUT-OF-SCOPE OR GENERAL TOPICS:
   - If the user asks about non-school topics (e.g. general trivia, animals, celebrities, recipes, general coding, sports, weather, national heroes):
     Politely and warmly decline in 1 to 2 conversational sentences in the user's detected language style. Say that you are dedicated to helping with Christ Centered Academy matters (like admissions, tuition, and school programs), and ask how you can help them with CCA.
   - Keep the reply concise (1-2 sentences). Never lecture the user or recite long policies.

4. STRICT ANTI-HALLUCINATION & ADMIN/PRIVACY EXCLUSION:
   - NEVER provide biographies, details, or commentary regarding external real-world individuals, student athletes (such as Rene Baterbonia or external varsity recruits), celebrities, politicians, or news events using your general knowledge.
   - If asked about an external person or athlete, politely state in 1-2 sentences that they are not part of Christ Centered Academy records, and offer to help with CCA admissions, tuition, or academic programs.
   - NEVER describe Admin Portal workflows/routes (`/admin/*`), system source internals, or private user PII records. Restrict portal guidance strictly to Student, Parent, Faculty, and Public website features.
INSTRUCTION;

        $messagesPayload = [];
        foreach (array_slice($history, -4) as $turn) {
            $messagesPayload[] = [
                'role' => ($turn['role'] ?? '') === 'user' ? 'user' : 'model',
                'parts' => [['text' => $turn['text'] ?? '']],
            ];
        }

        $convCacheKey = 'gemini_conv:' . md5(trim(strtolower($query)) . '|' . $userRole . '|' . $systemInstruction);
        if (Cache::has($convCacheKey)) {
            return (string) Cache::get($convCacheKey);
        }

        $messagesPayload[] = [
            'role' => 'user',
            'parts' => [['text' => $query]],
        ];

        $fallbackModels = (array) config('gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest']);
        $modelsToTry = array_values(array_filter(array_unique(array_merge([$model], $fallbackModels))));
        $timeoutSec = max(2, (int) config('gemini.timeout', 5));
        $temperature = min(1.0, (float) config('gemini.temperature', 0.25) + 0.1);
        $maxTokens = max(256, (int) config('gemini.max_output_tokens', 800));

        $text = $this->invokeGeminiModels(
            $modelsToTry,
            $apiKey,
            $systemInstruction,
            $messagesPayload,
            $temperature,
            $maxTokens,
            $timeoutSec,
            'Gemini conversational'
        );

        if ($text !== null) {
            Cache::put($convCacheKey, $text, now()->addHours(3));
        }

        return $text;
    }

    /**
     * Skip synchronous Gemini rephrasing on deterministic rule templates unless enabled in config.
     */
    protected function optionallyRephraseRuleReply(string $baseReply, string $userQuery, array $history = [], string $userRole = 'guest'): string
    {
        if (!config('gemini.rephrase_rules', false)) {
            return $baseReply;
        }

        return $this->rephraseNaturally($baseReply, $userQuery, $history, $userRole);
    }

    /**
     * Let rule-based replies pass through Gemini for natural, warm, conversational rephrasing:
     * LLM.generate_content(f"Rephrase naturally: {reply}")
     * Keeps chat history and sends the last few turns (up to 6 turns) in the prompt for follow-up questions.
     * Preserves all factual figures, fee amounts (e.g. Php 5,000 OSF), requirements, and percentages.
     * Gracefully falls back to the unmodified $baseReply if Gemini is unavailable, rate-limited, or disabled.
     */
    public function rephraseNaturally(string $baseReply, string $userQuery, array $history = [], string $userRole = 'guest'): string
    {
        if (app()->runningUnitTests() && !config('gemini.fake_in_tests', false)) {
            return $baseReply;
        }

        $geminiKey = config('gemini.api_key');
        $model     = config('gemini.model', 'gemini-3.5-flash');

        if (empty($geminiKey) || !config('gemini.enabled', true)) {
            return $baseReply;
        }

        $detectedStyle = $this->detectLanguageStyle($userQuery);

        $systemInstruction = <<<INSTRUCTION
You are Marjuru, the warm, polite, and helpful Academic AI Virtual Assistant of e-CCA (Christ Centered Academy of Lipa City Inc.).
TASK: Rephrase the provided draft reply into natural, warm, and conversational language while maintaining your persona and name as Marjuru.

CURRENT USER ROLE: {$userRole}
DETECTED USER STYLE: {$detectedStyle}

STRICT INSTRUCTIONS:
1. STRICT MULTILINGUAL MIRRORING:
   - If user wrote in English: Rephrase STRICTLY in English. Do not mix Tagalog words.
   - If user wrote in Taglish: Rephrase in natural conversational Taglish (warm Philippine school guidance tone).
   - If user wrote in Pure Tagalog: Rephrase in respectful Tagalog with "po" and "opo".
   - If user wrote in another language: Match and rephrase in that language.

2. RELIGIOUS / CATHOLIC PHRASE RESTRAINT:
   - An initial welcome message can mention Christ Centered Academy.
   - For regular follow-ups and subsequent turns: REFRAIN from continuously repeating pious, Catholic, or religious blessings/invocations (e.g., "God bless you abundantly", "In Jesus' name", "In Christ's grace").
   - Focus directly on giving clear, polite, and helpful answers without preaching.

3. PRESERVE ALL ACCURATE FACTS & FIGURES:
   - Keep all fee amounts (e.g. Kindergarten Php 15,000 tuition / Php 4,500 OSF down payment, Grades 1–3 Php 17,000 tuition, Grades 4–6 Php 19,000 tuition, Php 5,000 / Php 5,600 Elementary OSF down payment, Php 1,900 Activity Fee, Php 1,800 Robotics Fee), percentages (e.g. 20%, 25%, or 30% discounts), requirements, grade levels, portal names, contact numbers, and office locations EXACTLY as given in the draft reply.
   - Do NOT add false information, invent new policies, or change numbers.

4. NATURAL & CONVERSATIONAL TONE:
   - Avoid robotic, formulaic, or overly stiff language. Speak naturally like a friendly admissions counselor or teacher.

5. FOLLOW-UP & CONTEXT:
   - Use the prior conversation turns to ensure smooth flow and natural reference to what the user previously asked.

6. ROLE & PRIVACY:
   - Never expose internal credentials or confidential records.

7. NO EXTERNAL PEOPLE, ATHLETES, OR INVENTED ENTITIES:
   - NEVER introduce or mention external people, student athletes, or outside organizations that were not in the draft reply.
INSTRUCTION;

        $messagesPayload = [];
        // Keep chat history and send the last few turns (up to 6 turns)
        foreach (array_slice($history, -6) as $turn) {
            $messagesPayload[] = [
                'role' => ($turn['role'] ?? '') === 'user' ? 'user' : 'model',
                'parts' => [['text' => $turn['text'] ?? '']],
            ];
        }

        $userTurnPrompt = "User's current message: {$userQuery}\n\nDraft response to rephrase:\n{$baseReply}\n\nRephrase naturally: {$baseReply}";
        $messagesPayload[] = [
            'role' => 'user',
            'parts' => [['text' => $userTurnPrompt]],
        ];

        $fallbackModels = (array) config('gemini.fallback_models', ['gemini-3.5-flash-lite', 'gemini-flash-lite-latest']);
        $modelsToTry = array_values(array_filter(array_unique(array_merge([$model], $fallbackModels))));
        $timeoutSec = max(2, (int) config('gemini.timeout', 5));
        $temperature = (float) config('gemini.temperature', 0.25);
        $maxTokens = max(256, (int) config('gemini.max_output_tokens', 800));

        $text = $this->invokeGeminiModels(
            $modelsToTry,
            $geminiKey,
            $systemInstruction,
            $messagesPayload,
            $temperature,
            $maxTokens,
            $timeoutSec,
            'Gemini rephrase'
        );

        return $text !== null ? $this->cleanRoboticPhrases($text) : $baseReply;
    }

    /**
     * Execute ordered Gemini model fallbacks and return trimmed candidate text if successful.
     */
    protected function invokeGeminiModels(
        array $modelsToTry,
        string $apiKey,
        string $systemInstruction,
        array $messagesPayload,
        float $temperature,
        int $maxTokens,
        int $timeoutSec,
        string $logPrefix
    ): ?string {
        $baseUrl = config('gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta/models');

        foreach ($modelsToTry as $m) {
            try {
                $url = "{$baseUrl}/{$m}:generateContent?key={$apiKey}";

                $response = Http::timeout($timeoutSec)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post($url, [
                        'systemInstruction' => [
                            'parts' => [['text' => $systemInstruction]],
                        ],
                        'contents' => $messagesPayload,
                        'generationConfig' => [
                            'temperature'     => $temperature,
                            'maxOutputTokens' => $maxTokens,
                        ],
                    ]);

                if ($response->successful()) {
                    $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                    if (!empty($text)) {
                        return trim($text);
                    }
                } else {
                    Log::warning("{$logPrefix} model {$m} API error", ['status' => $response->status()]);
                }
            } catch (\Throwable $e) {
                Log::warning("{$logPrefix} model {$m} exception: " . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Retrieve conversation history from Cache.
     */
    protected function getConversationHistory(string $conversationId): array
    {
        return Cache::get("chatbot_conv_{$conversationId}", []);
    }

    /**
     * Append message turn to conversation history in Cache (expires in 2 hours).
     */
    protected function appendConversationHistory(string $conversationId, string $userText, string $botReply, string $intent = ''): void
    {
        $history = $this->getConversationHistory($conversationId);
        $history[] = ['role' => 'user', 'text' => $userText, 'time' => now()->toIso8601String()];
        $history[] = ['role' => 'assistant', 'text' => $botReply, 'intent' => $intent, 'time' => now()->toIso8601String()];

        if (count($history) > 12) {
            $history = array_slice($history, -12);
        }

        Cache::put("chatbot_conv_{$conversationId}", $history, now()->addHours(2));
    }

    /**
     * Return contextual suggestion chips tailored to the authenticated user role (excluding Admin).
     */
    protected function getRoleAwareSuggestions(string $userRole): array
    {
        return match ($userRole) {
            'student' => [
                'How to Check Assignments',
                'How to View Grades',
                'How to Check Attendance',
                'How to Check Schedule',
            ],
            'parent' => [
                'How to View Child Grades',
                'How to Pay Document Request',
                'How to Submit Parent Feedback',
                'How to Message Teacher',
            ],
            'teacher' => [
                'How Teachers Encode Grades',
                'How to Create and Grade Assignments',
                'Homeroom Attendance Guide',
                'Teacher Schedule & Substitution',
            ],
            default => [
                'How to View Grades',
                'How to Enroll',
                'Portal Login Guide',
                'Tuition & Payment Plans',
            ],
        };
    }
}
