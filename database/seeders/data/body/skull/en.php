<?php

declare(strict_types=1);

use App\Enums\DifficultyPreference;
use App\Enums\LessonStepType;

/*
| Skull — English source (handover 19, contracts C2 and C4).
|
| Lane B6-SKELETAL-MUSCLE. Read by BodyContentSeeder; format in
| database/seeders/data/body/README.md. Structure nodes are the ones A1-MAP
| wrote into public/models/bp3d/organs/skull.glb (BodyParts3D).
*/

return [

    'organ' => [
        'name' => 'Skull',
        'scientific_name' => 'Cranium',
        'system' => 'musculoskeletal',
        'tagline' => 'A helmet you were born with',
        'description' => 'Twenty-two bones, all but the mandible locked together at immovable joints '
            .'called sutures. The braincase (neurocranium) wraps around the brain; the facial skeleton '
            .'holds the eyes, frames the nose and airway, and carries the teeth.',
        'key_facts' => [
            ['icon' => 'layers', 'label' => 'Bones', 'value' => '22: 8 in the braincase and 14 in the face'],
            ['icon' => 'shield', 'label' => 'Main job', 'value' => 'Protects the brain and the organs of sight, hearing, smell and taste'],
            ['icon' => 'activity', 'label' => 'Only movable bone', 'value' => 'The mandible, hinged at the temporomandibular joint'],
            ['icon' => 'ruler', 'label' => 'Braincase volume', 'value' => 'About 1.4 litres in an adult'],
            ['icon' => 'hourglass', 'label' => 'Soft spots', 'value' => 'The fontanelles of a baby close by about 18–24 months'],
            ['icon' => 'map-pin', 'label' => 'Teeth', 'value' => '20 milk teeth, replaced by 32 permanent teeth'],
        ],
        'did_you_know' => 'A newborn’s skull bones are not yet joined. Soft membranes called fontanelles '
            .'let the bones slide over each other so the head can pass through the birth canal, and leave '
            .'room for the brain to double in size during the first year.',
        'medical_importance' => 'Head injuries are a leading cause of death and disability in young people, '
            .'mostly from road accidents, falls and sport. The anatomy explains the danger: at the thin '
            .'side of the skull, where the frontal, parietal, temporal and sphenoid bones meet, a fracture '
            .'can tear the artery running just inside and cause bleeding that presses on the brain within '
            .'hours. Helmets and seat belts prevent most of these injuries.',
    ],

    'structures' => [
        [
            'slug' => 'frontal-bone',
            'name' => 'Frontal bone',
            'taTerm' => 'Os frontale',
            'node' => 'skull__frontal-bone',
            'description' => 'The single curved bone of the forehead, which also forms the roofs of the eye sockets.',
            'function' => 'Protects the frontal lobes of the brain and shields the eyes from above. It contains '
                .'the frontal sinuses, air spaces that make the skull lighter.',
            'location' => 'Front of the skull, from the eyebrows up to the coronal suture.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'parietal-bones',
            'name' => 'Parietal bones',
            'taTerm' => 'Os parietale',
            'node' => 'skull__parietal-bones',
            'description' => 'A pair of large, curved, plate-like bones that form most of the roof and upper sides of the skull.',
            'function' => 'Form a strong dome over the brain. They meet each other at the sagittal suture on '
                .'the midline.',
            'location' => 'Top and upper sides of the head, behind the frontal bone and in front of the occipital bone.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'occipital-bone',
            'name' => 'Occipital bone',
            'taTerm' => 'Os occipitale',
            'node' => 'skull__occipital-bone',
            'description' => 'The bone at the back and base of the skull, pierced by a large opening, the foramen magnum.',
            'function' => 'Protects the back of the brain. The spinal cord passes through the foramen magnum, '
                .'and two smooth knobs beside it (the occipital condyles) rest on the atlas, letting you nod.',
            'location' => 'Back of the head and the rear part of the skull base.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'temporal-bones',
            'name' => 'Temporal bones',
            'taTerm' => 'Os temporale',
            'node' => 'skull__temporal-bones',
            'description' => 'A pair of complex bones on the sides of the skull, containing the ear canal and the '
                .'tiny chambers of the middle and inner ear.',
            'function' => 'House and protect the organs of hearing and balance, and form the socket of the jaw '
                .'joint. The mastoid process behind the ear anchors neck muscles.',
            'location' => 'Sides of the skull, around and above each ear, below the parietal bones.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'sphenoid-bone',
            'name' => 'Sphenoid bone',
            'taTerm' => 'Os sphenoidale',
            'node' => 'skull__sphenoid-bone',
            'description' => 'A butterfly-shaped bone that runs right across the middle of the skull base.',
            'function' => 'Links the braincase to the face. A saddle-shaped hollow on its upper surface (the '
                .'sella turcica) cradles the pituitary gland, and holes in it let the optic nerves and other '
                .'nerves pass.',
            'location' => 'Middle of the skull base, behind the eyes; its "wings" show on the side of the head at the temple.',
            'difficulty' => 3,
        ],
        [
            'slug' => 'zygomatic-bones',
            'name' => 'Zygomatic bones',
            'taTerm' => 'Os zygomaticum',
            'node' => 'skull__zygomatic-bones',
            'description' => 'The cheekbones, a pair of bones that form the prominence of each cheek and the outer rim of the eye socket.',
            'function' => 'Give the face its shape, protect the eyes from the side, and anchor the masseter, a '
                .'strong chewing muscle.',
            'location' => 'Below and to the outer side of each eye socket.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'maxillae',
            'name' => 'Maxillae',
            'taTerm' => 'Maxilla',
            'node' => 'skull__maxillae',
            'description' => 'The two bones of the upper jaw, fused in the midline. They hold the upper teeth.',
            'function' => 'Carry the upper teeth, form most of the hard palate (the roof of the mouth) and the '
                .'floor of the eye sockets. Each contains the largest air sinus of the face, the maxillary sinus.',
            'location' => 'Centre of the face, between the eye sockets and the mouth.',
            'difficulty' => 2,
        ],
        [
            'slug' => 'mandible',
            'name' => 'Mandible',
            'taTerm' => 'Mandibula',
            'node' => 'skull__mandible',
            'description' => 'The lower jaw, the largest and strongest bone of the face, and the only skull bone that moves.',
            'function' => 'Holds the lower teeth and moves at the temporomandibular joint to bite, chew and speak.',
            'location' => 'Lower face, forming the chin; its hinge sits just in front of each ear.',
            'difficulty' => 1,
        ],
        [
            'slug' => 'teeth',
            'name' => 'Teeth',
            'taTerm' => 'Dentes',
            'node' => 'skull__teeth',
            'description' => 'Hard structures set in sockets in the maxillae and mandible, covered with enamel, the hardest substance in the body.',
            'function' => 'Cut, tear and grind food before swallowing: incisors cut, canines tear, premolars '
                .'and molars grind.',
            'location' => 'In two arches, along the upper jaw (maxillae) and the lower jaw (mandible).',
            'difficulty' => 1,
        ],
        [
            'slug' => 'nasal-and-orbital-bones',
            'name' => 'Ethmoid, nasal and small facial bones',
            'taTerm' => null,
            'node' => 'skull__nasal-and-orbital-bones',
            'description' => 'The ethmoid bone and the small bones of the face: the nasal, lacrimal and palatine bones, the vomer and the inferior nasal conchae.',
            'function' => 'Build the bridge of the nose, the walls of the nasal cavity and the inner walls of '
                .'the eye sockets. The ethmoid lets the nerves of smell pass up to the brain.',
            'location' => 'Between and around the eye sockets and inside the nose.',
            'difficulty' => 3,
        ],
    ],

    'story' => [
        'how_it_works' => 'The skull works like a well-built helmet. In the braincase, flat bones made of two '
            .'layers of hard compact bone with a spongy layer between them curve around the brain, so a blow '
            .'is spread over a wide area instead of hitting one point. Wavy sutures lock the bones together '
            .'like jigsaw pieces and absorb some of the shock. Inside, the brain floats in cerebrospinal fluid, '
            .'which cushions it further. The front of the skull is built for other jobs: the eye sockets hold '
            .'and protect the eyes, the air-filled sinuses make the face lighter and give your voice resonance, '
            .'and the temporal bones hide the delicate machinery of hearing. Only the mandible moves. It swings '
            .'and slides at the temporomandibular joint, pulled by powerful chewing muscles, so your teeth can '
            .'bite with a force of several hundred newtons.',
        'needs' => [
            ['icon' => 'shield', 'title' => 'A helmet and a seat belt', 'detail' => 'A properly fastened helmet on a bicycle or motorbike, and a seat belt in a car, prevent most serious skull injuries.'],
            ['icon' => 'heart', 'title' => 'Calcium, protein and vitamin D', 'detail' => 'Milk, small fish eaten with their bones, eggs, pulses and sunlight keep skull bone and jaw bone strong.'],
            ['icon' => 'droplet', 'title' => 'Twice-daily brushing with fluoride', 'detail' => 'Brushing morning and night with fluoride toothpaste keeps enamel hard and gums healthy.'],
            ['icon' => 'clock', 'title' => 'Fewer sugary snacks', 'detail' => 'Each sugary snack feeds mouth bacteria that make acid for about 20 minutes, so keep sweets to mealtimes.'],
            ['icon' => 'stethoscope', 'title' => 'Dental check-ups', 'detail' => 'A dentist can find decay early, before it reaches the nerve and hurts.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Head injuries', 'detail' => 'Road accidents, falls from height and contact sports can crack the skull and injure the brain beneath it.'],
            ['icon' => 'x-circle', 'title' => 'Sugary food and drinks', 'detail' => 'Frequent sugar lets bacteria make acid that dissolves tooth enamel and causes cavities.'],
            ['icon' => 'flame', 'title' => 'Smoking and chewing tobacco', 'detail' => 'Tobacco, betel quid and gul damage the gums, loosen teeth in the jaw and can cause mouth cancer.'],
            ['icon' => 'dna', 'title' => 'Untreated infections', 'detail' => 'An infected tooth or sinus can spread into the jaw bone or, rarely, towards the brain.'],
            ['icon' => 'moon', 'title' => 'Grinding your teeth', 'detail' => 'Clenching and grinding, often with stress or at night, wears the teeth and strains the jaw joint.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'mechanical', 'message' => 'I surround the brain completely, and the fluid between us turns a sudden knock into a gentle push.'],
            ['partner' => 'Vertebral column', 'organ' => 'vertebral-column', 'channel' => 'mechanical', 'message' => 'My occipital condyles rock on the atlas when you nod "yes", and the atlas turns on the axis when you shake your head "no".'],
            ['partner' => 'Eyeball', 'organ' => 'eyeball', 'channel' => 'mechanical', 'message' => 'Seven bones build each eye socket, a bony cone that keeps the eyeball safe and steady while its muscles move it.'],
            ['partner' => 'Ear', 'organ' => 'ear', 'channel' => 'mechanical', 'message' => 'The temporal bone encloses the middle and inner ear, so sound and balance signals reach the brain from inside solid bone.'],
            ['partner' => 'Parathyroid glands', 'organ' => 'parathyroid-glands', 'channel' => 'hormone', 'message' => 'When blood calcium falls, parathyroid hormone tells my bone cells to release some of my stored calcium into the blood.'],
        ],
        'narration' => 'I am your skull, twenty-two bones fitted together so tightly that only your jaw can move. '
            .'I am the helmet you were born with. When you were a baby, my bones were separate and soft at the '
            .'edges, so your brain had room to grow. Now they are locked together at wavy seams, and I wrap your '
            .'brain in a dome that spreads out every knock. I also hold your eyes in their sockets, hide your '
            .'hearing organs inside my temporal bones, and carry your teeth in my jaws. But I cannot protect you '
            .'from everything. Wear a helmet every time you ride, and fasten your seat belt: that simple habit '
            .'saves more heads than any doctor can.',
        'daily_numbers' => [
            ['label' => 'Times your jaw opens and closes to chew', 'value' => 'Several thousand a day'],
            ['label' => 'Saliva washing over your teeth', 'value' => 'About 0.5–1.5 litres a day'],
            ['label' => 'Cerebrospinal fluid cushioning the brain', 'value' => 'About 150 mL at any time, renewed 3–4 times a day'],
            ['label' => 'Minutes of acid after a sugary snack', 'value' => 'About 20 minutes each time'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'skull-fracture',
            'name' => 'Skull fracture',
            'category' => 'injury',
            'visual_preset' => 'fracture',
            'intensity' => 0.7,
            'target_structure' => 'skull__temporal-bones',
            'summary' => 'A break in one of the skull bones, usually after a hard blow to the head. The danger '
                .'is less the crack itself than the bleeding and brain injury beneath it, especially at the thin '
                .'temple region.',
            'causes' => [
                'Road accidents, especially on a motorbike or bicycle without a helmet',
                'Falls from a height, including from trees and roofs',
                'Hard blows in contact sports or assaults',
            ],
            'signs' => [
                'Headache, confusion or drowsiness after a head injury',
                'Vomiting more than once',
                'Clear fluid or blood from the nose or ears',
                'Bruising behind the ears or around the eyes',
            ],
            'prevention' => [
                'Always wear a fastened helmet on a bicycle or motorbike',
                'Wear a seat belt in every car journey',
                'Use proper head protection in sport and at building sites',
                'Seek emergency care after any head injury followed by drowsiness or vomiting',
            ],
        ],
        [
            'slug' => 'tooth-decay',
            'name' => 'Tooth decay',
            'category' => 'lifestyle',
            'visual_preset' => 'demineralisation',
            'intensity' => 0.6,
            'target_structure' => 'skull__teeth',
            'summary' => 'Bacteria in dental plaque turn sugar into acid, which dissolves the minerals in enamel. '
                .'Left untreated, the softened spot becomes a cavity that can reach the pulp and cause pain and infection.',
            'causes' => [
                'Frequent sugary snacks and soft drinks',
                'Not brushing, or brushing without fluoride toothpaste',
                'A dry mouth, because saliva normally neutralises acid',
            ],
            'signs' => [
                'Chalky white or brown spots on a tooth',
                'Pain with sweet, hot or cold food',
                'A visible hole or a broken edge on a tooth',
            ],
            'prevention' => [
                'Brush twice a day with fluoride toothpaste',
                'Keep sweets and sugary drinks to mealtimes',
                'Visit a dentist for regular check-ups',
            ],
        ],
        [
            'slug' => 'sinusitis',
            'name' => 'Sinusitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'skull__maxillae',
            'summary' => 'Inflammation of the lining of the air sinuses inside the facial bones, most often the '
                .'maxillary sinuses. The lining swells, the small drainage openings block, and mucus builds up.',
            'causes' => [
                'A cold or other viral infection that spreads into the sinuses',
                'Allergies such as hay fever or dust allergy',
                'Air pollution and cigarette smoke',
            ],
            'signs' => [
                'Pain or pressure in the cheeks, forehead or around the eyes',
                'A blocked nose with thick mucus',
                'Reduced sense of smell',
                'Aching upper teeth',
            ],
            'prevention' => [
                'Wash your hands often to avoid colds',
                'Avoid smoke and very dusty air where you can',
                'See a doctor if symptoms last more than ten days or you have a high fever',
            ],
        ],
    ],

    'lessons' => [
        [
            'slug' => 'skull-helmet-and-face',
            'title' => 'The Skull: A Helmet and a Face',
            'description' => 'Find the bones of the braincase and the face, and see how their shape protects the brain and the senses.',
            'objective' => 'Identify the main bones of the skull and explain how the skull protects the brain.',
            'difficulty' => DifficultyPreference::Beginner,
            'estimated_minutes' => 12,
            'steps' => [
                [
                    'type' => LessonStepType::Objective->value,
                    'title' => 'What you will learn',
                    'payload' => [
                        'body' => 'Your skull has two parts with two different jobs. The braincase is a strong dome that guards the brain; the facial skeleton holds your eyes, nose and teeth.',
                        'outcomes' => [
                            'Find the frontal, parietal, occipital and temporal bones of the braincase.',
                            'Find the main bones of the face, including the only movable skull bone.',
                            'Explain how the shape and joints of the skull protect the brain.',
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Walk around the braincase',
                    'payload' => [
                        'instruction' => 'Start at the forehead and find the frontal bone. Move up and back over the roof to the two parietal bones, then down the back of the head to the occipital bone. Finish at the sides, around the ears, with the temporal bones.',
                        'structures' => ['frontal-bone', 'parietal-bones', 'occipital-bone', 'temporal-bones'],
                    ],
                ],
                [
                    'type' => LessonStepType::Exploration->value,
                    'title' => 'Build a face',
                    'payload' => [
                        'instruction' => 'Turn the skull to face you. Find the cheekbones (zygomatic bones), the upper jaw (maxillae) holding the upper teeth, and the lower jaw (mandible). Then look deep behind the eye sockets for the sphenoid bone.',
                        'structures' => ['zygomatic-bones', 'maxillae', 'mandible', 'teeth', 'sphenoid-bone'],
                    ],
                ],
                [
                    'type' => LessonStepType::Explanation->value,
                    'title' => 'How a skull protects',
                    'payload' => [
                        'blocks' => [
                            [
                                'heading' => 'A dome spreads the force',
                                'body' => 'The braincase is curved, like an egg shell or an arch. A blow on a curved surface is spread around it, so no single point takes all the force.',
                            ],
                            [
                                'heading' => 'A sandwich of bone',
                                'body' => 'Each flat bone has an outer and an inner table of hard compact bone, with spongy bone between them. This makes it strong but light, and the spongy layer contains red bone marrow.',
                            ],
                            [
                                'heading' => 'Joints that do not move',
                                'body' => 'The bones meet at sutures, wavy interlocking joints held by tough fibres. In a baby they are wide and soft (the fontanelles) so the brain can grow; by adulthood they are locked firm.',
                            ],
                            [
                                'heading' => 'One bone that does move',
                                'body' => 'The mandible is the only skull bone joined by a movable synovial joint, the temporomandibular joint, just in front of the ear. You can feel it move if you open and close your mouth with a finger there.',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Activity->value,
                    'title' => 'Front to back',
                    'payload' => [
                        'instruction' => 'Select the braincase bones in the order you would meet them running a finger from your eyebrows over the top of your head to the back of your neck.',
                        'structures' => ['frontal-bone', 'parietal-bones', 'occipital-bone'],
                    ],
                ],
                [
                    'type' => LessonStepType::KnowledgeCheck->value,
                    'title' => 'Check yourself',
                    'payload' => [
                        'prompt' => 'Which is the only bone of the skull that can move?',
                        'reference' => 'skull-helmet-and-face.mandible',
                    ],
                    'question' => [
                        'explanation' => 'The mandible (lower jaw) moves at the temporomandibular joint. All the other skull bones are locked together at immovable sutures.',
                        'options' => [
                            ['value' => 'maxillae', 'label' => 'The maxillae'],
                            ['value' => 'mandible', 'label' => 'The mandible', 'correct' => true],
                            ['value' => 'zygomatic', 'label' => 'The zygomatic bones'],
                            ['value' => 'occipital', 'label' => 'The occipital bone'],
                        ],
                    ],
                ],
                [
                    'type' => LessonStepType::Reflection->value,
                    'title' => 'Think it through',
                    'payload' => [
                        'prompt' => 'A baby’s head has soft spots where the bones have not yet joined. Explain why this is useful at birth and in the first year of life, and why an adult skull no longer needs them.',
                        'placeholder' => 'Think about the birth canal and how fast the brain grows.',
                    ],
                ],
            ],
        ],
    ],

    'questions' => [
        [
            'key' => 'skull.spatial.frontal-bone',
            'type' => 'spatial',
            'question' => 'Find the bone of the forehead that also forms the roofs of the eye sockets.',
            'answer' => 'frontal-bone',
            'difficulty' => 1,
            'explanation' => 'The frontal bone forms the forehead and the upper rims and roofs of the orbits. It protects the frontal lobes of the brain.',
        ],
        [
            'key' => 'skull.spatial.mandible',
            'type' => 'spatial',
            'question' => 'Find the only bone of the skull that moves when you chew.',
            'answer' => 'mandible',
            'difficulty' => 1,
            'explanation' => 'The mandible, or lower jaw, moves at the temporomandibular joint in front of each ear.',
        ],
        [
            'key' => 'skull.spatial.temporal-bones',
            'type' => 'spatial',
            'question' => 'Find the bones on the sides of the skull that contain the organs of hearing and balance.',
            'answer' => 'temporal-bones',
            'difficulty' => 2,
            'explanation' => 'Each temporal bone contains the ear canal and the middle and inner ear, and forms the socket of the jaw joint.',
            'metadata' => ['hint' => 'Look around the ear openings.'],
        ],
        [
            'key' => 'skull.spatial.sphenoid-bone',
            'type' => 'spatial',
            'question' => 'Find the butterfly-shaped bone in the middle of the skull base that cradles the pituitary gland.',
            'answer' => 'sphenoid-bone',
            'difficulty' => 3,
            'explanation' => 'The sphenoid bone runs across the skull base. The pituitary gland sits in a hollow on its upper surface called the sella turcica.',
        ],
        [
            'key' => 'skull.mcq.sutures',
            'type' => 'mcq',
            'question' => 'What are the joints that lock most of the skull bones together called?',
            'difficulty' => 1,
            'explanation' => 'Sutures are fibrous joints that allow almost no movement. Synovial joints, like the jaw joint, are the freely movable kind.',
            'options' => [
                ['value' => 'sutures', 'label' => 'Sutures', 'correct' => true],
                ['value' => 'synovial', 'label' => 'Synovial joints'],
                ['value' => 'discs', 'label' => 'Intervertebral discs'],
                ['value' => 'ligaments', 'label' => 'Ligaments'],
            ],
        ],
        [
            'key' => 'skull.mcq.foramen-magnum',
            'type' => 'mcq',
            'question' => 'The spinal cord leaves the skull through the foramen magnum. Which bone is this opening in?',
            'difficulty' => 2,
            'explanation' => 'The foramen magnum ("great hole") is in the occipital bone at the base of the skull.',
            'options' => [
                ['value' => 'frontal', 'label' => 'Frontal bone'],
                ['value' => 'parietal', 'label' => 'Parietal bone'],
                ['value' => 'occipital', 'label' => 'Occipital bone', 'correct' => true],
                ['value' => 'sphenoid', 'label' => 'Sphenoid bone'],
            ],
        ],
        [
            'key' => 'skull.mcq.bone-count',
            'type' => 'mcq',
            'question' => 'How many bones make up the adult skull, not counting the tiny bones of the middle ear?',
            'difficulty' => 2,
            'explanation' => 'There are 22: 8 in the braincase and 14 in the face.',
            'options' => [
                ['value' => '8', 'label' => '8'],
                ['value' => '14', 'label' => '14'],
                ['value' => '22', 'label' => '22', 'correct' => true],
                ['value' => '33', 'label' => '33'],
            ],
        ],
        [
            'key' => 'skull.mcq.enamel',
            'type' => 'mcq',
            'question' => 'What is the hardest substance in the human body?',
            'difficulty' => 1,
            'explanation' => 'Tooth enamel is about 96% mineral, harder than any bone. Once it is lost, the body cannot regrow it.',
            'options' => [
                ['value' => 'compact-bone', 'label' => 'Compact bone'],
                ['value' => 'enamel', 'label' => 'Tooth enamel', 'correct' => true],
                ['value' => 'cartilage', 'label' => 'Cartilage'],
                ['value' => 'nail', 'label' => 'Fingernail'],
            ],
        ],
        [
            'key' => 'skull.mcq.scenario-helmet',
            'type' => 'mcq',
            'question' => 'A teenager falls from a motorbike without a helmet and hits the side of his head, just above the ear. He seems fine, but a few hours later he becomes drowsy and confused. What is the most likely explanation?',
            'difficulty' => 3,
            'explanation' => 'The skull is thinnest at the temple. A fracture there can tear the artery just inside the bone, and the blood collecting between skull and brain slowly presses on the brain. This is an emergency, and a helmet would most likely have prevented it.',
            'options' => [
                ['value' => 'tired', 'label' => 'He is simply tired after the shock'],
                ['value' => 'bleeding', 'label' => 'Bleeding inside the skull is pressing on the brain', 'correct' => true],
                ['value' => 'jaw', 'label' => 'He has dislocated his jaw'],
                ['value' => 'sinus', 'label' => 'He has developed sinusitis'],
            ],
        ],
        [
            'key' => 'skull.mcq.scenario-toothache',
            'type' => 'mcq',
            'question' => 'A student sips sweet tea and soft drinks all day long. The dentist finds several cavities. Why does sipping all day do more harm than having the same sugar with one meal?',
            'difficulty' => 2,
            'explanation' => 'Every sugary sip lets mouth bacteria make acid for about 20 minutes. Sipping all day keeps the teeth in acid almost constantly, so saliva never gets the chance to neutralise it and repair the enamel.',
            'options' => [
                ['value' => 'acid-time', 'label' => 'The teeth stay bathed in acid for most of the day', 'correct' => true],
                ['value' => 'hot', 'label' => 'Hot drinks crack the enamel'],
                ['value' => 'calcium', 'label' => 'Sugar removes calcium from the blood'],
                ['value' => 'saliva', 'label' => 'Sweet drinks make more saliva, which dissolves teeth'],
            ],
        ],
        [
            'key' => 'skull.short.fontanelle',
            'type' => 'short_answer',
            'question' => 'What are the soft, not-yet-joined areas between the skull bones of a newborn baby called?',
            'difficulty' => 2,
            'explanation' => 'Fontanelles. They let the skull bones overlap during birth and give the brain room to grow; they close by about 18–24 months.',
            'metadata' => [
                'rubric' => ['accepted' => ['fontanel', 'soft spot']],
            ],
        ],
        [
            'key' => 'skull.short.jaw-joint',
            'type' => 'short_answer',
            'question' => 'Name the joint where the mandible meets the temporal bone.',
            'difficulty' => 3,
            'explanation' => 'The temporomandibular joint (TMJ), a synovial joint just in front of each ear.',
            'metadata' => [
                'rubric' => ['accepted' => ['temporomandibular', 'tmj', 'temporo-mandibular']],
            ],
        ],
    ],

];
