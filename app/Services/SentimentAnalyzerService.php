<?php

namespace App\Services;

class SentimentAnalyzerService
{
    /**
     * Expanded bilingual (English + Tagalog / Taglish) school-parent feedback lexicon.
     * Scores range from +1 (mild positive) to +3 (strong positive).
     */
    private static array $positiveLexicon = [
        // English — General & Appreciation
        'great' => 2, 'excellent' => 3, 'love' => 3, 'loved' => 3, 'good' => 1, 'happy' => 2,
        'wonderful' => 3, 'amazing' => 3, 'awesome' => 3, 'fantastic' => 3, 'superb' => 3,
        'outstanding' => 3, 'perfect' => 3, 'satisfied' => 2, 'satisfying' => 2, 'pleased' => 2,
        'impressed' => 2, 'impressive' => 2, 'blessed' => 2, 'grateful' => 2, 'thank' => 1,
        'thanks' => 1, 'thankful' => 2, 'appreciate' => 2, 'appreciated' => 2, 'commend' => 2,
        'commendable' => 2, 'kudos' => 2, 'bravo' => 2, 'proud' => 2, 'recommend' => 2,
        'recommended' => 2, 'best' => 3, 'better' => 1, 'improved' => 2, 'improvement' => 2,
        'progress' => 2, 'progressive' => 2, 'thriving' => 2, 'enjoy' => 2, 'enjoyed' => 2,
        'enjoying' => 2, 'comfortable' => 2, 'confident' => 2, 'peaceful' => 2,

        // English — Faculty, Teaching & Staff Attitude
        'supportive' => 2, 'friendly' => 1, 'accommodating' => 2, 'helpful' => 2, 'polite' => 1,
        'kind' => 2, 'caring' => 2, 'patient' => 2, 'understanding' => 2, 'dedicated' => 2,
        'passionate' => 2, 'attentive' => 2, 'approachable' => 2, 'professional' => 2,
        'competent' => 2, 'effective' => 2, 'engaging' => 2, 'inspiring' => 2, 'nurturing' => 2,
        'respectful' => 2, 'courteous' => 2, 'warm' => 1, 'welcoming' => 2, 'proactive' => 2,
        'responsive' => 2, 'Hands-on' => 2, 'handson' => 2,

        // English — Operations, Facilities, Billing & Portal
        'convenient' => 2, 'smooth' => 2, 'organized' => 2, 'clean' => 2, 'safe' => 2,
        'secure' => 2, 'fast' => 2, 'quick' => 2, 'prompt' => 2, 'easy' => 2, 'accessible' => 2,
        'clear' => 1, 'transparent' => 2, 'fair' => 1, 'reasonable' => 2, 'affordable' => 2,
        'considerate' => 2, 'flexible' => 2, 'accurate' => 2, 'reliable' => 2, 'efficient' => 2,
        'modern' => 1, 'spacious' => 1, 'ventilated' => 1, 'orderly' => 2,

        // Tagalog / Filipino — Positive Adjectives & Expressions
        'mabait' => 2, 'mababait' => 2, 'matulungin' => 2, 'maayos' => 2, 'ayos' => 2,
        'ayus' => 2, 'maayus' => 2, 'kaayos' => 2, 'kaayus' => 2, 'napakaayos' => 3, 'napakaayus' => 3,
        'maganda' => 2, 'magaganda' => 2, 'napakaganda' => 3, 'mahusay' => 3, 'mahuhusay' => 3,
        'napakahusay' => 3, 'magaling' => 3, 'magagaling' => 3, 'napakagaling' => 3,
        'masaya' => 2, 'nakakatuwa' => 2, 'natutuwa' => 2, 'tuwa' => 2,
        'kontento' => 2, 'kuntento' => 2, 'salamat' => 2, 'pasasalamat' => 2, 'nagpapasalamat' => 2,
        'malinis' => 2, 'ligtas' => 2, 'mabilis' => 2, 'napakabilis' => 3, 'madali' => 2, 'magalang' => 2,
        'maalaga' => 2, 'mapagmahal' => 2, 'maasikaso' => 2, 'maaasahan' => 2, 'maasahan' => 2,
        'matiyaga' => 2, 'masipag' => 2, 'masisipag' => 2, 'malinaw' => 2, 'komportable' => 2, 'kumportable' => 2,
        'sulit' => 2, 'abotkaya' => 2, 'makatarungan' => 2, 'maunawain' => 2, 'malawak' => 1,
        'tahimik' => 1, 'organisado' => 2, 'sistematiko' => 2, 'aktibo' => 1, 'positibo' => 2,
        'natuto' => 2, 'natututo' => 2, 'gumaling' => 2, 'umunlad' => 2, 'panatag' => 2,
        'kampante' => 2, 'okay' => 1, 'ok' => 1, 'apprub' => 2, 'aprub' => 2, 'husay' => 2,
        'galing' => 2, 'bait' => 2, 'napakabait' => 3, 'sipag' => 2, 'linis' => 2, 'tiyaga' => 2,
        'bossing' => 1, 'lodi' => 2, 'idol' => 2, 'solid' => 2, 'astig' => 2,
        'napapadali' => 2, 'napagaan' => 2, 'napapagaan' => 2, 'padali' => 2, 'pagaan' => 2,
    ];

