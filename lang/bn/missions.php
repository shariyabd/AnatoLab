<?php

declare(strict_types=1);

/*
| Mission feedback the server composes — Bangla (handover 19, lane B-SERVICE-I18N).
|
| Same keys as lang/en/missions.php. Numbers arrive in Bangla digits.
*/

return [

    'feedback' => [
        'ordered' => [
            'perfect' => 'নিখুঁত! :totalটি ধাপই সঠিক ক্রমে অনুসরণ করেছেন।',
            'partial' => ':totalটি ধাপের মধ্যে :correctটি সঠিকভাবে অনুসরণ করেছেন।',
            'first_miss' => ':opening পথটি :step নম্বর ধাপে গিয়ে ভেঙে গেছে।',
        ],
        'unordered' => [
            'perfect' => ':totalটিই খুঁজে পেয়েছেন, একবারও ভুল না করে।',
            'partial' => ':totalটির মধ্যে :correctটি খুঁজে পেয়েছেন।',
            'first_miss' => ':opening :step নম্বর ধাপটি এখনো বাকি।',
        ],
    ],

];
