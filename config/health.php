<?php

declare(strict_types=1);

/*
|-------------------------------------------------------------------------------
| Health content — handover 36
|-------------------------------------------------------------------------------
|
| show_unreviewed
|   Preview switch for authors: when true, health hubs and red flags also show
|   `draft` and `in_review` content, each flagged with its review status.
|   Forced off in production by HealthServiceProvider whatever the env says.
|
| emergency_numbers
|   One entry per region, keyed by ISO 3166-1 alpha-2 code (upper case):
|
|       'XX' => [
|           'number' => '…',
|           'label' => '…',
|           'verified_at' => null,   // 'YYYY-MM-DD', filled by a human only
|           'verified_by' => null,   // the human who checked it
|       ],
|
|   An entry without BOTH `verified_at` and `verified_by` is never shown: the
|   learner gets the generic "contact your local emergency services" text
|   instead, which is always safe.
|
|   How a human verifies an entry:
|     1. Confirm the number against the region's official government source
|        (not a search result or a third-party list), on the date you check.
|     2. Fill `verified_at` with that date and `verified_by` with your name and
|        the source you checked, in one reviewed commit.
|     3. Re-verify at least yearly; clear `verified_at` if a check fails.
|
|   Agents never fill `verified_at` or `verified_by` (final PRD program §2
|   rule 8). Entries are intentionally empty until a human adds them.
|
*/

return [

    'show_unreviewed' => (bool) env('HEALTH_SHOW_UNREVIEWED', false),

    'emergency_numbers' => [
        // 'BD' => ['number' => '999', 'label' => 'National Emergency Service', 'verified_at' => null, 'verified_by' => null],
    ],

];
