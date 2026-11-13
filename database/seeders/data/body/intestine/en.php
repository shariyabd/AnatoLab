<?php

declare(strict_types=1);

/*
| Intestine — story and conditions (handover 19, contract C4).
|
| The intestine is one of the nine organs AnatomySeeder already publishes with
| its Tripo model (decision D3), so this file adds ONLY `story` and
| `conditions`. Its copy, structures, lessons and questions stay in the
| seeders that own them. Format: database/seeders/data/body/README.md.
|
| target_structure is a C1 node name (`intestine__<structure-slug>`). On the
| single-mesh Tripo intestine the viewer places the effect in a soft region
| around that structure's anchor; `null` affects the whole organ.
*/

return [

    'story' => [
        'how_it_works' => 'Your intestine is one long tube in two parts. The small intestine, about six metres '
            .'long, finishes digestion and absorbs your food. In the duodenum, bile from the liver and juice from '
            .'the pancreas pour onto the acidic chyme arriving from the stomach, neutralise it, and break food '
            .'down into sugars, amino acids and fatty acids. Waves of muscle contraction called peristalsis push '
            .'the mixture on through the jejunum and the ileum, where millions of finger-like villi soak up those '
            .'small molecules into the blood and lymph. Circular folds, villi and microvilli together give an '
            .'absorbing surface of about 30 square metres. What is left passes through the ileocaecal valve into '
            .'the large intestine. Over a day or more, the colon absorbs most of the remaining water and salts, '
            .'while trillions of bacteria ferment fibre, make vitamin K, and crowd out harmful germs. The '
            .'leftovers are stored as faeces until the rectum fills and you feel the urge to go to the toilet.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'Fibre', 'detail' => 'Vegetables, fruit, pulses such as dal, and whole grains add bulk that helps peristalsis and feeds helpful gut bacteria.'],
            ['icon' => 'droplet', 'title' => 'Plenty of water', 'detail' => 'Water keeps faeces soft. Without enough, the colon takes back too much and constipation follows.'],
            ['icon' => 'shield', 'title' => 'Clean food and water', 'detail' => 'Germs that cause diarrhoea, cholera and typhoid spread through contaminated water and food. Boiled water and hand-washing with soap stop them.'],
            ['icon' => 'activity', 'title' => 'Regular activity', 'detail' => 'Moving your body stimulates the muscle in the gut wall and keeps food moving along.'],
            ['icon' => 'clock', 'title' => 'Regular toilet habits', 'detail' => 'Going when you feel the urge, rather than holding on, prevents hard stools and constipation.'],
        ],
        'harms' => [
            ['icon' => 'x-circle', 'title' => 'Contaminated water and food', 'detail' => 'Germs in unsafe water or badly stored food cause diarrhoea, which can drain water and salts from the body within hours, especially in young children.'],
            ['icon' => 'alert', 'title' => 'A low-fibre, highly processed diet', 'detail' => 'Refined flour, fast food and red or processed meat slow the gut down and are linked with colorectal cancer.'],
            ['icon' => 'shield', 'title' => 'Intestinal worms', 'detail' => 'Roundworm eggs spread on unwashed hands and vegetables, and hookworm larvae enter through bare feet; both steal nutrients and can cause anaemia.'],
            ['icon' => 'dna', 'title' => 'Antibiotics taken without need', 'detail' => 'Antibiotics kill helpful gut bacteria along with harmful ones, and overuse breeds resistant germs. Take them only when a doctor prescribes them.'],
            ['icon' => 'flame', 'title' => 'Smoking and alcohol', 'detail' => 'Both raise the risk of colorectal cancer and irritate the lining of the gut.'],
        ],
        'communication' => [
            ['partner' => 'Stomach', 'organ' => 'stomach', 'channel' => 'mechanical', 'message' => 'The stomach releases chyme to me a few millilitres at a time through the pylorus, so my duodenum is never overwhelmed.'],
            ['partner' => 'Pancreas', 'organ' => 'pancreas', 'channel' => 'hormone', 'message' => 'When acid reaches my duodenum, I release secretin and cholecystokinin into the blood, telling the pancreas to send bicarbonate and enzymes.'],
            ['partner' => 'Gallbladder', 'organ' => 'liver', 'channel' => 'hormone', 'message' => 'When fat arrives, my cholecystokinin also tells the gallbladder to squeeze bile into me.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'Everything I absorb travels to the liver in the hepatic portal vein, so it can be checked and stored.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'My own network of nerves runs peristalsis, and the vagus nerve carries messages between me and the brain, including the feeling of being full.'],
        ],
        'narration' => 'I am your intestine, a tube about seven and a half metres long, folded neatly into your '
            .'belly. My first part, the small intestine, finishes digesting your meal and soaks up the goodness '
            .'through millions of tiny finger-like villi. If you could spread my inner lining out flat, it would '
            .'cover the floor of a large room. My second part, the large intestine, takes back the water and salts '
            .'you still need, and it is home to trillions of friendly bacteria that help protect you from germs. I '
            .'push food along with gentle waves of muscle, day and night, without you having to think about it. '
            .'Help me: eat vegetables, fruit and dal for fibre, drink clean water, and always wash your hands with '
            .'soap before eating.',
        'daily_numbers' => [
            ['label' => 'Fluid entering the small intestine', 'value' => 'About 8–9 litres a day, from food, drink and digestive juices'],
            ['label' => 'Fluid reaching the colon', 'value' => 'About 1.5 litres a day'],
            ['label' => 'Faeces produced', 'value' => 'About 100–200 g a day'],
            ['label' => 'Lining cells replaced', 'value' => 'Every 3–5 days'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'appendicitis',
            'name' => 'Appendicitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.75,
            'target_structure' => 'intestine__appendix',
            'summary' => 'Appendicitis is inflammation of the appendix, usually because its narrow opening becomes '
                .'blocked and bacteria multiply behind the blockage. It is most common between the ages of 10 and '
                .'30. Without an operation the swollen appendix can burst and spread infection through the abdomen.',
            'causes' => [
                'A small, hard lump of faeces blocking the opening of the appendix',
                'Swelling of the lymphoid tissue in its wall, for example after an infection',
                'Bacteria multiplying behind the blockage',
            ],
            'signs' => [
                'Pain that starts around the navel and moves to the lower right of the abdomen',
                'Pain that gets worse with moving, coughing or walking',
                'Loss of appetite, nausea and vomiting',
                'A mild fever',
            ],
            'prevention' => [
                'There is no sure way to prevent it, but a diet rich in fibre may lower the risk',
                'Get urgent medical help for worsening pain in the lower right abdomen; do not take laxatives or wait for it to pass',
                'An early operation, often through keyhole surgery, is safe and effective',
            ],
        ],
        [
            'slug' => 'typhoid-fever',
            'name' => 'Typhoid fever',
            'category' => 'disease',
            'visual_preset' => 'ulceration',
            'intensity' => 0.6,
            'target_structure' => 'intestine__ileum',
            'summary' => 'Typhoid fever is an infection with the bacterium Salmonella Typhi, spread through food or '
                .'water contaminated with faeces. The bacteria invade the lymphoid patches (Peyer\'s patches) in the '
                .'wall of the ileum, spread through the blood, and can leave ulcers in the ileum that, in severe '
                .'cases, bleed or break through the wall.',
            'causes' => [
                'Drinking water or eating food contaminated with the bacteria',
                'Eating raw salads or cut fruit washed in unsafe water',
                'Food prepared by someone carrying the bacteria who did not wash their hands',
                'Poor sanitation, and flooding that mixes sewage with drinking water',
            ],
            'signs' => [
                'A fever that climbs day by day',
                'Headache, weakness and stomach pain',
                'Constipation or diarrhoea, and loss of appetite',
                'In severe cases, bleeding from the gut or sudden severe abdominal pain',
            ],
            'prevention' => [
                'Drink boiled or safely treated water',
                'Wash hands with soap after using the toilet and before eating',
                'Eat food that is freshly cooked and still hot',
                'The typhoid vaccine gives protection; take antibiotics only as prescribed and finish the course',
            ],
        ],
        [
            'slug' => 'colorectal-cancer',
            'name' => 'Colorectal cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.8,
            'target_structure' => 'intestine__sigmoid-colon',
            'summary' => 'Colorectal cancer begins in the lining of the colon or the rectum, usually from a small '
                .'growth called a polyp that slowly turns cancerous over about ten years. Because that change is '
                .'slow, finding and removing polyps early prevents many cancers. It is most common in older adults, '
                .'but cases in younger adults are rising.',
            'causes' => [
                'Getting older, especially after 50',
                'A diet low in fibre and high in red and processed meat',
                'Smoking, alcohol and obesity',
                'Too little physical activity',
                'A family history of bowel cancer, or long-standing inflammatory bowel disease',
            ],
            'signs' => [
                'Blood in the stools or bleeding from the back passage',
                'A lasting change in bowel habit, such as looser stools or constipation',
                'Unexplained weight loss, and tiredness from anaemia',
                'Pain or a lump in the abdomen',
            ],
            'prevention' => [
                'Eat plenty of fibre from vegetables, fruit, pulses and whole grains',
                'Limit red and processed meat',
                'Stay active, keep to a healthy weight and do not smoke',
                'Adults should take part in screening when advised, and anyone with blood in their stools should see a doctor',
            ],
        ],
    ],

];
