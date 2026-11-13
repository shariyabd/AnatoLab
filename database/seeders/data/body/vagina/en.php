<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Vagina — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/vagina.glb.
| The model is procedural and illustrative (register PRC-02); the description says so.
*/

return [

    'organ' => [
        'name' => 'Vagina',
        'scientific_name' => 'Vagina',
        'system' => 'reproductive',
        'tagline' => 'The self-cleaning passage',
        'description' => 'A stretchy, muscular canal about 7–10 cm long that runs upwards and backwards from '
            .'the vaginal opening to the cervix of the uterus. It carries menstrual flow out of the body, '
            .'receives the penis and sperm during intercourse, and stretches to become the birth canal. '
            .'The 3D model is an illustrative reconstruction built from standard adult measurements, not a '
            .'scan of a real body.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'In the pelvis, between the bladder and urethra in front and the rectum behind'],
            ['icon' => 'ruler', 'label' => 'Length', 'value' => 'About 7–10 cm, longer along the back wall than the front'],
            ['icon' => 'layers', 'label' => 'Wall', 'value' => 'A folded lining, a layer of smooth muscle and an outer fibrous coat'],
            ['icon' => 'droplet', 'label' => 'Acidity', 'value' => 'pH about 3.8–4.5, kept acidic by friendly lactobacilli'],
            ['icon' => 'shield', 'label' => 'Self-cleaning', 'value' => 'A small amount of clear or white discharge every day is normal and healthy'],
        ],
        'did_you_know' => 'The vagina cleans itself. Friendly bacteria called lactobacilli turn sugar stored in '
            .'the lining into lactic acid, keeping it about as acidic as tomato juice, which stops most harmful '
            .'germs from growing. Soaps, perfumes and washing inside upset this balance and make infections '
            .'more likely, not less.',
        'medical_importance' => 'Vaginal infections such as bacterial vaginosis and thrush are very common and '
            .'easily treated, but sexually transmitted infections such as chlamydia, gonorrhoea, herpes and HPV '
            .'can travel through the vagina to the cervix, uterus and tubes. Knowing what normal discharge '
            .'looks like helps a person notice changes early and see a doctor.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'vaginal-orifice',
            'name' => 'Vaginal orifice',
            'taTerm' => 'Ostium vaginae',
            'node' => 'vagina__vaginal-orifice',
            'description' => 'The external opening of the vagina, lying in the vestibule between the labia minora.',
            'function' => 'The way out for menstrual flow and a baby at birth. It may be partly surrounded by the '
                .'hymen, a thin fold of tissue whose shape varies greatly from person to person.',
            'location' => 'Behind the opening of the urethra and in front of the anus.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'anterior-wall',
            'name' => 'Anterior wall',
            'taTerm' => 'Paries anterior vaginae',
            'node' => 'vagina__anterior-wall',
            'description' => 'The front wall of the vagina, about 7.5 cm long and lined with transverse folds called rugae.',
            'function' => 'Its folds let the canal stretch. It supports the bladder and urethra, which lie directly in front of it.',
            'location' => 'The front side of the canal, pressed against the back of the bladder and urethra.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'posterior-wall',
            'name' => 'Posterior wall',
            'taTerm' => 'Paries posterior vaginae',
            'node' => 'vagina__posterior-wall',
            'description' => 'The back wall of the vagina, about 9 cm long — longer than the front wall.',
            'function' => 'Stretches greatly in childbirth. It separates the vagina from the rectum.',
            'location' => 'The back side of the canal, in front of the rectum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-lateral-wall',
            'name' => 'Right lateral wall',
            'taTerm' => null,
            'node' => 'vagina__right-lateral-wall',
            'description' => 'The right side of the canal, where the front and back walls meet.',
            'function' => 'Joins the front and back walls; the walls normally touch, giving the empty canal an H-shaped cross-section.',
            'location' => 'On the right side of the canal, next to the pelvic floor muscles.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-lateral-wall',
            'name' => 'Left lateral wall',
            'taTerm' => null,
            'node' => 'vagina__left-lateral-wall',
            'description' => 'The left side of the canal, where the front and back walls meet.',
            'function' => 'Joins the front and back walls and is supported by the muscles of the pelvic floor.',
            'location' => 'On the left side of the canal, next to the pelvic floor muscles.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'anterior-fornix',
            'name' => 'Anterior fornix',
            'taTerm' => 'Pars anterior fornicis vaginae',
            'node' => 'vagina__anterior-fornix',
            'description' => 'The shallow recess at the top of the vagina, in front of the cervix.',
            'function' => 'Part of the ring-shaped space around the cervix where it projects into the vagina.',
            'location' => 'At the top of the vagina, between the cervix and the bladder.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'posterior-fornix',
            'name' => 'Posterior fornix',
            'taTerm' => 'Pars posterior fornicis vaginae',
            'node' => 'vagina__posterior-fornix',
            'description' => 'The deepest recess at the top of the vagina, behind the cervix.',
            'function' => 'Semen pools here after intercourse, close to the cervix. It lies next to the lowest '
                .'point of the abdominal cavity.',
            'location' => 'At the top of the vagina, behind the cervix and in front of the rectum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'lateral-fornices',
            'name' => 'Lateral fornices',
            'taTerm' => 'Pars lateralis fornicis vaginae',
            'node' => 'vagina__lateral-fornices',
            'description' => 'The recesses on either side of the cervix at the top of the vagina.',
            'function' => 'Complete the ring around the cervix. The uterine arteries and the ureters pass close by, outside the wall.',
            'location' => 'At the top of the vagina, to the right and left of the cervix.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The vagina is a flexible tube of muscle whose walls usually rest against each '
            .'other. Its lining is folded into ridges called rugae, so it can stretch enormously — enough to '
            .'let a baby through — and then return to its usual size. From puberty, oestrogen from the '
            .'ovaries thickens the lining and fills its cells with a store of sugar called glycogen. Friendly '
            .'lactobacilli feed on that sugar and make lactic acid, which keeps the vagina acidic and holds '
            .'harmful bacteria and yeasts in check. Old cells and fluid leave as a small daily discharge that '
            .'changes a little through the cycle: thicker at some times, clear and stretchy around '
            .'ovulation. Each month menstrual flow passes out through it from the cervix. The vagina has no '
            .'glands of its own; moisture seeps through its walls and comes from the cervix. Its lower part '
            .'is rich in nerves, while its upper part near the cervix is much less sensitive.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Gentle washing with plain water', 'detail' => 'Wash only the outer genital area, once a day, with water or mild unscented soap; the inside cleans itself.'],
            ['icon' => 'layers', 'title' => 'Breathable, dry underwear', 'detail' => 'Cotton underwear changed daily keeps the area dry, which stops yeast from overgrowing.'],
            ['icon' => 'shield', 'title' => 'Protection from infections', 'detail' => 'Condoms and the HPV vaccine protect against sexually transmitted infections that enter through the vagina.'],
            ['icon' => 'check-circle', 'title' => 'Wiping from front to back', 'detail' => 'Keeps bacteria from the anus away from the vagina and urethra.'],
            ['icon' => 'stethoscope', 'title' => 'Check-ups for changes', 'detail' => 'Itching, soreness, a strong smell or a change in colour of discharge are reasons to see a doctor.'],
        ],
        'harms' => [
            ['icon' => 'x-circle', 'title' => 'Douching and scented products', 'detail' => 'Washing inside or using perfumed soaps and sprays kills the friendly lactobacilli and invites infection.'],
            ['icon' => 'dna', 'title' => 'Unprotected sex', 'detail' => 'Spreads chlamydia, gonorrhoea, herpes, HPV and HIV, which can harm the whole reproductive tract.'],
            ['icon' => 'alert', 'title' => 'Damp or tight clothing', 'detail' => 'Warm, moist conditions let the yeast that causes thrush multiply.'],
            ['icon' => 'weight', 'title' => 'Poorly controlled diabetes', 'detail' => 'Extra sugar in body fluids feeds yeast and makes infections come back.'],
        ],
        'communication' => [
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'hormone', 'message' => 'Oestrogen from the ovaries tells my lining to grow thick and store glycogen, the food my friendly bacteria need.'],
            ['partner' => 'Uterus', 'organ' => 'uterus', 'channel' => 'mechanical', 'message' => 'The cervix of the uterus opens into me, and I carry its menstrual flow — and one day perhaps a baby — to the outside.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'mechanical', 'message' => 'The bladder rests on my front wall and the urethra opens just in front of me, so germs can pass between us if hygiene is careless.'],
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'The pudendal nerve carries touch and pain from my lower part to the sacral spinal cord.'],
        ],
        'narration' => 'I am your vagina, a stretchy muscular passage that leads from the outside of your '
            .'body up to your uterus. Each month I carry your period out, and one day I may even stretch '
            .'wide enough to let a baby through, then return to my usual size. I look after myself: friendly '
            .'bacteria in my lining make a gentle acid that keeps harmful germs away, and the small amount of '
            .'discharge you notice is simply me cleaning up. Please do not wash inside me or use perfumed '
            .'products. Wear cotton underwear, protect me from infections, and see a doctor if anything '
            .'itches, hurts or smells unusual.',
        'daily_numbers' => [
            ['label' => 'Normal pH', 'value' => 'About 3.8–4.5'],
            ['label' => 'Length at rest', 'value' => 'About 7–10 cm'],
            ['label' => 'Normal daily discharge', 'value' => 'About 1–4 mL'],
            ['label' => 'Stretch during birth', 'value' => 'Wide enough for a baby’s head, about 10 cm'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'vaginitis',
            'name' => 'Vaginitis (thrush and bacterial vaginosis)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'Inflammation of the vaginal lining, most often from an overgrowth of yeast (thrush) or '
                .'of bacteria that replace the friendly lactobacilli (bacterial vaginosis). Both are common and '
                .'easily treated.',
            'causes' => [
                'Douching or perfumed washes that upset the natural balance',
                'Antibiotics taken for another illness, which can also kill lactobacilli',
                'Warm, damp clothing',
                'Poorly controlled diabetes',
            ],
            'signs' => [
                'Itching or soreness',
                'Thick white discharge (thrush) or thin grey discharge with a fishy smell (bacterial vaginosis)',
                'Burning when passing urine',
            ],
            'prevention' => [
                'Wash only the outside, with plain water',
                'Wear cotton underwear and change out of wet clothes quickly',
                'See a doctor or pharmacist for the right treatment rather than guessing',
            ],
        ],
        [
            'slug' => 'genital-herpes',
            'name' => 'Genital herpes',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.5,
            'target_structure' => 'vagina__vaginal-orifice',
            'summary' => 'A sexually transmitted infection with herpes simplex virus that causes painful blisters '
                .'which break into small sores around the vaginal opening and genital area. The virus stays in '
                .'nerves and can flare up again.',
            'causes' => [
                'Skin-to-skin sexual contact with someone who carries the virus, even without visible sores',
                'Oral sex with a person who has cold sores',
            ],
            'signs' => [
                'Tingling, then painful blisters or open sores',
                'Pain when passing urine',
                'Flu-like feelings during the first outbreak',
            ],
            'prevention' => [
                'Use condoms, and avoid sexual contact when sores are present',
                'See a doctor early; antiviral medicine shortens outbreaks',
            ],
        ],
        [
            'slug' => 'vaginal-atrophy',
            'name' => 'Vaginal atrophy',
            'category' => 'ageing',
            'visual_preset' => 'thinning',
            'intensity' => 0.5,
            'target_structure' => null,
            'summary' => 'After menopause, when oestrogen falls, the vaginal lining becomes thin, dry and less '
                .'elastic, and loses its protective acidity.',
            'causes' => [
                'Falling oestrogen after menopause',
                'Some medical treatments that lower oestrogen',
            ],
            'signs' => [
                'Dryness, itching or burning',
                'Discomfort during sex',
                'More frequent urinary infections',
            ],
            'prevention' => [
                'It is a natural change, but treatment can ease it',
                'Talk to a doctor about symptoms rather than putting up with them',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'vagina-structure-and-self-care',
            'title' => 'The Vagina: Structure and Self-Care',
            'description' => 'Find the walls, fornices and opening of the vagina and learn how it keeps itself clean and healthy.',
            'objective' => 'Identify the parts of the vagina and explain how lactobacilli, acidity and good hygiene protect it from infection.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The vagina is a muscular canal that looks after itself remarkably well. Knowing how it works helps you tell normal changes from signs of infection.',
                        'outcomes' => [
                            'Find the vaginal orifice, the four walls and the fornices around the cervix.',
                            'Explain how lactobacilli keep the vagina acidic.',
                            'Choose hygiene habits that help rather than harm.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The opening and the walls',
                    'payload' => [
                        'instruction' => 'Find the vaginal orifice at the bottom. Then find the anterior wall facing the bladder, the longer posterior wall facing the rectum, and the two lateral walls.',
                        'structures' => ['vaginal-orifice', 'anterior-wall', 'posterior-wall', 'right-lateral-wall', 'left-lateral-wall'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Around the cervix',
                    'payload' => [
                        'instruction' => 'Move to the top of the canal. Find the shallow anterior fornix, the deep posterior fornix and the lateral fornices that ring the cervix.',
                        'structures' => ['anterior-fornix', 'posterior-fornix', 'lateral-fornices'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'A passage that protects itself',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Built to stretch',
                                'body' => 'The walls normally touch. Folds called rugae and a layer of smooth muscle let the canal stretch widely in childbirth and then recover.',
                            ],
                            [
                                'heading' => 'Friendly bacteria',
                                'body' => 'From puberty, oestrogen fills the lining with glycogen. Lactobacilli turn it into lactic acid, keeping the pH at about 3.8–4.5, too acidic for most harmful germs.',
                            ],
                            [
                                'heading' => 'Normal discharge',
                                'body' => 'A little clear or white discharge each day is how the vagina cleans itself. It becomes clear and stretchy around ovulation. A strong smell, itching or a green or grey colour is not normal.',
                            ],
                            [
                                'heading' => 'Help, do not hinder',
                                'body' => 'Wash only the outside with water, wear cotton underwear, wipe from front to back, and use condoms. Douching and perfumed products destroy the protective balance.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'From outside to the cervix',
                    'payload' => [
                        'instruction' => 'Select the parts in order as you travel into the canal: start at the opening, move along the back wall, and finish in the deepest recess behind the cervix.',
                        'structures' => ['vaginal-orifice', 'posterior-wall', 'posterior-fornix'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'What keeps the healthy vagina acidic?',
                        'reference' => 'vagina-structure-and-self-care.lactobacilli',
                    ],
                    'question' => [
                        'explanation' => 'Lactobacilli, friendly bacteria in the vagina, turn glycogen from the lining into lactic acid. The acid keeps harmful bacteria and yeasts in check.',
                        'options' => [
                            ['value' => 'soap', 'label' => 'Washing inside with soap'],
                            ['value' => 'lactobacilli', 'label' => 'Lactic acid made by lactobacilli', 'correct' => true],
                            ['value' => 'urine', 'label' => 'Urine flowing through it'],
                            ['value' => 'stomach-acid', 'label' => 'Acid from the stomach'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A friend says she washes inside her vagina with scented soap every day to stay clean, but she keeps getting infections. Using what you have learnt, explain why, and what she could do instead.',
                        'placeholder' => 'Think about what soap does to the lactobacilli and the acidity.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'vagina.spatial.vaginal-orifice',
            'type' => 'spatial',
            'question' => 'Find the external opening of the vagina.',
            'answer' => 'vaginal-orifice',
            'difficulty' => 1,
            'explanation' => 'The vaginal orifice lies behind the opening of the urethra and in front of the anus.',
            'metadata' => ['hint' => 'Look at the lowest end of the canal.'],
        ],
        [
            'key' => 'vagina.spatial.posterior-fornix',
            'type' => 'spatial',
            'question' => 'Find the deepest recess at the top of the vagina, behind the cervix.',
            'answer' => 'posterior-fornix',
            'difficulty' => 2,
            'explanation' => 'The posterior fornix is the deepest part of the ring around the cervix. Semen pools here after intercourse.',
        ],
        [
            'key' => 'vagina.spatial.anterior-wall',
            'type' => 'spatial',
            'question' => 'Find the wall of the vagina that lies directly behind the bladder and urethra.',
            'answer' => 'anterior-wall',
            'difficulty' => 2,
            'explanation' => 'The anterior wall faces forwards, towards the bladder and urethra. It is shorter than the posterior wall.',
        ],
        [
            'key' => 'vagina.spatial.lateral-fornices',
            'type' => 'spatial',
            'question' => 'Find the recesses on either side of the cervix at the top of the vagina.',
            'answer' => 'lateral-fornices',
            'difficulty' => 3,
            'explanation' => 'The lateral fornices lie to the right and left of the cervix. The uterine arteries and ureters pass close by outside them.',
            'metadata' => ['hint' => 'Go to the top of the canal and look to the sides of the cervix.'],
        ],
        [
            'key' => 'vagina.mcq.lactobacilli',
            'type' => 'mcq',
            'question' => 'Which friendly bacteria keep the vagina healthy by making lactic acid?',
            'difficulty' => 2,
            'explanation' => 'Lactobacilli feed on glycogen in the lining and make lactic acid, which stops harmful germs from growing.',
            'options' => [
                ['value' => 'lactobacilli', 'label' => 'Lactobacilli', 'correct' => true],
                ['value' => 'e-coli', 'label' => 'E. coli'],
                ['value' => 'h-pylori', 'label' => 'Helicobacter pylori'],
                ['value' => 'tb', 'label' => 'Tuberculosis bacteria'],
            ],
        ],
        [
            'key' => 'vagina.mcq.ph',
            'type' => 'mcq',
            'question' => 'What is the normal pH of the vagina in a healthy teenager or adult before menopause?',
            'difficulty' => 3,
            'explanation' => 'About 3.8–4.5, which is moderately acidic. A higher pH is a sign that the lactobacilli have been replaced, as in bacterial vaginosis.',
            'options' => [
                ['value' => 'ph-1', 'label' => 'About 1–2'],
                ['value' => 'ph-4', 'label' => 'About 3.8–4.5', 'correct' => true],
                ['value' => 'ph-7', 'label' => 'About 7'],
                ['value' => 'ph-10', 'label' => 'About 10'],
            ],
        ],
        [
            'key' => 'vagina.mcq.functions',
            'type' => 'mcq',
            'question' => 'Which of these is a function of the vagina?',
            'difficulty' => 1,
            'explanation' => 'The vagina is the passage for menstrual flow and serves as the birth canal. Urine leaves through the urethra, a separate opening in front of it.',
            'options' => [
                ['value' => 'birth-canal', 'label' => 'It is the passage for menstrual flow and the birth canal', 'correct' => true],
                ['value' => 'urine', 'label' => 'It carries urine out of the body'],
                ['value' => 'eggs', 'label' => 'It makes egg cells'],
                ['value' => 'hormones', 'label' => 'It makes oestrogen'],
            ],
        ],
        [
            'key' => 'vagina.mcq.hygiene',
            'type' => 'mcq',
            'question' => 'Which is the healthiest way to keep the genital area clean?',
            'difficulty' => 1,
            'explanation' => 'Washing the outside with plain water or mild unscented soap is enough; the inside of the vagina cleans itself. Douching and perfumes upset its protective balance.',
            'options' => [
                ['value' => 'water-outside', 'label' => 'Wash the outside with plain water and wear cotton underwear', 'correct' => true],
                ['value' => 'douche-daily', 'label' => 'Wash inside the vagina every day'],
                ['value' => 'perfume', 'label' => 'Use perfumed sprays to stay fresh'],
                ['value' => 'antiseptic', 'label' => 'Use strong antiseptic inside'],
            ],
        ],
        [
            'key' => 'vagina.mcq.scenario-thrush',
            'type' => 'mcq',
            'question' => 'After finishing a course of antibiotics for a chest infection, Tania, 18, notices itching and a thick, white discharge. What is the most likely explanation?',
            'difficulty' => 2,
            'explanation' => 'Antibiotics can kill the protective lactobacilli, letting yeast overgrow and cause thrush. It is common and easily treated; a doctor or pharmacist can advise.',
            'options' => [
                ['value' => 'thrush', 'label' => 'A yeast infection (thrush) after the antibiotics disturbed the friendly bacteria', 'correct' => true],
                ['value' => 'cancer', 'label' => 'Cervical cancer'],
                ['value' => 'normal', 'label' => 'Normal discharge that needs no attention'],
                ['value' => 'pregnancy', 'label' => 'A sign of pregnancy'],
            ],
        ],
        [
            'key' => 'vagina.mcq.scenario-douching',
            'type' => 'mcq',
            'question' => 'A girl reads online that washing inside the vagina with antiseptic every day prevents infections. What should she know?',
            'difficulty' => 2,
            'explanation' => 'The opposite is true. Washing inside kills the lactobacilli that keep the vagina acidic, which makes infections such as bacterial vaginosis more likely.',
            'options' => [
                ['value' => 'more-infections', 'label' => 'It removes the friendly bacteria and makes infections more likely', 'correct' => true],
                ['value' => 'best-practice', 'label' => 'It is what doctors recommend'],
                ['value' => 'no-effect', 'label' => 'It has no effect at all'],
                ['value' => 'raises-oestrogen', 'label' => 'It raises oestrogen levels'],
            ],
        ],
        [
            'key' => 'vagina.short.lactobacilli',
            'type' => 'short_answer',
            'question' => 'Name the friendly bacteria that keep the vagina acidic.',
            'difficulty' => 2,
            'explanation' => 'Lactobacilli. They turn glycogen into lactic acid.',
            'metadata' => [
                'rubric' => ['accepted' => ['lactobacill', 'lactic acid bacteria', 'doderlein']],
            ],
        ],
        [
            'key' => 'vagina.short.cervix',
            'type' => 'short_answer',
            'question' => 'Which part of the uterus projects into the top of the vagina?',
            'difficulty' => 1,
            'explanation' => 'The cervix. The fornices form a ring-shaped recess around it.',
            'metadata' => [
                'rubric' => ['accepted' => ['cervix', 'cervical', 'neck of the uterus', 'neck of the womb']],
            ],
        ],
    ],

];
