<?php

declare(strict_types=1);

/*
| Mission feedback the server composes (handover 19, lane B-SERVICE-I18N).
|
| One templated sentence about a run (App\Services\Assessment\MissionService).
| `ordered` is a trace-the-pathway mission, `unordered` a find-them-all one.
*/

return [

    'feedback' => [
        'ordered' => [
            'perfect' => 'Perfect trace — all :total steps in the right order.',
            'partial' => ':correct of :total steps traced correctly.',
            'first_miss' => ':opening The pathway breaks at step :step.',
        ],
        'unordered' => [
            'perfect' => 'All :total found, without a wrong turn.',
            'partial' => ':correct of :total found.',
            'first_miss' => ':opening Step :step is still open.',
        ],
    ],

];
