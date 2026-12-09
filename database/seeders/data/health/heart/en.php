<?php

declare(strict_types=1);

/*
| Heart — sourced scaffold (handover 36).
|
| Sources and topic skeletons only. Statement lists are intentionally empty:
| statements are added by a human, copied verbatim or closely paraphrased from
| the cited source with the section recorded in `evidence_reference`, and stay
| `review => null` (draft) until a human reviewer approves them. No agent
| writes health claims (final PRD program §2 rule 8).
|
| Statement row shape (for the human author):
|   ['key' => 'heart-…', 'body' => '…', 'age_band' => 'all', 'nutrition_role' => null,
|    'regions' => null, 'source' => 'who-cvd-factsheet',
|    'evidence_reference' => 'Section name, paragraph', 'review' => null]
*/

return [
    'sources' => [
        [
            'slug' => 'who-cvd-factsheet',
            'title' => 'Cardiovascular diseases (CVDs) — fact sheet',
            'publisher' => 'World Health Organization',
            'url' => 'https://www.who.int/news-room/fact-sheets/detail/cardiovascular-diseases-(cvds)',
            'source_type' => 'public_health_org',
            'trust_tier' => 1,
            // Page dated 31 July 2025; accessed on the date below.
            'accessed_at' => '2026-12-09',
            'licence_note' => 'Confirm reuse terms on the WHO copyright page before approving quoted text.',
        ],
    ],

    'topics' => [
        // Source sections to draw from: "Risk factors".
        ['subject' => 'organ:heart', 'topic' => 'risk_factors', 'statements' => []],
        // Source section: "Symptoms of cardiovascular diseases".
        ['subject' => 'organ:heart', 'topic' => 'warning_signs', 'statements' => []],
        // Source sections on reducing risk (tobacco, salt, fruit and vegetables, activity, alcohol).
        ['subject' => 'organ:heart', 'topic' => 'prevention', 'statements' => []],
        ['subject' => 'organ:heart', 'topic' => 'healthy_habits', 'statements' => []],
    ],

    // Red flags (e.g. from the "Symptoms" section) are added by a human, sourced, as drafts.
    'red_flags' => [],
];