    /**
     * Expanded bilingual (English + Tagalog / Taglish) negative lexicon.
     * Scores range from -1 (mild concern) to -3 (severe dissatisfaction).
     */
    private static array $negativeLexicon = [
        // English — General Dissatisfaction
        'poor' => -2, 'bad' => -2, 'worse' => -2, 'worst' => -3, 'unhappy' => -2,
        'dissatisfied' => -3, 'unsatisfied' => -3, 'frustrated' => -3, 'frustrating' => -3,
        'disappointed' => -3, 'disappointing' => -3, 'disappointment' => -3, 'upset' => -2,
        'angry' => -3, 'annoyed' => -2, 'annoying' => -2, 'irritated' => -2, 'terrible' => -3,
        'horrible' => -3, 'awful' => -3, 'unacceptable' => -3, 'ridiculous' => -3,
        'hate' => -3, 'regret' => -3, 'complain' => -2, 'complaint' => -2, 'concern' => -1,
        'worried' => -2, 'anxious' => -2, 'stress' => -2, 'stressful' => -2, 'stressed' => -2,

        // English — Faculty, Teaching & Staff Issues
        'rude' => -3, 'unprofessional' => -3, 'disrespectful' => -3, 'arrogant' => -3,
        'incompetent' => -3, 'unhelpful' => -2, 'unresponsive' => -2, 'ignored' => -2,
        'ignoring' => -2, 'neglected' => -3, 'neglect' => -3, 'careless' => -2, 'lazy' => -2,
        'strict' => -1, 'unfair' => -2, 'biased' => -2, 'favoritism' => -3, 'harsh' => -2,
        'inconsiderate' => -2, 'impatient' => -2, 'absent' => -1, 'unavailable' => -2,
        'bullying' => -3, 'bullied' => -3, 'bully' => -3, 'unsafe' => -3,

        // English — Academics, Operations, Facilities, Billing & Portal
        'difficult' => -1, 'hard' => -1, 'slow' => -2, 'late' => -1, 'delayed' => -2,
        'delay' => -2, 'expensive' => -2, 'overpriced' => -3, 'costly' => -2, 'hidden' => -2,
        'unreasonable' => -2, 'overdue' => -1, 'inaccurate' => -2, 'wrong' => -2, 'error' => -2,
        'errors' => -2, 'bug' => -2, 'broken' => -2, 'crash' => -2, 'crashing' => -2,
        'down' => -1, 'locked' => -1, 'missing' => -2, 'lost' => -2, 'confused' => -2,
        'confusing' => -2, 'unclear' => -2, 'unorganized' => -2, 'disorganized' => -2,
        'chaotic' => -3, 'messy' => -2, 'dirty' => -2, 'filthy' => -3, 'smelly' => -2,
        'hot' => -1, 'crowded' => -2, 'cramped' => -2, 'noisy' => -1, 'damaged' => -2,
        'inconvenient' => -2, 'hassle' => -2, 'complicated' => -2, 'struggling' => -2,
        'failing' => -3, 'failed' => -2, 'fail' => -2, 'problem' => -1, 'problems' => -2,
        'issue' => -1, 'issues' => -2, 'lacking' => -2, 'shortage' => -2,

        // Tagalog / Filipino — Negative Adjectives, Complaints & Expressions
        'pangit' => -2, 'panget' => -2, 'napakapanget' => -3, 'masama' => -2, 'malungkot' => -2, ' dismayado' => -3, 'dismayado' => -3,
        'nadismaya' => -3, 'nakakadismaya' => -3, 'galit' => -3, 'naiinis' => -2, 'nakakainis' => -2,
        'inis' => -2, 'badtrip' => -2, 'nakakagalit' => -3, 'nakakapagod' => -2, 'pagod' => -1,
        'mabagal' => -2, 'bagal' => -2, 'napakabagal' => -3, 'nakapakabagal' => -3, 'matagal' => -2, 'tagal' => -2, 'mahal' => -2,
        'namamahalan' => -2, 'magastos' => -2, 'gastos' => -1, 'mahirap' => -2, 'hirap' => -2,
        'nahihirapan' => -2, 'magulo' => -2, 'gulo' => -2, 'nakakalito' => -2, 'nalilito' => -2,
        'malabo' => -2, 'madumi' => -2, 'marumi' => -2, 'dumi' => -2, 'mabaho' => -2,
        'mainit' => -2, 'masikip' => -2, 'sikip' => -2, 'maingay' => -1, 'sira' => -2,
        'bulok' => -3, 'bastos' => -3, 'masungit' => -2, 'sungit' => -2, 'mataray' => -2,
        'suplado' => -2, 'suplada' => -2, 'pabaya' => -3, 'pinabayaan' => -3, 'napabayaan' => -3,
        'walangpakialam' => -3, 'binabalewala' => -3, 'balewala' => -2, 'kawawa' => -2,
        'delikado' => -3, 'mapanganib' => -3, 'problema' => -2, 'reklamo' => -2, 'mali' => -2,
        'kulang' => -2, 'kakulangan' => -2, 'bagsak' => -3, 'bumagsak' => -3, 'nahuhuli' => -2,
        'huli' => -1, 'abala' => -2, 'nakakaabala' => -2, 'perwisyo' => -3, 'hassle' => -2,
        'sayang' => -2, 'luging' => -2, 'lugi' => -2, 'daya' => -3, 'madaya' => -3,
        'unfair' => -2, 'kawalan' => -2, 'lungkot' => -2, 'takot' => -2, 'natatakot' => -2,
    ];

