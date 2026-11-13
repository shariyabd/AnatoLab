<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Spinal cord — English source (handover 19, contracts C2 and C4).
|
| Lane B2-NEURO-SENSE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones listed
| for this organ in public/models/bp3d/manifest.json.
*/

return [

    'organ' => [
        'name' => 'Spinal cord',
        'scientific_name' => 'Medulla spinalis',
        'system' => 'nervous',
        'tagline' => 'The body’s main information highway',
        'description' => 'A soft cable of nervous tissue, about as thick as a finger, that runs from the brainstem '
            .'down through the bony tunnel of the vertebral column. It carries messages between the brain and '
            .'the body below the head, and it handles reflexes on its own, faster than the brain could.',
        'key_facts' => [
            ['icon' => 'map-pin', 'label' => 'Location', 'value' => 'Inside the vertebral canal, from the base of the skull to about the first or second lumbar vertebra'],
            ['icon' => 'ruler', 'label' => 'Length', 'value' => 'About 42–45 cm in an adult, and about 1 cm across'],
            ['icon' => 'layers', 'label' => 'Spinal nerves', 'value' => '31 pairs: 8 cervical, 12 thoracic, 5 lumbar, 5 sacral and 1 coccygeal'],
            ['icon' => 'shield', 'label' => 'Protection', 'value' => 'Vertebrae, three membranes (the meninges) and a cushion of cerebrospinal fluid'],
            ['icon' => 'zap', 'label' => 'Signal speed', 'value' => 'Up to about 120 metres per second in the fastest fibres'],
        ],
        'did_you_know' => 'Your spinal cord is shorter than your spine. The vertebral column keeps growing after the cord '
            .'has stopped, so in an adult the cord ends near the first lumbar vertebra, and the nerve roots for the '
            .'legs trail down below it like a horse’s tail — which is exactly what “cauda equina” means in Latin.',
        'medical_importance' => 'Damage to the spinal cord rarely heals, so an injury can mean lifelong paralysis. The '
            .'higher the injury, the more of the body is affected: damage in the neck can paralyse the arms, the legs '
            .'and even the muscles of breathing. Most injuries come from road accidents, falls and diving into shallow '
            .'water, so helmets, seat belts and safe diving save cords. Because the cord ends high in the back, doctors '
            .'can safely take a sample of cerebrospinal fluid (a lumbar puncture) lower down to test for meningitis.',
    ],

    'structures' => [
        [
            'slug' => 'cervical-part',
            'name' => 'Cervical part (with the cervical enlargement)',
            'taTerm' => 'Pars cervicalis medullae spinalis',
            'node' => 'spinal-cord__cervical-part',
            'description' => 'The neck section of the spinal cord. It gives off 8 pairs of cervical nerves and swells into '
                .'the cervical enlargement, where the many nerve cells for the arms and hands are packed.',
            'function' => 'Carries every message between the brain and the rest of the body, and controls the neck, '
                .'the arms and hands, and — through the phrenic nerves from segments C3 to C5 — the diaphragm.',
            'location' => 'Inside the neck vertebrae, from the opening at the base of the skull down to about the first thoracic vertebra.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'thoracic-part',
            'name' => 'Thoracic part',
            'taTerm' => 'Pars thoracica medullae spinalis',
            'node' => 'spinal-cord__thoracic-part',
            'description' => 'The long, slim middle section of the cord, which gives off 12 pairs of thoracic nerves.',
            'function' => 'Controls the muscles between the ribs and of the belly wall, receives feeling from the chest '
                .'and abdomen, and sends out the sympathetic nerves that prepare the body for action.',
            'location' => 'Behind the chest, inside the upper and middle thoracic vertebrae.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'lumbar-part',
            'name' => 'Lumbar part (with the lumbar enlargement)',
            'taTerm' => 'Pars lumbalis medullae spinalis',
            'node' => 'spinal-cord__lumbar-part',
            'description' => 'The lower section of the cord. It swells into the lumbar enlargement, which holds the nerve '
                .'cells for the legs, and gives rise to the 5 pairs of lumbar nerves.',
            'function' => 'Sends commands to the muscles of the hips, legs and feet and receives touch, pain and position '
                .'signals from them.',
            'location' => 'Inside the lowest thoracic vertebrae, about the level of T10 to T12 — higher than its name suggests.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'conus-medullaris',
            'name' => 'Conus medullaris',
            'taTerm' => 'Conus medullaris',
            'node' => 'spinal-cord__conus-medullaris',
            'description' => 'The tapered, cone-shaped lower end of the spinal cord, holding the sacral and coccygeal segments.',
            'function' => 'Contains the nerve centres that control the bladder, the bowel and the sexual organs.',
            'location' => 'At about the level of the first or second lumbar vertebra, where the cord itself ends.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'cauda-equina',
            'name' => 'Cauda equina',
            'taTerm' => 'Cauda equina',
            'node' => 'spinal-cord__cauda-equina',
            'description' => 'A bundle of lumbar, sacral and coccygeal nerve roots that hang down below the end of the cord, '
                .'named after a horse’s tail.',
            'function' => 'Carries signals between the lower cord and the legs, bladder, bowel and genitals before the roots '
                .'leave the spine through the gaps between the lower vertebrae.',
            'location' => 'In the lower vertebral canal, from about the second lumbar vertebra down to the sacrum.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'filum-terminale',
            'name' => 'Filum terminale',
            'taTerm' => 'Filum terminale',
            'node' => 'spinal-cord__filum-terminale',
            'description' => 'A thin thread of connective tissue (pia mater) that continues from the tip of the conus medullaris.',
            'function' => 'Anchors the lower end of the spinal cord to the coccyx, holding it steady inside the vertebral canal.',
            'location' => 'Runs from the tip of the conus down through the middle of the cauda equina to the back of the coccyx.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'spinal-nerves',
            'name' => 'Spinal nerves (31 pairs)',
            'taTerm' => 'Nervi spinales',
            'node' => 'spinal-cord__spinal-nerves',
            'description' => 'Mixed nerves, one on each side at every level, each formed where a sensory (dorsal) root and a '
                .'motor (ventral) root join.',
            'function' => 'Carry sensations such as touch and pain into the cord and motor commands out to the muscles. Each '
                .'one serves its own strip of skin, called a dermatome.',
            'location' => 'Leave the vertebral canal on both sides through the small openings between neighbouring vertebrae.',
            'difficulty' => 1,
        ],
    ],

    'story' => [
        'how_it_works' => 'Cut across, the spinal cord shows a butterfly of grey matter surrounded by white matter. The grey '
            .'butterfly is made of nerve cell bodies, and the white matter is bundles of long, myelin-coated fibres that '
            .'run up and down like lanes on a motorway. Sensations such as touch, heat and pain arrive through the dorsal '
            .'root of a spinal nerve and climb the white matter to the brain. Commands from the brain travel down, reach '
            .'motor neurons in the grey matter, and leave through the ventral root to the muscles. Some decisions cannot '
            .'wait for the brain. Touch a hot pan and the sensory neuron passes its signal through a relay neuron straight '
            .'to a motor neuron, so your hand pulls away before you even feel the pain. This is a reflex arc. All of it is '
            .'protected by bone, three meninges and cerebrospinal fluid.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Good posture and a strong core', 'detail' => 'Sitting and standing tall, with strong back and belly muscles, protects the vertebrae and discs that shield the cord.'],
            ['icon' => 'shield', 'title' => 'Helmets and seat belts', 'detail' => 'Most spinal cord injuries happen in road accidents; a helmet on a motorbike or bicycle and a seat belt in a car are the best protection.'],
            ['icon' => 'weight', 'title' => 'Safe lifting', 'detail' => 'Bend your knees, keep your back straight and hold the load close, so the pressure falls on your legs and not on your spinal discs.'],
            ['icon' => 'dna', 'title' => 'Vitamin B12 and folate', 'detail' => 'Vitamin B12 keeps the myelin of the white matter healthy, and folic acid before and in early pregnancy prevents spina bifida in a baby.'],
            ['icon' => 'heart', 'title' => 'Regular exercise', 'detail' => 'Walking, swimming and sport keep the back muscles strong and the blood flowing to the cord and its nerve roots.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Road accidents and falls', 'detail' => 'A crash without a helmet, or a fall from a roof or tree, can break a vertebra and crush the cord inside it.'],
            ['icon' => 'x-circle', 'title' => 'Diving into shallow water', 'detail' => 'Hitting the bottom head-first can break the neck and injure the cervical cord in an instant. Check the depth before you dive.'],
            ['icon' => 'weight', 'title' => 'Lifting with a bent back', 'detail' => 'Heavy loads lifted badly can push a disc out of place so that it presses on the nerve roots.'],
            ['icon' => 'dna', 'title' => 'Infections such as polio and spinal tuberculosis', 'detail' => 'Polio destroys the motor neurons in the grey matter, and tuberculosis of the spine can collapse vertebrae onto the cord. Vaccines and early treatment prevent both.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking narrows blood vessels and speeds up the wear of the spinal discs, which can then press on the cord and its roots.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The brain sends commands like “lift the left foot” down my white matter, and I pass them to the motor neurons in my lumbar enlargement. I send every touch and pain signal back up.'],
            ['partner' => 'Peripheral nerves', 'organ' => 'peripheral-nerves', 'channel' => 'nerve', 'message' => 'Sensory nerves bring me news from the skin and muscles through my dorsal roots, and I send motor commands back out through my ventral roots.'],
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'nerve', 'message' => 'From my cervical segments C3 to C5, the phrenic nerves tell the diaphragm to contract with every breath you take.'],
            ['partner' => 'Urinary bladder', 'organ' => 'urinary-bladder', 'channel' => 'nerve', 'message' => 'When the bladder stretches, it signals my sacral segments in the conus, and I pass the urge up to the brain, which decides when it is time to empty it.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'nerve', 'message' => 'In an emergency, sympathetic fibres from my lower thoracic part tell the adrenal glands to release adrenaline into the blood.'],
        ],
        'narration' => 'I am your spinal cord, a soft cable about as thick as your finger, running down the middle of your '
            .'back inside a tunnel of bone. Every message between your brain and your body passes through me: the '
            .'command to kick a ball, the feeling of cool grass under your feet. Thirty-one pairs of spinal nerves branch '
            .'out from me to reach every part of you. I can even act alone. When you touch something hot, I pull your hand '
            .'away before your brain knows it hurts. But I cannot repair myself well if I am crushed. So wear a helmet on '
            .'every ride, buckle your seat belt, and never dive into water you have not checked.',
        'daily_numbers' => [
            ['label' => 'Cerebrospinal fluid made', 'value' => 'About 500 mL a day, shared with the brain'],
            ['label' => 'Fastest signal', 'value' => 'About 120 metres per second — over 400 km/h'],
            ['label' => 'Time for a knee-jerk reflex', 'value' => 'Less than one twentieth of a second'],
            ['label' => 'Spinal nerve pairs on duty', 'value' => '31, day and night'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'spinal-cord-injury',
            'name' => 'Spinal cord injury',
            'category' => 'injury',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.8,
            'target_structure' => 'spinal-cord__cervical-part',
            'summary' => 'Damage to the cord from a broken or dislocated vertebra. Bleeding and swelling crush the nerve '
                .'fibres, and messages can no longer pass the injured level, so everything below it may be paralysed '
                .'and lose feeling.',
            'causes' => [
                'Road traffic accidents, especially on motorbikes without a helmet',
                'Falls from a height, such as a roof or a tree',
                'Diving into shallow water',
                'Sports injuries and violence',
            ],
            'signs' => [
                'Weakness or paralysis of the arms and/or legs',
                'Numbness or loss of feeling below the injury',
                'Loss of bladder and bowel control',
                'Difficulty breathing when the neck is injured',
            ],
            'prevention' => [
                'Wear a helmet on every motorbike and bicycle ride and a seat belt in every car',
                'Check the depth of water before diving',
                'After an accident, do not move a person who may have a neck or back injury; call for trained help',
            ],
        ],
        [
            'slug' => 'poliomyelitis',
            'name' => 'Poliomyelitis (polio)',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.75,
            'target_structure' => 'spinal-cord__lumbar-part',
            'summary' => 'A virus infection that destroys motor neurons in the grey matter of the cord, most often in the '
                .'lumbar enlargement. The muscles those neurons controlled become weak and waste away, usually in a leg.',
            'causes' => [
                'The poliovirus, spread through water or food contaminated with faeces',
                'Not being vaccinated',
            ],
            'signs' => [
                'Fever, headache and muscle pain at first',
                'Sudden, floppy weakness of one or more limbs',
                'Thin, wasted muscles in the affected limb later on',
            ],
            'prevention' => [
                'Complete every dose of the polio vaccine in the national immunisation schedule',
                'Drink safe water and wash hands with soap after using the toilet',
            ],
        ],
        [
            'slug' => 'multiple-sclerosis',
            'name' => 'Multiple sclerosis',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.7,
            'target_structure' => 'spinal-cord__cervical-part',
            'summary' => 'An autoimmune disease in which the body’s own immune cells attack the myelin coating the nerve '
                .'fibres of the brain and spinal cord, leaving patches of scar that slow or block signals.',
            'causes' => [
                'The immune system wrongly attacking myelin; the exact trigger is unknown',
                'A mix of genes and environment, including low vitamin D and smoking',
            ],
            'signs' => [
                'Numbness or tingling in the limbs',
                'Weakness, stiffness or poor balance',
                'Blurred vision in one eye',
                'Symptoms that come and go in attacks',
            ],
            'prevention' => [
                'It cannot be fully prevented, but not smoking lowers the risk',
                'Early diagnosis and treatment reduce attacks and disability',
            ],
        ],
        [
            'slug' => 'spina-bifida',
            'name' => 'Spina bifida',
            'category' => 'disease',
            'visual_preset' => 'cysts',
            'intensity' => 0.8,
            'target_structure' => 'spinal-cord__lumbar-part',
            'summary' => 'A birth defect in which the backbone and the coverings of the cord do not close completely in the '
                .'first month of pregnancy. In its severe form, a fluid-filled sac containing part of the cord bulges '
                .'through the lower back.',
            'causes' => [
                'Too little folic acid in the mother’s body before and in early pregnancy',
                'Some anti-epilepsy medicines taken in pregnancy',
                'Diabetes in the mother that is not well controlled',
            ],
            'signs' => [
                'A sac or dimple on the baby’s lower back',
                'Weakness or paralysis of the legs',
                'Problems with bladder and bowel control',
            ],
            'prevention' => [
                'Take folic acid tablets before pregnancy and in the first three months',
                'Eat foods rich in folate, such as green leafy vegetables, lentils and beans',
                'Plan pregnancy with a doctor if you take medicine for epilepsy',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'spinal-cord-highway-and-reflexes',
            'title' => 'The Spinal Cord: Highway and Reflex Centre',
            'description' => 'Travel down the spinal cord from the neck to the cauda equina and discover how it carries messages and makes reflexes happen.',
            'objective' => 'Identify the parts of the spinal cord and explain how a reflex arc works.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your spinal cord is both a highway and a decision-maker. It carries messages between brain and body, and it can react to danger on its own in a fraction of a second.',
                        'outcomes' => [
                            'Find the cervical, thoracic and lumbar parts, the conus medullaris, the cauda equina and the filum terminale.',
                            'Describe the grey matter, the white matter and the roots of a spinal nerve.',
                            'Explain the steps of a reflex arc.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'From neck to lower back',
                    'payload' => [
                        'instruction' => 'Start at the top of the cord and move down. Find the cervical part with its swelling for the arms, the long thoracic part, and the lumbar part with its swelling for the legs.',
                        'structures' => ['cervical-part', 'thoracic-part', 'lumbar-part'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Where the cord ends',
                    'payload' => [
                        'instruction' => 'Find the conus medullaris, where the cord tapers to a point, the bundle of roots of the cauda equina below it, and the thin filum terminale that anchors the cord. Then find the spinal nerves leaving on both sides.',
                        'structures' => ['conus-medullaris', 'cauda-equina', 'filum-terminale', 'spinal-nerves'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'Inside the cable',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'Grey and white matter',
                                'body' => 'In cross-section the cord has a butterfly-shaped core of grey matter, made of nerve cell bodies, surrounded by white matter, made of long myelin-coated fibres. The white matter carries messages up to the brain and down from it.',
                            ],
                            [
                                'heading' => 'Two roots, one nerve',
                                'body' => 'Each spinal nerve is formed by two roots. The dorsal root at the back brings sensory signals in; the ventral root at the front carries motor commands out. They join into one mixed nerve that leaves between two vertebrae.',
                            ],
                            [
                                'heading' => 'The reflex arc',
                                'body' => 'Touch a hot pan and heat receptors in your skin fire. The sensory neuron carries the signal to the grey matter, a relay neuron passes it on, and a motor neuron makes the arm muscles pull your hand away. The brain is told afterwards, which is why you feel the pain a moment later.',
                            ],
                            [
                                'heading' => 'Why the cord is shorter than the spine',
                                'body' => 'The vertebral column grows more than the cord, so in adults the cord ends at about the first or second lumbar vertebra. Below that lies only the cauda equina, which is why a needle for a lumbar puncture can be placed safely lower down.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Top to bottom',
                    'payload' => [
                        'instruction' => 'Select the parts in order from the top of the cord to its anchor at the bottom.',
                        'structures' => ['cervical-part', 'thoracic-part', 'lumbar-part', 'conus-medullaris', 'filum-terminale'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'In a reflex arc, which neuron carries the signal from the spinal cord out to the muscle?',
                        'reference' => 'spinal-cord-highway-and-reflexes.reflex-arc',
                    ],
                    'question' => [
                        'explanation' => 'The motor neuron leaves the grey matter through the ventral root and makes the muscle contract. The sensory neuron brings the signal in, and the relay neuron connects the two inside the cord.',
                        'options' => [
                            ['value' => 'sensory', 'label' => 'The sensory neuron'],
                            ['value' => 'relay', 'label' => 'The relay neuron'],
                            ['value' => 'motor', 'label' => 'The motor neuron', 'correct' => true],
                            ['value' => 'brain', 'label' => 'A neuron in the brain'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A person injures the spinal cord in the lower thoracic region. Explain why they can still move their arms and breathe normally but cannot move their legs.',
                        'placeholder' => 'Which parts of the cord lie above the injury, and which lie below it?',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'spinal-cord.spatial.cervical-part',
            'type' => 'spatial',
            'question' => 'Find the part of the spinal cord that lies in the neck and swells to supply the arms and hands.',
            'answer' => 'cervical-part',
            'difficulty' => 1,
            'explanation' => 'The cervical part lies inside the neck vertebrae. Its cervical enlargement holds the nerve cells for the arms, and segments C3 to C5 also supply the diaphragm.',
            'metadata' => ['hint' => 'Start at the very top of the cord.'],
        ],
        [
            'key' => 'spinal-cord.spatial.cauda-equina',
            'type' => 'spatial',
            'question' => 'Find the bundle of nerve roots below the end of the cord that looks like a horse’s tail.',
            'answer' => 'cauda-equina',
            'difficulty' => 2,
            'explanation' => 'The cauda equina is made of lumbar, sacral and coccygeal nerve roots. They hang down in the vertebral canal because the cord itself ends at about the first or second lumbar vertebra.',
        ],
        [
            'key' => 'spinal-cord.spatial.conus-medullaris',
            'type' => 'spatial',
            'question' => 'Find the cone-shaped lower end of the spinal cord, which holds the centres for bladder and bowel control.',
            'answer' => 'conus-medullaris',
            'difficulty' => 2,
            'explanation' => 'The conus medullaris is where the cord tapers to a point. Its sacral segments control the bladder, the bowel and the sexual organs.',
        ],
        [
            'key' => 'spinal-cord.spatial.spinal-nerves',
            'type' => 'spatial',
            'question' => 'Find the nerves that leave the spinal cord in pairs, one on each side at every level.',
            'answer' => 'spinal-nerves',
            'difficulty' => 1,
            'explanation' => 'There are 31 pairs of spinal nerves. Each is formed by a sensory dorsal root and a motor ventral root and leaves between two vertebrae.',
            'metadata' => ['hint' => 'Look along the sides of the cord.'],
        ],
        [
            'key' => 'spinal-cord.mcq.nerve-pairs',
            'type' => 'mcq',
            'question' => 'How many pairs of spinal nerves leave the human spinal cord?',
            'difficulty' => 1,
            'explanation' => 'There are 31 pairs: 8 cervical, 12 thoracic, 5 lumbar, 5 sacral and 1 coccygeal. The 12 pairs of cranial nerves leave the brain instead.',
            'options' => [
                ['value' => '12', 'label' => '12'],
                ['value' => '24', 'label' => '24'],
                ['value' => '31', 'label' => '31', 'correct' => true],
                ['value' => '33', 'label' => '33'],
            ],
        ],
        [
            'key' => 'spinal-cord.mcq.grey-matter',
            'type' => 'mcq',
            'question' => 'What is the butterfly-shaped grey matter in the centre of the spinal cord mainly made of?',
            'difficulty' => 2,
            'explanation' => 'Grey matter is made of nerve cell bodies, where signals are processed and relayed. The white matter around it is made of long myelin-coated fibres.',
            'options' => [
                ['value' => 'cell-bodies', 'label' => 'Nerve cell bodies', 'correct' => true],
                ['value' => 'myelin-fibres', 'label' => 'Long myelin-coated fibres'],
                ['value' => 'bone', 'label' => 'Soft bone'],
                ['value' => 'fluid', 'label' => 'Cerebrospinal fluid'],
            ],
        ],
        [
            'key' => 'spinal-cord.mcq.dorsal-root',
            'type' => 'mcq',
            'question' => 'What does the dorsal (back) root of a spinal nerve carry?',
            'difficulty' => 2,
            'explanation' => 'The dorsal root carries sensory signals into the cord. The ventral root carries motor commands out to the muscles.',
            'options' => [
                ['value' => 'motor', 'label' => 'Motor commands out to the muscles'],
                ['value' => 'sensory', 'label' => 'Sensory signals into the cord', 'correct' => true],
                ['value' => 'blood', 'label' => 'Blood to the cord'],
                ['value' => 'csf', 'label' => 'Cerebrospinal fluid'],
            ],
        ],
        [
            'key' => 'spinal-cord.mcq.folic-acid',
            'type' => 'mcq',
            'question' => 'Which vitamin, taken before and in early pregnancy, greatly lowers the risk of spina bifida in a baby?',
            'difficulty' => 2,
            'explanation' => 'Folic acid (vitamin B9) helps the neural tube, which becomes the spinal cord, close properly in the first month of pregnancy.',
            'options' => [
                ['value' => 'vitamin-c', 'label' => 'Vitamin C'],
                ['value' => 'vitamin-d', 'label' => 'Vitamin D'],
                ['value' => 'folic-acid', 'label' => 'Folic acid', 'correct' => true],
                ['value' => 'vitamin-k', 'label' => 'Vitamin K'],
            ],
        ],
        [
            'key' => 'spinal-cord.mcq.scenario-neck-injury',
            'type' => 'mcq',
            'question' => 'A young man falls from a motorbike. Afterwards he cannot move his arms or legs and needs help to breathe. Where is his spinal cord most likely injured?',
            'difficulty' => 3,
            'explanation' => 'An injury high in the cervical part cuts off the signals to the arms and legs, and damage at or above C3 to C5 also stops the phrenic nerves that drive the diaphragm.',
            'options' => [
                ['value' => 'cervical', 'label' => 'The upper cervical part', 'correct' => true],
                ['value' => 'thoracic', 'label' => 'The lower thoracic part'],
                ['value' => 'lumbar', 'label' => 'The lumbar part'],
                ['value' => 'cauda-equina', 'label' => 'The cauda equina'],
            ],
        ],
        [
            'key' => 'spinal-cord.mcq.scenario-lumbar-puncture',
            'type' => 'mcq',
            'question' => 'A doctor needs a sample of cerebrospinal fluid to check a teenager for meningitis, and places the needle between the third and fourth lumbar vertebrae. Why is this level safe?',
            'difficulty' => 3,
            'explanation' => 'In adults and teenagers the cord ends at about the first or second lumbar vertebra. Lower down there are only the floating roots of the cauda equina, which move aside from the needle.',
            'options' => [
                ['value' => 'no-fluid', 'label' => 'There is no cerebrospinal fluid lower down'],
                ['value' => 'cord-ends', 'label' => 'The cord ends higher up, so only nerve roots lie there', 'correct' => true],
                ['value' => 'no-nerves', 'label' => 'No nerves leave the spine below the waist'],
                ['value' => 'thick-bone', 'label' => 'The vertebrae there are thick enough to stop the needle'],
            ],
        ],
        [
            'key' => 'spinal-cord.short.reflex',
            'type' => 'short_answer',
            'question' => 'What is the name of a fast, automatic response, such as pulling your hand away from a hot pan, that the spinal cord controls without waiting for the brain?',
            'difficulty' => 1,
            'explanation' => 'A reflex. The pathway it follows — receptor, sensory neuron, relay neuron, motor neuron, muscle — is called a reflex arc.',
            'metadata' => [
                'rubric' => ['accepted' => ['reflex']],
            ],
        ],
        [
            'key' => 'spinal-cord.short.csf',
            'type' => 'short_answer',
            'question' => 'Name the clear fluid that surrounds and cushions the spinal cord.',
            'difficulty' => 2,
            'explanation' => 'Cerebrospinal fluid (CSF). It flows around the brain and spinal cord, cushioning them and carrying nutrients and wastes.',
            'metadata' => [
                'rubric' => ['accepted' => ['cerebrospinal', 'cerebro spinal', 'csf', 'spinal fluid']],
            ],
        ],
    ],

];
