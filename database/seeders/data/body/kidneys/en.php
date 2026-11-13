<?php

declare(strict_types=1);

/*
| Kidneys — story and conditions (handover 19, contract C4).
|
| The kidneys are one of the nine organs AnatomySeeder already publishes with
| their Tripo model (decision D3), so this file adds ONLY `story` and
| `conditions`. Their copy, structures, lessons and questions stay in the
| seeders that own them. Format: database/seeders/data/body/README.md.
|
| target_structure is a C1 node name (`kidneys__<structure-slug>`). On the
| single-mesh Tripo kidneys the viewer places the effect in a soft region
| around that structure's anchor; `null` affects the whole organ.
*/

return [

    'story' => [
        'how_it_works' => 'Your two kidneys are the body\'s filtering plant. Together they receive about a fifth '
            .'of all the blood your heart pumps, more than a litre every minute. Inside each kidney are about a '
            .'million nephrons. Each nephron begins in the cortex with a glomerulus, a tight knot of capillaries '
            .'where blood pressure pushes water, salts, glucose and urea out of the blood into a tiny tube. Blood '
            .'cells and proteins are too large to pass, so they stay behind. Around 180 litres of this filtrate are '
            .'made every day, far more than you could ever drink, so as it flows along the tube the nephron takes '
            .'back about 99 per cent of the water, all of the glucose and whatever salts the body needs. What is '
            .'left, one to two litres of urine a day, drains through the calyces into the renal pelvis and down the '
            .'ureters to the bladder. By adjusting how much water and salt they keep, the kidneys also control '
            .'blood pressure and the blood\'s acidity, and they release a hormone that tells the bone marrow to '
            .'make red blood cells.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Drinking enough to keep your urine pale yellow flushes out waste and makes kidney stones less likely. Drink more in hot weather or after sport.'],
            ['icon' => 'heart', 'title' => 'Food with less salt', 'detail' => 'Less added salt and fewer salty snacks such as chips, pickles and instant noodles keep blood pressure down and ease the kidneys\' workload.'],
            ['icon' => 'shield', 'title' => 'Healthy blood pressure and blood sugar', 'detail' => 'Diabetes and high blood pressure are the two biggest causes of kidney failure. Keeping both under control protects the nephrons.'],
            ['icon' => 'clock', 'title' => 'Not holding urine for long', 'detail' => 'Emptying the bladder when you need to helps flush bacteria out before they can climb up towards the kidneys.'],
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Being active keeps blood pressure, weight and blood sugar healthy, which is the kidneys\' best protection.'],
        ],
        'harms' => [
            ['icon' => 'sun', 'title' => 'Dehydration', 'detail' => 'Working or playing in the heat without drinking makes urine very concentrated, which helps stones to form.'],
            ['icon' => 'alert', 'title' => 'Overusing painkillers', 'detail' => 'Taking painkillers such as ibuprofen or diclofenac often, especially without a doctor\'s advice, can damage kidney tissue.'],
            ['icon' => 'x-circle', 'title' => 'Untreated diabetes and high blood pressure', 'detail' => 'High blood glucose and high pressure slowly damage the tiny filters, often without any symptoms for years.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking narrows the blood vessels that feed the kidneys and raises the risk of kidney cancer.'],
            ['icon' => 'hourglass', 'title' => 'Ignoring urinary infections', 'detail' => 'A bladder infection left untreated can spread up the ureter and inflame the kidney.'],
        ],
        'communication' => [
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'When you are short of water, the pituitary gland releases ADH, telling our collecting ducts to take back more water, so your urine becomes darker.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'The adrenal glands sitting on top of us release aldosterone, telling us to hold on to more salt.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'hormone', 'message' => 'When the heart is overstretched by too much blood, it sends a hormone called ANP telling us to pass out more salt and water.'],
            ['partner' => 'Bone marrow', 'organ' => null, 'channel' => 'hormone', 'message' => 'When the blood carries too little oxygen, we release erythropoietin, telling the bone marrow to make more red blood cells.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'mechanical', 'message' => 'We send urine down the ureters in waves of muscle contraction, a few drops at a time, to be stored in the bladder.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'The liver turns ammonia into urea and sends it to us in the blood, and we remove it in urine.'],
        ],
        'narration' => 'We are your kidneys, two bean-shaped organs about the size of your fist, tucked against '
            .'the back wall of your belly just below your ribs. All day and all night we clean your blood. About a '
            .'fifth of all the blood your heart pumps passes through us, and our two million tiny filters, called '
            .'nephrons, sieve out urea and other waste. We take back almost all the water, sugar and salts your '
            .'body needs, and send the rest down to your bladder as urine. We also help control your blood pressure '
            .'and tell your bone marrow when to make more red blood cells. You can live well with just one of us. '
            .'Keep us healthy: drink enough water to keep your urine pale, and go easy on salt.',
        'daily_numbers' => [
            ['label' => 'Filtrate made', 'value' => 'About 180 litres a day'],
            ['label' => 'Urine made', 'value' => 'About 1–2 litres a day'],
            ['label' => 'Blood flow through both kidneys', 'value' => 'About 1.2 litres a minute, a fifth of the heart\'s output'],
            ['label' => 'Water taken back', 'value' => 'About 99% of the filtrate'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'kidney-stones',
            'name' => 'Kidney stones',
            'category' => 'lifestyle',
            'visual_preset' => 'stones',
            'intensity' => 0.65,
            'target_structure' => 'kidneys__renal-pelvis',
            'summary' => 'Kidney stones are hard crystals that form when urine carries more minerals, such as '
                .'calcium oxalate, than it can keep dissolved. Small stones pass out unnoticed; a larger one that '
                .'moves into the ureter causes waves of severe pain called renal colic. They are common in hot '
                .'countries, where people sweat a lot and often do not drink enough.',
            'causes' => [
                'Not drinking enough water, especially in hot weather',
                'A diet high in salt and animal protein',
                'Being overweight, and a family history of stones',
                'Some urinary infections and other medical conditions',
            ],
            'signs' => [
                'Sudden, severe pain in the side or back below the ribs that comes in waves',
                'Pain spreading down towards the groin',
                'Blood in the urine, which may look pink, red or brown',
                'Nausea, vomiting, or a burning feeling when passing urine',
            ],
            'prevention' => [
                'Drink enough water to keep your urine pale, and more in hot weather',
                'Eat less salt and processed food',
                'Eat a balanced diet with normal amounts of calcium; cutting calcium out does not help',
                'See a doctor for severe pain in the side or blood in the urine, especially with fever',
            ],
        ],
        [
            'slug' => 'kidney-infection',
            'name' => 'Kidney infection (pyelonephritis)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'A kidney infection usually starts as a bladder infection: bacteria from the skin around '
                .'the urethra climb up into the bladder, then up the ureter into the kidney, which becomes inflamed '
                .'and swollen. It needs prompt treatment with antibiotics, because repeated or untreated infections '
                .'can scar the kidney.',
            'causes' => [
                'Bacteria, most often E. coli from the gut, entering the urinary tract',
                'Holding urine for long periods and not drinking enough water',
                'Anything that blocks the flow of urine, such as a kidney stone',
                'Girls and women are affected more often, because their urethra is shorter',
            ],
            'signs' => [
                'High fever and shivering',
                'Pain in the side or the back',
                'Burning or frequent urination, and cloudy or bad-smelling urine',
                'Nausea and vomiting',
            ],
            'prevention' => [
                'Drink plenty of water and do not hold urine for long',
                'Wipe from front to back after using the toilet',
                'See a doctor promptly for burning urination with fever, and finish the full course of any antibiotics prescribed',
            ],
        ],
        [
            'slug' => 'chronic-kidney-disease',
            'name' => 'Chronic kidney disease',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'In chronic kidney disease, nephrons are lost slowly over months or years, and damaged '
                .'kidneys often shrink and scar. Because the remaining nephrons work harder, there may be no '
                .'symptoms until most of the kidneys\' work has stopped. At the final stage, dialysis or a kidney '
                .'transplant is needed to stay alive.',
            'causes' => [
                'Diabetes',
                'High blood pressure',
                'Long-term overuse of painkillers',
                'Repeated kidney infections or blockages',
                'Inherited diseases such as polycystic kidney disease, and inflammation of the glomeruli (glomerulonephritis)',
            ],
            'signs' => [
                'Early on, usually none; it is found by blood and urine tests',
                'Swollen ankles, feet or face',
                'Tiredness, pale skin from anaemia, and itching',
                'Passing less urine, or foamy urine as protein leaks through',
            ],
            'prevention' => [
                'Keep blood pressure and blood sugar under control',
                'Do not take painkillers regularly without a doctor\'s advice',
                'Drink enough water, eat less salt and do not smoke',
                'People with diabetes or high blood pressure should have their urine and blood tested every year',
            ],
        ],
    ],

];
