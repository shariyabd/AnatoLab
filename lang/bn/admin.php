<?php

declare(strict_types=1);

/*
| অ্যাডমিন অংশ — সার্ভারের বার্তা (handover 19, lane C4).
|
| Same keys as lang/en/admin.php. Terms follow lang/bn-glossary.json.
*/

return [

    'flash' => [
        'saved' => 'সংরক্ষণ করা হয়েছে।',

        'organ' => [
            'created' => '“:name” খসড়া হিসেবে তৈরি হয়েছে।',
            'published' => '“:name” এখন শিক্ষার্থীরা দেখতে পাবে।',
            'unpublished' => '“:name” আবার খসড়ায় ফেরানো হয়েছে।',
            'deleted' => '“:name” মুছে ফেলা হয়েছে।',
        ],

        'structure' => [
            'created' => '“:name” অপ্রকাশিত হটস্পট হিসেবে যোগ হয়েছে।',
            'published' => '“:name” এখন মডেলে দেখা যাবে।',
            'unpublished' => '“:name” শিক্ষার্থীদের কাছ থেকে লুকানো হয়েছে।',
            'deleted' => '“:name” মুছে ফেলা হয়েছে।',
        ],

        'lesson' => [
            'created' => '“:name” খসড়া হিসেবে তৈরি হয়েছে।',
            'published' => '“:name” এখন শিক্ষার্থীরা দেখতে পাবে।',
            'published_organ_draft' => '“:name” প্রকাশিত হয়েছে, কিন্তু এর অঙ্গটি এখনো খসড়া — তাই শিক্ষার্থীরা এখনই এটি দেখতে পাবে না।',
            'unpublished' => '“:name” আবার খসড়ায় ফেরানো হয়েছে।',
            'deleted' => '“:name” মুছে ফেলা হয়েছে।',
        ],

        'question' => [
            'created' => 'প্রশ্ন তৈরি হয়েছে।',
            'approved' => 'অনুমোদিত — প্রশ্নটি এখন প্রশ্নভান্ডারে যুক্ত।',
            'moved' => '“:status” অবস্থায় সরানো হয়েছে।',
            'deleted' => 'প্রশ্ন মুছে ফেলা হয়েছে।',
        ],

        'mission' => [
            'created' => '“:name” খসড়া হিসেবে তৈরি হয়েছে।',
            'published' => '“:name” এখন শিক্ষার্থীদের জন্য উন্মুক্ত।',
            'unpublished' => '“:name” আবার খসড়ায় ফেরানো হয়েছে।',
            'deleted' => '“:name” মুছে ফেলা হয়েছে।',
        ],

        'knowledge' => [
            'queued' => '“:name” সূচিভুক্ত করার জন্য সারিতে রাখা হয়েছে।',
            'requeued' => '“:name” আবার সূচিভুক্ত করার জন্য সারিতে রাখা হয়েছে।',
            'deleted' => '“:name” জ্ঞানভান্ডার থেকে সরানো হয়েছে।',
        ],
    ],

    'validation' => [
        'mcq_needs_correct' => 'বহুনির্বাচনি প্রশ্নে ঠিক একটি সঠিক বিকল্প চিহ্নিত করতে হবে।',
        'spatial_needs_structure' => 'মডেলে খোঁজার প্রশ্নের জন্য উত্তর হিসেবে একটি গঠন বেছে নিতে হবে।',
        'structure_slug_taken' => 'এই অঙ্গে এই স্লাগের একটি গঠন আগে থেকেই আছে।',
        'file_or_text' => 'একটি ফাইল আপলোড করুন অথবা লেখাটি পেস্ট করুন — যেকোনো একটি, দুটোই নয় এবং কোনোটিই বাদ দিয়ে নয়।',
        'question_unanswerable' => 'উত্তর না থাকা পর্যন্ত প্রশ্নটি প্রকাশ করা যাবে না: বহুনির্বাচনি প্রশ্নে একটি সঠিক বিকল্প আর মডেলে খোঁজার প্রশ্নে একটি প্রকাশিত গঠন লাগবে।',
        'mission_unresolvable' => 'এই মিশনটি প্রকাশ করা যাবে না: এর কনফিগারেশন অঙ্গের প্রকাশিত গঠনগুলোর সঙ্গে মেলে না।',
    ],

    'attributes' => [
        'translated' => 'বাংলা :field',

        // A row of a repeating list: "option 3 text".
        'row' => ':item :position-এর :field',

        'rows' => [
            'options' => 'বিকল্প',
            'steps' => 'ধাপ',
        ],

        'row_fields' => [
            'body' => 'মূল লেখা',
            'explanation' => 'ব্যাখ্যা',
            'hint' => 'ইঙ্গিত',
            'is_correct' => 'সঠিক চিহ্ন',
            'label' => 'লেখা',
            'prompt' => 'নির্দেশনা',
            'structureSlug' => 'গঠনের স্লাগ',
            'structure_id' => 'গঠনের স্লাগ',
            'title' => 'শিরোনাম',
            'type' => 'ধরন',
            'value' => 'কী',
        ],

        'fields' => [
            'accent_color' => 'মূল রং',
            'anchor_position' => 'অ্যাংকরের অবস্থান',
            'body_system_id' => 'তন্ত্র',
            'configuration' => 'কনফিগারেশন',
            'content' => 'বিষয়বস্তু',
            'correct_structure_id' => 'সঠিক গঠন',
            'description' => 'বিবরণ',
            'did_you_know' => 'আপনি কি জানেন',
            'difficulty' => 'কাঠিন্য',
            'document' => 'ফাইল',
            'estimated_minutes' => 'আনুমানিক মিনিট',
            'explanation' => 'ব্যাখ্যা',
            'function' => 'কাজ',
            'location' => 'অবস্থান',
            'marker_color' => 'মার্কারের রং',
            'medical_importance' => 'চিকিৎসাগত গুরুত্ব',
            'model_format' => 'মডেলের ফরম্যাট',
            'model_path' => 'মডেলের পাথ',
            'name' => 'নাম',
            'objective' => 'শিখনফল',
            'option' => 'বিকল্পের লেখা',
            'options' => 'বিকল্পগুলো',
            'organ_id' => 'অঙ্গ',
            'question' => 'প্রশ্ন',
            'scientific_name' => 'বৈজ্ঞানিক নাম',
            'slug' => 'স্লাগ',
            'source' => 'তথ্যসূত্র',
            'source_type' => 'উৎসের ধরন',
            'steps' => 'ধাপগুলো',
            'status' => 'অবস্থা',
            'ta_term' => 'টার্মিনোলজিয়া অ্যানাটমিকা পরিভাষা',
            'tagline' => 'ট্যাগলাইন',
            'text' => 'পেস্ট করা লেখা',
            'thumbnail_path' => 'থাম্বনেইলের পাথ',
            'title' => 'শিরোনাম',
            'type' => 'ধরন',
        ],
    ],

];
