<?php

declare(strict_types=1);

/*
| Lungs — story and conditions (handover 19, contract C4).
|
| One of the nine organs AnatomySeeder already publishes with its Tripo model
| (decision D3): this file adds ONLY `story` and `conditions`. Format:
| database/seeders/data/body/README.md.
*/

return [

    'story' => [
        'how_it_works' => 'The lungs cannot move by themselves; the muscles around them do the work. When the '
            .'dome-shaped diaphragm contracts and flattens, and the rib muscles lift the ribs up and out, the '
            .'chest gets bigger, the pressure inside the lungs falls, and air rushes in through the nose, the '
            .'trachea and the two main bronchi. Each bronchus branches again and again, about 23 times, into '
            .'ever finer tubes that end in hundreds of millions of tiny air sacs called alveoli. Every alveolus '
            .'is wrapped in a net of capillaries, and the wall between air and blood is only about one cell '
            .'thick. Oxygen diffuses from the air into the blood, and carbon dioxide diffuses the other way. '
            .'When the muscles relax, the stretchy lungs spring back and push the used air out. All along the '
            .'airways, sticky mucus traps dust and germs, and tiny beating hairs called cilia sweep it up to '
            .'the throat to be swallowed or coughed out.',
        'needs' => [
            ['icon' => 'lungs', 'title' => 'Clean air', 'detail' => 'Smoke-free rooms and well-ventilated kitchens protect the airways; a mask helps on days of heavy dust or smog.'],
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'Running, swimming and sports strengthen the diaphragm and rib muscles so each breath moves more air.'],
            ['icon' => 'user', 'title' => 'Good posture', 'detail' => 'Sitting and standing tall gives the diaphragm room to move, so the lower lungs fill properly.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Drinking enough keeps the airway mucus thin, so the cilia can sweep it away easily.'],
            ['icon' => 'shield', 'title' => 'Vaccines and hygiene', 'detail' => 'Vaccines (including BCG against tuberculosis), washing hands and covering coughs cut the chance of lung infections.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking and vaping', 'detail' => 'Tobacco smoke paralyses the cilia, coats the lungs in tar and destroys alveoli; vapour also irritates the airways.'],
            ['icon' => 'alert', 'title' => 'Second-hand smoke', 'detail' => 'Breathing other people\'s smoke causes many of the same harms, especially in children.'],
            ['icon' => 'globe', 'title' => 'Polluted air', 'detail' => 'Traffic fumes, brick-kiln smoke and fine dust inflame the airways and make asthma attacks more likely.'],
            ['icon' => 'flame', 'title' => 'Smoke from cooking fires', 'detail' => 'Burning wood, dung or straw indoors without a chimney fills the room with smoke that damages the lungs over years.'],
            ['icon' => 'dna', 'title' => 'Infections', 'detail' => 'Bacteria and viruses cause pneumonia, and tuberculosis spreads through the air when an infected person coughs.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The medulla oblongata senses when carbon dioxide builds up in the blood and fires signals down the phrenic nerves telling the diaphragm to breathe faster and deeper.'],
            ['partner' => 'Diaphragm', 'organ' => 'diaphragm', 'channel' => 'mechanical', 'message' => 'Each time the diaphragm contracts and flattens, it pulls the bases of the lungs down and air flows in.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'The heart sends blood low in oxygen through the pulmonary arteries, and the lungs send it back through the pulmonary veins full of oxygen.'],
            ['partner' => 'Larynx', 'organ' => 'larynx', 'channel' => 'mechanical', 'message' => 'When something irritates the airway, the lungs push a blast of air up through the larynx — a cough that throws the irritant out.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'blood', 'message' => 'By breathing carbon dioxide out faster or slower, the lungs work with the kidneys to keep the blood from becoming too acidic.'],
        ],
        'narration' => 'We are your lungs, two soft, spongy organs filling most of your chest. With every '
            .'breath we fill with air, and deep inside us that air reaches around four hundred million tiny '
            .'air sacs, wrapped in blood vessels. There, oxygen slips into your blood and carbon dioxide slips '
            .'out, so every cell in your body can keep making energy. Spread flat, our inner surface would '
            .'cover about half a tennis court. We breathe about twenty thousand times a day, even while you '
            .'sleep, and we never ask you to remember. Tiny hairs sweep our airways clean. Please keep us '
            .'healthy: never smoke, stay away from other people\'s smoke, and run and play often.',
        'daily_numbers' => [
            ['label' => 'Breaths', 'value' => 'About 20,000 a day'],
            ['label' => 'Air breathed', 'value' => 'About 10,000 litres a day'],
            ['label' => 'Air per quiet breath', 'value' => 'About 500 mL'],
            ['label' => 'Oxygen taken in', 'value' => 'About 350 litres a day at rest'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'smokers-lungs',
            'name' => "Smoker's lungs",
            'category' => 'lifestyle',
            'visual_preset' => 'tar-deposits',
            'intensity' => 0.7,
            'target_structure' => null,
            'summary' => 'Years of smoking leave black tar deposits throughout the lungs, paralyse the cilia '
                .'and slowly destroy the walls of the alveoli. The result is chronic obstructive pulmonary '
                .'disease (COPD): a lasting cough and breathlessness that cannot be undone.',
            'causes' => [
                'Smoking cigarettes, bidis or hookah',
                'Long-term exposure to second-hand smoke',
                'Years of breathing smoke from indoor cooking fires or dusty workplaces',
            ],
            'signs' => [
                'A cough with mucus that lasts for months (smoker\'s cough)',
                'Breathlessness that slowly gets worse',
                'Wheezing and frequent chest infections',
            ],
            'prevention' => [
                'Never start smoking; stopping at any age slows the damage',
                'Keep homes and cars smoke-free',
                'Cook with good ventilation or an improved stove with a chimney',
            ],
        ],
        [
            'slug' => 'pneumonia',
            'name' => 'Pneumonia',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.65,
            'target_structure' => 'lungs__right-inferior-lobe',
            'summary' => 'An infection that inflames the alveoli in part of a lung, often a lower lobe. The air '
                .'sacs fill with fluid and pus, so less oxygen can cross into the blood. It is one of the most '
                .'common serious infections in children and older people.',
            'causes' => [
                'Bacteria, most often Streptococcus pneumoniae',
                'Viruses, such as influenza',
                'A weak immune system, malnutrition or smoke exposure raise the risk',
            ],
            'signs' => [
                'Fever, shivering and a cough with thick mucus',
                'Fast, difficult breathing',
                'Chest pain that is worse when breathing in',
                'In young children, the lower chest pulling in with each breath',
            ],
            'prevention' => [
                'Keep vaccinations up to date, including pneumococcal and measles vaccines',
                'Wash hands and cover coughs and sneezes',
                'Eat well and avoid smoke',
                'See a doctor quickly for fast breathing with fever',
            ],
        ],
        [
            'slug' => 'tuberculosis',
            'name' => 'Tuberculosis',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.6,
            'target_structure' => 'lungs__right-superior-lobe',
            'summary' => 'Tuberculosis (TB) is a bacterial infection that usually settles in the upper lobes. '
                .'It forms small nodules that can break down into cavities and heal with scarring. It is '
                .'curable with a full course of medicines.',
            'causes' => [
                'The bacterium Mycobacterium tuberculosis, spread through the air when someone with lung TB coughs',
                'Crowded, poorly ventilated living spaces',
                'Malnutrition, diabetes or HIV, which weaken the body\'s defences',
            ],
            'signs' => [
                'A cough lasting more than two weeks, sometimes with blood',
                'Fever and heavy sweating at night',
                'Weight loss and loss of appetite',
            ],
            'prevention' => [
                'BCG vaccination in infancy',
                'Get tested if a cough lasts more than two weeks — TB tests and treatment are free at government centres',
                'Finish the whole course of TB medicine, even after feeling better',
                'Keep rooms well ventilated',
            ],
        ],
        [
            'slug' => 'lung-cancer',
            'name' => 'Lung cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'lungs__left-superior-lobe',
            'summary' => 'A malignant tumour that grows from the cells lining the airways. It is the leading '
                .'cause of cancer deaths worldwide, and most cases are caused by smoking.',
            'causes' => [
                'Smoking — the cause of most lung cancers',
                'Second-hand smoke',
                'Long-term air pollution and exposure to asbestos or radon',
            ],
            'signs' => [
                'A cough that does not go away or changes',
                'Coughing up blood',
                'Chest pain, breathlessness and unexplained weight loss',
            ],
            'prevention' => [
                'Never smoke, and help others to quit',
                'Avoid second-hand smoke',
                'See a doctor about a cough lasting more than three weeks',
            ],
        ],
    ],

];
