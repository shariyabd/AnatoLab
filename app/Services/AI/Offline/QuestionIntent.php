<?php

declare(strict_types=1);

namespace App\Services\AI\Offline;

/**
 * What a student's question is asking for, read from its wording.
 *
 * "Where is it?" wants a location, "what does it do?" a function, "what is its
 * blood supply?" vessels. The offline tutor leads with the matching fact, and
 * the corpus search adds each intent's vocabulary to the query — so "where is
 * the liver?" ranks "it sits beneath the diaphragm" above a sentence that
 * merely mentions the liver.
 */
final class QuestionIntent
{
    /** "How do you communicate with the brain?" — the organ story's links (handover 19). */
    public const COMMUNICATION = 'communication';

    /** "What harms you?" — the organ story's harms. */
    public const HARMS = 'harms';

    /** "What do you need to stay healthy?" — the organ story's needs. */
    public const NEEDS = 'needs';

    /** "How do you work?" — the organ story's how-it-works. */
    public const WORKS = 'works';

    /** The intents only an organ story can answer. */
    public const STORY_INTENTS = [self::COMMUNICATION, self::HARMS, self::NEEDS, self::WORKS];

    public const BLOOD = 'blood';

    public const CLINICAL = 'clinical';

    public const LOCATION = 'location';

    public const RELATION = 'relation';

    public const NAME = 'name';

    public const FUNCTION = 'function';

    public const DEFINE = 'define';

    /**
     * Intent => pattern over the lower-cased question. Order is priority when
     * several match: the most specific ask leads.
     */
    private const PATTERNS = [
        self::COMMUNICATION => '/\bcommunicat|\btalks?\s+(?:to|with)\b|\btalking\s+(?:to|with)\b|\bsignals?\b|\bmessages?\b|\bwork(?:s|ing)?\s+together\b/u',
        self::HARMS => '/\bharm|\bhurts?\b|\bbad\s+for\b|\bdamages?\s+(?:you|it|the|your)\b|\bwhat\s+damages\b|\bunhealthy\b|\bdangerous\s+for\b/u',
        self::NEEDS => '/\bneeds?\b|\bstay\s+healthy\b|\bkeep\s+(?:you|it|them|your|the)\b.{0,30}\bhealthy\b|\btake\s+care\s+of\b|\blook\s+after\b/u',
        self::WORKS => '/\bhow\s+(?:do|does)\s+(?:you|it|they|the\s+[\p{L}\s]{2,40}?)\s+work\b|\bhow\s+(?:you|it)\s+works?\b/u',
        self::BLOOD => '/\bblood\s+supply\b|\bsuppl(?:y|ied|ies)\b|\barter(?:y|ies|ial)\b|\bveins?\b|\bvessels?\b|\bdrain/u',
        self::CLINICAL => '/\bdiseases?\b|\bdisorders?\b|\bconditions?\b|\bdamage|\binjur|\bproblems?\b|\bfail|\bclinical\b|\bmedical\b|\billness/u',
        self::LOCATION => '/\bwhere\b|\blocat|\bposition|\bsituated\b|\bfound\b|\bsits?\b|\blies\b|\blie\b/u',
        self::RELATION => '/\bconnect|\bnext to\b|\bnear\b|\badjacent\b|\bneighbou?r|\brelat|\battach|\bjoins?\b|\bflows?\b|\bleads?\b|\blinked\b/u',
        self::NAME => '/\blatin\b|\bterminologia\b|\bta term\b|\bscientific\b|\bcalled\b|\bnamed?\b/u',
        self::FUNCTION => '/\bfunctions?\b|\bdoes\b|\bdo\b|\bjob\b|\brole\b|\bpurpose\b|\bwork|\bwhy\b|\bused\b|\bhelps?\b/u',
        self::DEFINE => '/\bwhat (?:is|are)\b|\bdescribe\b|\bdefine\b|\btell me\b|\bexplain\b/u',
    ];

