<?php

declare(strict_types=1);

/*
| Heart — story and conditions (handover 19, contract C4).
|
| The heart is one of the nine organs AnatomySeeder already publishes with its
| Tripo model (decision D3), so this file adds ONLY `story` and `conditions`.
| Its copy, structures, lessons and questions stay in the seeders that own
| them. Format: database/seeders/data/body/README.md.
|
| target_structure is a C1 node name. On the BodyParts3D heart every node
| below exists; on the single-mesh Tripo heart the viewer places the effect in
| a soft region around the structure's anchor.
*/

return [

    'story' => [
        'how_it_works' => 'The heart is two pumps side by side, sharing one wall. Its right side collects '
            .'used blood from the body in the right atrium and sends it from the right ventricle to the '
            .'lungs, a short trip, to drop off carbon dioxide and pick up oxygen. Its left side receives that '
            .'fresh blood in the left atrium and drives it out of the thick-walled left ventricle through the '
            .'aorta to every other organ. Each beat starts with an electrical spark in the sinoatrial node, a '
            .'natural pacemaker in the wall of the right atrium. The spark spreads across the atria, which '
            .'squeeze first, then pauses for a split second before racing down to the ventricles, which squeeze '
            .'from the apex upwards. Four valves open and close with the changing pressure, so blood only ever '
            .'moves forwards; their closing makes the "lub-dub" a doctor hears. The heart muscle itself is fed '
            .'by the coronary arteries, which branch off the aorta at its root.',
        'needs' => [
            ['icon' => 'activity', 'title' => 'Regular exercise', 'detail' => 'About 60 minutes of activity a day for teenagers — brisk walking, cycling, football, skipping — trains the heart to pump more blood with fewer beats.'],
            ['icon' => 'heart', 'title' => 'Food low in salt and saturated fat', 'detail' => 'Vegetables, fruit, pulses, fish and whole grains help keep blood pressure and blood cholesterol down.'],
            ['icon' => 'moon', 'title' => 'Enough sleep', 'detail' => 'During deep sleep the heart rate and blood pressure fall, giving the heart and blood vessels time to recover.'],
            ['icon' => 'weight', 'title' => 'A healthy body weight', 'detail' => 'Extra body fat, especially around the waist, raises blood pressure and makes the heart work harder with every beat.'],
            ['icon' => 'shield', 'title' => 'Blood pressure checks', 'detail' => 'High blood pressure has no symptoms, so the only way to know is to have it measured, and adults should do so regularly.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking and tobacco', 'detail' => 'Chemicals in smoke and in chewed tobacco such as jorda and gul damage artery linings, raise the heart rate and make blood more likely to clot.'],
            ['icon' => 'droplet', 'title' => 'Too much salt', 'detail' => 'Extra salt, including from chips, instant noodles and pickles, holds water in the blood and pushes blood pressure up.'],
            ['icon' => 'alert', 'title' => 'Fried and sugary food', 'detail' => 'Trans and saturated fats raise LDL cholesterol, and too much sugar leads to weight gain and diabetes — all of which narrow arteries.'],
            ['icon' => 'hourglass', 'title' => 'Sitting still for hours', 'detail' => 'An inactive lifestyle weakens the heart muscle and raises blood pressure, blood sugar and weight.'],
            ['icon' => 'zap', 'title' => 'Long-term stress', 'detail' => 'Stress hormones keep the heart rate and blood pressure high for long periods, which strains the heart and arteries.'],
            ['icon' => 'x-circle', 'title' => 'Untreated throat infections', 'detail' => 'A streptococcal sore throat that is not treated can lead to rheumatic fever, which can scar the heart valves for life.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'The medulla oblongata sends signals down the vagus nerve telling the pacemaker to slow down at rest, and sympathetic nerves telling it to speed up when you run.'],
            ['partner' => 'Adrenal glands', 'organ' => 'adrenal-glands', 'channel' => 'hormone', 'message' => 'In a fright, the adrenal glands release adrenaline into the blood, and the heart answers by beating faster and harder.'],
            ['partner' => 'Lungs', 'organ' => 'lungs', 'channel' => 'blood', 'message' => 'The right ventricle sends used blood to the lungs, and the lungs return it through the pulmonary veins full of fresh oxygen.'],
            ['partner' => 'Kidneys', 'organ' => 'kidneys', 'channel' => 'hormone', 'message' => 'When the atria are over-stretched by too much blood, the heart releases a hormone called ANP that tells the kidneys to pass out more salt and water.'],
            ['partner' => 'Blood vessels', 'organ' => 'vascular-system', 'channel' => 'mechanical', 'message' => 'Every beat sends a pressure wave along the arteries — the pulse you can feel at your wrist.'],
        ],
        'narration' => 'I am your heart, a muscle about the size of your fist, beating in the middle of your '
            .'chest. I have been working since weeks before you were born, and I have never taken a day off. '
            .'Every minute I push about five litres of blood around your body, and in a single day I beat '
            .'around one hundred thousand times. My right side sends blood to your lungs to collect oxygen; my '
            .'left side, the strongest part of me, sends it out to every organ, from your brain to your toes. '
            .'I set my own rhythm, but your brain can speed me up or slow me down. Keep me strong: move your '
            .'body every day, go easy on salt, and never start smoking.',
        'daily_numbers' => [
            ['label' => 'Heartbeats', 'value' => 'About 100,000 a day'],
            ['label' => 'Blood pumped', 'value' => 'About 7,000 litres a day'],
            ['label' => 'Blood pumped per beat', 'value' => 'About 70 mL from each ventricle'],
            ['label' => 'Resting heart rate', 'value' => '60–100 beats a minute'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'coronary-artery-disease',
            'name' => 'Coronary artery disease',
            'category' => 'lifestyle',
            'visual_preset' => 'plaque-narrowing',
            'intensity' => 0.65,
            'target_structure' => null,
            'summary' => 'Fatty plaques build up inside the coronary arteries, the vessels that feed the heart '
                .'muscle, and slowly narrow them. When the heart works harder, not enough blood can get '
                .'through, and if a plaque cracks, a clot can block the artery completely.',
            'causes' => [
                'Smoking or chewing tobacco',
                'High blood pressure',
                'High LDL cholesterol from a diet rich in fried and fatty food',
                'Diabetes and being overweight',
                'Lack of physical activity',
                'A family history of early heart disease',
            ],
            'signs' => [
                'Tightness or pain in the chest during exercise or stress that eases with rest (angina)',
                'Pain spreading to the left arm, neck or jaw',
                'Getting out of breath more easily than before',
                'Often no signs at all until a heart attack happens',
            ],
            'prevention' => [
                'Never start smoking or using tobacco',
                'Stay active every day',
                'Eat less salt, fried food and sugar, and more vegetables, fruit and pulses',
                'Have blood pressure, blood sugar and cholesterol checked as an adult',
            ],
        ],
        [
            'slug' => 'heart-attack',
            'name' => 'Heart attack',
            'category' => 'disease',
            'visual_preset' => 'discolouration',
            'intensity' => 0.7,
            'target_structure' => 'heart__left-ventricle',
            'summary' => 'A heart attack (myocardial infarction) happens when a clot suddenly blocks a coronary '
                .'artery. The patch of heart muscle it feeds, most often in the left ventricle, is starved of '
                .'oxygen and starts to die within minutes, turning pale and dusky.',
            'causes' => [
                'A plaque in a coronary artery cracks and a blood clot forms on it',
                'Long-standing coronary artery disease',
                'The same risk factors: smoking, high blood pressure, high cholesterol and diabetes',
            ],
            'signs' => [
                'Crushing or squeezing chest pain lasting more than a few minutes',
                'Pain spreading to the left arm, jaw, neck or back',
                'Sweating, breathlessness, nausea or feeling faint',
            ],
            'prevention' => [
                'Call emergency help at once if someone has these signs — every minute counts',
                'Look after the heart with exercise, a healthy diet and no tobacco',
                'People with heart disease should take their medicines exactly as the doctor advises',
            ],
        ],
        [
            'slug' => 'enlarged-heart',
            'name' => 'Enlarged heart',
            'category' => 'disease',
            'visual_preset' => 'enlargement',
            'intensity' => 0.6,
            'target_structure' => null,
            'summary' => 'An enlarged heart (cardiomegaly) is a sign that the heart has been overworked for a '
                .'long time. Its walls thicken or its chambers stretch, and over the years it pumps less well, '
                .'which can lead to heart failure.',
            'causes' => [
                'Years of untreated high blood pressure',
                'Damaged or leaking valves, for example after rheumatic fever',
                'Damage from an earlier heart attack',
                'Diseases of the heart muscle itself (cardiomyopathy)',
            ],
            'signs' => [
                'Breathlessness, especially when lying flat or climbing stairs',
                'Swollen ankles and feet',
                'Tiredness and a fast or irregular heartbeat',
            ],
            'prevention' => [
                'Keep blood pressure under control and have it checked regularly',
                'Get sore throats with fever treated to prevent rheumatic fever',
                'Limit salt and stay active',
                'See a doctor early about unexplained breathlessness or swollen ankles',
            ],
        ],
    ],

];
