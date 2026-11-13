<?php

declare(strict_types=1);

/*
| Server-composed content strings (handover 19, contract C3).
|
| For the few labels a Resource or service builds out of content rather than
| reads from a row — "Heart quiz", a search subtitle. UI chrome belongs in
| lang/<locale>/ui/*.json; content rows belong in content_translations.
*/

return [

    'quiz_title' => ':organ quiz',
    'quiz_subtitle' => 'Test yourself',
    'lesson_subtitle' => ':organ · :minutes min',

];
