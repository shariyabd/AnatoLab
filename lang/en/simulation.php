<?php

declare(strict_types=1);

/*
| Simulation prose the server composes (handover 19, lane B-SERVICE-I18N).
|
| The deterministic summary a student reads when a step has no curated
| explanation and no tutor caption (App\Services\Simulation\SimulationExplainer),
| the default baseline label, and the notice every step carries.
*/

return [

    'baseline_label' => 'Working normally',

    'notice' => 'This is a simplified educational model of how the body works. It is not a medical diagnosis and it does not describe anyone\'s health.',

    'summary' => [
        'readings' => ':state. The simulated readings are :readings.',
        'readings_after_change' => ':state. After this change — :change — the simulated readings are :readings.',
        'also_shows' => 'The model also shows: :outcomes.',
        'compare' => 'Watch the highlighted structures on the model and compare the readings with where they started.',
        'unchanged' => 'unchanged',
    ],

];
