<?php

declare(strict_types=1);

/*
| Skin — story and conditions (handover 19, contract C4).
|
| One of the nine organs AnatomySeeder already publishes with its Tripo model
| (decision D3): this file adds ONLY `story` and `conditions`. Format:
| database/seeders/data/body/README.md.
|
| Every condition here covers the whole organ (target_structure null): the
| Tripo skin is built from layers and the BodyParts3D skin from body regions,
| so no single node names the same place on both models.
*/

return [

    'story' => [
        'how_it_works' => 'Skin is a living, self-repairing wrapper made of three layers. In the epidermis on '
            .'top, new cells are made at the base, pushed upwards, filled with the tough protein keratin and '
            .'shed from the surface as tiny dead flakes, so the outer layer is replaced about every four '
            .'weeks. Cells called melanocytes at the base make melanin, the brown pigment that absorbs '
            .'ultraviolet light and gives skin its colour. Beneath lies the dermis, a strong, stretchy mesh of '
            .'collagen and elastin that holds blood vessels, nerve endings, sweat glands, oil glands and hair '
            .'follicles. When you are hot, sweat glands pour out salty water that cools you as it evaporates, '
            .'and blood vessels near the surface widen to lose heat; when you are cold, they narrow and hairs '
            .'stand up. Sunlight on the skin also makes vitamin D. The deepest layer, the hypodermis, is '
            .'mostly fat that cushions, insulates and stores energy.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Daily washing', 'detail' => 'A daily bath with clean water and mild soap removes sweat, dirt and germs; dry skin folds well afterwards.'],
            ['icon' => 'sun', 'title' => 'Sun protection', 'detail' => 'Shade, a hat, long sleeves and sunscreen in the strongest sun, roughly 10 am to 4 pm, prevent burning.'],
            ['icon' => 'heart', 'title' => 'Healthy food and water', 'detail' => 'Protein, vitamins A and C, zinc and plenty of water help skin repair itself and heal cuts.'],
            ['icon' => 'shield', 'title' => 'Clean cuts quickly', 'detail' => 'Wash a cut or graze with clean water and cover it, so germs cannot get in through the broken barrier.'],
            ['icon' => 'moon', 'title' => 'Enough sleep', 'detail' => 'Skin cells divide and repair fastest during sleep.'],
        ],
        'harms' => [
            ['icon' => 'sun', 'title' => 'Sunburn', 'detail' => 'Too much ultraviolet light burns the skin and damages the DNA in its cells, which raises the risk of skin cancer later in life.'],
            ['icon' => 'alert', 'title' => 'Skin-lightening creams', 'detail' => 'Many contain mercury or strong steroids, which thin the skin, cause rashes and can poison the kidneys.'],
            ['icon' => 'flame', 'title' => 'Burns and hot liquids', 'detail' => 'Boiling water, hot oil and open flames destroy layers of skin; deep burns leave scars.'],
            ['icon' => 'dna', 'title' => 'Infections and shared items', 'detail' => 'Scabies mites and fungal infections spread through shared clothes, towels and beds, especially in crowded rooms.'],
            ['icon' => 'x-circle', 'title' => 'Smoking', 'detail' => 'Smoking narrows the skin\'s blood vessels, slows wound healing and makes skin wrinkle early.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Millions of touch, pressure, heat, cold and pain receptors send signals through the nerves and spinal cord to the parietal lobe.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'When the hypothalamus senses that the blood is too warm, it sends nerve signals telling the sweat glands to start sweating.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'Sunlight on the skin makes a form of vitamin D, which the liver and kidneys turn into an active hormone that helps the gut absorb calcium.'],
            ['partner' => 'Blood vessels', 'organ' => 'vascular-system', 'channel' => 'blood', 'message' => 'Blood vessels in the dermis widen to carry heat to the surface when you are hot, and narrow to keep warm blood deep inside when you are cold.'],
            ['partner' => 'Lymphatic system', 'organ' => 'lymphatic-system', 'channel' => 'lymph', 'message' => 'Immune cells in the skin catch germs that enter through a cut and carry them in the lymph to nearby lymph nodes, raising the alarm.'],
        ],
        'narration' => 'I am your skin, the largest organ you have. Spread flat, I would cover about two square '
            .'metres, and I wrap every part of you in a waterproof, germ-proof coat. I am always renewing '
            .'myself: every minute you lose thousands of my old cells, and new ones rise up from below to take '
            .'their place. When you are hot, I sweat to cool you down; when you are cold, I make your hairs '
            .'stand on end. My nerve endings let you feel a gentle touch, a hot cup or a sharp pin. I even '
            .'make vitamin D from sunlight. Care for me in return: wash every day, cover your cuts, and '
            .'protect me from strong midday sun.',
        'daily_numbers' => [
            ['label' => 'Dead cells shed', 'value' => 'Around 30,000–40,000 a minute'],
            ['label' => 'Sweat', 'value' => 'About 0.5–1 litre a day, far more in heat or exercise'],
            ['label' => 'Outer layer renewed', 'value' => 'About every 4 weeks'],
            ['label' => 'Sweat glands', 'value' => '2–4 million'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'melanoma',
            'name' => 'Melanoma',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Melanoma is a cancer of the melanocytes, the pigment cells in the base of the '
                .'epidermis. It often starts as a new or changing mole and can spread to other organs, but it '
                .'is usually curable when it is removed early.',
            'causes' => [
                'Too much ultraviolet light from the sun or sunbeds, especially repeated sunburn in childhood',
                'Fair skin that burns easily',
                'Having many moles or a family history of melanoma',
            ],
            'signs' => [
                'A new mole, or a mole that changes in size, shape or colour',
                'A mole with an uneven edge or several colours (use ABCDE: Asymmetry, Border, Colour, Diameter, Evolving)',
                'A mole that itches, bleeds or will not heal',
            ],
            'prevention' => [
                'Avoid sunburn: seek shade and cover up in the midday sun',
                'Never use sunbeds',
                'Check your skin and show a doctor any mole that is changing',
            ],
        ],
        [
            'slug' => 'sunburn',
            'name' => 'Sunburn',
            'category' => 'injury',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'Sunburn is inflammation of the skin caused by too much ultraviolet light. The damaged '
                .'epidermis turns red, hot and sore within hours, and may blister and peel. Every sunburn adds '
                .'to the damage in skin cells\' DNA.',
            'causes' => [
                'Staying in strong sunlight too long without shade or covering',
                'Sunlight reflected from water, sand or concrete',
                'Some medicines that make skin more sensitive to light',
            ],
            'signs' => [
                'Red, hot, painful skin',
                'Blisters and peeling a few days later',
                'Headache, fever or dizziness with severe sunburn',
            ],
            'prevention' => [
                'Stay in the shade around midday',
                'Wear a hat and loose, long-sleeved clothes',
                'Use sunscreen on exposed skin and reapply it after sweating or swimming',
                'Drink plenty of water on hot days',
            ],
        ],
        [
            'slug' => 'acne',
            'name' => 'Acne',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.45,
            'target_structure' => 'skin__sebaceous-gland',
            'summary' => 'Acne is very common in teenagers. Hormones at puberty make the sebaceous glands produce '
                .'more sebum, which blocks hair follicles together with dead skin cells. Bacteria grow in the '
                .'blocked follicle and it becomes inflamed.',
            'causes' => [
                'Rising androgen hormones at puberty, in both boys and girls',
                'Sebum and dead cells blocking hair follicles',
                'Bacteria growing inside the blocked follicle',
                'A family tendency; oily creams can make it worse',
            ],
            'signs' => [
                'Blackheads and whiteheads',
                'Red, tender spots and pus-filled pimples on the face, chest or back',
                'Deep painful lumps that can leave scars',
            ],
            'prevention' => [
                'Wash the face gently twice a day with mild soap',
                'Do not squeeze or pick spots, which spreads inflammation and causes scars',
                'Choose oil-free, non-comedogenic products',
                'See a doctor for acne that is severe, painful or scarring — good treatments exist',
            ],
        ],
        [
            'slug' => 'jaundice',
            'name' => 'Jaundice',
            'category' => 'disease',
            'visual_preset' => 'discolouration',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'In jaundice the skin and the whites of the eyes turn yellow because a yellow pigment, '
                .'bilirubin, builds up in the blood and settles in the tissues. The skin itself is healthy: it is '
                .'showing a problem with the liver, the bile ducts or the breakdown of red blood cells.',
            'causes' => [
                'Hepatitis, often hepatitis A or E from contaminated food or water, or hepatitis B',
                'Gallstones blocking the bile duct',
                'Fast breakdown of red blood cells, as in thalassaemia',
                'In newborn babies, a liver that is not yet fully mature',
            ],
            'signs' => [
                'Yellow skin and yellow whites of the eyes',
                'Dark urine and pale stools',
                'Itching, tiredness and loss of appetite',
            ],
            'prevention' => [
                'Drink safe water and eat freshly cooked food',
                'Get vaccinated against hepatitis B',
                'Always see a doctor for yellow skin or eyes — it is a sign, not a disease to treat at home',
            ],
        ],
    ],

];
