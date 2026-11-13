<?php

declare(strict_types=1);

/*
| Brain — story and conditions (handover 19, contract C4).
|
| One of the nine organs AnatomySeeder already publishes with its Tripo model
| (decision D3): this file adds ONLY `story` and `conditions`. Format:
| database/seeders/data/body/README.md.
*/

return [

    'story' => [
        'how_it_works' => 'The brain is a network of about 86 billion neurons that talk to one another with '
            .'tiny electrical impulses and chemical messengers at junctions called synapses. Signals from the '
            .'eyes, ears, skin and every other sense organ arrive through nerves and the spinal cord, and each '
            .'lobe of the wrinkled cerebrum handles its own share: vision at the back, hearing and memory at '
            .'the sides, touch across the top, and planning, decisions and movement at the front. Commands '
            .'travel back down the spinal cord to the muscles, crossing to the opposite side on the way, so '
            .'the left half of the brain moves the right half of the body. The cerebellum smooths every '
            .'movement, and the brainstem runs breathing, heartbeat and blood pressure without you thinking '
            .'about it. The brain is protected by the skull, three membranes called meninges and a cushion of '
            .'cerebrospinal fluid, and it uses about a fifth of the body\'s energy, so it needs a steady supply '
            .'of oxygen and glucose from the blood every second.',
        'needs' => [
            ['icon' => 'moon', 'title' => 'Enough sleep', 'detail' => 'Teenagers need 8–10 hours a night; during sleep the brain stores new memories and clears away waste.'],
            ['icon' => 'heart', 'title' => 'Regular, balanced meals', 'detail' => 'The brain runs on glucose, so breakfast and steady meals with fish, eggs, pulses, nuts and vegetables keep it working well.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Even mild dehydration can cause headaches and make it harder to concentrate.'],
            ['icon' => 'activity', 'title' => 'Physical exercise', 'detail' => 'Exercise increases blood flow to the brain and improves mood, attention and memory.'],
            ['icon' => 'lightbulb', 'title' => 'Learning and challenge', 'detail' => 'Reading, solving problems and learning new skills build new connections between neurons.'],
            ['icon' => 'shield', 'title' => 'Protection from injury', 'detail' => 'Wear a helmet on a bicycle or motorbike and a seat belt in a car.'],
        ],
        'harms' => [
            ['icon' => 'alert', 'title' => 'Head injuries', 'detail' => 'Falls, road accidents and sports collisions can bruise or bleed into the brain; repeated knocks add up.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol and drugs', 'detail' => 'They disturb the signals between neurons and can permanently damage the developing teenage brain.'],
            ['icon' => 'flame', 'title' => 'Smoking and nicotine', 'detail' => 'Nicotine is highly addictive to the young brain, and smoking narrows the arteries that supply it, raising the risk of stroke.'],
            ['icon' => 'clock', 'title' => 'Too little sleep', 'detail' => 'Late nights with screens cut sleep short, which weakens memory, mood and concentration.'],
            ['icon' => 'heart-pulse', 'title' => 'High blood pressure', 'detail' => 'Over years it damages the brain\'s blood vessels and is the biggest cause of stroke.'],
        ],
        'communication' => [
            ['partner' => 'Spinal cord', 'organ' => 'spinal-cord', 'channel' => 'nerve', 'message' => 'The brain sends movement commands down the spinal cord to the muscles, and sensations from the skin travel back up it.'],
            ['partner' => 'Eyes', 'organ' => 'eyeball', 'channel' => 'nerve', 'message' => 'Each eye sends about a million nerve fibres of signals along the optic nerve to the occipital lobe, where they become the picture you see.'],
            ['partner' => 'Pituitary gland', 'organ' => 'pituitary-gland', 'channel' => 'hormone', 'message' => 'The hypothalamus sends releasing hormones to the pituitary gland, which then sends its own hormones through the blood to control growth, the thyroid and the adrenal glands.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'nerve', 'message' => 'The medulla oblongata tells the heart through the vagus nerve to slow down, and through sympathetic nerves to speed up.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'nerve', 'message' => 'The brainstem sets the rhythm of breathing, sending signals along the phrenic nerves to the diaphragm many times a minute.'],
        ],
        'narration' => 'I am your brain, a little under one and a half kilograms of soft tissue safe inside your skull. '
            .'Right now around eighty-six billion of my neurons are passing signals to one another, faster '
            .'than you can blink. I read what your eyes see, hear what your ears hear and feel what your skin '
            .'touches. I plan your day, store your memories and choose every word you say. I also keep you '
            .'breathing and your heart beating while you sleep, without you ever having to think about it. '
            .'Your teenage years are when I rewire myself the most, so what you practise now shapes me for '
            .'life. Help me grow strong: sleep eight to ten hours a night, and always wear a helmet.',
        'daily_numbers' => [
            ['label' => 'Share of the body\'s energy', 'value' => 'About 20% at rest'],
            ['label' => 'Blood flow', 'value' => 'About 750 mL a minute'],
            ['label' => 'Cerebrospinal fluid made', 'value' => 'About 500 mL a day'],
            ['label' => 'Fastest nerve signals', 'value' => 'Up to about 120 metres a second'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'stroke',
            'name' => 'Stroke',
            'category' => 'disease',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.65,
            'target_structure' => 'brain__parietal-lobe',
            'summary' => 'A stroke happens when the blood supply to part of the brain is cut off, either by a '
                .'clot blocking an artery or by an artery bursting and bleeding into the brain. Without oxygen, '
                .'brain cells start to die within minutes. The picture shows a bleeding (haemorrhagic) stroke.',
            'causes' => [
                'High blood pressure, the most important cause',
                'Smoking, diabetes and high cholesterol',
                'An irregular heartbeat that lets clots form in the heart',
                'A weak, bulging artery (aneurysm) that bursts',
            ],
            'signs' => [
                'Face drooping on one side',
                'Arm or leg weakness on one side of the body',
                'Slurred or confused speech',
                'Sudden severe headache, loss of vision or loss of balance',
            ],
            'prevention' => [
                'Act FAST — Face, Arms, Speech, Time: call emergency help at once',
                'Keep blood pressure under control',
                'Do not smoke, stay active and eat less salt',
            ],
        ],
        [
            'slug' => 'dementia',
            'name' => 'Dementia',
            'category' => 'ageing',
            'visual_preset' => 'atrophy',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'In dementia, most often caused by Alzheimer\'s disease, brain cells are slowly lost, '
                .'the brain shrinks and its folds become deeper and wider. Memory, thinking and everyday skills '
                .'decline over years. It is common in old age but is not a normal part of ageing.',
            'causes' => [
                'Alzheimer\'s disease, in which abnormal proteins build up between and inside neurons',
                'Many small strokes over time (vascular dementia)',
                'Increasing age and a family history of dementia',
                'High blood pressure, diabetes and smoking in middle age raise the risk',
            ],
            'signs' => [
                'Forgetting recent events and repeating questions',
                'Getting lost in familiar places',
                'Difficulty finding words or following conversations',
                'Changes in mood and behaviour',
            ],
            'prevention' => [
                'Stay physically active and keep learning throughout life',
                'Control blood pressure and blood sugar',
                'Do not smoke, and avoid alcohol',
                'Stay socially connected with family and friends',
            ],
        ],
        [
            'slug' => 'traumatic-brain-injury',
            'name' => 'Traumatic brain injury',
            'category' => 'injury',
            'visual_preset' => 'swelling',
            'intensity' => 0.55,
            'target_structure' => 'brain__frontal-lobe',
            'summary' => 'A hard blow to the head can bruise the brain against the inside of the skull, most '
                .'often the frontal lobes. The injured tissue swells, and because the skull cannot expand, the '
                .'pressure inside it rises. Even a mild injury (concussion) needs rest to recover.',
            'causes' => [
                'Road accidents, especially on a motorbike or bicycle without a helmet',
                'Falls from a height',
                'Collisions in contact sports',
            ],
            'signs' => [
                'Headache, dizziness or confusion after a blow to the head',
                'Being knocked out, even briefly',
                'Repeated vomiting, drowsiness or one pupil larger than the other — seek help urgently',
            ],
            'prevention' => [
                'Always wear a helmet on a bicycle or motorbike',
                'Wear a seat belt in cars',
                'Stop playing and see a doctor after any head knock with symptoms',
            ],
        ],
    ],

];
