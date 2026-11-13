<?php

declare(strict_types=1);

/*
| Server-rendered error flashes (bootstrap/app.php exception handling).
|
| UI error pages themselves read lang/<locale>/ui/errors.json; these are the
| few messages the exception handler composes before any page renders.
*/

return [

    'session_expired' => 'Your session expired. Please try again.',
    'ai_unavailable' => 'The AI tutor is unavailable right now. Everything else still works — try the lesson content or the 3D model while we sort it out.',

];
