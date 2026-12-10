<?php

declare(strict_types=1);

/*
| Progress prose the server composes (handover 19, lane B-SERVICE-I18N).
|
| Recommendation titles and reasons (App\Services\Progress\RecommendationService,
| App\Enums\MasteryFactor) and the dashboard's recent-activity lines
| (App\Services\Progress\ProgressService). Templated, never generated.
*/

return [

    'recommendation' => [
        'quiz_title' => ':organ quiz',
        'opening_reason' => 'You have not answered anything on the :organ yet — this is the quickest way to find out where you stand.',
    ],

    'factor' => [
        'accuracy' => 'Your answers here are not landing yet — work through the explanations rather than guessing.',
        'recency' => 'You knew this once. It has been a while, and a short refresher will bring it back faster than starting something new.',
        'hint_reliance' => 'You are getting these right, but mostly with a hint. Try a round without opening one.',
        'coverage' => 'You are strong on the parts you have practised, but you have only met a few of the structures here — the rest are still unseen.',
    ],

    'activity' => [
        'with_context' => ':line · :context',
        'repeated' => ':line ×:count',

        'one' => [
            'organ_viewed' => 'Opened an organ',
            'structure_selected' => 'Looked at a structure',
            'structure_isolated' => 'Isolated a structure',
            'layer_changed' => 'Changed the viewer layer',
            'lesson_started' => 'Started a lesson',
            'lesson_completed' => 'Finished a lesson',
            'question_answered' => 'Answered a question',
            'hint_requested' => 'Used a hint',
            'mission_started' => 'Started a mission',
            'mission_completed' => 'Completed a mission',
            'ai_question_asked' => 'Asked the tutor a question',
            'simulation_started' => 'Started a simulation',
            'simulation_completed' => 'Completed a simulation',
            'flashcard_reviewed' => 'Reviewed a flashcard',
            'tutor_action_run' => 'Watched the tutor show it on the model',
            'point_ask' => 'Asked a quick question about a structure',
            'voice_turn' => 'Asked the tutor by voice',
            'demonstration_completed' => 'Watched a guided demonstration on the model',
            'tour_completed' => 'Finished a guided tour',
        ],

        'many' => [
            'question_answered' => 'Answered :count questions',
            'flashcard_reviewed' => 'Reviewed :count flashcards',
            'hint_requested' => 'Used :count hints',
            'ai_question_asked' => 'Asked the tutor :count questions',
        ],
    ],

];
