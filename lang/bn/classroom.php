<?php

declare(strict_types=1);

/*
| Classroom lines the server composes (handover 44): flash messages and join
| errors. The join errors never name a class.
*/

return [

    'flash' => [
        'created' => '“:name” ক্লাস তৈরি হয়েছে।',
        'saved' => 'ক্লাস সংরক্ষিত হয়েছে।',
        'archived' => '“:name” ক্লাস আর্কাইভ করা হয়েছে।',
        'code_rotated' => 'নতুন যোগদান কোড তৈরি। পুরোনো কোড আর কাজ করবে না।',
        'member_removed' => ':name-কে ক্লাস থেকে সরানো হয়েছে।',
        'joined' => 'আপনি “:name” ক্লাসে যোগ দিয়েছেন।',
        'left' => 'আপনি “:name” ক্লাস ছেড়ে দিয়েছেন।',
        'promoted' => ':name এখন একজন শিক্ষক।',
        'demoted' => ':name আর শিক্ষক নন।',
        'lesson_created' => '“:name” ক্লাস পাঠ তৈরি হয়েছে।',
        'lesson_saved' => 'ক্লাস পাঠ সংরক্ষিত হয়েছে।',
        'lesson_deleted' => '“:name” ক্লাস পাঠ মুছে ফেলা হয়েছে।',
    ],

    'join' => [
        'invalid' => 'এই কোডের সাথে যোগ দেওয়ার মতো কোনো ক্লাস মেলেনি। আপনার শিক্ষকের কাছে যাচাই করুন।',
        'full' => 'এই ক্লাসে আর জায়গা নেই। আপনার শিক্ষকের সাহায্য নিন।',
        'already_member' => 'আপনি ইতিমধ্যে এই ক্লাসে আছেন।',
    ],

];
