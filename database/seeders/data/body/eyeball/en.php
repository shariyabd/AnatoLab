<?php

declare(strict_types=1);

/*
| Eyeball — story and conditions (handover 19, contract C4).
|
| One of the nine organs AnatomySeeder already publishes with its Tripo model
| (decision D3): this file adds ONLY `story` and `conditions`. Format:
| database/seeders/data/body/README.md.
|
| Cataract targets the cornea node on purpose. The clouding is in the lens,
| but on the Tripo eyeball the lens anchor sits below the pupil, and the
| pathology library's clouding preset reads as a milky pupil only when aimed
| at the cornea (handover 19 Wave A, A4-PATHOLOGY-LIB gaps).
*/

return [

    'story' => [
        'how_it_works' => 'The eye works like a living camera. Light first passes through the clear, curved '
            .'cornea, which does most of the bending. It then goes through the pupil, the hole in the '
            .'coloured iris, whose muscles make the pupil smaller in bright light and wider in the dark. Next '
            .'the flexible lens fine-tunes the focus: the ciliary muscle lets it grow rounder for near objects '
            .'and pulls it flatter for distant ones. The light crosses the clear jelly of the vitreous body '
            .'and lands, upside down, on the retina at the back of the eye. There about 120 million rods, for '
            .'dim light, and 6 million cones, for colour and detail, turn it into electrical signals. The '
            .'optic nerve carries these signals to the back of the brain, which turns the image the right way '
            .'up and joins the pictures from both eyes into one. Tears keep the front of the eye moist, clean '
            .'and supplied with oxygen, and every blink spreads a fresh layer.',
        'needs' => [
            ['icon' => 'heart', 'title' => 'Vitamin A', 'detail' => 'Dark green leafy vegetables, carrots, ripe mango, pumpkin, eggs and small fish help the rods work in dim light and protect against night blindness.'],
            ['icon' => 'clock', 'title' => 'Screen breaks', 'detail' => 'Follow the 20-20-20 rule: every 20 minutes, look at something about 20 feet (6 metres) away for 20 seconds.'],
            ['icon' => 'sun', 'title' => 'Outdoor time and daylight', 'detail' => 'Children who spend time outdoors every day are less likely to become short-sighted.'],
            ['icon' => 'eye', 'title' => 'Regular eye tests', 'detail' => 'An eye test finds short-sight and other problems early, and glasses fix most blurred vision.'],
            ['icon' => 'shield', 'title' => 'Clean hands and protection', 'detail' => 'Avoid rubbing the eyes with dirty hands, and wear goggles for welding, sports and working with chemicals.'],
        ],
        'harms' => [
            ['icon' => 'sun', 'title' => 'Staring at the sun', 'detail' => 'Looking directly at the sun, even during an eclipse, can burn the retina permanently.'],
            ['icon' => 'alert', 'title' => 'Injuries and fireworks', 'detail' => 'Sharp objects, balls and firecrackers can tear or bruise the eye; flying sparks cause serious burns.'],
            ['icon' => 'dna', 'title' => 'Infections', 'detail' => 'Germs spread by hands, towels and shared eye make-up cause conjunctivitis and can scar the cornea.'],
            ['icon' => 'hourglass', 'title' => 'Long hours of close-up screen use', 'detail' => 'Staring at phones for hours causes dry, tired eyes and, in children, is linked to short-sightedness.'],
            ['icon' => 'droplet', 'title' => 'Uncontrolled diabetes', 'detail' => 'High blood sugar damages the tiny blood vessels of the retina over years.'],
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Smoking makes cataracts and damage to the macula more likely.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Through the optic nerve, the eye sends about a million fibres of signals to the occipital lobe, which builds them into the picture you see.'],
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'When bright light hits the retina, the brainstem sends a signal back along the oculomotor nerve telling the iris to make the pupil smaller — in both eyes at once.'],
            ['partner' => 'Pineal gland', 'organ' => 'pineal-gland', 'channel' => 'nerve', 'message' => 'Special light-sensing cells in the retina tell the brain\'s body clock when it is day, and it tells the pineal gland to stop making the sleep hormone melatonin.'],
            ['partner' => 'Muscles that move the eye', 'organ' => null, 'channel' => 'mechanical', 'message' => 'Six small muscles pull on the tough sclera to turn both eyes together towards whatever you look at.'],
        ],
        'narration' => 'I am your eye, a ball about two and a half centimetres across, resting safely in a bony '
            .'socket in your skull. Light enters through my clear window, the cornea, and my coloured iris '
            .'controls how much gets in. My lens changes shape so that you can read a page close up or watch '
            .'a bird far away. At my back, millions of rods and cones turn light into signals, and my optic '
            .'nerve sends them to your brain, which builds the picture you see. I blink about fifteen times a '
            .'minute to keep myself clean and moist. Look after me: rest me from screens every twenty minutes, '
            .'and never, ever look straight at the sun.',
        'daily_numbers' => [
            ['label' => 'Blinks', 'value' => 'About 15,000–20,000 a day'],
            ['label' => 'Pupil width', 'value' => 'About 2 mm in bright light, up to 8 mm in the dark'],
            ['label' => 'Light receptors', 'value' => 'About 126 million in each eye'],
            ['label' => 'Eye movements', 'value' => 'Around 100,000 a day'],
        ],
    ],

    'conditions' => [
        [
            'slug' => 'cataract',
            'name' => 'Cataract',
            'category' => 'ageing',
            'visual_preset' => 'clouding',
            'intensity' => 0.7,
            'target_structure' => 'eyeball__cornea',
            'summary' => 'In a cataract the lens, normally crystal clear, slowly becomes cloudy, so the pupil '
                .'looks milky grey and vision turns blurred and dim. It is the most common cause of blindness '
                .'in the world, and a short operation that replaces the lens restores sight.',
            'causes' => [
                'Ageing — most people over 60 have some clouding of the lens',
                'Years of strong sunlight without eye protection',
                'Diabetes and smoking',
                'An eye injury, or long-term use of steroid medicines',
            ],
            'signs' => [
                'Cloudy, blurred or dim vision',
                'Glare and haloes around lights, especially at night',
                'Colours looking faded or yellowish',
                'A grey or white patch visible in the pupil',
            ],
            'prevention' => [
                'Wear a hat or sunglasses in strong sunlight',
                'Do not smoke, and keep diabetes under control',
                'Older people should have their eyes tested regularly — cataract surgery is simple and safe',
            ],
        ],
        [
            'slug' => 'conjunctivitis',
            'name' => 'Conjunctivitis',
            'category' => 'disease',
            'visual_preset' => 'inflammation',
            'intensity' => 0.55,
            'target_structure' => 'eyeball__sclera',
            'summary' => 'Conjunctivitis, often called pink eye, is inflammation of the conjunctiva, the thin '
                .'clear membrane covering the white of the eye and the inside of the eyelids. The eye turns red '
                .'and watery. Infectious conjunctivitis spreads easily in schools and families.',
            'causes' => [
                'Viruses or bacteria spread by hands, towels and pillowcases',
                'Allergies to pollen, dust or animal hair',
                'Irritation from smoke, chemicals or a stray eyelash',
            ],
            'signs' => [
                'Red, itchy or gritty-feeling eyes',
                'Watery or sticky discharge; eyelids stuck together in the morning',
                'Swollen eyelids',
            ],
            'prevention' => [
                'Wash hands often and avoid touching or rubbing the eyes',
                'Do not share towels, pillows or eye make-up',
                'See a doctor if the eye is painful, vision is blurred or it does not improve in a few days',
            ],
        ],
        [
            'slug' => 'diabetic-retinopathy',
            'name' => 'Diabetic retinopathy',
            'category' => 'disease',
            'visual_preset' => 'haemorrhage',
            'intensity' => 0.6,
            'target_structure' => 'eyeball__retina',
            'summary' => 'Years of high blood sugar damage the tiny blood vessels of the retina. They leak, '
                .'bleed and grow fragile new branches, and without treatment vision can be lost. It often has '
                .'no symptoms until it is advanced.',
            'causes' => [
                'Diabetes that is poorly controlled for many years',
                'High blood pressure and high cholesterol make it worse',
            ],
            'signs' => [
                'No signs at all in the early stages',
                'Blurred or patchy vision later',
                'Dark spots or strings floating in front of the eyes',
            ],
            'prevention' => [
                'Keep blood sugar and blood pressure under control',
                'People with diabetes should have a retina check every year',
                'Early laser treatment can save sight',
            ],
        ],
    ],

];
