<?php

declare(strict_types=1);

/*
| Pancreas — story and conditions (handover 19, contract C4).
|
| The pancreas is one of the nine organs AnatomySeeder already publishes with
| its Tripo model (decision D3), so this file adds ONLY `story` and
| `conditions`. Its copy, structures, lessons and questions stay in the
| seeders that own them. Format: database/seeders/data/body/README.md.
|
| target_structure is a C1 node name (`pancreas__<structure-slug>`). On the
| single-mesh Tripo pancreas the viewer places the effect in a soft region
| around that structure's anchor; `null` affects the whole organ.
*/

return [

    'story' => [
        'how_it_works' => 'The pancreas is two glands sharing one body. About 98 per cent of it is made of '
            .'clusters of cells called acini, which produce around one and a half litres of pancreatic juice a '
            .'day. This juice carries enzymes for every kind of food: amylase for starch, trypsin and other '
            .'proteases for protein, and lipase for fat. The protein-digesting enzymes are made in an inactive '
            .'form so that they cannot digest the pancreas itself; they switch on only when they reach the '
            .'duodenum. The juice is also rich in bicarbonate, which neutralises the acid arriving from the '
            .'stomach. It flows along the pancreatic duct and enters the duodenum beside the bile duct. Scattered '
            .'through the gland are about a million islets of Langerhans, which have no duct at all. Their beta '
            .'cells sense rising blood glucose after a meal and release insulin, which lets cells take glucose in '
            .'and tells the liver to store it. Their alpha cells release glucagon when glucose falls, telling the '
            .'liver to release its stores. Together the two hormones keep blood glucose within a narrow, safe '
            .'range day and night.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'Regular, balanced meals', 'detail' => 'Whole grains, pulses, vegetables and protein release glucose slowly, so the islets are not hit by sudden sugar spikes.'],
            ['icon' => 'activity', 'title' => 'Daily exercise', 'detail' => 'Working muscles take up glucose easily, so less insulin is needed to keep blood glucose normal.'],
            ['icon' => 'weight', 'title' => 'A healthy weight', 'detail' => 'Extra fat, especially around the waist, makes cells resist insulin and forces the beta cells to work harder, the road to type 2 diabetes.'],
            ['icon' => 'moon', 'title' => 'Enough sleep', 'detail' => 'Short or poor sleep makes the body less sensitive to insulin the next day. Teenagers need about 8 to 10 hours a night.'],
            ['icon' => 'shield', 'title' => 'Blood glucose checks', 'detail' => 'Diabetes can develop quietly. People with a family history of diabetes, or who are overweight, should have their blood glucose tested.'],
        ],
        'harms' => [
            ['icon' => 'droplet', 'title' => 'Sugary drinks and sweets', 'detail' => 'Soft drinks, sweets and very sweet tea send blood glucose soaring and, over the years, raise weight and the risk of type 2 diabetes.'],
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'Heavy drinking is a leading cause of pancreatitis, because it can make the gland\'s own enzymes switch on inside it.'],
            ['icon' => 'alert', 'title' => 'Gallstones', 'detail' => 'A stone stuck where the bile duct and the pancreatic duct meet can dam pancreatic juice back into the gland and inflame it.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking roughly doubles the risk of pancreatic cancer and also raises the risk of type 2 diabetes and pancreatitis.'],
            ['icon' => 'hourglass', 'title' => 'Sitting still for hours', 'detail' => 'Inactive muscles resist insulin, so the pancreas has to release more of it to do the same job.'],
        ],
        'communication' => [
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'hormone', 'message' => 'After a meal I send insulin through the blood telling the liver to store glucose as glycogen; between meals my glucagon tells it to release glucose again.'],
            ['partner' => 'Intestine', 'organ' => 'intestine', 'channel' => 'hormone', 'message' => 'When acidic chyme reaches the duodenum, its lining releases secretin and cholecystokinin into the blood, telling me to send bicarbonate and enzymes.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The vagus nerve starts my juice flowing as soon as you see, smell or taste food, before the meal even reaches the gut.'],
            ['partner' => 'Muscles', 'organ' => null, 'channel' => 'hormone', 'message' => 'My insulin tells muscle cells to take glucose out of the blood and store it as glycogen for exercise.'],
        ],
        'narration' => 'I am your pancreas, a soft gland about fifteen centimetres long, hidden behind your '
            .'stomach. I have two jobs. First, I make about one and a half litres of digestive juice every day and '
            .'send it into your small intestine, where my enzymes break down starch, protein and fat. Second, '
            .'scattered through me are about a million tiny islands of cells that watch your blood sugar all the '
            .'time. When it rises after a meal, I release insulin; when it falls, I release glucagon. That balance '
            .'keeps your brain and muscles supplied with fuel. Because I lie so deep, you rarely notice me until '
            .'something goes wrong. Help me: choose water instead of sugary drinks, stay active, and keep to a '
            .'healthy weight.',
        'daily_numbers' => [
            ['label' => 'Pancreatic juice made', 'value' => 'About 1.5 litres a day'],
            ['label' => 'Islets of Langerhans', 'value' => 'About 1 million'],
            ['label' => 'Insulin released', 'value' => 'About 30–50 units a day in an adult'],
            ['label' => 'Healthy fasting blood glucose', 'value' => 'About 70–100 mg/dL'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'acute-pancreatitis',
            'name' => 'Acute pancreatitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.65,
            'target_structure' => null,
            'summary' => 'In acute pancreatitis the pancreas becomes suddenly inflamed, usually because its own '
                .'digestive enzymes switch on inside the gland and start to digest it. Most people recover within '
                .'about a week with hospital care, but a severe attack can be life-threatening.',
            'causes' => [
                'Gallstones blocking the shared opening of the bile duct and the pancreatic duct',
                'Heavy alcohol drinking',
                'Very high levels of fat (triglycerides) in the blood',
                'An injury to the abdomen, some medicines, or infections such as mumps',
            ],
            'signs' => [
                'Severe pain in the upper abdomen that spreads through to the back',
                'Pain that is worse after eating and eases a little when leaning forward',
                'Nausea, vomiting and fever',
                'A fast heartbeat and a tender, swollen belly',
            ],
            'prevention' => [
                'Avoid alcohol',
                'Keep to a healthy weight and eat less fried food to lower the risk of gallstones',
                'Get urgent medical care for severe upper abdominal pain that spreads to the back',
            ],
        ],
        [
            'slug' => 'type-1-diabetes',
            'name' => 'Type 1 diabetes',
            'category' => 'disease',
            'visual_preset' => 'atrophy',
            'intensity' => 0.4,
            'target_structure' => null,
            'summary' => 'In type 1 diabetes the immune system destroys the insulin-making beta cells in the '
                .'islets, so the body can no longer lower its blood glucose. It usually starts in childhood or the '
                .'teenage years and is not caused by eating sugar. Over the years the pancreas is often smaller '
                .'than normal. People with type 1 diabetes need insulin every day, and with good care they live '
                .'full, active lives.',
            'causes' => [
                'An autoimmune reaction, in which the immune system attacks the beta cells by mistake',
                'Genes inherited from parents that raise the risk',
                'Possible triggers, such as some viral infections, that are still being studied',
            ],
            'signs' => [
                'Great thirst and passing a lot of urine',
                'Losing weight despite eating well',
                'Tiredness and blurred vision',
                'Without treatment: vomiting, deep fast breathing and confusion (diabetic ketoacidosis), which is an emergency',
            ],
            'prevention' => [
                'It cannot yet be prevented, so noticing the early signs matters',
                'See a doctor promptly about unusual thirst, frequent urination and weight loss',
                'Daily insulin, regular glucose checks, healthy food and exercise prevent complications',
                'Friends and classmates can help by learning the signs of low blood sugar',
            ],
        ],
        [
            'slug' => 'pancreatic-cancer',
            'name' => 'Pancreatic cancer',
            'category' => 'disease',
            'visual_preset' => 'tumour-mass',
            'intensity' => 0.6,
            'target_structure' => 'pancreas__head',
            'summary' => 'Pancreatic cancer most often begins in the cells lining the ducts, usually in the head '
                .'of the gland. Because the pancreas lies so deep, it is often found late. A tumour in the head can '
                .'squeeze the common bile duct that runs through it, and the jaundice this causes is sometimes the '
                .'first sign.',
            'causes' => [
                'Smoking, the most important avoidable cause',
                'Getting older; most cases are in people over 60',
                'Long-standing pancreatitis, diabetes and obesity',
                'A family history of the disease',
            ],
            'signs' => [
                'Yellow skin and eyes, often without pain',
                'Pain in the upper abdomen or the back',
                'Unexplained weight loss and loss of appetite',
                'Pale, greasy stools that are hard to flush away',
            ],
            'prevention' => [
                'Never start smoking',
                'Keep to a healthy weight and stay active',
                'Avoid alcohol',
                'See a doctor about unexplained jaundice or weight loss',
            ],
        ],
    ],

];
