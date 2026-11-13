<?php

declare(strict_types=1);

/*
| Server-rendered error flashes (bootstrap/app.php exception handling).
|
| UI error pages themselves read lang/<locale>/ui/errors.json; these are the
| few messages the exception handler composes before any page renders.
*/

return [

    'session_expired' => 'আপনার সেশনের মেয়াদ শেষ হয়ে গেছে। আবার চেষ্টা করুন।',
    'ai_unavailable' => 'এআই টিউটর এই মুহূর্তে পাওয়া যাচ্ছে না। বাকি সবকিছু ঠিকঠাক চলছে — সমস্যাটি ঠিক না হওয়া পর্যন্ত পাঠের বিষয়বস্তু বা ত্রিমাত্রিক মডেলটি দেখুন।',

];
