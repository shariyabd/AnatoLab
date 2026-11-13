<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Testes — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/testes.glb
| (BodyParts3D testes and epididymides; the head/body/tail split is a region split).
*/

return [

    'organ' => [
        'name' => 'Testes',
        'scientific_name' => 'Testes',
        'system' => 'reproductive',
        'tagline' => 'The sperm and testosterone factory',
        'description' => 'A pair of oval glands, also called testicles, that hang outside the body in the '
            .'scrotum. From puberty they make millions of sperm every day and the hormone testosterone, '
            .'which drives the changes of male puberty. Along the back of each testis lies a coiled tube, '
            .'the epididymis, where sperm mature and are stored.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'In the scrotum, below the penis; the left usually hangs a little lower'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 4–5 cm long and 2.5–3 cm wide in an adult'],
            ['icon' => 'zap', 'label' => 'Temperature', 'value' => 'About 2–3 °C cooler than the body core, which sperm production needs'],
            ['icon' => 'dna', 'label' => 'Sperm made', 'value' => 'Roughly 100–200 million a day in a healthy adult'],
            ['icon' => 'heart-pulse', 'label' => 'Hormone', 'value' => 'Testosterone, made by Leydig cells between the sperm-making tubules'],
            ['icon' => 'clock', 'label' => 'Making one sperm', 'value' => 'About 2½ months, plus about 2 weeks maturing in the epididymis'],
        ],
        'did_you_know' => 'Each testis is packed with tightly coiled seminiferous tubules. Laid end to end, '
            .'the tubules of both testes would stretch for several hundred metres — and the epididymis on '
            .'each side, if uncoiled, would be about 6 metres long, all folded into a structure the length of '
            .'your thumb.',
        'medical_importance' => 'Testicular torsion, most common between the ages of 12 and 18, cuts off the '
            .'blood supply to a testis and must be operated on within hours to save it. Testicular cancer is '
            .'one of the most common cancers in young men aged 15–35, but it is highly curable when found '
            .'early — which is why regular self-examination matters.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'right-testis',
            'name' => 'Right testis',
            'taTerm' => 'Testis dexter',
            'node' => 'testes__right-testis',
            'description' => 'The right testicle: a firm, smooth, oval gland wrapped in a tough white capsule, the tunica albuginea.',
            'function' => 'Its seminiferous tubules make sperm, and the Leydig cells between them make testosterone.',
            'location' => 'In the right side of the scrotum, hanging from the right spermatic cord.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-testis',
            'name' => 'Left testis',
            'taTerm' => 'Testis sinister',
            'node' => 'testes__left-testis',
            'description' => 'The left testicle, the same shape and size as the right; it usually hangs slightly lower.',
            'function' => 'Makes sperm and testosterone, just like the right testis.',
            'location' => 'In the left side of the scrotum, hanging from the left spermatic cord.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'right-epididymis-head',
            'name' => 'Head of right epididymis',
            'taTerm' => 'Caput epididymidis',
            'node' => 'testes__right-epididymis-head',
            'description' => 'The rounded upper end of the right epididymis, capping the top of the testis.',
            'function' => 'Receives newly made sperm through a dozen or so small ducts leaving the testis and '
                .'reabsorbs much of the fluid they come in.',
            'location' => 'On the upper pole of the right testis, towards the back.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-epididymis-body',
            'name' => 'Body of right epididymis',
            'taTerm' => 'Corpus epididymidis',
            'node' => 'testes__right-epididymis-body',
            'description' => 'The narrow middle part of the right epididymis, a single tightly coiled tube.',
            'function' => 'Sperm spend days travelling through it, gaining the ability to swim and to fertilise an egg.',
            'location' => 'Along the back edge of the right testis.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-epididymis-tail',
            'name' => 'Tail of right epididymis',
            'taTerm' => 'Cauda epididymidis',
            'node' => 'testes__right-epididymis-tail',
            'description' => 'The lower end of the right epididymis, where the tube becomes thicker and straighter.',
            'function' => 'Stores mature sperm until ejaculation and continues upward as the ductus deferens. '
                .'Epididymitis usually starts here.',
            'location' => 'At the lower pole of the right testis, towards the back.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-epididymis-head',
            'name' => 'Head of left epididymis',
            'taTerm' => 'Caput epididymidis',
            'node' => 'testes__left-epididymis-head',
            'description' => 'The rounded upper end of the left epididymis.',
            'function' => 'Collects newly made sperm leaving the left testis.',
            'location' => 'On the upper pole of the left testis, towards the back.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-epididymis-body',
            'name' => 'Body of left epididymis',
            'taTerm' => 'Corpus epididymidis',
            'node' => 'testes__left-epididymis-body',
            'description' => 'The narrow middle part of the left epididymis.',
            'function' => 'Matures sperm as they pass slowly along its coiled tube.',
            'location' => 'Along the back edge of the left testis.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-epididymis-tail',
            'name' => 'Tail of left epididymis',
            'taTerm' => 'Cauda epididymidis',
            'node' => 'testes__left-epididymis-tail',
            'description' => 'The lower end of the left epididymis.',
            'function' => 'Stores mature sperm and leads into the left ductus deferens.',
            'location' => 'At the lower pole of the left testis, towards the back.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The testes sit in the scrotum, outside the body, because making sperm needs a '
            .'temperature about 2–3 °C below core. Muscles in the scrotum pull them closer to the body when '
            .'it is cold and let them hang lower when it is warm. From puberty, the pituitary gland sends two '
            .'hormone signals through the blood. LH tells the Leydig cells to make testosterone, which '
            .'deepens the voice, grows facial and body hair and builds muscle and bone. FSH, helped by that '
            .'testosterone, tells the Sertoli cells lining the seminiferous tubules to nurse developing sperm. '
            .'It takes about two and a half months to turn a stem cell into a sperm cell with a head '
            .'carrying DNA and a tail for swimming. New sperm drift into the epididymis, where over about two '
            .'weeks they learn to swim, and they wait in its tail. At ejaculation they are pushed along the '
            .'ductus deferens, mixed with fluid from the seminal vesicles and prostate, and leave through the '
            .'urethra in the penis.',
        'needs' => [
            ['icon' => 'shield', 'title' => 'Protection in sport', 'detail' => 'Supportive underwear, and a protective cup for cricket, hockey or martial arts, prevent painful injuries.'],
            ['icon' => 'check-circle', 'title' => 'Monthly self-examination', 'detail' => 'After a warm bath or shower, gently roll each testis between thumb and fingers and learn what is normal for you.'],
            ['icon' => 'zap', 'title' => 'Staying cool', 'detail' => 'Loose cotton underwear and not resting a hot laptop on the lap for long help keep sperm-making at the right temperature.'],
            ['icon' => 'heart', 'title' => 'A balanced diet', 'detail' => 'Fruit, vegetables, pulses, fish and nuts supply zinc, folate and antioxidants that healthy sperm need.'],
            ['icon' => 'stethoscope', 'title' => 'Vaccination and check-ups', 'detail' => 'The MMR vaccine prevents mumps, which can damage the testes after puberty; see a doctor about any lump, swelling or pain.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Anabolic steroids', 'detail' => 'Muscle-building steroids switch off the brain’s signals to the testes, so they shrink and stop making sperm.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Lowers sperm count and damages sperm DNA and movement.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol and drugs', 'detail' => 'Heavy drinking lowers testosterone and sperm production.'],
            ['icon' => 'dna', 'title' => 'Sexually transmitted infections', 'detail' => 'Chlamydia and gonorrhoea can spread to the epididymis, causing painful swelling and sometimes infertility.'],
            ['icon' => 'activity', 'title' => 'Injury', 'detail' => 'A hard blow can bruise or rupture a testis; severe pain after an injury needs a doctor straight away.'],
        ],
        'communication' => [
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'The pituitary sends LH through the blood telling me to make testosterone, and FSH telling me to make sperm.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'hormone', 'message' => 'My testosterone travels back to the hypothalamus, which slows the pituitary’s signals when there is enough.'],
            ['partner' => 'Prostate gland', 'organ' => 'prostate-gland', 'channel' => 'mechanical', 'message' => 'At ejaculation my sperm travel up the ductus deferens to meet fluid from the seminal vesicles and prostate, forming semen.'],
            ['partner' => 'Muscles and bones', 'organ' => null, 'channel' => 'hormone', 'message' => 'My testosterone tells muscles to grow and bones to become larger and denser during puberty.'],
            ['partner' => 'Skin', 'organ' => 'skin', 'channel' => 'hormone', 'message' => 'Testosterone tells the oil glands of the skin to work harder, which is why acne is common in puberty.'],
        ],
        'narration' => 'I am one of your testes, and my partner hangs beside me in your scrotum. We live '
            .'outside your body on purpose: making sperm needs a place a few degrees cooler than inside. From '
            .'puberty I have been busy, making millions of sperm every day and the hormone testosterone, which '
            .'deepened your voice and helped build your muscles. My sperm grow up slowly in the coiled '
            .'epididymis behind me before they are ready. Protect me during sport, say no to steroids and '
            .'smoking, and once a month after a warm shower, check me gently for any lump or change, and '
            .'tell a doctor if you find one.',
        'daily_numbers' => [
            ['label' => 'Sperm made each day', 'value' => 'About 100–200 million'],
            ['label' => 'Temperature below core', 'value' => 'About 2–3 °C'],
            ['label' => 'Length of each epididymis, uncoiled', 'value' => 'About 6 metres'],
            ['label' => 'Time to make one sperm', 'value' => 'About 64–74 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'testicular-torsion',
            'name' => 'Testicular torsion',
            'category' => 'injury',
            'visual_preset' => 'swelling',
            'intensity' => 0.7,
            'target_structure' => 'testes__left-testis',
            'summary' => 'The testis twists on its spermatic cord, cutting off its own blood supply. It swells, '
                .'becomes very painful and can die within about six hours, so it is a surgical emergency. It '
                .'is most common in teenagers.',
            'causes' => [
                'A testis that is not firmly anchored inside the scrotum, often present from birth',
                'Sudden movement, exercise, injury or even sleep',
            ],
            'signs' => [
                'Sudden, severe pain in one testis',
                'Swelling of one side of the scrotum',
                'Pain in the lower abdomen, nausea and vomiting',
                'The testis sitting higher than usual',
            ],
            'prevention' => [
                'It cannot always be prevented',
                'Go to hospital immediately for sudden testicular pain — do not wait to see if it passes',
                'Surgery to fix both testes in place stops it happening again',
            ],
        ],
        [
            'slug' => 'testicular-cancer',
            'name' => 'Testicular cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.5,
            'target_structure' => 'testes__right-testis',
            'summary' => 'A cancer that usually starts in the sperm-making cells and forms a hard, often painless '
                .'lump in the testis. It mostly affects young men aged 15–35 and is cured in the great majority '
                .'of cases when found early.',
            'causes' => [
                'A testis that did not descend into the scrotum in childhood',
                'A family history of testicular cancer',
                'Having had cancer in the other testis',
            ],
            'signs' => [
                'A painless lump or swelling in one testis',
                'A feeling of heaviness in the scrotum',
                'A dull ache in the lower abdomen or groin',
            ],
            'prevention' => [
                'Check your testes once a month and learn what is normal',
                'See a doctor promptly about any new lump — most lumps are not cancer, but all need checking',
                'Make sure an undescended testis in a baby is treated early',
            ],
        ],
        [
            'slug' => 'epididymitis',
            'name' => 'Epididymitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => 'testes__right-epididymis-tail',
            'summary' => 'Infection and inflammation of the epididymis, usually beginning at its tail. The back '
                .'of the testis becomes swollen, hot and tender over a day or two.',
            'causes' => [
                'Sexually transmitted infections such as chlamydia and gonorrhoea in young men',
                'Urinary tract infections that spread down the ductus deferens',
                'Mumps',
            ],
            'signs' => [
                'Pain and swelling that build up over hours or days',
                'Redness and warmth of the scrotum',
                'Fever, or burning when passing urine',
            ],
            'prevention' => [
                'Use condoms and get tested for STIs',
                'Finish the full course of antibiotics if prescribed',
                'See a doctor quickly, because sudden pain may be torsion instead',
            ],
        ],
        [
            'slug' => 'mumps-orchitis',
            'name' => 'Mumps orchitis and testicular atrophy',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.5,
            'target_structure' => 'testes__right-testis',
            'summary' => 'The mumps virus can inflame one or both testes after puberty. As the swelling settles, '
                .'the damaged testis may shrink and make fewer sperm.',
            'causes' => [
                'Mumps infection in a teenager or adult who is not vaccinated',
            ],
            'signs' => [
                'Painful swelling of one or both testes a few days after swollen cheeks from mumps',
                'Fever and tiredness',
                'Later, a smaller, softer testis',
            ],
            'prevention' => [
                'Get two doses of the MMR (measles, mumps and rubella) vaccine',
                'Rest and see a doctor if a testis swells during mumps',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'testes-sperm-and-testosterone',
            'title' => 'The Testes: Sperm and Testosterone',
            'description' => 'Find the testes and the three parts of each epididymis, and follow a sperm from where it is made to where it waits.',
            'objective' => 'Identify the testes and epididymides and explain how the pituitary gland controls sperm and testosterone production.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The testes make sperm and testosterone from puberty onwards. In this lesson you find them, follow a sperm through the epididymis, and see why they hang outside the body.',
                        'outcomes' => [
                            'Find both testes and the head, body and tail of each epididymis.',
                            'Explain why the testes are kept cooler than the rest of the body.',
                            'Describe how LH and FSH control testosterone and sperm production.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Find the testes',
                    'payload' => [
                        'instruction' => 'Find the right testis and the left testis. Notice that the left one usually hangs a little lower.',
                        'structures' => ['right-testis', 'left-testis'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The epididymis',
                    'payload' => [
                        'instruction' => 'Look at the back of the right testis. Find the head of the epididymis at the top, the body along the back, and the tail at the bottom. Then find the same parts on the left.',
                        'structures' => ['right-epididymis-head', 'right-epididymis-body', 'right-epididymis-tail', 'left-epididymis-head', 'left-epididymis-body', 'left-epididymis-tail'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Made cool, matured slowly',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Why outside the body',
                                'body' => 'Sperm are made best at about 2–3 °C below core temperature. Scrotal muscles lift the testes in the cold and lower them in the heat to keep that temperature steady.',
                            ],
                            [
                                'heading' => 'Two hormone signals',
                                'body' => 'From puberty the pituitary gland releases LH, which makes Leydig cells produce testosterone, and FSH, which, with testosterone, makes Sertoli cells nurse developing sperm in the seminiferous tubules.',
                            ],
                            [
                                'heading' => 'Testosterone at puberty',
                                'body' => 'Testosterone deepens the voice, grows facial, underarm and pubic hair, builds muscle and bone, and makes the penis and testes grow.',
                            ],
                            [
                                'heading' => 'Maturing in the epididymis',
                                'body' => 'New sperm cannot swim well. They pass from the head to the tail of the epididymis over about two weeks, gaining movement, and are stored in the tail until ejaculation.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'A sperm’s route',
                    'payload' => [
                        'instruction' => 'Select the structures in the order a sperm made in the right testis passes through them before it is stored.',
                        'structures' => ['right-testis', 'right-epididymis-head', 'right-epididymis-body', 'right-epididymis-tail'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Why are the testes held in the scrotum, outside the abdomen?',
                        'reference' => 'testes-sperm-and-testosterone.temperature',
                    ],
                    'question' => [
                        'explanation' => 'Sperm production needs a temperature about 2–3 °C lower than the body core. In the scrotum, the testes can be kept at that cooler temperature.',
                        'options' => [
                            ['value' => 'cooler', 'label' => 'Sperm production needs a temperature a few degrees below body core', 'correct' => true],
                            ['value' => 'more-space', 'label' => 'There is no room for them in the abdomen'],
                            ['value' => 'blood', 'label' => 'They need less blood outside the body'],
                            ['value' => 'hormones-cold', 'label' => 'Testosterone only works in the cold'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A 17-year-old at the gym is offered anabolic steroids, which act like testosterone. Using the hormone signals in this lesson, explain why his own testes might shrink and stop making sperm.',
                        'placeholder' => 'Think about what the brain does to LH and FSH when it senses plenty of testosterone.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'testes.spatial.right-testis',
            'type' => 'spatial',
            'question' => 'Find the right testis.',
            'answer' => 'right-testis',
            'difficulty' => 1,
            'explanation' => 'The right testis hangs in the right side of the scrotum. Right means the body’s own right side.',
            'metadata' => ['hint' => 'Facing the model, the body’s right is on your left.'],
        ],
        [
            'key' => 'testes.spatial.left-epididymis-head',
            'type' => 'spatial',
            'question' => 'Find the part of the left epididymis that caps the top of the testis and first receives new sperm.',
            'answer' => 'left-epididymis-head',
            'difficulty' => 2,
            'explanation' => 'The head of the epididymis sits on the upper pole of the testis and collects sperm from the small ducts leaving it.',
        ],
        [
            'key' => 'testes.spatial.left-epididymis-body',
            'type' => 'spatial',
            'question' => 'Find the narrow middle part of the left epididymis running down the back of the testis.',
            'answer' => 'left-epididymis-body',
            'difficulty' => 2,
            'explanation' => 'The body of the epididymis runs along the back of the testis; sperm mature as they pass through it.',
        ],
        [
            'key' => 'testes.spatial.right-epididymis-tail',
            'type' => 'spatial',
            'question' => 'Find the part of the right epididymis where mature sperm are stored until ejaculation.',
            'answer' => 'right-epididymis-tail',
            'difficulty' => 3,
            'explanation' => 'The tail of the epididymis, at the lower pole of the testis, stores sperm and continues as the ductus deferens. Epididymitis usually starts here.',
            'metadata' => ['hint' => 'Look at the bottom of the back of the testis.'],
        ],
        [
            'key' => 'testes.mcq.hormone',
            'type' => 'mcq',
            'question' => 'Which hormone do the testes make?',
            'difficulty' => 1,
            'explanation' => 'The Leydig cells of the testes make testosterone, which drives male puberty and supports sperm production.',
            'options' => [
                ['value' => 'testosterone', 'label' => 'Testosterone', 'correct' => true],
                ['value' => 'insulin', 'label' => 'Insulin'],
                ['value' => 'thyroxine', 'label' => 'Thyroxine'],
                ['value' => 'oxytocin', 'label' => 'Oxytocin'],
            ],
        ],
        [
            'key' => 'testes.mcq.temperature',
            'type' => 'mcq',
            'question' => 'Compared with the body core, the testes are kept at about what temperature?',
            'difficulty' => 1,
            'explanation' => 'About 2–3 °C cooler. That is the best temperature for making sperm.',
            'options' => [
                ['value' => 'cooler', 'label' => 'About 2–3 °C cooler', 'correct' => true],
                ['value' => 'same', 'label' => 'Exactly the same'],
                ['value' => 'warmer', 'label' => 'About 5 °C warmer'],
                ['value' => 'freezing', 'label' => 'Close to freezing'],
            ],
        ],
        [
            'key' => 'testes.mcq.epididymis-role',
            'type' => 'mcq',
            'question' => 'What happens to sperm in the epididymis?',
            'difficulty' => 2,
            'explanation' => 'Sperm mature in the epididymis, gaining the ability to swim, and are stored in its tail until ejaculation.',
            'options' => [
                ['value' => 'mature-store', 'label' => 'They mature, learn to swim and are stored', 'correct' => true],
                ['value' => 'made', 'label' => 'They are first made there from stem cells'],
                ['value' => 'fertilise', 'label' => 'They fertilise eggs there'],
                ['value' => 'digested', 'label' => 'They are digested'],
            ],
        ],
        [
            'key' => 'testes.mcq.lh',
            'type' => 'mcq',
            'question' => 'Which pituitary hormone tells the Leydig cells of the testes to make testosterone?',
            'difficulty' => 3,
            'explanation' => 'Luteinising hormone (LH). Follicle-stimulating hormone (FSH) acts on the Sertoli cells to support sperm production.',
            'options' => [
                ['value' => 'lh', 'label' => 'Luteinising hormone (LH)', 'correct' => true],
                ['value' => 'growth-hormone', 'label' => 'Growth hormone'],
                ['value' => 'adh', 'label' => 'Antidiuretic hormone (ADH)'],
                ['value' => 'prolactin', 'label' => 'Prolactin'],
            ],
        ],
        [
            'key' => 'testes.mcq.scenario-lump',
            'type' => 'mcq',
            'question' => 'During his monthly self-check, Arif, 19, finds a small, hard, painless lump on the front of one testis that was not there last month. What should he do?',
            'difficulty' => 2,
            'explanation' => 'Any new lump in a testis should be checked by a doctor soon. Most lumps are harmless, but testicular cancer is common at his age and is very curable when found early.',
            'options' => [
                ['value' => 'see-doctor', 'label' => 'See a doctor soon to have it checked', 'correct' => true],
                ['value' => 'ignore', 'label' => 'Ignore it because it does not hurt'],
                ['value' => 'squeeze', 'label' => 'Try to squeeze it away'],
                ['value' => 'wait-year', 'label' => 'Wait a year to see if it grows'],
            ],
        ],
        [
            'key' => 'testes.mcq.scenario-torsion',
            'type' => 'mcq',
            'question' => 'Rahim, 14, wakes at night with sudden, severe pain in his left testis and starts vomiting. What is the right action?',
            'difficulty' => 3,
            'explanation' => 'Sudden severe testicular pain in a teenager is testicular torsion until proven otherwise. The testis can die within about six hours, so he needs hospital care at once.',
            'options' => [
                ['value' => 'hospital-now', 'label' => 'Go to hospital immediately', 'correct' => true],
                ['value' => 'sleep', 'label' => 'Go back to sleep and see a doctor next week'],
                ['value' => 'ice-only', 'label' => 'Put ice on it and wait a few days'],
                ['value' => 'painkiller', 'label' => 'Take a painkiller and tell no one'],
            ],
        ],
        [
            'key' => 'testes.short.epididymis',
            'type' => 'short_answer',
            'question' => 'Name the coiled tube on the back of each testis where sperm mature and are stored.',
            'difficulty' => 2,
            'explanation' => 'The epididymis. It has a head, a body and a tail.',
            'metadata' => [
                'rubric' => ['accepted' => ['epididym']],
            ],
        ],
        [
            'key' => 'testes.short.testosterone',
            'type' => 'short_answer',
            'question' => 'Name the male sex hormone made by the testes.',
            'difficulty' => 1,
            'explanation' => 'Testosterone, made by the Leydig cells.',
            'metadata' => [
                'rubric' => ['accepted' => ['testosteron']],
            ],
        ],
    ],

];
