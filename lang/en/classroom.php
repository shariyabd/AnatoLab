<?php

declare(strict_types=1);

/*
| Classroom lines the server composes (handover 44): flash messages and join
| errors. The join errors never name a class.
*/

return [

    'flash' => [
        'created' => 'Class “:name” created.',
        'saved' => 'Class saved.',
        'archived' => 'Class “:name” archived.',
        'code_rotated' => 'New join code ready. The old code no longer works.',
        'member_removed' => ':name was removed from the class.',
        'joined' => 'You joined “:name”.',
        'left' => 'You left “:name”.',
        'promoted' => ':name is now a teacher.',
        'demoted' => ':name is no longer a teacher.',
        'lesson_created' => 'Class lesson “:name” created.',
        'lesson_saved' => 'Class lesson saved.',
        'lesson_deleted' => 'Class lesson “:name” deleted.',
    ],

    'join' => [
        'invalid' => 'That code did not match a class you can join. Check it with your teacher.',
        'full' => 'This class is full. Ask your teacher for help.',
        'already_member' => 'You are already in this class.',
    ],

];