    /**
     * The same intents in Bangla. Plain substring patterns: `\b` does not see
     * a Bangla word's edge reliably (vowel signs are marks, not letters), and a
     * Bangla question word carries its case ending with it ("রক্তের", "কাজে").
     */
    private const BANGLA_PATTERNS = [
        self::COMMUNICATION => '/যোগাযোগ|সংকেত|বার্তা|কথা বল|সমন্বয়/u',
        self::HARMS => '/ক্ষতি|খারাপ প্রভাব|বিপদ|আঘাত করে/u',
        self::NEEDS => '/প্রয়োজন|দরকার|সুস্থ রাখ|সুস্থ থাক|যত্ন/u',
        self::WORKS => '/(?:কীভাবে|কিভাবে|কী ভাবে)\s*কাজ/u',
        self::BLOOD => '/রক্ত সরবরাহ|রক্ত জোগা|রক্ত আসে|ধমনি|ধমনী|শিরা|রক্তনালি/u',
        self::CLINICAL => '/রোগ|অসুখ|সমস্যা|অসুস্থ|ব্যাধি|চিকিৎসা/u',
        self::LOCATION => '/কোথায়|অবস্থান|কোন দিকে|কোন জায়গায়|কোন খানে/u',
        self::RELATION => '/যুক্ত|সংযোগ|পাশে|সংলগ্ন|কাছে|মিলিত|প্রবাহিত/u',
        self::NAME => '/ল্যাটিন|বৈজ্ঞানিক নাম|আন্তর্জাতিক নাম|কী নামে|নাম কী|পরিভাষা/u',
        self::FUNCTION => '/কাজ|কী করে|কি করে|ভূমিকা|কেন|উদ্দেশ্য|সাহায্য/u',
        self::DEFINE => '/(?:^|\s)(?:কী|কি)(?:\s|\?|$)|বর্ণনা|ব্যাখ্যা|বলুন|বলো|পরিচয়/u',
    ];

    /** Vocabulary a passage answering each intent tends to use. */
    private const TERMS = [
        self::COMMUNICATION => ['nerve', 'hormone', 'signal', 'message'],
        self::HARMS => ['damage', 'smoking', 'alcohol', 'risk'],
        self::NEEDS => ['healthy', 'water', 'exercise', 'diet'],
        self::WORKS => ['function', 'works'],
        self::BLOOD => ['blood', 'artery', 'vein', 'supply', 'supplies', 'vessels'],
        self::CLINICAL => ['conditions', 'disease', 'damage', 'inflammation'],
        self::LOCATION => ['sits', 'lies', 'located', 'beneath', 'behind', 'upper', 'lower', 'abdomen', 'chest', 'side'],
        self::RELATION => ['connects', 'joins', 'flows', 'passes', 'drains'],
        self::NAME => [],
        self::FUNCTION => ['function', 'job', 'role', 'produces', 'makes', 'pumps', 'controls'],
        self::DEFINE => [],
    ];

    /**
     * The same vocabulary as a Bangla reference guide writes it (handover 19,
     * C8), used when the Bangla corpus is searched. Stems, because Bangla
     * carries its case ending on the word: "অবস্থিত", "রক্তনালির".
     */
    private const BANGLA_TERMS = [
        self::COMMUNICATION => ['স্নায়ু', 'হরমোন', 'সংকেত', 'বার্তা'],
        self::HARMS => ['ক্ষতি', 'ধূমপান', 'অ্যালকোহল', 'ঝুঁকি'],
        self::NEEDS => ['সুস্থ', 'পানি', 'ব্যায়াম', 'খাবার'],
        self::WORKS => ['কাজ', 'প্রক্রিয়া'],
        self::BLOOD => ['রক্ত', 'ধমনি', 'শিরা', 'সরবরাহ', 'রক্তনালি'],
        self::CLINICAL => ['রোগ', 'প্রদাহ', 'ক্ষতি', 'সমস্যা'],
        self::LOCATION => ['অবস্থিত', 'থাকে', 'নিচে', 'পেছনে', 'ওপরের', 'নিচের', 'উদর', 'বুক', 'পাশে'],
        self::RELATION => ['যুক্ত', 'সংযোগ', 'প্রবাহিত', 'মিলিত', 'পৌঁছায়'],
        self::NAME => [],
        self::FUNCTION => ['কাজ', 'ভূমিকা', 'তৈরি', 'পাম্প', 'নিয়ন্ত্রণ'],
        self::DEFINE => [],
    ];

    /**
     * @return list<string> intents in priority order; empty when none is recognised
     */
    public function detect(string $question): array
    {
        $lower = mb_strtolower($question);
        $found = [];

        // Either language's wording counts whatever the interface language:
        // a Bangla reader may type an English term, and the reverse.
        foreach (self::PATTERNS as $intent => $pattern) {
            if (preg_match($pattern, $lower) === 1 || preg_match(self::BANGLA_PATTERNS[$intent], $lower) === 1) {
                $found[] = $intent;
            }
        }

        return $found;
    }

    /**
     * Extra search terms for the first (most specific) recognised intent.
     *
     * @param  list<string>  $intents
     * @param  string  $locale  the language of the text being searched
     * @return list<string>
     */
    public function terms(array $intents, string $locale = 'en'): array
    {
        if ($intents === []) {
            return [];
        }

        return ($locale === 'bn' ? self::BANGLA_TERMS : self::TERMS)[$intents[0]] ?? [];
    }
}
