<?php

declare(strict_types=1);

/*
| Lungs — sourced scaffold (handover 36).
|
| Sources and topic skeletons only. Statement lists are intentionally empty:
| statements are added by a human, copied verbatim or closely paraphrased from
| the cited source with the section recorded in `evidence_reference`, and stay
| `review => null` (draft) until a human reviewer approves them. No agent
| writes health claims (final PRD program §2 rule 8).
|
| Statement row shape: see heart/en.php.
*/

return [
    'sources' => [
        [
            'slug' => 'who-copd-factsheet',
            'title' => 'Chronic obstructive pulmonary disease (COPD) — fact sheet',
            'publisher' => 'World Health Organization',
            'url' => 'https://www.who.int/news-room/fact-sheets/detail/chronic-obstructive-pulmonary-disease-(copd)',
            'source_type' => 'public_health_org',
            'trust_tier' => 1,
            // Page dated 10 June 2026; accessed on the date below.
            'accessed_at' => '2026-12-09',
            'licence_note' => 'Confirm reuse terms on the WHO copyright page before approving quoted text.',
        ],
        [
            'slug' => 'who-asthma-factsheet',
            'title' => 'Asthma — fact sheet',
            'publisher' => 'World Health Organization',
            'url' => 'https://www.who.int/news-room/fact-sheets/detail/asthma',
            'source_type' => 'public_health_org',
            'trust_tier' => 1,
            // Page dated 28 April 2026; accessed on the date below.
            'accessed_at' => '2026-12-09',
            'licence_note' => 'Confirm reuse terms on the WHO copyright page before approving quoted text.',
        ],
    ],

    'topics' => [
        // Source sections: COPD "Causes"; Asthma "Causes".
        ['subject' => 'organ:lungs', 'topic' => 'risk_factors', 'statements' => []],
        // Source sections: COPD "Symptoms"; Asthma "Symptoms".
        ['subject' => 'organ:lungs', 'topic' => 'warning_signs', 'statements' => []],
        // Source sections: COPD "Living with COPD"; Asthma "Self-care".
        ['subject' => 'organ:lungs', 'topic' => 'healthy_habits', 'statements' => []],
        // Source sections: COPD "Treatment"; Asthma "Treatment".
        ['subject' => 'organ:lungs', 'topic' => 'professional_care', 'statements' => []],
    ],

    'red_flags' => [],
];
