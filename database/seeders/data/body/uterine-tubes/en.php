<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Uterine tubes — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/uterine-tubes.glb.
| The model is procedural and illustrative (register PRC-02); the description says so.
*/

return [

    'organ' => [
        'name' => 'Uterine Tubes',
        'scientific_name' => 'Tubae uterinae',
        'system' => 'reproductive',
        'tagline' => 'Where a new life begins',
        'description' => 'A pair of slender muscular tubes, also called Fallopian tubes, that run from the '
            .'upper corners of the uterus out towards the ovaries. Their fringed ends catch the egg at '
            .'ovulation, sperm and egg usually meet inside them, and they carry the early embryo to the '
            .'uterus. The 3D model is an illustrative reconstruction built from standard adult measurements, '
            .'not a scan of a real body.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'In the upper edge of the broad ligament, from each side of the uterus to the ovary'],
            ['icon' => 'ruler', 'label' => 'Length', 'value' => 'About 10–12 cm each, as wide as a pencil lead at the narrowest'],
            ['icon' => 'layers', 'label' => 'Parts', 'value' => 'Intramural part, isthmus, ampulla, infundibulum and fimbriae'],
            ['icon' => 'clock', 'label' => 'Journey time', 'value' => 'An embryo takes about 3–5 days to reach the uterus'],
            ['icon' => 'activity', 'label' => 'Movers', 'value' => 'Beating cilia and waves of muscle contraction'],
        ],
        'did_you_know' => 'The open end of each tube is not attached to the ovary. At ovulation its '
            .'finger-like fimbriae move over the ovary’s surface and sweep the egg inside, like a hand '
            .'catching a ball. There is a tiny gap into the abdomen, which is why infections of the tubes '
            .'can spread into the pelvis.',
        'medical_importance' => 'Scarring of the uterine tubes, most often after untreated chlamydia or '
            .'gonorrhoea, is a leading cause of infertility. The same scarring raises the risk of an '
            .'ectopic pregnancy, in which an embryo implants in the tube instead of the uterus; as it '
            .'grows it can burst the tube and cause life-threatening bleeding.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'right-intramural-part',
            'name' => 'Right intramural (uterine) part',
            'taTerm' => 'Pars uterina tubae uterinae',
            'node' => 'uterine-tubes__right-intramural-part',
            'description' => 'The first centimetre or so of the right tube, where it passes through the thick muscular wall of the uterus.',
            'function' => 'Opens into the cavity of the uterus and lets the embryo pass through; it is the narrowest part of the tube, about 1 mm across.',
            'location' => 'Inside the wall of the uterus at its upper right corner.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'right-isthmus',
            'name' => 'Right isthmus',
            'taTerm' => 'Isthmus tubae uterinae',
            'node' => 'uterine-tubes__right-isthmus',
            'description' => 'The narrow, thick-walled section of the right tube next to the uterus, about 2–3 cm long.',
            'function' => 'Its strong muscle helps move the embryo towards the uterus and holds sperm for a short time before ovulation.',
            'location' => 'Just outside the right upper corner of the uterus, between the intramural part and the ampulla.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-ampulla',
            'name' => 'Right ampulla (where fertilisation happens)',
            'taTerm' => 'Ampulla tubae uterinae',
            'node' => 'uterine-tubes__right-ampulla',
            'description' => 'The widest and longest part of the right tube, with a thin wall and a deeply folded lining.',
            'function' => 'The usual meeting place of sperm and egg, where fertilisation happens. It is also the '
                .'most common site of an ectopic pregnancy.',
            'location' => 'The curved middle-to-outer part of the right tube, arching over the right ovary.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-infundibulum',
            'name' => 'Right infundibulum',
            'taTerm' => 'Infundibulum tubae uterinae',
            'node' => 'uterine-tubes__right-infundibulum',
            'description' => 'The funnel-shaped outer end of the right tube, opening into the pelvic cavity.',
            'function' => 'Guides the egg caught by the fimbriae into the tube through its opening, the abdominal ostium.',
            'location' => 'At the outer end of the right tube, beside the right ovary.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'right-fimbriae',
            'name' => 'Right fimbriae',
            'taTerm' => 'Fimbriae tubae uterinae',
            'node' => 'uterine-tubes__right-fimbriae',
            'description' => 'A fringe of finger-like projections around the edge of the right infundibulum.',
            'function' => 'At ovulation they sweep over the ovary’s surface and catch the released egg; one longer fimbria stays attached to the ovary.',
            'location' => 'The outermost tip of the right tube, draped over the right ovary.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'left-intramural-part',
            'name' => 'Left intramural (uterine) part',
            'taTerm' => 'Pars uterina tubae uterinae',
            'node' => 'uterine-tubes__left-intramural-part',
            'description' => 'The first centimetre or so of the left tube, running through the wall of the uterus.',
            'function' => 'Opens into the cavity of the uterus; the narrowest part of the left tube.',
            'location' => 'Inside the wall of the uterus at its upper left corner.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'left-isthmus',
            'name' => 'Left isthmus',
            'taTerm' => 'Isthmus tubae uterinae',
            'node' => 'uterine-tubes__left-isthmus',
            'description' => 'The narrow, thick-walled section of the left tube next to the uterus.',
            'function' => 'Moves the embryo towards the uterus with its muscle; a common site for tubal sterilisation.',
            'location' => 'Just outside the left upper corner of the uterus.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-ampulla',
            'name' => 'Left ampulla (where fertilisation happens)',
            'taTerm' => 'Ampulla tubae uterinae',
            'node' => 'uterine-tubes__left-ampulla',
            'description' => 'The wide, thin-walled middle part of the left tube with a richly folded lining.',
            'function' => 'Where sperm and egg usually meet and fertilisation happens when the left ovary has ovulated.',
            'location' => 'The curved middle-to-outer part of the left tube, arching over the left ovary.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-infundibulum',
            'name' => 'Left infundibulum',
            'taTerm' => 'Infundibulum tubae uterinae',
            'node' => 'uterine-tubes__left-infundibulum',
            'description' => 'The funnel-shaped outer end of the left tube.',
            'function' => 'Funnels the caught egg into the tube through the abdominal ostium.',
            'location' => 'At the outer end of the left tube, beside the left ovary.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'left-fimbriae',
            'name' => 'Left fimbriae',
            'taTerm' => 'Fimbriae tubae uterinae',
            'node' => 'uterine-tubes__left-fimbriae',
            'description' => 'A fringe of finger-like projections on the edge of the left infundibulum.',
            'function' => 'Sweep the egg from the surface of the left ovary into the tube.',
            'location' => 'The outermost tip of the left tube, draped over the left ovary.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'Each uterine tube is a living conveyor belt about 10 cm long. As ovulation '
            .'approaches, oestrogen makes the fimbriae at the open end swell and move closer to the ovary. '
            .'When the egg is released they sweep it into the funnel-shaped infundibulum. Inside, the lining '
            .'is carpeted with tiny hairs called cilia that all beat towards the uterus, while gentle waves '
            .'of muscle squeeze along the wall. The egg drifts into the ampulla, the widest part. If sperm '
            .'are present — they may have swum up through the cervix and uterus and can survive a few days '
            .'— one of them fertilises the egg here, usually within a day of ovulation. The fertilised egg '
            .'begins dividing at once as the tube carries it slowly through the narrow isthmus and the '
            .'intramural part into the uterus, arriving three to five days later as a tiny ball of cells '
            .'ready to implant. If the tube is scarred, the embryo can get stuck on the way.',
        'needs' => [
            ['icon' => 'shield', 'title' => 'Protection from sexually transmitted infections', 'detail' => 'Condoms and early testing prevent the chlamydia and gonorrhoea infections that scar the tubes.'],
            ['icon' => 'stethoscope', 'title' => 'Quick treatment of pelvic infections', 'detail' => 'A full course of antibiotics, for both partners, stops an infection before it damages the delicate lining.'],
            ['icon' => 'x-circle', 'title' => 'A smoke-free life', 'detail' => 'Tobacco chemicals slow the beating of the cilia that move the egg and embryo.'],
            ['icon' => 'heart', 'title' => 'Good general health', 'detail' => 'A balanced diet and healthy weight keep the hormone signals that control the tubes regular.'],
        ],
        'harms' => [
            ['icon' => 'dna', 'title' => 'Chlamydia and gonorrhoea', 'detail' => 'Often silent, these infections climb into the tubes, inflame them and leave scars that block the way.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Slows the cilia and raises the risk of an ectopic pregnancy.'],
            ['icon' => 'alert', 'title' => 'Unsafe abortion or delivery', 'detail' => 'Unclean procedures can carry germs up into the uterus and tubes.'],
            ['icon' => 'activity', 'title' => 'Earlier pelvic surgery or appendicitis', 'detail' => 'Inflammation or surgery nearby can leave bands of scar tissue that twist or block a tube.'],
        ],
        'communication' => [
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'hormone', 'message' => 'Rising oestrogen from the ovaries tells my cilia to beat faster and my fimbriae to move closer as ovulation nears.'],
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'mechanical', 'message' => 'When the ovary releases an egg, my fimbriae sweep over its surface and catch the egg.'],
            ['partner' => 'Uterus', 'organ' => 'uterus', 'channel' => 'mechanical', 'message' => 'Sperm reach me through the uterus, and three to five days after fertilisation I hand the embryo back into the uterus to implant.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The heart sends blood to me through branches of both the uterine and the ovarian arteries.'],
        ],
        'narration' => 'I am one of your uterine tubes, a slender passage about as long as your hand. I '
            .'reach out from your uterus towards your ovary, and at my open end my soft fimbriae wave like '
            .'fingers. When an egg is released, I sweep it inside. My lining is covered in tiny beating '
            .'hairs that carry it gently along. If a sperm meets the egg in my widest part, a new life '
            .'begins right here, and I spend the next few days carrying it safely to the uterus. Infections '
            .'can scar me and block my path, so protect me from them, and get treated early if you ever '
            .'have pelvic pain.',
        'daily_numbers' => [
            ['label' => 'Length of each tube', 'value' => 'About 10–12 cm'],
            ['label' => 'Egg can be fertilised for', 'value' => 'About 12–24 hours'],
            ['label' => 'Sperm can survive in the tubes', 'value' => 'Up to about 5 days'],
            ['label' => 'Trip from tube to uterus', 'value' => 'About 3–5 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'salpingitis',
            'name' => 'Salpingitis (inflamed tubes)',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Infection and inflammation of the uterine tubes, usually part of pelvic inflammatory '
                .'disease. The tubes become red, swollen and filled with pus, and without treatment they heal '
                .'with scars.',
            'causes' => [
                'Sexually transmitted infections, especially chlamydia and gonorrhoea',
                'Germs entering after childbirth, miscarriage or an unsafe abortion',
            ],
            'signs' => [
                'Pain in the lower abdomen on one or both sides',
                'Fever',
                'Unusual vaginal discharge',
                'Sometimes no symptoms at all',
            ],
            'prevention' => [
                'Use condoms and get tested for STIs',
                'Finish the full course of antibiotics, and make sure partners are treated',
                'See a doctor early about pelvic pain with fever',
            ],
        ],
        [
            'slug' => 'ectopic-pregnancy',
            'name' => 'Ectopic pregnancy',
            'category' => 'disease',
            'visual_preset' => 'swelling',
            'intensity' => 0.7,
            'target_structure' => 'uterine-tubes__right-ampulla',
            'summary' => 'An embryo implants outside the uterus, almost always in a uterine tube, most often in '
                .'the ampulla. The tube cannot stretch to hold it, so it swells and may burst, causing '
                .'dangerous internal bleeding.',
            'causes' => [
                'Scarring of the tube from an earlier infection',
                'Previous ectopic pregnancy or surgery on the tubes',
                'Smoking',
            ],
            'signs' => [
                'A positive pregnancy test with pain on one side of the lower abdomen',
                'Vaginal bleeding or brown spotting',
                'Shoulder-tip pain, dizziness or fainting if the tube bursts',
            ],
            'prevention' => [
                'Prevent and treat STIs to keep the tubes healthy',
                'Do not smoke',
                'Seek emergency care for pain or fainting in early pregnancy',
            ],
        ],
        [
            'slug' => 'tubal-blockage',
            'name' => 'Tubal blockage and scarring',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.55,
            'target_structure' => 'uterine-tubes__left-infundibulum',
            'summary' => 'Scar tissue left by an earlier infection or operation narrows or closes the tube, often '
                .'at the fimbrial end. Sperm and egg cannot meet, which is a common cause of infertility.',
            'causes' => [
                'Past pelvic inflammatory disease',
                'Endometriosis',
                'Earlier abdominal or pelvic surgery, or a burst appendix',
            ],
            'signs' => [
                'Usually no symptoms',
                'Difficulty becoming pregnant in adult life',
                'Sometimes long-lasting pelvic pain',
            ],
            'prevention' => [
                'Prevent and treat sexually transmitted infections early',
                'Get prompt treatment for appendicitis and pelvic infections',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'uterine-tubes-where-life-begins',
            'title' => 'The Uterine Tubes: Where Life Begins',
            'description' => 'Trace the parts of each tube from the fimbriae to the uterus and follow an egg from ovulation to implantation.',
            'objective' => 'Identify the five parts of the uterine tube and explain how the tube catches the egg, hosts fertilisation and moves the embryo.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 10,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Every person began as a single fertilised egg in a uterine tube. In this lesson you trace the tube part by part and see how it catches, hosts and carries a new life.',
                        'outcomes' => [
                            'Name the five parts of the tube from the ovary end to the uterus.',
                            'Explain where fertilisation usually happens and why.',
                            'Describe how scarring leads to infertility or ectopic pregnancy.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The right tube, end to end',
                    'payload' => [
                        'instruction' => 'Start at the fringed fimbriae beside the right ovary. Follow the tube through the infundibulum and the wide ampulla to the narrow isthmus and the intramural part in the wall of the uterus.',
                        'structures' => ['right-fimbriae', 'right-infundibulum', 'right-ampulla', 'right-isthmus', 'right-intramural-part'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'The left tube',
                    'payload' => [
                        'instruction' => 'Now find the same parts on the left. Compare the wide left ampulla with the narrow left isthmus.',
                        'structures' => ['left-fimbriae', 'left-infundibulum', 'left-ampulla', 'left-isthmus', 'left-intramural-part'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Catch, meet, carry',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Catch',
                                'body' => 'Near ovulation the fimbriae swell and move over the ovary. When the egg is released they sweep it into the infundibulum.',
                            ],
                            [
                                'heading' => 'Meet',
                                'body' => 'The egg lives for only about 12–24 hours, and fertilisation usually happens in the ampulla, the widest part, where the folded lining gives sperm and egg room to meet.',
                            ],
                            [
                                'heading' => 'Carry',
                                'body' => 'Cilia beating towards the uterus and waves of muscle move the dividing embryo through the isthmus and intramural part. It reaches the uterus after 3–5 days.',
                            ],
                            [
                                'heading' => 'When the path is scarred',
                                'body' => 'Infections such as chlamydia can scar the lining. A fully blocked tube stops sperm meeting the egg; a partly blocked one can trap the embryo, causing an ectopic pregnancy.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'The egg’s journey',
                    'payload' => [
                        'instruction' => 'Select the parts of the right tube in the order an egg released from the right ovary passes through them on its way to the uterus.',
                        'structures' => ['right-fimbriae', 'right-infundibulum', 'right-ampulla', 'right-isthmus', 'right-intramural-part'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'In which part of the uterine tube does fertilisation usually happen?',
                        'reference' => 'uterine-tubes-where-life-begins.ampulla',
                    ],
                    'question' => [
                        'explanation' => 'Fertilisation usually happens in the ampulla, the widest and longest part of the tube, within a day of ovulation.',
                        'options' => [
                            ['value' => 'isthmus', 'label' => 'The isthmus'],
                            ['value' => 'ampulla', 'label' => 'The ampulla', 'correct' => true],
                            ['value' => 'intramural', 'label' => 'The intramural part'],
                            ['value' => 'fimbriae', 'label' => 'The fimbriae'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A woman had an untreated chlamydia infection as a teenager. Years later she has an ectopic pregnancy. Explain the link, using what you know about the lining of the tube.',
                        'placeholder' => 'Think about what scarring does to the cilia and to the width of the tube.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'uterine-tubes.spatial.right-fimbriae',
            'type' => 'spatial',
            'question' => 'Find the finger-like fringe at the end of the right tube that sweeps the egg from the ovary.',
            'answer' => 'right-fimbriae',
            'difficulty' => 1,
            'explanation' => 'The fimbriae ring the open end of the tube. At ovulation they sweep over the ovary and catch the egg.',
            'metadata' => ['hint' => 'Look at the very end of the tube, beside the ovary.'],
        ],
        [
            'key' => 'uterine-tubes.spatial.left-ampulla',
            'type' => 'spatial',
            'question' => 'Find the widest part of the left tube, where fertilisation usually happens.',
            'answer' => 'left-ampulla',
            'difficulty' => 2,
            'explanation' => 'The ampulla is the widest and longest part of the tube. Its folded lining is where sperm usually meet the egg.',
        ],
        [
            'key' => 'uterine-tubes.spatial.right-isthmus',
            'type' => 'spatial',
            'question' => 'Find the narrow, thick-walled part of the right tube just outside the uterus.',
            'answer' => 'right-isthmus',
            'difficulty' => 2,
            'explanation' => 'The isthmus lies between the ampulla and the uterus. Its strong muscle helps push the embryo towards the uterus.',
        ],
        [
            'key' => 'uterine-tubes.spatial.left-intramural-part',
            'type' => 'spatial',
            'question' => 'Find the part of the left tube that runs through the wall of the uterus.',
            'answer' => 'left-intramural-part',
            'difficulty' => 3,
            'explanation' => 'The intramural part is about 1 cm long and passes through the muscular wall of the uterus to open into its cavity.',
            'metadata' => ['hint' => 'It is the part closest to the uterus.'],
        ],
        [
            'key' => 'uterine-tubes.mcq.fertilisation-site',
            'type' => 'mcq',
            'question' => 'Where does fertilisation of an egg by a sperm usually take place?',
            'difficulty' => 1,
            'explanation' => 'In the ampulla of the uterine tube. The fertilised egg then travels to the uterus to implant.',
            'options' => [
                ['value' => 'uterus', 'label' => 'In the uterus'],
                ['value' => 'ovary', 'label' => 'Inside the ovary'],
                ['value' => 'uterine-tube', 'label' => 'In the uterine tube', 'correct' => true],
                ['value' => 'vagina', 'label' => 'In the vagina'],
            ],
        ],
        [
            'key' => 'uterine-tubes.mcq.movers',
            'type' => 'mcq',
            'question' => 'The egg has no tail and cannot swim. What moves it along the uterine tube?',
            'difficulty' => 2,
            'explanation' => 'Cilia on the lining all beat towards the uterus, and waves of smooth muscle contraction squeeze along the tube.',
            'options' => [
                ['value' => 'gravity', 'label' => 'Gravity alone'],
                ['value' => 'cilia-muscle', 'label' => 'Beating cilia and muscle contractions', 'correct' => true],
                ['value' => 'blood-flow', 'label' => 'Blood flowing through the tube'],
                ['value' => 'sperm-push', 'label' => 'Sperm pushing it'],
            ],
        ],
        [
            'key' => 'uterine-tubes.mcq.length',
            'type' => 'mcq',
            'question' => 'About how long is each uterine tube in an adult?',
            'difficulty' => 1,
            'explanation' => 'Each tube is about 10–12 cm long — roughly the length of your hand.',
            'options' => [
                ['value' => '1cm', 'label' => 'About 1 cm'],
                ['value' => '10cm', 'label' => 'About 10–12 cm', 'correct' => true],
                ['value' => '50cm', 'label' => 'About 50 cm'],
                ['value' => '1m', 'label' => 'About 1 metre'],
            ],
        ],
        [
            'key' => 'uterine-tubes.mcq.egg-lifespan',
            'type' => 'mcq',
            'question' => 'After ovulation, for about how long can the egg be fertilised?',
            'difficulty' => 3,
            'explanation' => 'An egg can be fertilised for only about 12–24 hours after ovulation. Sperm, by contrast, can survive in the tubes for up to about five days.',
            'options' => [
                ['value' => '1-hour', 'label' => 'About 1 hour'],
                ['value' => '12-24-hours', 'label' => 'About 12–24 hours', 'correct' => true],
                ['value' => '2-weeks', 'label' => 'About 2 weeks'],
                ['value' => 'whole-cycle', 'label' => 'The whole cycle'],
            ],
        ],
        [
            'key' => 'uterine-tubes.mcq.scenario-pid',
            'type' => 'mcq',
            'question' => 'Sumi, 19, had a chlamydia infection with no symptoms, which was never treated. What is the main long-term risk to her uterine tubes?',
            'difficulty' => 2,
            'explanation' => 'Untreated chlamydia can spread into the tubes and leave scars, which can block them, causing infertility, or narrow them, raising the risk of ectopic pregnancy. Testing and a short course of antibiotics prevent this.',
            'options' => [
                ['value' => 'scarring', 'label' => 'Scarring that can block the tubes and cause infertility or ectopic pregnancy', 'correct' => true],
                ['value' => 'longer-tubes', 'label' => 'The tubes will grow longer'],
                ['value' => 'no-risk', 'label' => 'There is no risk if she feels well'],
                ['value' => 'more-eggs', 'label' => 'Her ovaries will release more eggs'],
            ],
        ],
        [
            'key' => 'uterine-tubes.mcq.scenario-ectopic',
            'type' => 'mcq',
            'question' => 'A woman who is six weeks pregnant has sharp pain on one side of her lower abdomen, light bleeding, and feels faint. What is the most likely serious cause?',
            'difficulty' => 3,
            'explanation' => 'One-sided pain, bleeding and faintness in early pregnancy suggest an ectopic pregnancy in a uterine tube, which may have burst. It is a medical emergency.',
            'options' => [
                ['value' => 'normal', 'label' => 'A normal pregnancy settling in'],
                ['value' => 'ectopic', 'label' => 'An ectopic pregnancy in a uterine tube', 'correct' => true],
                ['value' => 'indigestion', 'label' => 'Indigestion'],
                ['value' => 'period', 'label' => 'An ordinary period'],
            ],
        ],
        [
            'key' => 'uterine-tubes.short.fimbriae',
            'type' => 'short_answer',
            'question' => 'What are the finger-like projections at the end of the uterine tube that catch the egg called?',
            'difficulty' => 1,
            'explanation' => 'The fimbriae. They sweep over the ovary at ovulation and guide the egg into the tube.',
            'metadata' => [
                'rubric' => ['accepted' => ['fimbri']],
            ],
        ],
        [
            'key' => 'uterine-tubes.short.ectopic',
            'type' => 'short_answer',
            'question' => 'What is a pregnancy that implants outside the uterus, usually in a uterine tube, called?',
            'difficulty' => 2,
            'explanation' => 'An ectopic pregnancy. It cannot continue safely and needs urgent treatment.',
            'metadata' => [
                'rubric' => ['accepted' => ['ectopic', 'tubal pregnancy']],
            ],
        ],
    ],

];