    /**
     * Multi-word phrases (English + Tagalog/Taglish) evaluated before single-word tokenization.
     */
    private static array $phraseLexicon = [
        // Positive phrases
        'very satisfied' => 3,
        'highly recommend' => 3,
        'well organized' => 2,
        'thank you' => 2,
        'maraming salamat' => 3,
        'sobrang bait' => 3,
        'sobrang galing' => 3,
        'sobrang husay' => 3,
        'sobrang ayos' => 3,
        'ang galing' => 2,
        'ang bait' => 2,
        'ang ganda' => 2,
        'ang linis' => 2,
        'walang problema' => 2,
        'abot kaya' => 2,
        'hands on' => 2,
        'good job' => 2,
        'keep it up' => 2,

        // Negative phrases
        'not happy' => -2,
        'not satisfied' => -3,
        'not working' => -2,
        'no response' => -2,
        'no update' => -2,
        'waste of money' => -3,
        'waste of time' => -3,
        'too expensive' => -2,
        'very slow' => -3,
        'poor service' => -3,
        'hidden charges' => -3,
        'hindi maayos' => -2,
        'hindi maganda' => -2,
        'hindi malinaw' => -2,
        'hindi patas' => -2,
        'hindi nagrereply' => -2,
        'hindi sumasagot' => -2,
        'walang sagot' => -2,
        'walang paramdam' => -2,
        'walang aksyon' => -3,
        'walang kwenta' => -3,
        'walang sistema' => -3,
        'walang aircon' => -2,
        'walang tubig' => -2,
        'ang bagal' => -2,
        'ang mahal' => -2,
        'ang gulo' => -2,
        'ang init' => -2,
        'ang dumi' => -2,
        'ang sikip' => -2,
        'ang sungit' => -2,
        'sobrang mahal' => -3,
        'sobrang bagal' => -3,
        'sobrang tagal' => -3,
        'sobrang init' => -3,
        'sobrang gulo' => -3,
        'masyadong mahal' => -3,
        'masyadong mabagal' => -3,
        'laging late' => -2,
        'laging sira' => -2,
    ];

