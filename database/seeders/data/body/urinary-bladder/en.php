<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Urinary bladder — English source (handover 19, contracts C2 and C4).
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the seven A1-MAP-VISCERA wrote into
| public/models/bp3d/organs/urinary-bladder.glb. They are illustrative surface
| regions of the single BodyParts3D bladder element (an empty, squat bladder);
| the urethra is not part of this model.
*/

return [

    'organ' => [
        'name' => 'Urinary Bladder',
        'scientific_name' => 'Vesica urinaria',
        'system' => 'urinary',
        'tagline' => 'The body’s stretchy storage tank',
        'description' => 'A hollow, muscular bag low in the pelvis that stores the urine made by the kidneys and empties it '
            .'through the urethra when the time is right. Its wall stretches from a flat, empty shape to a rounded balloon '
            .'holding about half a litre.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'In the pelvis, just behind the pubic bones'],
            ['icon' => 'ruler', 'label' => 'Comfortable capacity', 'value' => 'About 400–600 mL in an adult'],
            ['icon' => 'clock', 'label' => 'First urge', 'value' => 'Usually felt at around 150–200 mL'],
            ['icon' => 'activity', 'label' => 'Emptied', 'value' => 'About 4–8 times a day'],
            ['icon' => 'layers', 'label' => 'Wall muscle', 'value' => 'The detrusor: interwoven layers of smooth muscle'],
            ['icon' => 'shield', 'label' => 'Lining', 'value' => 'Urothelium, a stretchy, waterproof lining that stops urine seeping back into the body'],
        ],
        'did_you_know' => 'The lining of the bladder is one of the most waterproof surfaces in the body. Its surface cells '
            .'are shaped like umbrellas and flatten out as the bladder fills, so the same cells cover a much larger area '
            .'without letting urine leak back into the blood.',
        'medical_importance' => 'Urinary tract infections are among the most common infections of all, especially in girls '
            .'and women, whose urethra is short. Blood in the urine must always be checked, even if it happens once and '
            .'without pain, because it can be the first sign of bladder cancer, which is strongly linked to smoking. In '
            .'older men an enlarged prostate can block the outlet so the bladder cannot empty, and nerve problems — from a '
            .'spinal cord injury or long-standing diabetes — can upset bladder control at any age.',
        'accent_color' => '#b9a24a',
    ],

    'structures' => [
        [
            'slug' => 'apex',
            'name' => 'Apex',
            'taTerm' => 'Apex vesicae',
            'node' => 'urinary-bladder__apex',
            'description' => 'The pointed front-top tip of the bladder.',
            'function' => 'Anchors the bladder. A fibrous cord, the median umbilical ligament, runs from here up to the navel; '
                .'it is the remains of the urachus, a tube that drained the bladder before birth.',
            'location' => 'At the top front of the bladder, just behind the upper edge of the pubic symphysis, the joint between the two pubic bones.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'body',
            'name' => 'Body (superior surface)',
            'taTerm' => 'Corpus vesicae',
            'node' => 'urinary-bladder__body',
            'description' => 'The main part of the bladder, between the apex and the base, whose upper surface is covered by peritoneum.',
            'function' => 'Stretches the most as urine collects. Its muscular wall, the detrusor, stays relaxed while the bladder '
                .'fills and contracts strongly to empty it.',
            'location' => 'The upper surface, which rises out of the pelvis into the lower abdomen as the bladder fills. Loops of '
                .'small intestine rest on it, and in females the uterus leans over it.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'fundus',
            'name' => 'Fundus (base)',
            'taTerm' => 'Fundus vesicae',
            'node' => 'urinary-bladder__fundus',
            'description' => 'The back wall of the bladder, facing backwards and down.',
            'function' => 'Receives the two ureters. They pass through the wall at a slant, so rising pressure in the bladder '
                .'squeezes them shut and urine cannot flow back towards the kidneys.',
            'location' => 'At the back of the bladder: in front of the rectum in males, and in front of the vagina and cervix in females.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'trigone',
            'name' => 'Trigone',
            'taTerm' => 'Trigonum vesicae',
            'node' => 'urinary-bladder__trigone',
            'description' => 'A smooth triangle on the inside of the base, marked out by the two ureter openings and the opening of the urethra.',
            'function' => 'Unlike the rest of the lining, it stays smooth and never folds. It is very sensitive to stretch, helps '
                .'signal that the bladder is full, and funnels urine towards the urethra.',
            'location' => 'Inside the lower back part of the bladder, between the openings of the two ureters above and the internal urethral opening below.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'neck',
            'name' => 'Neck',
            'taTerm' => 'Cervix vesicae',
            'node' => 'urinary-bladder__neck',
            'description' => 'The funnel-shaped lowest part of the bladder, where it leads into the urethra.',
            'function' => 'Holds the internal urethral sphincter, a ring of smooth muscle that stays closed automatically while '
                .'the bladder fills. In males it also stops semen entering the bladder during ejaculation.',
            'location' => 'At the bottom of the bladder, resting on the prostate gland in males and on the pelvic floor muscles in females.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-inferolateral-surface',
            'name' => 'Right inferolateral surface',
            'taTerm' => 'Facies inferolateralis',
            'node' => 'urinary-bladder__right-inferolateral-surface',
            'description' => 'The right side of the bladder, facing downwards and outwards.',
            'function' => 'Rests against the pelvic floor and the side wall of the pelvis, which support the bladder and let it expand sideways as it fills.',
            'location' => 'On the right side of the bladder, against the levator ani and obturator internus muscles, separated from '
                .'the pubic bone in front by a fat-filled space.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-inferolateral-surface',
            'name' => 'Left inferolateral surface',
            'taTerm' => 'Facies inferolateralis',
            'node' => 'urinary-bladder__left-inferolateral-surface',
            'description' => 'The left side of the bladder, facing downwards and outwards.',
            'function' => 'Rests against the pelvic floor and the side wall of the pelvis. The side walls are where bladder tumours most often begin.',
            'location' => 'On the left side of the bladder, against the levator ani and obturator internus muscles, separated from '
                .'the pubic bone in front by a fat-filled space.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'Urine from the kidneys trickles down the two ureters in small squirts, pushed by peristalsis, and '
            .'enters the bladder through slanted tunnels in its back wall. While the bladder fills, its muscular wall, the '
            .'detrusor, stays relaxed and its folded lining smooths out, so the pressure inside hardly rises. Two sphincters '
            .'keep the outlet shut: the internal sphincter at the neck, which works automatically, and the external sphincter '
            .'around the urethra, a ring of skeletal muscle that you control. Stretch sensors in the wall send messages along '
            .'nerves to the spinal cord and brain. At around 150–200 millilitres you first notice the bladder; at about 400 '
            .'the urge becomes strong. Your brain holds everything back until you reach a toilet. Then a centre in the '
            .'brainstem, in the pons, gives the signal: the detrusor contracts, both sphincters relax, and the bladder empties '
            .'through the urethra, almost completely, in well under a minute. Then the quiet filling begins again.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Drinking regularly makes pale, dilute urine that flushes germs out before they can multiply.'],
            ['icon' => 'clock', 'title' => 'Going when you need to', 'detail' => 'Emptying when you feel the urge, rather than holding on for hours, stops germs building up and the wall over-stretching.'],
            ['icon' => 'heart', 'title' => 'Good hygiene', 'detail' => 'Wiping from front to back and keeping the genital area clean keeps bowel germs away from the urethra.'],
            ['icon' => 'activity', 'title' => 'A strong pelvic floor', 'detail' => 'Exercises that tighten the pelvic floor muscles help the external sphincter hold urine, especially after childbirth and in older age.'],
            ['icon' => 'weight', 'title' => 'Fibre and a regular bowel', 'detail' => 'A full, constipated bowel presses on the bladder and stops it emptying well; fruit, vegetables and water keep things moving.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Cancer-causing chemicals from tobacco are filtered into the urine and sit against the lining for hours, making smoking the biggest cause of bladder cancer.'],
            ['icon' => 'alert', 'title' => 'Holding on too long', 'detail' => 'Regularly putting off going over-stretches the wall and gives bacteria time to grow.'],
            ['icon' => 'x-circle', 'title' => 'Not drinking enough', 'detail' => 'Dark, concentrated urine irritates the lining and makes infections and stones more likely.'],
            ['icon' => 'dna', 'title' => 'Infection', 'detail' => 'Bacteria from the bowel, such as E. coli, can climb the urethra and infect the bladder.'],
            ['icon' => 'zap', 'title' => 'Too much caffeine and alcohol', 'detail' => 'Large amounts of strong tea, coffee, energy drinks and alcohol irritate the bladder and make it feel full sooner.'],
        ],
        'communication' => [
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'mechanical', 'message' => 'The kidneys send urine down the ureters in small peristaltic squirts, a few every minute, filling me drop by drop day and night.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'When I stretch, I send signals up to the brain. The brain decides whether it is a good moment, and a centre in the pons tells me when to contract.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'Pelvic nerves from the lowest part of the spinal cord (S2–S4) carry the order that makes my detrusor muscle squeeze and my outlet relax.'],
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'At night the pituitary releases more ADH into the blood, so the kidneys make less, more concentrated urine and I can last until morning.'],
            ['partner' => 'Prostate gland', 'organ' => 'prostate-gland', 'channel' => 'mechanical', 'message' => 'In males the prostate wraps around the urethra just below my neck. If it enlarges with age, it squeezes my outlet and I have to push harder to empty.'],
        ],
        'narration' => 'I am your urinary bladder, a stretchy muscular bag sitting low in your pelvis, just behind your pubic '
            .'bone. Day and night your kidneys send urine down to me, and I quietly expand to hold it — up to about half a '
            .'litre — without letting the pressure rise. When I am getting full, I send a message up to your brain, and it '
            .'is your brain, not me, that decides when the time is right. Then my muscular wall squeezes, my exits open, and '
            .'I empty in well under a minute. Help me stay healthy: drink enough water to keep your urine pale, go when you '
            .'feel the urge instead of holding on for hours, and never start smoking.',
        'daily_numbers' => [
            ['label' => 'Urine stored and emptied', 'value' => 'About 1–2 litres a day'],
            ['label' => 'Times emptied', 'value' => 'About 4–8 a day'],
            ['label' => 'Time to empty a full bladder', 'value' => 'About 20–30 seconds'],
            ['label' => 'Urine left behind after emptying', 'value' => 'Normally less than 50 mL'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'cystitis',
            'name' => 'Cystitis (bladder infection)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Inflammation of the bladder lining, usually caused by bacteria from the bowel that travel up the '
                .'urethra. It is much more common in girls and women, whose urethra is only about 4 cm long.',
            'causes' => [
                'Bacteria such as E. coli entering through the urethra',
                'Not drinking enough, or holding urine for a long time',
                'Wiping from back to front after using the toilet',
                'Sexual activity, pregnancy, a urinary catheter or diabetes',
            ],
            'signs' => [
                'Burning or stinging when passing urine',
                'Needing to go often and urgently, but passing only a little',
                'Cloudy, strong-smelling or blood-stained urine',
                'Pain low in the abdomen; fever or back pain can mean the infection has reached the kidneys',
            ],
            'prevention' => [
                'Drink enough water to keep your urine pale',
                'Go when you feel the urge, and empty fully',
                'Wipe from front to back',
                'See a doctor if symptoms last more than a day or two, or come with fever',
            ],
        ],
        [
            'slug' => 'bladder-stones',
            'name' => 'Bladder stones',
            'category' => 'disease',
            'visual_preset' => 'stones',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Hard lumps of minerals that form inside the bladder when urine is concentrated or does not drain '
                .'completely. They collect in the lowest part, the base, where they irritate the lining or block the outlet.',
            'causes' => [
                'Urine left behind after emptying, often because of an enlarged prostate in older men',
                'Not drinking enough water',
                'Long-lasting or repeated infections',
                'In young children in some low-income regions, a diet low in fluids and protein',
            ],
            'signs' => [
                'Pain low in the abdomen or along the urethra',
                'A stream of urine that stops suddenly in the middle',
                'Blood in the urine',
                'Needing to go often, especially at night',
            ],
            'prevention' => [
                'Drink plenty of water every day',
                'Get problems such as a weak stream checked and treated early',
                'Finish the full course of treatment for a urine infection',
            ],
        ],
        [
            'slug' => 'bladder-cancer',
            'name' => 'Bladder cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'urinary-bladder__left-inferolateral-surface',
            'summary' => 'A malignant growth that starts in the bladder lining, most often on its side walls. It is several '
                .'times more common in smokers, because cancer-causing chemicals from tobacco collect in the urine. Found '
                .'early, it can often be treated successfully.',
            'causes' => [
                'Smoking — the main cause',
                'Long-term contact with certain industrial dyes and chemicals, for example in rubber, leather and dye work',
                'Older age',
                'Long-lasting bladder inflammation, including schistosomiasis infection in some countries',
            ],
            'signs' => [
                'Blood in the urine, often painless — the most common first sign',
                'Needing to go often or urgently',
                'Pain or burning when passing urine',
            ],
            'prevention' => [
                'Do not smoke, and help others to quit',
                'Follow safety rules and wear protection when working with chemicals and dyes',
                'Always see a doctor about blood in the urine, even if it happens only once',
            ],
        ],
        [
            'slug' => 'urinary-retention',
            'name' => 'Overstretched bladder (urinary retention)',
            'category' => 'ageing',
            'visual_preset' => 'enlargement',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'When the bladder cannot empty properly, urine builds up and the bladder swells far beyond its usual '
                .'size. In older men the usual cause is an enlarged prostate squeezing the outlet; over the years the wall '
                .'thickens, then weakens.',
            'causes' => [
                'An enlarged prostate in older men',
                'Nerve damage from diabetes, a spinal injury or some operations',
                'Some medicines, such as certain cold remedies and antidepressants',
                'Severe constipation pressing on the outlet',
            ],
            'signs' => [
                'A weak or interrupted stream, and difficulty getting started',
                'A feeling that the bladder has not emptied',
                'Getting up many times at night to pass urine',
                'Suddenly being unable to pass urine at all, with a painful swelling low in the abdomen — an emergency',
            ],
            'prevention' => [
                'Older men should see a doctor early about a weak stream or night-time urination',
                'Avoid constipation with fibre and water',
                'Check with a doctor or pharmacist whether a medicine can affect the bladder',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'urinary-bladder-fill-hold-empty',
            'title' => 'The Urinary Bladder: Fill, Hold, Empty',
            'description' => 'Explore the parts of the bladder and follow how it fills quietly, tells the brain when it is full, and empties under your control.',
            'objective' => 'Identify the regions of the bladder and explain how muscles and nerves control filling and emptying.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The bladder does two opposite jobs: for hours it must relax and hold, and then, in less than a minute, it must squeeze and empty. Muscles, sphincters and nerves share out the work.',
                        'outcomes' => [
                            'Find the apex, body, fundus, trigone, neck and the two inferolateral surfaces.',
                            'Explain how the bladder fills without the pressure rising.',
                            'Describe the nerve messages that let you decide when to empty it.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The outside of the bladder',
                    'payload' => [
                        'instruction' => 'Rotate the bladder so you look at it from the front and above. Find the pointed apex at the front, the body on top, and the right and left inferolateral surfaces on each side.',
                        'structures' => ['apex', 'body', 'right-inferolateral-surface', 'left-inferolateral-surface'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The base and the exit',
                    'payload' => [
                        'instruction' => 'Turn the bladder to look at it from behind and below. Find the fundus, where the ureters enter, the smooth trigone inside the base, and the neck that leads into the urethra.',
                        'structures' => ['fundus', 'trigone', 'neck'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Fill, hold, empty',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Filling quietly',
                                'body' => 'Urine arrives from the ureters in small squirts. The detrusor muscle relaxes and the folded lining flattens, so the bladder can take in several hundred millilitres while the pressure inside hardly changes.',
                            ],
                            [
                                'heading' => 'Keeping the door shut',
                                'body' => 'Two sphincters hold urine in. The internal sphincter at the neck is smooth muscle and works automatically. The external sphincter around the urethra is skeletal muscle, supported by the pelvic floor, and you control it.',
                            ],
                            [
                                'heading' => 'The message to the brain',
                                'body' => 'Stretch sensors in the wall send signals up the spinal cord. At about 150–200 mL you first notice the bladder, and at about 400 mL the urge becomes strong. Your brain keeps the external sphincter closed until the time and place are right.',
                            ],
                            [
                                'heading' => 'Emptying',
                                'body' => 'When you decide to go, a centre in the pons coordinates everything: nerves from the lowest part of the spinal cord make the detrusor contract, both sphincters relax, and the bladder empties almost completely in well under a minute.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow a drop of urine',
                    'payload' => [
                        'instruction' => 'Select the regions in the order a drop of urine meets them: first the base where the ureters enter, then the smooth triangle inside, then the neck that leads to the urethra.',
                        'structures' => ['fundus', 'trigone', 'neck'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which muscle in the wall of the bladder contracts to push urine out?',
                        'reference' => 'urinary-bladder-fill-hold-empty.detrusor',
                    ],
                    'question' => [
                        'explanation' => 'The detrusor, the smooth muscle of the bladder wall. It stays relaxed while the bladder fills and contracts to empty it, while the sphincters relax to open the way out.',
                        'options' => [
                            ['value' => 'external-sphincter', 'label' => 'The external urethral sphincter'],
                            ['value' => 'diaphragm', 'label' => 'The diaphragm'],
                            ['value' => 'detrusor', 'label' => 'The detrusor muscle', 'correct' => true],
                            ['value' => 'rectus-abdominis', 'label' => 'The rectus abdominis'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'After a spinal cord injury in the upper back, a person may find that the bladder empties on its own, without warning. Using what you know about the nerve pathway between the bladder, the spinal cord and the brain, suggest why this happens.',
                        'placeholder' => 'Which messages can still travel, and which can no longer reach the brain?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'urinary-bladder.spatial.trigone',
            'type' => 'spatial',
            'question' => 'Find the smooth triangular area inside the base of the bladder, between the openings of the two ureters and the urethra.',
            'answer' => 'trigone',
            'difficulty' => 2,
            'explanation' => 'The trigone is the one part of the lining that never folds. Its three corners are the two ureter openings and the internal urethral opening.',
            'metadata' => ['hint' => 'Look low down at the back of the bladder, on the inside.'],
        ],
        [
            'key' => 'urinary-bladder.spatial.apex',
            'type' => 'spatial',
            'question' => 'Find the front-top tip of the bladder, from which a ligament runs up towards the navel.',
            'answer' => 'apex',
            'difficulty' => 2,
            'explanation' => 'The apex points forward, behind the top of the pubic symphysis. The median umbilical ligament, a remnant of the urachus, runs from it to the navel.',
        ],
        [
            'key' => 'urinary-bladder.spatial.neck',
            'type' => 'spatial',
            'question' => 'Find the lowest, funnel-shaped part of the bladder, which leads into the urethra.',
            'answer' => 'neck',
            'difficulty' => 1,
            'explanation' => 'The neck is the bladder’s outlet. Its internal sphincter stays closed automatically while the bladder fills.',
        ],
        [
            'key' => 'urinary-bladder.spatial.fundus',
            'type' => 'spatial',
            'question' => 'Find the back wall of the bladder, where the ureters enter, which lies in front of the rectum in males.',
            'answer' => 'fundus',
            'difficulty' => 3,
            'explanation' => 'The fundus, or base, faces backwards. The ureters pass through it at a slant, so that pressure in a full bladder closes them like valves.',
            'metadata' => ['hint' => 'It faces backwards, away from the pubic bones.'],
        ],
        [
            'key' => 'urinary-bladder.mcq.job',
            'type' => 'mcq',
            'question' => 'What is the main job of the urinary bladder?',
            'difficulty' => 1,
            'explanation' => 'The bladder stores urine and empties it when it is convenient. The kidneys filter the blood and make the urine; the bladder does not change it.',
            'options' => [
                ['value' => 'filter', 'label' => 'To filter the blood and make urine'],
                ['value' => 'store', 'label' => 'To store urine until it is convenient to empty it', 'correct' => true],
                ['value' => 'adh', 'label' => 'To make the hormone ADH'],
                ['value' => 'absorb', 'label' => 'To absorb water back into the blood'],
            ],
        ],
        [
            'key' => 'urinary-bladder.mcq.lining',
            'type' => 'mcq',
            'question' => 'Which lining lets the bladder wall stretch a great deal without letting urine leak back into the body?',
            'difficulty' => 2,
            'explanation' => 'The urothelium (transitional epithelium). Its umbrella-shaped surface cells flatten out as the bladder fills and form a waterproof barrier.',
            'options' => [
                ['value' => 'ciliated', 'label' => 'Ciliated epithelium, like the airways'],
                ['value' => 'keratinised', 'label' => 'Keratinised epithelium, like the skin'],
                ['value' => 'urothelium', 'label' => 'Urothelium (transitional epithelium)', 'correct' => true],
                ['value' => 'cardiac', 'label' => 'Cardiac muscle'],
            ],
        ],
        [
            'key' => 'urinary-bladder.mcq.female-uti',
            'type' => 'mcq',
            'question' => 'Why do bladder infections happen much more often in girls and women than in boys and men?',
            'difficulty' => 2,
            'explanation' => 'The female urethra is only about 4 cm long, compared with about 20 cm in males, and its opening is close to the anus, so bowel bacteria reach the bladder more easily.',
            'options' => [
                ['value' => 'short-urethra', 'label' => 'The female urethra is much shorter, so bacteria reach the bladder more easily', 'correct' => true],
                ['value' => 'less-water', 'label' => 'Females always drink less water'],
                ['value' => 'no-sphincters', 'label' => 'The female bladder has no sphincters'],
                ['value' => 'acid-urine', 'label' => 'Female kidneys make more acidic urine'],
            ],
        ],
        [
            'key' => 'urinary-bladder.mcq.voluntary',
            'type' => 'mcq',
            'question' => 'Which part of the bladder outlet can you control voluntarily?',
            'difficulty' => 3,
            'explanation' => 'The external urethral sphincter is skeletal muscle, supplied by the pudendal nerve, so you can tighten it at will. The internal sphincter and the detrusor are smooth muscle and work automatically.',
            'options' => [
                ['value' => 'internal', 'label' => 'The internal sphincter at the bladder neck'],
                ['value' => 'detrusor', 'label' => 'The detrusor muscle'],
                ['value' => 'external', 'label' => 'The external urethral sphincter, made of skeletal muscle', 'correct' => true],
                ['value' => 'trigone', 'label' => 'The trigone'],
            ],
        ],
        [
            'key' => 'urinary-bladder.mcq.scenario-uti',
            'type' => 'mcq',
            'question' => 'Mitu, 15, has a stinging pain when she passes urine and needs to go every half hour, but only a little comes out each time. She has no fever. What is the most likely cause?',
            'difficulty' => 2,
            'explanation' => 'These are the typical signs of cystitis, a bladder infection. She should drink plenty of water and see a doctor, who can test her urine and give treatment if needed. Fever or back pain would suggest the infection has spread to the kidneys.',
            'options' => [
                ['value' => 'cystitis', 'label' => 'A bladder infection (cystitis)', 'correct' => true],
                ['value' => 'too-much-water', 'label' => 'Drinking too much water'],
                ['value' => 'fracture', 'label' => 'A broken pelvic bone'],
                ['value' => 'adh', 'label' => 'Too much ADH from the pituitary'],
            ],
        ],
        [
            'key' => 'urinary-bladder.mcq.scenario-blood',
            'type' => 'mcq',
            'question' => 'Mr Rahman, 62, has smoked for 40 years. One morning his urine is red, with no pain at all, and the next day it looks normal again. What is the best advice?',
            'difficulty' => 3,
            'explanation' => 'Painless blood in the urine is the most common first sign of bladder cancer, and smoking is its biggest cause. Even a single episode needs to be checked by a doctor soon. Found early, bladder cancer is often curable.',
            'options' => [
                ['value' => 'ignore', 'label' => 'Ignore it, because there was no pain'],
                ['value' => 'drink-less', 'label' => 'Drink less water so it does not happen again'],
                ['value' => 'wait', 'label' => 'Wait a year to see whether it happens again'],
                ['value' => 'see-doctor', 'label' => 'See a doctor soon, because painless blood in the urine can be an early sign of bladder cancer', 'correct' => true],
            ],
        ],
        [
            'key' => 'urinary-bladder.short.urethra',
            'type' => 'short_answer',
            'question' => 'Through which tube does urine leave the bladder to pass out of the body?',
            'difficulty' => 1,
            'explanation' => 'The urethra. Take care not to mix it up with the ureters, which bring urine from the kidneys down to the bladder.',
            'metadata' => [
                'rubric' => ['accepted' => ['urethra']],
            ],
        ],
        [
            'key' => 'urinary-bladder.short.detrusor',
            'type' => 'short_answer',
            'question' => 'Name the smooth muscle in the bladder wall that contracts to empty it.',
            'difficulty' => 2,
            'explanation' => 'The detrusor muscle.',
            'metadata' => [
                'rubric' => ['accepted' => ['detrusor']],
            ],
        ],
    ],

];
