<?php

declare(strict_types=1);

/*
| Exam and practice prose the server composes (handover 19, lane B-SERVICE-I18N).
|
| Generated session titles, certificate titles and the difficulty top-up notice
| (App\Services\Assessment\AssessmentSessionService). Titles are written once,
| in the locale the session was started or the certificate issued in, and
| stored — they do not change when the reader switches language.
*/

return [

    'title' => [
        'practice' => ':scope practice',
        'exam' => ':scope exam',
        'mixed_practice' => 'Mixed review practice',
        'mixed_exam' => 'Mixed review exam',
        'ai' => 'AI practice: :scope',
    ],

    'scope' => [
        'all_organs' => 'All organs',
    ],

    'certificate' => [
        'title' => ':scope exam',
        'mixed_title' => 'Mixed review exam',
    ],

    'difficulty' => [
        'foundation' => 'Foundation',
        'intermediate' => 'Intermediate',
        'advanced' => 'Advanced',
    ],

    'difficulty_notice' => [
        'sentence' => ':available, :topped_up',
        'available' => '{1} Only :count :level question is available here|[0,*] Only :count :level questions are available here',
        'topped_up' => '{1} so :count question comes from the nearest difficulty level.|[0,*] so :count questions come from the nearest difficulty levels.',
    ],

    // Assessment exception responses (App\Exceptions\Assessment\*).
    'errors' => [
        'question_in_open_exam' => 'This question is part of an exam you are taking. Finish the exam first.',
        'session_closed' => 'This session is closed. Its result is ready.',
        'result_not_ready' => 'The result is available once the session is submitted.',
        'question_not_in_session' => 'That question is not part of this session.',
        'no_questions' => 'No questions are available for that choice yet. Try another organ, system or difficulty.',
    ],

];
