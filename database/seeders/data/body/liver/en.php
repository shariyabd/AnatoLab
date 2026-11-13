<?php

declare(strict_types=1);

/*
| Liver — story and conditions (handover 19, contract C4).
|
| The liver is one of the nine organs AnatomySeeder already publishes with its
| Tripo model (decision D3), so this file adds ONLY `story` and `conditions`.
| Its copy, structures, lessons and questions stay in the seeders that own
| them. Format: database/seeders/data/body/README.md.
|
| target_structure is a C1 node name (`liver__<structure-slug>`). On the
| single-mesh Tripo liver the viewer places the effect in a soft region around
| that structure's anchor; `null` affects the whole organ.
*/

return [

    'story' => [
        'how_it_works' => 'The liver is a chemical factory built into the path of your blood. Every minute '
            .'about one and a half litres of blood flow through it, arriving from two directions. The hepatic '
            .'artery brings oxygen-rich blood from the aorta, while the hepatic portal vein brings blood straight '
            .'from the stomach and intestines, loaded with everything just absorbed from a meal. Inside, this '
            .'blood trickles slowly past plates of liver cells called hepatocytes. They take up glucose and store '
            .'it as glycogen, then release it again between meals. They build proteins such as albumin and the '
            .'clotting factors, turn toxic ammonia into urea for the kidneys to remove, and break down alcohol, '
            .'medicines and used hormones. They also store vitamins A, D and B12 and iron. At the same time they '
            .'make bile, up to a litre a day, which drains through the bile ducts to the gallbladder and on to '
            .'the duodenum to help digest fat. Cleaned blood leaves through the hepatic veins into the inferior '
            .'vena cava, on its way back to the heart.',
        'needs' => [
            ['icon' => 'droplet', 'title' => 'Safe drinking water', 'detail' => 'Hepatitis A and E viruses spread through water and food contaminated with faeces. Boiled or treated water and washing hands with soap keep them out.'],
            ['icon' => 'shield', 'title' => 'The hepatitis B vaccine', 'detail' => 'Hepatitis B vaccine is part of routine childhood immunisation, and anyone who missed it can still be vaccinated. It protects the liver for life.'],
            ['icon' => 'heart', 'title' => 'Food low in added sugar', 'detail' => 'Rice, vegetables, pulses, fish and fruit in sensible portions. Extra sugar, especially from soft drinks and sweets, is turned into fat inside the liver.'],
            ['icon' => 'activity', 'title' => 'Daily exercise', 'detail' => 'About 60 minutes of activity a day burns stored fat, including fat hidden in the liver, and keeps body weight healthy.'],
            ['icon' => 'alert', 'title' => 'Medicines used as directed', 'detail' => 'The liver breaks down almost every medicine. Taking more than the recommended dose, for example of paracetamol, can seriously damage it.'],
        ],
        'harms' => [
            ['icon' => 'x-circle', 'title' => 'Alcohol', 'detail' => 'The liver turns alcohol into acetaldehyde, a poison that injures liver cells. Regular drinking leads to fatty liver, inflammation and, in time, cirrhosis.'],
            ['icon' => 'weight', 'title' => 'Excess sugar and body fat', 'detail' => 'Sweet drinks, fried snacks and being overweight make fat build up in liver cells, now common even in teenagers.'],
            ['icon' => 'alert', 'title' => 'Hepatitis viruses in blood', 'detail' => 'Hepatitis B and C spread through infected blood: shared needles, unsterilised razors, piercing or dental tools, and unscreened blood transfusions.'],
            ['icon' => 'flame', 'title' => 'Mouldy nuts and grains', 'detail' => 'Mould on badly stored groundnuts, maize and rice can produce aflatoxin, a poison that damages the liver and raises the risk of liver cancer.'],
            ['icon' => 'hourglass', 'title' => 'Medicine overdoses and untested remedies', 'detail' => 'Too much paracetamol, or unlabelled herbal and body-building products, can poison liver cells within days.'],
        ],
        'communication' => [
            ['partner' => 'Intestine', 'organ' => 'intestine', 'channel' => 'blood', 'message' => 'The intestine sends everything it absorbs to me through the hepatic portal vein, so I check every meal before the rest of the body receives it.'],
            ['partner' => 'Pancreas', 'organ' => 'pancreas', 'channel' => 'hormone', 'message' => 'After a meal the pancreas sends insulin telling me to store glucose as glycogen; between meals its glucagon tells me to release glucose again.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'blood', 'message' => 'I turn poisonous ammonia into urea and send it through the blood to the kidneys, which pass it out in urine.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'In a fright, sympathetic nerves from the brain tell me to break down glycogen and pour glucose into the blood for the muscles.'],
            ['partner' => 'Heart', 'organ' => 'heart', 'channel' => 'blood', 'message' => 'Blood I have cleaned leaves through the hepatic veins into the inferior vena cava and reaches the right side of the heart within seconds.'],
        ],
        'narration' => 'I am your liver, the largest organ inside your body, tucked under your right ribs. I '
            .'weigh about one and a half kilograms and I do hundreds of jobs at once. Everything you absorb from '
            .'a meal comes to me first, through the portal vein. I store sugar for later, build the proteins that '
            .'help your blood clot, and break down poisons, alcohol and medicines. I make bile to help you digest '
            .'fat, and I keep a store of vitamins and iron. I work quietly: I can be badly damaged before you feel '
            .'anything at all. But I have a remarkable talent. If part of me is lost, I can grow back. Look after '
            .'me: drink safe water, get your hepatitis B vaccine, and choose water over sugary drinks.',
        'daily_numbers' => [
            ['label' => 'Blood flowing through', 'value' => 'About 1.5 litres a minute, over 2,000 litres a day'],
            ['label' => 'Bile made', 'value' => 'About 500–1,000 mL a day'],
            ['label' => 'Albumin made', 'value' => 'About 10–15 g a day'],
            ['label' => 'Glycogen stored', 'value' => 'About 100 g when full'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'fatty-liver-disease',
            'name' => 'Fatty liver disease',
            'category' => 'lifestyle',
            'visual_preset' => 'fatty-infiltration',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'Fat builds up inside liver cells until it makes up more than about one twentieth of the '
                .'liver, which turns pale, yellow and swollen. It is now common even in overweight teenagers. At '
                .'first it cannot be felt, but in some people the fat inflames the liver and, over years, scars '
                .'it. Caught early, it can be reversed.',
            'causes' => [
                'Being overweight, especially with fat around the waist',
                'Too much sugar, particularly sweet drinks, and too many refined carbohydrates',
                'Drinking alcohol',
                'Type 2 diabetes and too little physical activity',
            ],
            'signs' => [
                'Usually no symptoms at all',
                'Sometimes tiredness or a dull ache under the right ribs',
                'Often found by chance on an ultrasound scan or a blood test',
            ],
            'prevention' => [
                'Keep to a healthy weight; losing even a little extra weight reduces liver fat',
                'Cut down on sweet drinks, sweets and fried snacks',
                'Be active for at least 60 minutes a day',
                'Avoid alcohol',
            ],
        ],
        [
            'slug' => 'viral-hepatitis',
            'name' => 'Viral hepatitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => null,
            'summary' => 'Hepatitis means inflammation of the liver, and it is most often caused by viruses. '
                .'Hepatitis A and E spread through contaminated food and water and usually clear up within weeks. '
                .'Hepatitis B and C spread through blood and can stay in the body for life, slowly scarring the '
                .'liver.',
            'causes' => [
                'Hepatitis A and E viruses in water or food contaminated with faeces',
                'Hepatitis B and C viruses in infected blood, from shared needles, unsterilised razors or instruments, or unscreened blood transfusions',
                'Hepatitis B passing from an infected mother to her baby at birth',
            ],
            'signs' => [
                'Yellow skin and yellow whites of the eyes (jaundice)',
                'Dark urine and pale stools',
                'Tiredness, loss of appetite, nausea and fever',
                'Long-term hepatitis B or C may cause no signs for many years',
            ],
            'prevention' => [
                'Get vaccinated against hepatitis B',
                'Drink boiled or safely treated water and wash hands with soap before eating',
                'Never share needles, razors or toothbrushes, and make sure piercing and dental tools are sterile',
                'See a doctor for yellow eyes or dark urine instead of relying on untested remedies',
            ],
        ],
        [
            'slug' => 'cirrhosis',
            'name' => 'Cirrhosis',
            'category' => 'disease',
            'visual_preset' => 'nodular-scarring',
            'intensity' => 0.65,
            'target_structure' => null,
            'summary' => 'Cirrhosis is the end stage of long-term liver damage. Scar tissue replaces healthy '
                .'tissue, and the surviving liver cells regrow as lumps, called nodules, between the scars. The '
                .'liver becomes hard and knobbly, blood struggles to flow through it, and it can no longer do '
                .'all of its jobs.',
            'causes' => [
                'Long-term hepatitis B or C infection',
                'Years of heavy alcohol drinking',
                'Fatty liver disease that has gone on to inflame and scar the liver',
            ],
            'signs' => [
                'Tiredness, weakness and weight loss',
                'Yellow skin and eyes (jaundice)',
                'A swollen belly from fluid (ascites) and swollen ankles',
                'Bruising and bleeding easily, because fewer clotting proteins are made',
            ],
            'prevention' => [
                'Prevent hepatitis B with vaccination, and have hepatitis B and C treated early',
                'Avoid alcohol',
                'Keep to a healthy weight',
                'People with long-term liver disease need regular check-ups',
            ],
        ],
        [
            'slug' => 'gallstones',
            'name' => 'Gallstones',
            'category' => 'disease',
            'visual_preset' => 'stones',
            'intensity' => 0.6,
            'target_structure' => 'liver__gallbladder',
            'summary' => 'Gallstones are hard lumps that form in the gallbladder when bile contains too much '
                .'cholesterol or bilirubin. Many cause no trouble at all, but a stone that blocks the outlet of '
                .'the gallbladder or the common bile duct causes severe pain, and can lead to jaundice or an '
                .'inflamed pancreas.',
            'causes' => [
                'Bile that carries too much cholesterol',
                'Being overweight, or losing weight very quickly',
                'Being female, being older, or having a family history of gallstones',
                'Blood disorders that break red cells down quickly, such as thalassaemia',
            ],
            'signs' => [
                'Sudden, severe pain under the right ribs, often after a fatty meal, lasting from minutes to hours',
                'Pain spreading to the right shoulder blade',
                'Nausea and vomiting',
                'Fever or jaundice if a stone causes infection or blocks the bile duct',
            ],
            'prevention' => [
                'Keep to a healthy weight, and lose any extra weight gradually',
                'Eat regular meals with plenty of fibre and fewer fried foods',
                'Stay physically active',
                'See a doctor urgently for severe abdominal pain with fever or yellow eyes',
            ],
        ],
    ],

];