    /**
     * Negation triggers (English + Tagalog/Taglish).
     */
    private static array $negations = [
        // English
        'not', 'never', 'no', 'dont', "don't", 'doesnt', "doesn't", 'didnt', "didn't",
        'wont', "won't", 'wouldnt', "wouldn't", 'cant', "can't", 'cannot', 'without',
        'hardly', 'barely', 'neither', 'nor', 'none', 'lack', 'lacks',
        // Tagalog / Taglish
        'hindi', 'hinde', 'di', 'd', 'wala', 'walang', 'huwag', 'wag', 'ayaw', 'bawal',
    ];

    /**
     * Intensifier triggers (English + Tagalog/Taglish).
     */
    private static array $intensifiers = [
        // English
        'very', 'extremely', 'highly', 'really', 'incredibly', 'so', 'too', 'super',
        'totally', 'completely', 'absolutely', 'deeply', 'truly', 'quite', 'always',
        // Tagalog / Taglish
        'sobra', 'sobrang', 'napaka', 'masyado', 'masyadong', 'ubod', 'grabe', 'grabeng',
        'talaga', 'talagang', 'tunay', 'lalo', 'lalong', 'lagi', 'laging', 'palagi', 'palaging',
        'todo', 'ubod',
    ];

    /**
     * Bilingual (English + Tagalog / Filipino / Taglish) profanity & offensive phrases/words
     * that are automatically censored in Parent Feedback and weighted heavily negative (-3).
     */
    private static array $profanityPhrases = [
        'putang ina mo',
        'putang ina',
        'tang ina mo',
        'tang ina',
        'anak ng puta',
        'anak ng teteng',
        'sira ulo',
        'walang hiya',
        'hayop ka',
        'animal ka',
        'piece of shit',
        'son of a bitch',
    ];

    private static array $profanityWords = [
        // Tagalog / Filipino / Taglish profanity & insults
        'putangina', 'putanginamo', 'tangina', 'tanginamo', 'taena', 'kingina', 'kinangina',
        'puta', 'pota', 'punyeta', 'puñeta', 'pucha', 'putragis', 'pakshet', 'pakingshet',
        'pakyu', 'gago', 'gaga', 'gagong', 'ogag', 'tarantado', 'tarantada', 'tarantadong',
        'tanga', 'tangang', 'bobo', 'bobong', 'obob', 'vovo', 'inutil', 'engot', 'ungas',
        'ulol', 'ulul', 'olol', 'buwisit', 'bwisit', 'bwiset', 'leche', 'letse', 'lintik',
        'lintek', 'kupal', 'epal', 'hinayupak', 'hudas', 'demonyo', 'hayop', 'piste', 'pisti',
        'yawa', 'buang', 'boang', 'pokpok', 'salot', 'timang', 'siraulo', 'walanghiya',
        // English profanity & offensive slurs
        'fuck', 'fucking', 'fucker', 'fucked', 'motherfucker', 'motherfucking', 'fck', 'wtf', 'stfu',
        'shit', 'shitty', 'bullshit', 'sht', 'bitch', 'bitches', 'btch', 'bastard', 'bastards',
        'asshole', 'assholes', 'dumbass', 'jackass', 'dick', 'dickhead', 'pussy', 'cunt',
        'whore', 'slut', 'retard', 'retarded', 'idiot', 'idiots', 'moron', 'morons', 'stupid',
        'crap', 'damn', 'damned',
    ];

    /**
     * Censor profanity and offensive words (English + Tagalog/Taglish) in feedback text.
     * Preserves the first letter of each offensive word and masks remaining characters with '*'.
     * Example: "Putangina ang bagal" -> "P******** ang bagal", "gago" -> "g***"
     */
    public static function censorProfanity(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $censored = $text;

        // 1. Mask multi-word offensive phrases first
        foreach (self::$profanityPhrases as $phrase) {
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($phrase, '/') . '(?![\p{L}\p{N}])/iu';
            $censored = preg_replace_callback($pattern, function (array $matches) {
                return self::maskPhraseWords($matches[0]);
            }, $censored);
        }

        // 2. Mask single offensive words (exact word boundary match)
        foreach (self::$profanityWords as $word) {
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/iu';
            $censored = preg_replace_callback($pattern, function (array $matches) {
                return self::maskSingleWord($matches[0]);
            }, $censored);
        }

        // 3. Mask common symbol/leetspeak-obfuscated profanity (e.g. f*ck, sh*t, p*ta, g@go, b0b0, t@nga)
        $leetPatterns = [
            '/(?<![\p{L}\p{N}])f[\*\@\.\_\-u]+c*k+(?:ing|er|ed)?(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])s+h+[\*\@\.\_\-1i\!]+t+(?:ty)?(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])b+[\*\@\.\_\-1i\!]+t+c+h+(?:es)?(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])p+[\*\@\.\_\-u0o]+t+a+(?:ngina)?(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])g+[\*\@\.\_\-a4]+g+[\*\@\.\_\-o0]+(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])t+[\*\@\.\_\-a4]+n+g+[\*\@\.\_\-a4]+(?![\p{L}\p{N}])/iu',
            '/(?<![\p{L}\p{N}])b+[\*\@\.\_\-0o]+b+[\*\@\.\_\-0o]+(?![\p{L}\p{N}])/iu',
        ];

        foreach ($leetPatterns as $leetPattern) {
            $censored = preg_replace_callback($leetPattern, function (array $matches) {
                return self::maskSingleWord($matches[0]);
            }, $censored);
        }

        return $censored;
    }

