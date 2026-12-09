<?php

declare(strict_types=1);

/*
| Learning-mode texts — heart (handover 24).
|
| structure slug => explorer (short, simple sentences, no Latin) and advanced
| (TA-level detail; clinical notes are educational context only), each in
| English and Bangla. Student mode reads the existing `description`.
*/

return [
    'right-atrium' => [
        'explorer' => [
            'en' => 'This is a waiting room for blood. Used blood from the body comes in here first.',
            'bn' => 'এটি রক্তের অপেক্ষার ঘর। শরীর থেকে ব্যবহৃত রক্ত প্রথমে এখানে আসে।',
        ],
        'advanced' => [
            'en' => 'Receives the superior and inferior venae cavae and the coronary sinus. The sinuatrial node lies in its wall near the opening of the superior vena cava, at the upper end of the crista terminalis, and initiates each heartbeat. The fossa ovalis on the interatrial septum marks the closed foramen ovale; failure of closure is the basis of a patent foramen ovale.',
            'bn' => 'ঊর্ধ্ব ও নিম্ন মহাশিরা এবং করোনারি সাইনাস এখানে খোলে। ঊর্ধ্ব মহাশিরার মুখের কাছে, ক্রিস্টা টার্মিনালিসের উপরের প্রান্তে সাইনোঅ্যাট্রিয়াল নোড থাকে, যা প্রতিটি হৃৎস্পন্দন শুরু করে। আন্তঃঅলিন্দ প্রাচীরের ফোসা ওভালিস বন্ধ হয়ে যাওয়া ফোরামেন ওভালের চিহ্ন; এটি বন্ধ না হলে তাকে পেটেন্ট ফোরামেন ওভাল বলে।',
        ],
    ],
    'right-ventricle' => [
        'explorer' => [
            'en' => 'This room pushes used blood to the lungs. There it picks up fresh air.',
            'bn' => 'এই ঘরটি ব্যবহৃত রক্ত ফুসফুসে পাঠায়। সেখানে রক্ত তাজা বাতাস নেয়।',
        ],
        'advanced' => [
            'en' => 'Forms most of the anterior (sternocostal) surface of the heart. Its wall is thinner than the left ventricle because the pulmonary circulation is a low-pressure system. Trabeculae carneae, three papillary muscles and the septomarginal trabecula (moderator band, carrying part of the right bundle branch) are characteristic. Outflow is through the smooth-walled conus arteriosus to the pulmonary valve.',
            'bn' => 'হৃৎপিণ্ডের সামনের (স্টার্নোকস্টাল) পৃষ্ঠের বেশিরভাগ এটি গঠন করে। ফুসফুসীয় সংবহন কম চাপের ব্যবস্থা বলে এর প্রাচীর বাম নিলয়ের চেয়ে পাতলা। ট্রাবেকুলি কার্নি, তিনটি প্যাপিলারি পেশি এবং সেপ্টোমার্জিনাল ট্রাবেকুলা (মডারেটর ব্যান্ড, যা ডান বান্ডল শাখার একাংশ বহন করে) এর বৈশিষ্ট্য। মসৃণ প্রাচীরের কোনাস আর্টেরিওসাস হয়ে রক্ত ফুসফুসীয় ভালভে যায়।',
        ],
    ],
    'left-atrium' => [
        'explorer' => [
            'en' => 'Fresh blood from the lungs arrives in this room.',
            'bn' => 'ফুসফুস থেকে তাজা রক্ত এই ঘরে আসে।',
        ],
        'advanced' => [
            'en' => 'Forms most of the base (posterior surface) of the heart and receives, typically, four pulmonary veins. Its smooth-walled interior contrasts with the trabeculated left auricle. It lies directly in front of the oesophagus, which is why transoesophageal echocardiography images it well and why an enlarged left atrium can indent the oesophagus.',
            'bn' => 'হৃৎপিণ্ডের ভিত্তির (পেছনের পৃষ্ঠের) বেশিরভাগ এটি গঠন করে এবং সাধারণত চারটি ফুসফুসীয় শিরা এখানে খোলে। এর ভেতরের প্রাচীর মসৃণ, কিন্তু বাম অরিকল খাঁজকাটা। এটি অন্ননালীর ঠিক সামনে থাকে; তাই ট্রান্সইসোফেজিয়াল ইকোকার্ডিওগ্রাফিতে এটি ভালো দেখা যায়, আর বড় হয়ে গেলে বাম অলিন্দ অন্ননালীতে চাপ দিতে পারে।',
        ],
    ],
    'left-ventricle' => [
        'explorer' => [
            'en' => 'This is the strongest pump. It sends fresh blood to your whole body.',
            'bn' => 'এটি সবচেয়ে শক্তিশালী পাম্প। এটি তাজা রক্ত সারা শরীরে পাঠায়।',
        ],
        'advanced' => [
            'en' => 'Forms the apex and most of the left (pulmonary) surface. Its myocardium is roughly three times as thick as the right ventricle\'s, matching the higher systemic pressure. Two papillary muscles anchor the mitral valve through chordae tendineae. Outflow is via the aortic vestibule to the aortic valve. Left ventricular hypertrophy is the wall\'s typical adaptation to long-standing raised afterload.',
            'bn' => 'হৃৎপিণ্ডের শীর্ষ ও বাম (ফুসফুসীয়) পৃষ্ঠের বেশিরভাগ এটি গঠন করে। উচ্চ দৈহিক চাপের সঙ্গে মিল রেখে এর পেশিপ্রাচীর ডান নিলয়ের প্রায় তিন গুণ পুরু। দুটি প্যাপিলারি পেশি কর্ডি টেন্ডিনির মাধ্যমে মাইট্রাল ভালভকে ধরে রাখে। অ্যাওর্টিক ভেস্টিবিউল হয়ে রক্ত অ্যাওর্টিক ভালভে যায়। দীর্ঘদিন বাড়তি আফটারলোডে প্রাচীরের স্বাভাবিক অভিযোজন হলো বাম নিলয়ের হাইপারট্রফি।',
        ],
    ],
    'aorta' => [
        'explorer' => [
            'en' => 'This is the biggest blood tube. It carries fresh blood away from the heart.',
            'bn' => 'এটি সবচেয়ে বড় রক্তনালি। এটি তাজা রক্ত হৃৎপিণ্ড থেকে দূরে নিয়ে যায়।',
        ],
        'advanced' => [
            'en' => 'Divided into the ascending aorta (giving the right and left coronary arteries from the aortic sinuses), the arch of the aorta (brachiocephalic trunk, left common carotid and left subclavian arteries) and the descending aorta. The elastic wall recoils in diastole, keeping flow continuous. The ligamentum arteriosum links the arch to the pulmonary trunk and is the remnant of the fetal ductus arteriosus.',
            'bn' => 'এটি ঊর্ধ্বগামী মহাধমনি (অ্যাওর্টিক সাইনাস থেকে ডান ও বাম করোনারি ধমনি বের হয়), মহাধমনির খিলান (ব্র্যাকিওসেফালিক ট্রাঙ্ক, বাম কমন ক্যারোটিড ও বাম সাবক্লেভিয়ান ধমনি) এবং নিম্নগামী মহাধমনিতে বিভক্ত। স্থিতিস্থাপক প্রাচীর ডায়াস্টোলে ফিরে এসে রক্তপ্রবাহ অবিরাম রাখে। লিগামেন্টাম আর্টেরিওসাম খিলানকে ফুসফুসীয় ট্রাঙ্কের সঙ্গে যুক্ত করে; এটি ভ্রূণের ডাক্টাস আর্টেরিওসাসের অবশেষ।',
        ],
    ],
    'pulmonary-trunk' => [
        'explorer' => [
            'en' => 'This tube takes used blood from the heart to the lungs.',
            'bn' => 'এই নালি ব্যবহৃত রক্ত হৃৎপিণ্ড থেকে ফুসফুসে নিয়ে যায়।',
        ],
        'advanced' => [
            'en' => 'Arises from the conus arteriosus of the right ventricle, behind the pulmonary valve, and passes up and back to divide beneath the aortic arch into the right and left pulmonary arteries. It is the only arterial trunk in the adult that carries deoxygenated blood. In the fetus, the ductus arteriosus shunted most of its flow into the aorta.',
            'bn' => 'ডান নিলয়ের কোনাস আর্টেরিওসাস থেকে, ফুসফুসীয় ভালভের পরে, এটি শুরু হয় এবং উপরে ও পেছনে গিয়ে মহাধমনির খিলানের নিচে ডান ও বাম ফুসফুসীয় ধমনিতে ভাগ হয়। প্রাপ্তবয়স্কের দেহে এটিই একমাত্র ধমনি-কাণ্ড যা অক্সিজেনহীন রক্ত বহন করে। ভ্রূণে ডাক্টাস আর্টেরিওসাস এর বেশিরভাগ রক্ত মহাধমনিতে পাঠিয়ে দিত।',
        ],
    ],
    'superior-vena-cava' => [
        'explorer' => [
            'en' => 'This big tube brings used blood down from your head and arms.',
            'bn' => 'এই বড় নালি মাথা আর হাত থেকে ব্যবহৃত রক্ত নামিয়ে আনে।',
        ],
        'advanced' => [
            'en' => 'Formed by the union of the right and left brachiocephalic veins behind the first right costal cartilage. It receives the azygos vein before entering the right atrium at the level of the third costal cartilage. It has no valves. Compression by a mass in the superior mediastinum produces superior vena cava obstruction, with venous congestion of the head, neck and upper limbs.',
            'bn' => 'প্রথম ডান কস্টাল কার্টিলেজের পেছনে ডান ও বাম ব্র্যাকিওসেফালিক শিরা মিলে এটি তৈরি হয়। তৃতীয় কস্টাল কার্টিলেজের স্তরে ডান অলিন্দে ঢোকার আগে অ্যাজাইগস শিরা এতে মেশে। এতে কোনো ভালভ নেই। ঊর্ধ্ব মিডিয়াস্টিনামের কোনো পিণ্ড চাপ দিলে ঊর্ধ্ব মহাশিরা অবরোধ হয়, তখন মাথা, ঘাড় ও হাতে শিরার রক্ত জমে।',
        ],
    ],
    'mitral-valve' => [
        'explorer' => [
            'en' => 'This is a one-way door. It stops blood from flowing backwards.',
            'bn' => 'এটি একমুখী দরজা। এটি রক্তকে পেছনে ফিরতে দেয় না।',
        ],
        'advanced' => [
            'en' => 'The left atrioventricular valve (valva atrioventricularis sinistra) has two cusps, anterior and posterior. Chordae tendineae tie the cusps to the anterolateral and posteromedial papillary muscles, which contract in systole to stop the cusps everting. It is best auscultated at the apex. Mitral regurgitation and mitral stenosis are the classic lesions studied with it.',
            'bn' => 'বাম অলিন্দ-নিলয় ভালভের (ভালভা অ্যাট্রিওভেন্ট্রিকুলারিস সিনিস্ট্রা) দুটি কাস্প আছে, সামনের ও পেছনের। কর্ডি টেন্ডিনি কাস্পগুলোকে অ্যান্টেরোল্যাটারাল ও পোস্টেরোমিডিয়াল প্যাপিলারি পেশির সঙ্গে বাঁধে; সিস্টোলে এই পেশিগুলো সংকুচিত হয়ে কাস্পকে উল্টে যেতে দেয় না। শীর্ষে স্টেথোস্কোপে এটি সবচেয়ে ভালো শোনা যায়। এর সঙ্গে পড়া প্রধান ত্রুটি হলো মাইট্রাল রিগার্জিটেশন ও মাইট্রাল স্টেনোসিস।',
        ],
    ],
    'apex' => [
        'explorer' => [
            'en' => 'This is the pointy tip of the heart. It points down and left.',
            'bn' => 'এটি হৃৎপিণ্ডের সরু ডগা। এটি নিচে আর বাঁ দিকে থাকে।',
        ],
        'advanced' => [
            'en' => 'Formed by the left ventricle and usually lying behind the left fifth intercostal space, about 9 cm from the midline (near the midclavicular line). The apex beat is palpated here; displacement of the apex beat laterally is a classic sign of left ventricular enlargement studied in physical examination.',
            'bn' => 'বাম নিলয় দিয়ে গঠিত এবং সাধারণত বাম পঞ্চম আন্তঃপর্শুকা ফাঁকের পেছনে, মধ্যরেখা থেকে প্রায় ৯ সেমি দূরে (মিডক্লেভিকুলার রেখার কাছে) থাকে। এখানে অ্যাপেক্স বিট অনুভব করা হয়; শারীরিক পরীক্ষায় অ্যাপেক্স বিট পাশের দিকে সরে যাওয়া বাম নিলয় বড় হওয়ার একটি পরিচিত লক্ষণ হিসেবে পড়ানো হয়।',
        ],
    ],
];
