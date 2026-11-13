<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Penis — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/penis.glb
| (BodyParts3D penis parts; left/right corpora and the bulb are region splits).
*/

return [

    'organ' => [
        'name' => 'Penis',
        'scientific_name' => 'Penis',
        'system' => 'reproductive',
        'tagline' => 'Two jobs, one passage',
        'description' => 'The male external organ that carries the urethra to the outside, so it serves both '
            .'urination and reproduction. It is built from three columns of spongy erectile tissue that fill '
            .'with blood to make it firm during an erection, and it ends in the sensitive glans.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Attached to the front of the pelvis, above the scrotum'],
            ['icon' => 'layers', 'label' => 'Erectile columns', 'value' => 'Three: two corpora cavernosa on top and one corpus spongiosum below'],
            ['icon' => 'droplet', 'label' => 'Tube inside', 'value' => 'The urethra, running through the corpus spongiosum'],
            ['icon' => 'heart-pulse', 'label' => 'Erection', 'value' => 'Blood inflow rises many times over as arteries widen'],
            ['icon' => 'zap', 'label' => 'Nerve control', 'value' => 'Parasympathetic nerves from spinal segments S2–S4'],
        ],
        'did_you_know' => 'An erection is a blood-flow event, not a muscle or a bone. Nerve signals relax the '
            .'smooth muscle in the arteries and erectile tissue, blood rushes into the corpora cavernosa, and '
            .'their tough outer coat squeezes the veins shut so the blood stays in. Because it depends on '
            .'healthy blood vessels, erection problems in middle age can be an early warning of heart disease.',
        'medical_importance' => 'Good daily hygiene prevents most infections of the glans and foreskin. The penis '
            .'is a common site of sexually transmitted infections, many of which can be prevented with condoms, '
            .'and the HPV vaccine protects boys as well as girls. A painful erection lasting more than four '
            .'hours, or sudden severe pain after an injury, is a medical emergency.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'glans-penis',
            'name' => 'Glans penis',
            'taTerm' => 'Glans penis',
            'node' => 'penis__glans-penis',
            'description' => 'The rounded, cone-shaped tip of the penis, formed by the expanded end of the corpus spongiosum.',
            'function' => 'Rich in sensory nerve endings. The urethra opens at its tip. In an uncircumcised '
                .'male it is covered by a fold of skin, the foreskin, which needs washing underneath.',
            'location' => 'At the free end of the penis.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-corpus-cavernosum',
            'name' => 'Right corpus cavernosum',
            'taTerm' => 'Corpus cavernosum penis',
            'node' => 'penis__right-corpus-cavernosum',
            'description' => 'One of the two large columns of erectile tissue, a sponge of blood-filled spaces inside a tough white coat.',
            'function' => 'Fills with blood during an erection and becomes rigid; it provides most of the firmness of the erect penis.',
            'location' => 'Along the upper right side of the shaft; at the root it is attached to the pubic arch as the right crus.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-corpus-cavernosum',
            'name' => 'Left corpus cavernosum',
            'taTerm' => 'Corpus cavernosum penis',
            'node' => 'penis__left-corpus-cavernosum',
            'description' => 'The left column of erectile tissue, lying side by side with the right one.',
            'function' => 'Fills with blood during an erection together with the right corpus cavernosum.',
            'location' => 'Along the upper left side of the shaft; at the root it is attached to the pubic arch as the left crus.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'corpus-spongiosum',
            'name' => 'Corpus spongiosum',
            'taTerm' => 'Corpus spongiosum penis',
            'node' => 'penis__corpus-spongiosum',
            'description' => 'The single, softer column of erectile tissue on the underside of the penis.',
            'function' => 'Surrounds and protects the urethra. It stays less rigid during an erection so the '
                .'urethra stays open for semen to pass.',
            'location' => 'Along the underside of the shaft, between the bulb at the root and the glans at the tip.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'bulb-of-penis',
            'name' => 'Bulb of penis',
            'taTerm' => 'Bulbus penis',
            'node' => 'penis__bulb-of-penis',
            'description' => 'The enlarged back end of the corpus spongiosum at the root of the penis.',
            'function' => 'The urethra enters the penis here. The bulbospongiosus muscle around it squeezes out '
                .'the last drops of urine and helps push semen out during ejaculation.',
            'location' => 'In the perineum, behind the scrotum and below the prostate.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'deep-dorsal-vein',
            'name' => 'Deep dorsal vein',
            'taTerm' => 'Vena dorsalis profunda penis',
            'node' => 'penis__deep-dorsal-vein',
            'description' => 'A single vein running along the midline of the upper surface, beneath the deep fascia.',
            'function' => 'Drains blood from the glans and the erectile tissue back towards the veins around the '
                .'prostate. During an erection its outflow is squeezed, keeping blood in.',
            'location' => 'On the top of the shaft, in the groove between the two corpora cavernosa.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'superficial-dorsal-veins',
            'name' => 'Superficial dorsal veins',
            'taTerm' => 'Venae dorsales superficiales penis',
            'node' => 'penis__superficial-dorsal-veins',
            'description' => 'Veins just under the skin on the upper surface of the penis.',
            'function' => 'Drain blood from the skin and foreskin into the veins of the groin.',
            'location' => 'Under the skin of the top of the shaft, outside the deep fascia.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'dorsal-arteries',
            'name' => 'Dorsal arteries',
            'taTerm' => 'Arteria dorsalis penis',
            'node' => 'penis__dorsal-arteries',
            'description' => 'A pair of arteries, branches of the internal pudendal arteries, running along the top of the shaft.',
            'function' => 'Supply oxygen-rich blood to the glans, the skin and the outer coat of the erectile columns.',
            'location' => 'On the top of the shaft, one on each side of the deep dorsal vein.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The penis has two jobs that share one tube, the urethra. Most of the time it is soft, '
            .'and the urethra inside the corpus spongiosum carries urine from the bladder to the tip of the '
            .'glans. The penis is made of three columns of spongy tissue full of tiny blood spaces. When '
            .'parasympathetic nerves from the lower spinal cord send a signal, a chemical messenger called '
            .'nitric oxide relaxes the smooth muscle in the arteries and in the walls of those spaces. Blood '
            .'pours in, the two corpora cavernosa swell against their tough white coat, and the swelling '
            .'squeezes the draining veins so the blood cannot easily leave. That is an erection. The corpus '
            .'spongiosum fills less firmly, so the urethra stays open. At ejaculation, sympathetic nerves and '
            .'muscles at the root push semen from the prostate region along the urethra. During ejaculation a '
            .'ring of muscle closes the bladder neck, so urine and semen never pass at the same time. '
            .'Afterwards the arteries narrow, blood drains away, and the penis softens again.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Daily washing', 'detail' => 'Wash the penis every day with warm water, gently pulling back the foreskin if you have one and rinsing underneath.'],
            ['icon' => 'layers', 'title' => 'Clean, dry underwear', 'detail' => 'Cotton underwear changed daily keeps the area dry and stops germs from growing.'],
            ['icon' => 'shield', 'title' => 'Condoms and the HPV vaccine', 'detail' => 'Protect against sexually transmitted infections, genital warts and HPV-related cancers.'],
            ['icon' => 'heart', 'title' => 'A healthy heart and blood vessels', 'detail' => 'Exercise, a balanced diet and not smoking keep the arteries that erections depend on healthy.'],
            ['icon' => 'stethoscope', 'title' => 'Checking for changes', 'detail' => 'See a doctor about sores, lumps, unusual discharge, pain or a foreskin that will not pull back in an adult.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Poor hygiene', 'detail' => 'Smegma and germs building up under the foreskin cause itching, redness and infection.'],
            ['icon' => 'dna', 'title' => 'Sexually transmitted infections', 'detail' => 'Chlamydia, gonorrhoea, herpes, syphilis, HPV and HIV can all be passed through unprotected sex.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Damages the small arteries, which can lead to erection problems later in life.'],
            ['icon' => 'activity', 'title' => 'Injury', 'detail' => 'A hard blow or bending of the erect penis can tear the erectile tissue and needs urgent care.'],
            ['icon' => 'weight', 'title' => 'Diabetes and obesity', 'detail' => 'High blood sugar damages nerves and vessels and makes infections of the glans more likely.'],
        ],
        'communication' => [
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Parasympathetic nerves from the sacral spinal cord tell my arteries to relax and open, starting an erection.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The heart pumps blood to me through the internal pudendal arteries; during an erection my inflow rises many times over.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'mechanical', 'message' => 'Urine from the bladder flows out through the urethra that runs inside my corpus spongiosum.'],
            ['partner' => 'Prostate gland', 'organ' => 'prostate-gland', 'channel' => 'mechanical', 'message' => 'At ejaculation the prostate and seminal vesicles send semen into the urethra, and my muscles push it out.'],
            ['partner' => 'Testes', 'organ' => 'testes', 'channel' => 'hormone', 'message' => 'Testosterone from the testes tells me to grow during puberty.'],
        ],
        'narration' => 'I am your penis. I have two quite different jobs, and I do both through one tube, the '
            .'urethra: most of the time I carry urine out of your body, and in adult life I can also carry '
            .'semen. I am built from three spongy columns full of tiny blood spaces. When your nerves send the '
            .'signal, blood rushes in and I become firm; afterwards it drains away. That means I depend on '
            .'healthy blood vessels, just like your heart does. Wash me gently every day, including under the '
            .'foreskin, protect me from infections, do not smoke, and see a doctor about any sore, lump or pain.',
        'daily_numbers' => [
            ['label' => 'Erectile columns', 'value' => '3'],
            ['label' => 'Blood flow in an erection', 'value' => 'Rises many times over'],
            ['label' => 'Adult urethra, bladder to tip', 'value' => 'About 18–20 cm long'],
            ['label' => 'Erections during a night’s sleep', 'value' => 'Usually 3–5, a normal sign of healthy nerves and vessels'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'balanitis',
            'name' => 'Balanitis',
            'category' => 'lifestyle',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'penis__glans-penis',
            'summary' => 'Inflammation of the glans, often together with the foreskin. The glans becomes red, '
                .'sore and itchy. It is common, especially in uncircumcised males, and usually clears quickly '
                .'with good hygiene and treatment.',
            'causes' => [
                'Not washing regularly under the foreskin',
                'Yeast or bacterial infection',
                'Irritation from strong soaps',
                'Poorly controlled diabetes',
            ],
            'signs' => [
                'Redness, swelling and soreness of the glans',
                'Itching',
                'A thick discharge or unpleasant smell under the foreskin',
            ],
            'prevention' => [
                'Wash daily with warm water, including under the foreskin, and dry gently',
                'Avoid strong or perfumed soaps on the genitals',
                'See a doctor if redness or discharge does not settle',
            ],
        ],
        [
            'slug' => 'sexually-transmitted-sores',
            'name' => 'Genital sores from STIs',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'Sexually transmitted infections such as herpes and syphilis can cause blisters or open '
                .'sores on the glans or shaft. Some are painful and some are not, and all need a doctor’s '
                .'diagnosis.',
            'causes' => [
                'Unprotected sexual contact with an infected person',
                'Herpes simplex virus or the syphilis bacterium',
            ],
            'signs' => [
                'Painful blisters that burst into small sores (herpes)',
                'A single firm, painless sore (early syphilis)',
                'Swollen glands in the groin',
            ],
            'prevention' => [
                'Use condoms every time',
                'Get tested and treated early, and make sure partners are treated too',
                'Avoid sexual contact while any sore is present',
            ],
        ],
        [
            'slug' => 'penile-fracture',
            'name' => 'Penile fracture',
            'category' => 'injury',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.65,
            'target_structure' => 'penis__right-corpus-cavernosum',
            'summary' => 'A tear in the tough coat around a corpus cavernosum when the erect penis is bent '
                .'forcefully. Blood escapes under the skin, and emergency surgery is usually needed to repair it.',
            'causes' => [
                'Forceful bending of the erect penis, for example during sex or rough handling',
            ],
            'signs' => [
                'A cracking or popping sound and sudden pain',
                'Immediate loss of the erection',
                'Rapid swelling and dark bruising',
            ],
            'prevention' => [
                'Avoid rough bending of the erect penis',
                'Go to hospital at once if it happens — early repair gives the best recovery',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'penis-structure-and-blood-flow',
            'title' => 'The Penis: Structure and Blood Flow',
            'description' => 'Find the erectile columns, the glans and the vessels of the penis, and learn how blood flow, nerves and hygiene keep it healthy.',
            'objective' => 'Identify the parts of the penis and explain how an erection happens and why the urethra stays open.',
            'difficulty' => DifficultyPreference::Intermediate,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The penis serves both the urinary and the reproductive systems through a single tube. In this lesson you find its three erectile columns and its vessels, and see how nerves and blood flow work together.',
                        'outcomes' => [
                            'Find the glans, both corpora cavernosa, the corpus spongiosum and the bulb.',
                            'Find the dorsal arteries and the deep and superficial dorsal veins.',
                            'Explain how an erection happens and why good hygiene matters.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The three columns',
                    'payload' => [
                        'instruction' => 'Find the two corpora cavernosa on the upper side and the corpus spongiosum below. Follow the corpus spongiosum back to the bulb at the root and forward to the glans at the tip.',
                        'structures' => ['right-corpus-cavernosum', 'left-corpus-cavernosum', 'corpus-spongiosum', 'bulb-of-penis', 'glans-penis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The blood vessels',
                    'payload' => [
                        'instruction' => 'Look along the top of the shaft. Find the deep dorsal vein in the midline, the dorsal arteries on either side of it, and the superficial dorsal veins under the skin.',
                        'structures' => ['deep-dorsal-vein', 'dorsal-arteries', 'superficial-dorsal-veins'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Nerves, blood and one shared tube',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'One tube, two jobs',
                                'body' => 'The urethra runs through the corpus spongiosum and opens at the tip of the glans. It carries urine, and in adults semen, but never both at once: a muscle ring at the bladder neck closes during ejaculation.',
                            ],
                            [
                                'heading' => 'How an erection happens',
                                'body' => 'Parasympathetic nerves from spinal segments S2–S4 release signals that relax smooth muscle in the arteries and erectile tissue. Blood fills the corpora cavernosa, and their tough coat presses on the veins so the blood stays in.',
                            ],
                            [
                                'heading' => 'Why the urethra stays open',
                                'body' => 'The corpus spongiosum has a thinner coat and fills less firmly, so the urethra inside it is not squeezed shut.',
                            ],
                            [
                                'heading' => 'Keeping healthy',
                                'body' => 'Wash daily with water, including under the foreskin. Condoms and the HPV vaccine prevent many infections. Because erections depend on healthy arteries, not smoking and staying active protect them for life.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the urethra',
                    'payload' => [
                        'instruction' => 'Select the parts in the order urine passes them on its way out: where the urethra enters the penis, the column it runs through, and the tip where it opens.',
                        'structures' => ['bulb-of-penis', 'corpus-spongiosum', 'glans-penis'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which erectile column of the penis contains the urethra?',
                        'reference' => 'penis-structure-and-blood-flow.corpus-spongiosum',
                    ],
                    'question' => [
                        'explanation' => 'The corpus spongiosum, on the underside, surrounds the urethra. It expands into the bulb at the root and the glans at the tip.',
                        'options' => [
                            ['value' => 'right-cavernosum', 'label' => 'The right corpus cavernosum'],
                            ['value' => 'left-cavernosum', 'label' => 'The left corpus cavernosum'],
                            ['value' => 'spongiosum', 'label' => 'The corpus spongiosum', 'correct' => true],
                            ['value' => 'dorsal-vein', 'label' => 'The deep dorsal vein'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Doctors say that erection problems in a man in his forties can be an early warning of heart disease. Using what you have learnt about how erections happen, explain why.',
                        'placeholder' => 'Think about what an erection needs from the arteries, and what happens to arteries in heart disease.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'penis.spatial.glans',
            'type' => 'spatial',
            'question' => 'Find the rounded tip of the penis, where the urethra opens.',
            'answer' => 'glans-penis',
            'difficulty' => 1,
            'explanation' => 'The glans is the expanded end of the corpus spongiosum. It is very sensitive and, in uncircumcised males, covered by the foreskin.',
            'metadata' => ['hint' => 'Look at the free end of the organ.'],
        ],
        [
            'key' => 'penis.spatial.corpus-spongiosum',
            'type' => 'spatial',
            'question' => 'Find the single column of erectile tissue on the underside that surrounds the urethra.',
            'answer' => 'corpus-spongiosum',
            'difficulty' => 2,
            'explanation' => 'The corpus spongiosum carries the urethra and stays softer during an erection so the urethra remains open.',
        ],
        [
            'key' => 'penis.spatial.right-corpus-cavernosum',
            'type' => 'spatial',
            'question' => 'Find the large erectile column on the upper right side of the shaft.',
            'answer' => 'right-corpus-cavernosum',
            'difficulty' => 2,
            'explanation' => 'The corpora cavernosa lie side by side on the upper side. They provide most of the firmness of an erection.',
        ],
        [
            'key' => 'penis.spatial.deep-dorsal-vein',
            'type' => 'spatial',
            'question' => 'Find the single midline vein on the top of the shaft that drains the erectile tissue.',
            'answer' => 'deep-dorsal-vein',
            'difficulty' => 3,
            'explanation' => 'The deep dorsal vein runs in the groove between the corpora cavernosa, with a dorsal artery on each side of it.',
            'metadata' => ['hint' => 'It lies between the two dorsal arteries.'],
        ],
        [
            'key' => 'penis.mcq.urethra-column',
            'type' => 'mcq',
            'question' => 'Through which structure does the urethra run inside the penis?',
            'difficulty' => 2,
            'explanation' => 'The corpus spongiosum surrounds the urethra along the underside of the penis.',
            'options' => [
                ['value' => 'spongiosum', 'label' => 'The corpus spongiosum', 'correct' => true],
                ['value' => 'cavernosa', 'label' => 'The corpora cavernosa'],
                ['value' => 'dorsal-artery', 'label' => 'The dorsal artery'],
                ['value' => 'superficial-vein', 'label' => 'The superficial dorsal vein'],
            ],
        ],
        [
            'key' => 'penis.mcq.erection-cause',
            'type' => 'mcq',
            'question' => 'What makes the penis firm during an erection?',
            'difficulty' => 1,
            'explanation' => 'Blood fills the spongy spaces of the erectile tissue and is held there. There is no bone in the human penis.',
            'options' => [
                ['value' => 'blood', 'label' => 'Blood filling the erectile tissue', 'correct' => true],
                ['value' => 'bone', 'label' => 'A bone that moves forward'],
                ['value' => 'air', 'label' => 'Air entering the tissue'],
                ['value' => 'urine', 'label' => 'Urine held in the urethra'],
            ],
        ],
        [
            'key' => 'penis.mcq.nerves',
            'type' => 'mcq',
            'question' => 'Which part of the nervous system starts an erection?',
            'difficulty' => 3,
            'explanation' => 'Parasympathetic nerves from spinal segments S2–S4 relax the smooth muscle of the arteries and erectile tissue. Sympathetic nerves mainly control ejaculation.',
            'options' => [
                ['value' => 'parasympathetic', 'label' => 'Parasympathetic nerves from the sacral spinal cord', 'correct' => true],
                ['value' => 'optic', 'label' => 'The optic nerve'],
                ['value' => 'vagus-heart', 'label' => 'The vagus nerve slowing the heart'],
                ['value' => 'facial', 'label' => 'The facial nerve'],
            ],
        ],
        [
            'key' => 'penis.mcq.hygiene',
            'type' => 'mcq',
            'question' => 'What is the best daily hygiene for the penis?',
            'difficulty' => 1,
            'explanation' => 'Washing every day with warm water, gently pulling back the foreskin if present and rinsing underneath, prevents smegma build-up and infection. Strong soaps can irritate.',
            'options' => [
                ['value' => 'water-daily', 'label' => 'Wash daily with warm water, including under the foreskin', 'correct' => true],
                ['value' => 'antiseptic', 'label' => 'Scrub with strong antiseptic twice a day'],
                ['value' => 'weekly', 'label' => 'Wash once a week'],
                ['value' => 'never-foreskin', 'label' => 'Never wash under the foreskin'],
            ],
        ],
        [
            'key' => 'penis.mcq.scenario-sore',
            'type' => 'mcq',
            'question' => 'Two weeks after unprotected sex, Tanvir, 20, notices a painless, firm sore on his glans. What should he do?',
            'difficulty' => 2,
            'explanation' => 'A painless firm sore after unprotected sex may be early syphilis, and other infections are possible too. He should see a doctor for testing and treatment, avoid sex until treated, and make sure partners are tested.',
            'options' => [
                ['value' => 'see-doctor', 'label' => 'See a doctor for STI testing and avoid sex until treated', 'correct' => true],
                ['value' => 'ignore', 'label' => 'Ignore it because it does not hurt'],
                ['value' => 'cream', 'label' => 'Put any cream on it and carry on'],
                ['value' => 'scrub', 'label' => 'Scrub it with soap until it goes'],
            ],
        ],
        [
            'key' => 'penis.mcq.scenario-priapism',
            'type' => 'mcq',
            'question' => 'A young man has had a painful erection for more than four hours that will not go down. What is the right action?',
            'difficulty' => 3,
            'explanation' => 'An erection lasting more than four hours (priapism) traps blood that loses its oxygen and can permanently damage the erectile tissue. It needs emergency treatment.',
            'options' => [
                ['value' => 'emergency', 'label' => 'Go to the hospital emergency department now', 'correct' => true],
                ['value' => 'sleep', 'label' => 'Sleep and wait until the morning'],
                ['value' => 'exercise', 'label' => 'Do hard exercise'],
                ['value' => 'nothing', 'label' => 'Nothing; it is always harmless'],
            ],
        ],
        [
            'key' => 'penis.short.corpora-cavernosa',
            'type' => 'short_answer',
            'question' => 'Name the two columns of erectile tissue on the upper side of the penis that provide most of its firmness.',
            'difficulty' => 2,
            'explanation' => 'The corpora cavernosa (singular: corpus cavernosum).',
            'metadata' => [
                'rubric' => ['accepted' => ['cavernos']],
            ],
        ],
        [
            'key' => 'penis.short.urethra',
            'type' => 'short_answer',
            'question' => 'Which tube inside the penis carries both urine and semen?',
            'difficulty' => 1,
            'explanation' => 'The urethra. It runs through the corpus spongiosum and opens at the tip of the glans.',
            'metadata' => [
                'rubric' => ['accepted' => ['urethra']],
            ],
        ],
    ],

];