    /**
     * Check whether text contains raw or censored profanity.
     */
    public static function containsProfanity(?string $text): bool
    {
        if ($text === null || trim($text) === '') {
            return false;
        }

        if (self::censorProfanity($text) !== $text) {
            return true;
        }

        return (bool) preg_match('/(?<![\p{L}\p{N}])[\p{L}]\*{2,}(?![\p{L}\p{N}])/u', $text);
    }

    private static function maskSingleWord(string $word): string
    {
        $len = mb_strlen($word);
        if ($len <= 1) {
            return '*';
        }
        $first = mb_substr($word, 0, 1);
        return $first . str_repeat('*', max($len - 1, 3));
    }

    private static function maskPhraseWords(string $phrase): string
    {
        $parts = preg_split('/(\s+)/u', $phrase, -1, PREG_SPLIT_DELIM_CAPTURE);
        $masked = [];
        foreach ($parts as $part) {
            if (preg_match('/^\s+$/u', $part)) {
                $masked[] = $part;
            } elseif (mb_strlen($part) <= 2 && in_array(mb_strtolower($part), ['ng', 'ka', 'mo', 'of', 'a'], true)) {
                $masked[] = $part;
            } else {
                $masked[] = self::maskSingleWord($part);
            }
        }
        return implode('', $masked);
    }

