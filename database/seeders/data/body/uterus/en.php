<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Uterus — English source (handover 19, contracts C2 and C4). Lane B7-REPRODUCTIVE.
|
| Read by BodyContentSeeder; format in database/seeders/data/body/README.md.
| Structure nodes are the ones written into public/models/bp3d/organs/uterus.glb.
| BodyParts3D has no female reproductive geometry, so the model is procedural
| and illustrative (register PRC-02); the organ description says so.
*/

return [

    'organ' => [
        'name' => 'Uterus',
        'scientific_name' => 'Uterus',
        'system' => 'reproductive',
        'tagline' => 'The body’s monthly builder',
        'description' => 'A hollow, pear-shaped muscular organ in the pelvis, between the urinary bladder '
            .'and the rectum. Each month its lining is rebuilt to receive a fertilised egg and is shed as '
            .'the menstrual period if no pregnancy begins; in pregnancy it grows to hold and nourish the '
            .'baby. The 3D model is an illustrative reconstruction built from standard adult measurements, '
            .'not a scan of a real body.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Centre of the pelvis, behind the bladder and in front of the rectum'],
            ['icon' => 'ruler', 'label' => 'Size', 'value' => 'About 7.5 cm long, 5 cm wide and 2.5 cm thick — roughly the size of a small pear'],
            ['icon' => 'weight', 'label' => 'Mass', 'value' => 'About 50–70 g, rising to about 1 kg by the end of pregnancy'],
            ['icon' => 'layers', 'label' => 'Wall layers', 'value' => 'Three: endometrium (lining), myometrium (muscle) and perimetrium (outer cover)'],
            ['icon' => 'clock', 'label' => 'Cycle', 'value' => 'The lining is rebuilt about every 21–35 days, 28 on average'],
        ],
        'did_you_know' => 'The muscle of the uterus, the myometrium, is among the strongest muscles in the '
            .'body for its size. During labour its contractions are powerful enough to push a baby out, '
            .'and afterwards the uterus shrinks back to almost its original size in about six weeks.',
        'medical_importance' => 'Period problems are one of the most common reasons teenagers see a '
            .'doctor, and very heavy or very painful periods can signal conditions such as fibroids or '
            .'endometriosis. Cervical cancer, caused almost always by long-lasting infection with human '
            .'papillomavirus (HPV), is a leading cancer of women in South Asia, yet it is largely '
            .'preventable with the HPV vaccine and regular screening.',
        'accent_color' => '#b76e8f',
    ],

    'structures' => [
        [
            'slug' => 'fundus',
            'name' => 'Fundus',
            'taTerm' => 'Fundus uteri',
            'node' => 'uterus__fundus',
            'description' => 'The rounded top of the uterus, above the points where the two uterine tubes enter.',
            'function' => 'Has the thickest muscle of the uterus and leads the pushing contractions of labour. '
                .'In pregnancy, doctors measure its height above the pubic bone to check how the baby is growing.',
            'location' => 'The uppermost part of the uterus, tilted forwards over the bladder.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'body',
            'name' => 'Body of the uterus',
            'taTerm' => 'Corpus uteri',
            'node' => 'uterus__body',
            'description' => 'The main, thick-walled part of the uterus, surrounding a flat, triangular cavity.',
            'function' => 'Its lining, the endometrium, thickens each month and is where a fertilised egg '
                .'normally implants. Its muscle stretches to hold a growing baby and contracts during labour.',
            'location' => 'Between the fundus above and the narrow isthmus below.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'isthmus',
            'name' => 'Isthmus',
            'taTerm' => 'Isthmus uteri',
            'node' => 'uterus__isthmus',
            'description' => 'A short, narrowed band about 1 cm long where the body of the uterus meets the cervix.',
            'function' => 'In late pregnancy it stretches and thins to become the lower uterine segment, the '
                .'part through which a caesarean section is usually made.',
            'location' => 'The “waist” of the uterus, between the body and the cervix.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cervix',
            'name' => 'Cervix',
            'taTerm' => 'Cervix uteri',
            'node' => 'uterus__cervix',
            'description' => 'The narrow, cylindrical neck of the uterus, about 2.5–3 cm long, with a canal running through it.',
            'function' => 'Its glands make mucus that is thick and protective for most of the cycle but thin '
                .'and slippery around ovulation, letting sperm through. It stays firmly closed in pregnancy '
                .'and opens to about 10 cm during labour.',
            'location' => 'The lowest part of the uterus, projecting into the top of the vagina.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'external-os',
            'name' => 'External os (opening of the cervix)',
            'taTerm' => 'Ostium uteri',
            'node' => 'uterus__external-os',
            'description' => 'The small opening at the tip of the cervix that leads from the vagina into the cervical canal.',
            'function' => 'Menstrual blood leaves the uterus through it and sperm enter through it. Cells '
                .'around it are sampled in cervical screening, because this is where most cervical cancers begin.',
            'location' => 'At the lower tip of the cervix, inside the top of the vagina.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'round-ligaments',
            'name' => 'Round ligaments',
            'taTerm' => 'Ligamentum teres uteri',
            'node' => 'uterus__round-ligaments',
            'description' => 'A pair of cord-like bands of fibrous tissue and smooth muscle, one on each side.',
            'function' => 'Help hold the uterus tilted forwards. They stretch as the uterus grows in pregnancy, '
                .'which can cause sharp, brief pains in the groin.',
            'location' => 'Run from the upper sides of the uterus, just below the uterine tubes, through the '
                .'inguinal canal to the tissue of the labia majora.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'broad-ligament',
            'name' => 'Broad ligament',
            'taTerm' => 'Ligamentum latum uteri',
            'node' => 'uterus__broad-ligament',
            'description' => 'A wide double fold of peritoneum, the thin membrane that lines the abdomen, draped over the uterus like a sheet.',
            'function' => 'Holds the uterus loosely in place and carries the uterine tubes, the uterine blood '
                .'vessels, the round ligaments and the ligaments of the ovaries between its two layers.',
            'location' => 'Stretches from each side of the uterus out to the side walls of the pelvis.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'uterine-arteries',
            'name' => 'Uterine arteries',
            'taTerm' => 'Arteria uterina',
            'node' => 'uterus__uterine-arteries',
            'description' => 'A pair of arteries, one on each side, that are the main blood supply of the uterus.',
            'function' => 'Bring oxygen-rich blood to the uterine wall and lining. In pregnancy they widen '
                .'greatly so enough blood reaches the placenta.',
            'location' => 'Branch from the internal iliac arteries low in the pelvis, cross above the ureters '
                .'and climb up the sides of the uterus inside the broad ligament.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The uterus runs on a monthly timetable set by hormones from the ovaries. After '
            .'each period, rising oestrogen makes the endometrium, the inner lining, grow thick and rich in '
            .'blood vessels. After ovulation, progesterone from the corpus luteum turns that lining into a '
            .'soft, nourishing bed, ready for a fertilised egg arriving from a uterine tube. If an embryo '
            .'implants, it sends a hormone signal that keeps progesterone high, and the lining stays. If '
            .'not, progesterone falls after about two weeks, the lining’s small arteries tighten, and the '
            .'top layer breaks away. The myometrium then contracts in gentle waves — the cramps many people '
            .'feel — pushing blood and tissue out through the cervix and vagina as the menstrual period. '
            .'A new lining begins at once. In pregnancy the same muscle stretches to many times its size, '
            .'and in labour it contracts strongly to deliver the baby.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Iron-rich food', 'detail' => 'Every period loses blood and iron. Lentils, leafy greens, eggs, fish and meat help prevent the anaemia that heavy periods can cause.'],
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Walking, cycling or sport improves blood flow in the pelvis and eases period cramps for many people.'],
            ['icon' => 'shield', 'title' => 'Clean menstrual hygiene', 'detail' => 'Change pads every 4–6 hours, use clean cloths dried in sunlight, and wash the outer genital area with plain water.'],
            ['icon' => 'check-circle', 'title' => 'The HPV vaccine', 'detail' => 'Given around ages 9–14, it protects the cervix against the virus types that cause most cervical cancers.'],
            ['icon' => 'calendar', 'title' => 'Knowing your cycle', 'detail' => 'Noting the dates of each period makes it easy to spot changes worth telling a doctor about.'],
        ],
        'harms' => [
            ['icon' => 'dna', 'title' => 'Sexually transmitted infections', 'detail' => 'Untreated chlamydia and gonorrhoea can spread up through the cervix and inflame the uterus and tubes.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Weakens the cervix’s defence against HPV, making cervical cancer more likely, and harms a pregnancy.'],
            ['icon' => 'weight', 'title' => 'Obesity', 'detail' => 'Extra body fat makes extra oestrogen, which over years raises the risk of cancer of the uterine lining.'],
            ['icon' => 'alert', 'title' => 'Unclean menstrual materials', 'detail' => 'Damp or dirty cloths and pads left too long let germs grow and can cause infection.'],
            ['icon' => 'x-circle', 'title' => 'Ignoring warning signs', 'detail' => 'Very heavy bleeding, bleeding between periods or severe pain are signs to have checked, not to put up with.'],
        ],
        'communication' => [
            ['partner' => 'Ovaries', 'organ' => 'ovaries', 'channel' => 'hormone', 'message' => 'The ovaries send oestrogen through the blood telling me to build my lining, then progesterone telling me to keep it soft and ready.'],
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'In labour the pituitary releases oxytocin, which tells my muscle to contract harder and more often.'],
            ['partner' => 'Uterine tubes', 'organ' => 'uterine-tubes', 'channel' => 'mechanical', 'message' => 'The tubes deliver a fertilised egg into my cavity about five days after fertilisation, ready to implant.'],
            ['partner' => 'Vagina', 'organ' => 'vagina', 'channel' => 'mechanical', 'message' => 'My cervix opens into the vagina, the way out for menstrual blood each month and for a baby at birth.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The heart pumps blood to me through the uterine arteries; in pregnancy the flow to me rises about tenfold.'],
        ],
        'narration' => 'I am your uterus, a small, strong, pear-shaped organ sitting low in your pelvis. '
            .'Every month I get ready for something that may or may not happen. Oestrogen tells me to build '
            .'a thick, soft lining full of blood vessels; progesterone tells me to keep it waiting. If no '
            .'pregnancy begins, I let that lining go, and the flow you see is your period. Then I start '
            .'again. My muscle can stretch to hold a whole baby and squeeze hard enough to bring it into '
            .'the world. Please keep a note of your periods, eat iron-rich food, and tell a doctor if they '
            .'are very heavy or painful.',
        'daily_numbers' => [
            ['label' => 'Average cycle length', 'value' => '28 days (21–35 is normal)'],
            ['label' => 'A period usually lasts', 'value' => '2–7 days'],
            ['label' => 'Blood lost in a period', 'value' => 'About 30–40 mL — a few tablespoons'],
            ['label' => 'Growth in pregnancy', 'value' => 'From about 60 g to about 1 kg'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'uterine-fibroids',
            'name' => 'Uterine fibroids',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.55,
            'target_structure' => 'uterus__fundus',
            'summary' => 'Non-cancerous lumps of muscle and fibrous tissue that grow in the wall of the uterus. '
                .'They are very common in adult women and many cause no trouble, but large ones can cause '
                .'heavy periods and pressure.',
            'causes' => [
                'Growth driven by oestrogen and progesterone, so they appear during the reproductive years',
                'A family history of fibroids',
                'Obesity',
            ],
            'signs' => [
                'Heavy or long periods',
                'Pelvic pressure or a swollen lower abdomen',
                'Needing to pass urine often, if a fibroid presses on the bladder',
                'Tiredness from anaemia caused by heavy bleeding',
            ],
            'prevention' => [
                'There is no sure way to prevent fibroids',
                'Keeping a healthy weight lowers the risk',
                'See a doctor about periods that are heavy enough to soak through protection in an hour or two',
            ],
        ],
        [
            'slug' => 'cervical-cancer',
            'name' => 'Cervical cancer',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.6,
            'target_structure' => 'uterus__cervix',
            'summary' => 'A cancer that starts in the cells around the opening of the cervix. It develops slowly '
                .'over many years from abnormal cells caused by long-lasting HPV infection, which is why '
                .'vaccination and screening work so well.',
            'causes' => [
                'Long-lasting infection with high-risk types of human papillomavirus (HPV), which spreads through sexual contact',
                'Smoking',
                'A weakened immune system',
            ],
            'signs' => [
                'Often none in the early stages',
                'Bleeding between periods or after sex',
                'Unusual or bad-smelling vaginal discharge',
                'Pelvic pain',
            ],
            'prevention' => [
                'Get the HPV vaccine, ideally between ages 9 and 14',
                'Go for cervical screening when invited as an adult',
                'Do not smoke',
                'Condoms lower the risk of HPV and other infections',
            ],
        ],
        [
            'slug' => 'pelvic-inflammatory-disease',
            'name' => 'Pelvic inflammatory disease',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'An infection that spreads up from the vagina and cervix to inflame the uterus, the '
                .'uterine tubes and sometimes the ovaries. Treated early it clears; left untreated it can '
                .'scar the tubes and cause infertility.',
            'causes' => [
                'Untreated sexually transmitted infections, especially chlamydia and gonorrhoea',
                'Germs entering after childbirth, miscarriage or an unsafe abortion',
            ],
            'signs' => [
                'Pain in the lower abdomen or pelvis',
                'Unusual vaginal discharge',
                'Fever',
                'Pain during sex or when passing urine',
            ],
            'prevention' => [
                'Use condoms and get tested and treated for STIs',
                'Make sure partners are treated too',
                'See a doctor early about pelvic pain with fever or discharge',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'uterus-parts-and-the-monthly-cycle',
            'title' => 'The Uterus: Its Parts and the Monthly Cycle',
            'description' => 'Find the parts of the uterus from the fundus to the external os and see how its lining is built and shed each month.',
            'objective' => 'Identify the parts and supports of the uterus and explain how hormones control the menstrual cycle.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'The uterus is a muscular organ about the size of a small pear. Every month it prepares for a pregnancy, and if none begins, it sheds its lining as a period. Understanding it helps you understand puberty, periods and pregnancy.',
                        'outcomes' => [
                            'Find the fundus, body, isthmus, cervix and external os.',
                            'Describe the three layers of the uterine wall.',
                            'Explain why a period happens and which hormones control it.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'From top to bottom',
                    'payload' => [
                        'instruction' => 'Rotate the model to look at it from the front. Find the rounded fundus at the top, the large body below it, the narrow isthmus, and the cervix with the external os at its tip.',
                        'structures' => ['fundus', 'body', 'isthmus', 'cervix', 'external-os'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'What holds it and feeds it',
                    'payload' => [
                        'instruction' => 'Find the broad ligament draped over the uterus like a sheet, the round ligaments running forwards and outwards, and the uterine arteries climbing up each side.',
                        'structures' => ['broad-ligament', 'round-ligaments', 'uterine-arteries'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Build, wait, shed',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Three layers',
                                'body' => 'The wall has an inner lining, the endometrium; a thick middle layer of smooth muscle, the myometrium; and a thin outer cover, the perimetrium. Only the endometrium changes each month.',
                            ],
                            [
                                'heading' => 'Build: days 1–14',
                                'body' => 'After a period, oestrogen from the growing follicles in the ovary makes the endometrium thicken and grow new blood vessels.',
                            ],
                            [
                                'heading' => 'Wait: days 15–28',
                                'body' => 'After ovulation, progesterone from the corpus luteum makes the lining soft, full of nutrients and ready for an embryo to implant.',
                            ],
                            [
                                'heading' => 'Shed: the period',
                                'body' => 'If no embryo implants, progesterone falls. The small arteries of the lining tighten, its top layer breaks away, and the muscle contracts to push it out through the cervix. That flow, lasting 2–7 days, is menstruation. In the first year or two after periods start, cycles are often irregular, which is normal.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Follow the way out',
                    'payload' => [
                        'instruction' => 'Select the parts in the order menstrual blood passes them, from the top of the uterus to the opening into the vagina.',
                        'structures' => ['fundus', 'body', 'isthmus', 'cervix', 'external-os'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which layer of the uterus is shed during a period?',
                        'reference' => 'uterus-parts-and-the-monthly-cycle.endometrium',
                    ],
                    'question' => [
                        'explanation' => 'The endometrium, the inner lining, thickens each month and its top layer is shed as the period when progesterone falls. The myometrium is muscle and the perimetrium is the outer cover; neither is shed.',
                        'options' => [
                            ['value' => 'myometrium', 'label' => 'The myometrium'],
                            ['value' => 'endometrium', 'label' => 'The endometrium', 'correct' => true],
                            ['value' => 'perimetrium', 'label' => 'The perimetrium'],
                            ['value' => 'broad-ligament', 'label' => 'The broad ligament'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'Period cramps are caused by the myometrium contracting. Using what you have learnt, explain why the cramps start around the time progesterone falls, and suggest two healthy ways to ease them.',
                        'placeholder' => 'Think about what happens to the lining when progesterone drops, and what the muscle does next.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'uterus.spatial.fundus',
            'type' => 'spatial',
            'question' => 'Find the rounded top of the uterus, above the points where the uterine tubes enter.',
            'answer' => 'fundus',
            'difficulty' => 1,
            'explanation' => 'The fundus is the dome at the top of the uterus. Its height above the pubic bone is measured in pregnancy to check the baby’s growth.',
            'metadata' => ['hint' => 'Look at the very top of the organ.'],
        ],
        [
            'key' => 'uterus.spatial.cervix',
            'type' => 'spatial',
            'question' => 'Find the narrow neck of the uterus that projects into the top of the vagina.',
            'answer' => 'cervix',
            'difficulty' => 1,
            'explanation' => 'The cervix is the lowest part of the uterus. Its mucus changes through the cycle, and cells around its opening are checked in cervical screening.',
        ],
        [
            'key' => 'uterus.spatial.broad-ligament',
            'type' => 'spatial',
            'question' => 'Find the wide sheet of peritoneum that hangs over the uterus and carries the uterine tubes and blood vessels.',
            'answer' => 'broad-ligament',
            'difficulty' => 2,
            'explanation' => 'The broad ligament is a double fold of peritoneum stretching from the sides of the uterus to the pelvic walls. The tubes, vessels and other ligaments lie between its layers.',
        ],
        [
            'key' => 'uterus.spatial.uterine-arteries',
            'type' => 'spatial',
            'question' => 'Find the vessels that bring the main blood supply to the uterus from the internal iliac arteries.',
            'answer' => 'uterine-arteries',
            'difficulty' => 3,
            'explanation' => 'The uterine arteries branch from the internal iliac arteries and climb up the sides of the uterus. In pregnancy they widen to supply the placenta.',
            'metadata' => ['hint' => 'Look along the sides of the uterus, low down.'],
        ],
        [
            'key' => 'uterus.mcq.lining',
            'type' => 'mcq',
            'question' => 'What is the inner lining of the uterus called?',
            'difficulty' => 1,
            'explanation' => 'The endometrium is the inner lining. It thickens each month under the control of oestrogen and progesterone.',
            'options' => [
                ['value' => 'endometrium', 'label' => 'Endometrium', 'correct' => true],
                ['value' => 'myometrium', 'label' => 'Myometrium'],
                ['value' => 'peritoneum', 'label' => 'Peritoneum'],
                ['value' => 'epidermis', 'label' => 'Epidermis'],
            ],
        ],
        [
            'key' => 'uterus.mcq.labour-muscle',
            'type' => 'mcq',
            'question' => 'Which layer of the uterus contracts to push a baby out during labour?',
            'difficulty' => 2,
            'explanation' => 'The myometrium is the thick middle layer of smooth muscle. Oxytocin from the pituitary gland makes it contract strongly in labour.',
            'options' => [
                ['value' => 'endometrium', 'label' => 'Endometrium'],
                ['value' => 'myometrium', 'label' => 'Myometrium', 'correct' => true],
                ['value' => 'perimetrium', 'label' => 'Perimetrium'],
                ['value' => 'cervical-mucus', 'label' => 'Cervical mucus'],
            ],
        ],
        [
            'key' => 'uterus.mcq.period-trigger',
            'type' => 'mcq',
            'question' => 'What directly triggers the lining of the uterus to be shed as a period?',
            'difficulty' => 2,
            'explanation' => 'When no embryo implants, the corpus luteum stops working and progesterone falls. Without progesterone the lining cannot be kept, so it breaks away.',
            'options' => [
                ['value' => 'progesterone-falls', 'label' => 'A fall in progesterone', 'correct' => true],
                ['value' => 'oestrogen-rises', 'label' => 'A rise in oestrogen'],
                ['value' => 'insulin-falls', 'label' => 'A fall in insulin'],
                ['value' => 'cold-weather', 'label' => 'Cold weather'],
            ],
        ],
        [
            'key' => 'uterus.mcq.hpv',
            'type' => 'mcq',
            'question' => 'Which vaccine protects against the main cause of cervical cancer?',
            'difficulty' => 1,
            'explanation' => 'The HPV vaccine protects against the high-risk types of human papillomavirus that cause almost all cervical cancers. It works best when given before any sexual contact, usually at ages 9–14.',
            'options' => [
                ['value' => 'bcg', 'label' => 'BCG vaccine'],
                ['value' => 'hpv', 'label' => 'HPV vaccine', 'correct' => true],
                ['value' => 'measles', 'label' => 'Measles vaccine'],
                ['value' => 'polio', 'label' => 'Polio vaccine'],
            ],
        ],
        [
            'key' => 'uterus.mcq.scenario-irregular',
            'type' => 'mcq',
            'question' => 'Rina is 14. Her periods started eight months ago and come anywhere from 25 to 40 days apart. She is otherwise well. What is the most accurate thing to tell her?',
            'difficulty' => 2,
            'explanation' => 'In the first one to two years after periods begin, the ovaries do not release an egg every cycle, so irregular cycles are common and normal. She should still see a doctor if bleeding is very heavy, very painful, or stops for more than three months.',
            'options' => [
                ['value' => 'normal-early', 'label' => 'Irregular cycles are common in the first year or two; keep a record and see a doctor if bleeding is very heavy or painful', 'correct' => true],
                ['value' => 'uterus-damaged', 'label' => 'Her uterus must be damaged'],
                ['value' => 'stop-eating', 'label' => 'She should eat less to make her cycle regular'],
                ['value' => 'never-regular', 'label' => 'Her periods will never become regular'],
            ],
        ],
        [
            'key' => 'uterus.mcq.scenario-implant',
            'type' => 'mcq',
            'question' => 'An egg is fertilised in a uterine tube. About a week later the embryo attaches to the wall of the uterus. Where does it normally implant?',
            'difficulty' => 3,
            'explanation' => 'An embryo normally implants in the endometrium of the upper body of the uterus, often on its back wall. Implantation outside the uterus, usually in a tube, is an ectopic pregnancy and is dangerous.',
            'options' => [
                ['value' => 'cervix', 'label' => 'In the cervical canal'],
                ['value' => 'body-endometrium', 'label' => 'In the endometrium of the upper body of the uterus', 'correct' => true],
                ['value' => 'broad-ligament', 'label' => 'On the broad ligament'],
                ['value' => 'external-os', 'label' => 'At the external os'],
            ],
        ],
        [
            'key' => 'uterus.short.endometrium',
            'type' => 'short_answer',
            'question' => 'Name the inner lining of the uterus that thickens each month and is shed during a period.',
            'difficulty' => 1,
            'explanation' => 'The endometrium. Oestrogen makes it grow, progesterone keeps it, and when progesterone falls its top layer is shed.',
            'metadata' => [
                'rubric' => ['accepted' => ['endometri']],
            ],
        ],
        [
            'key' => 'uterus.short.hpv',
            'type' => 'short_answer',
            'question' => 'Which virus causes almost all cases of cervical cancer?',
            'difficulty' => 2,
            'explanation' => 'Human papillomavirus (HPV). Long-lasting infection with high-risk types changes the cells of the cervix over many years.',
            'metadata' => [
                'rubric' => ['accepted' => ['hpv', 'papilloma']],
            ],
        ],
    ],

];