    /**
     * Analyze a feedback message (English, Tagalog, or Taglish).
     * Returns: score (-3.0 to 3.0), label, retention risk, and prescriptive actions.
     */
    public static function analyze(string $text, string $category = 'General'): array
    {
        $normalizedText = strtolower(trim($text));
        $category = self::normalizeCategory($category, $normalizedText);

        $score = 0.0;

        // 1. Evaluate multi-word phrases first and mask matched phrases so they aren't double-counted
        $workingText = $normalizedText;
        foreach (self::$profanityPhrases as $profPhrase) {
            if (str_contains($workingText, $profPhrase)) {
                $occurrences = substr_count($workingText, $profPhrase);
                $score -= (3.0 * $occurrences);
                $workingText = str_replace($profPhrase, ' ', $workingText);
            }
        }

        foreach (self::$phraseLexicon as $phrase => $phraseWeight) {
            if (str_contains($workingText, $phrase)) {
                $occurrences = substr_count($workingText, $phrase);
                $score += ($phraseWeight * $occurrences);
                $workingText = str_replace($phrase, ' ', $workingText);
            }
        }

        // Count any already-censored profanity tokens (e.g., p********, g***, f***)
        if (preg_match_all('/(?<![\p{L}\p{N}])[\p{L}]\*{2,}(?![\p{L}\p{N}])/u', $workingText, $censoredMatches)) {
            $score -= (3.0 * count($censoredMatches[0]));
        }

        // 2. Tokenize remaining words
        $words = preg_split('/[\s,\.\!\?\;\:\"\(\)\[\]\/\-]+/', $workingText, -1, PREG_SPLIT_NO_EMPTY);

        $negateWindow = 0; // Applies negation up to 2 tokens ahead (e.g., "hindi naman maayos")
        $multiplier = 1.0;

        foreach ($words as $word) {
            // Skip filler Tagalog particles that sit between negation/intensifier and adjective
            if (in_array($word, ['na', 'ng', 'mga', 'po', 'opo', 'ho', 'naman', 'lang', 'lamang', 'pa', 'din', 'rin', 'daw', 'raw', 'ba', 'kasi', 'kaya', 'ang', 'ung', 'yung', 'sa', 'kay', 'ni', 'si', 'at', 'the', 'a', 'an', 'is', 'are', 'was', 'were', 'to', 'of', 'in', 'for'], true)) {
                continue;
            }

            // Handle Tagalog glued prefix "napaka..." (e.g. "napakabait", "napakabagal", "napakamahal")
            if (str_starts_with($word, 'napaka') && strlen($word) > 6) {
                $root = substr($word, 6);
                $multiplier = 2.0;
                $word = $root;
            }

            // Handle negation triggers
            if (in_array($word, self::$negations, true)) {
                $negateWindow = 2;
                continue;
            }

            // Handle intensifiers
            if (in_array($word, self::$intensifiers, true)) {
                $multiplier = 1.75;
                continue;
            }

            $matchedVal = null;
            if (in_array($word, self::$profanityWords, true)) {
                $matchedVal = -3.0;
            } elseif (isset(self::$positiveLexicon[$word])) {
                $matchedVal = (float) self::$positiveLexicon[$word];
            } elseif (isset(self::$negativeLexicon[$word])) {
                $matchedVal = (float) self::$negativeLexicon[$word];
            } else {
                // Check common Tagalog inflections (ma-, nakaka-, ka-) on known roots
                $matchedVal = self::matchTagalogAffix($word);
            }

            if ($matchedVal !== null) {
                $weighted = $matchedVal * $multiplier;

                if ($negateWindow > 0) {
                    // Flip polarity (e.g. "hindi maganda" -> negative, "hindi mahirap" -> mildly positive)
                    $score += ($weighted > 0) ? (-$weighted * 0.85) : (abs($weighted) * 0.6);
                    $negateWindow = 0;
                } else {
                    $score += $weighted;
                }

                $multiplier = 1.0;
            } elseif ($negateWindow > 0) {
                $negateWindow--;
            }
        }

        $score = round(max(-3.0, min(3.0, $score)), 2);

        // Normalize label
        if ($score >= 0.5) {
            $label = 'positive';
        } elseif ($score <= -0.5) {
            $label = 'negative';
        } else {
            $label = 'neutral';
        }

        // 3. Predictive Risk Analysis (Predict Parent Retention / Churn Risk)
        if ($label === 'negative') {
            if ($score <= -2.0 || in_array($category, ['billing', 'academics', 'safety'], true)) {
                $risk = 'High Churn Risk';
                $riskColor = '#cf0707';
            } else {
                $risk = 'Medium Churn Risk';
                $riskColor = '#f39c12';
            }
        } elseif ($label === 'neutral') {
            if (in_array($category, ['billing', 'academics', 'safety'], true)) {
                $risk = 'Medium Churn Risk';
                $riskColor = '#f39c12';
            } else {
                $risk = 'Low Risk';
                $riskColor = '#5d6170';
            }
        } else {
            $risk = 'Low Risk';
            $riskColor = '#10b981';
        }

        // 4. Prescriptive Action Generation
        $prescription = self::getPrescription($label, $category, $score);

        return [
            'score'        => $score,
            'label'        => $label,
            'risk'         => $risk,
            'risk_color'   => $riskColor,
            'prescription' => $prescription,
        ];
    }

    /**
     * Match common Tagalog prefixes (nakapaka-, napaka-, nakaka-, ma-, na-, etc.) against base roots.
     */
    private static function matchTagalogAffix(string $word): ?float
    {
        foreach (['nakapaka', 'napaka', 'nakaka', 'pinaka', 'kaka', 'nagpa', 'napa', 'ka', 'na', 'ma'] as $prefix) {
            if (str_starts_with($word, $prefix) && strlen($word) > strlen($prefix) + 3) {
                $stem = substr($word, strlen($prefix));
                if (isset(self::$positiveLexicon[$stem])) {
                    $val = (float) self::$positiveLexicon[$stem];
                    return str_starts_with($prefix, 'napak') || str_starts_with($prefix, 'nakapak') ? $val * 1.5 : $val;
                }
                if (isset(self::$negativeLexicon[$stem])) {
                    $val = (float) self::$negativeLexicon[$stem];
                    return str_starts_with($prefix, 'napak') || str_starts_with($prefix, 'nakapak') ? $val * 1.5 : $val;
                }
                $maStem = 'ma' . $stem;
                if (isset(self::$positiveLexicon[$maStem])) {
                    return (float) self::$positiveLexicon[$maStem];
                }
                if (isset(self::$negativeLexicon[$maStem])) {
                    return (float) self::$negativeLexicon[$maStem];
                }
            }
        }

        return null;
    }

    /**
     * Prescribes a recommended administrative action based on sentiment class, category, and severity.
     */
    private static function getPrescription(string $label, string $category, float $score = 0.0): string
    {
        $cat = self::normalizeCategory($category);

        if ($label === 'negative') {
            return match ($cat) {
                'billing', 'finance' => 'Prescription: Schedule a financial review call and extend structured payment options or installment plans.',
                'academics', 'grades' => 'Prescription: Request the student advisory teacher or subject instructor to schedule a Parent-Teacher conference.',
                'enrollment', 'admission' => 'Prescription: Instruct Registrar office to review pending documentation/checklist immediately and contact parent.',
                'facilities' => 'Prescription: Dispatch maintenance/campus operations team to inspect the reported facility or classroom issue immediately.',
                'system' => 'Prescription: Escalate ticket to Portal IT Support to verify account access, grades visibility, or ledger sync.',
                'safety' => 'Prescription: Urgent — Refer immediately to the Guidance & Discipline Office and Principal for child protection follow-up.',
                default => 'Prescription: Prompt the principal office or administrative secretary to place a direct customer service follow-up call.',
            };
        }

        if ($label === 'neutral') {
            return match ($cat) {
                'billing', 'finance' => 'Prescription: Email parent a detailed copy of the ledger assessment report and payment deadlines clarification.',
                'academics', 'grades' => 'Prescription: Flag student file for standard academic monitoring and send term learning progress report.',
                'facilities' => 'Prescription: Log facility suggestion for the upcoming campus maintenance review.',
                'system' => 'Prescription: Send quick portal guide or FAQ walk-through to assist parent navigation.',
                default => 'Prescription: Acknowledge feedback message and update active ticket logs.',
            };
        }

        // Positive feedback prescriptions
        return match ($cat) {
            'academics', 'grades' => 'Prescription: Send an email appreciation notice to the student\'s active subject faculty or class adviser.',
            'facilities' => 'Prescription: Share commendation with the campus maintenance and administrative operations staff.',
            default => 'Prescription: Thank the parent, log appreciation, and invite them to become an active school advocate (e.g. join PTA committees).',
        };
    }

    /**
     * Normalize category and auto-infer topic from English/Tagalog message keywords when category is "Other" or "General".
     */
    public static function normalizeCategory(string $category, string $messageText = ''): string
    {
        $mapped = match (strtolower(trim($category))) {
            'academic', 'academics', 'academic affairs', 'grades' => 'academics',
            'billing', 'finance', 'billing & finance', 'billing and finance' => 'billing',
            'enrollment', 'admission', 'admissions' => 'enrollment',
            'facilities', 'facility', 'campus', 'classroom' => 'facilities',
            'system', 'portal', 'system/portal', 'website' => 'system',
            'safety', 'bullying', 'discipline', 'guidance' => 'safety',
            '', 'other', 'general' => 'general',
            default => strtolower(trim($category)),
        };

        // If category is generic ("Other" / "General"), infer operational domain from English/Tagalog text
        if ($mapped === 'general' && $messageText !== '') {
            if (preg_match('/\b(bully|bullied|bullying|binubully|sinaktan|away|delikado|ligtas|safe|safety|security|guard)\b/i', $messageText)) {
                return 'safety';
            }
            if (preg_match('/\b(tuition|bayad|bayarin|payment|installment|discount|or number|balance|resibo|ledger|cashier|mahal|singil|osf)\b/i', $messageText)) {
                return 'billing';
            }
            if (preg_match('/\b(teacher|guro|titser|subject|grade|grades|marka|grado|card|sf9|assignment|homework|klase|lesson|turo|pagtuturo)\b/i', $messageText)) {
                return 'academics';
            }
            if (preg_match('/\b(cr|comfort room|banyo|aircon|electric fan|classroom|kwarto|upuan|canteen|gate|campus|building|linis|madumi|mainit)\b/i', $messageText)) {
                return 'facilities';
            }
            if (preg_match('/\b(portal|login|password|account|website|system|error|link|online|app)\b/i', $messageText)) {
                return 'system';
            }
        }

        return $mapped;
    }
}
