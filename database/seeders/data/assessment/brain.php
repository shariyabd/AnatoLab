<?php

declare(strict_types=1);

/*
| Question bank — brain. Tops up AssessmentSeeder's brain set to the showcase
| mix (docs/handovers/18-showcase-program.md, W1-BANK-A). Format and rules are
| on Database\Seeders\QuestionBankSeeder.
*/

return [
    [
        'type' => 'spatial',
        'question' => 'Find the lobe that receives touch, temperature and pain signals from the body.',
        'answer' => 'parietal-lobe',
        'difficulty' => 2,
        'explanation' => 'The parietal lobe holds the primary somatosensory cortex, just behind the '
            .'central sulcus, which maps sensation from every part of the body.',
        'metadata' => ['hint' => 'It sits on top of the brain, behind the lobe that plans movement.'],
    ],
    [
        'type' => 'spatial',
        'question' => 'Find the deep groove that divides the cerebrum into left and right hemispheres.',
        'answer' => 'longitudinal-fissure',
        'difficulty' => 1,
        'explanation' => 'The longitudinal fissure runs front to back along the midline. The two '
            .'hemispheres are joined deep inside it by the corpus callosum.',
    ],
    [
        'type' => 'mcq',
        'question' => 'Which part of the brainstem sits above the medulla oblongata and relays signals to the cerebellum?',
        'difficulty' => 2,
        'explanation' => 'The pons ("bridge") connects the cerebrum and the cerebellum and also helps '
            .'the medulla control the rhythm of breathing.',
        'options' => [
            ['value' => 'cerebellum', 'label' => 'The cerebellum'],
            ['value' => 'pons', 'label' => 'The pons', 'correct' => true],
            ['value' => 'thalamus', 'label' => 'The thalamus'],
            ['value' => 'occipital', 'label' => 'The occipital lobe'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'Which lobe contains the primary motor cortex that starts voluntary movement?',
        'difficulty' => 2,
        'explanation' => 'The frontal lobe. The primary motor cortex runs in a strip just in front of '
            .'the central sulcus.',
        'options' => [
            ['value' => 'parietal', 'label' => 'The parietal lobe'],
            ['value' => 'temporal', 'label' => 'The temporal lobe'],
            ['value' => 'occipital', 'label' => 'The occipital lobe'],
            ['value' => 'frontal', 'label' => 'The frontal lobe', 'correct' => true],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'The left cerebral hemisphere mainly controls movement on which side of the body?',
        'difficulty' => 1,
        'explanation' => 'The right side. Most motor and sensory pathways cross the midline in the '
            .'brainstem, so each hemisphere looks after the opposite side of the body.',
        'options' => [
            ['value' => 'right', 'label' => 'The right side', 'correct' => true],
            ['value' => 'left', 'label' => 'The left side'],
            ['value' => 'both', 'label' => 'Both sides equally'],
            ['value' => 'head', 'label' => 'Only the head and face'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'After a fall onto the back of the head, a patient has lost part of their field '
            .'of vision although both eyes are undamaged. Which lobe was most likely injured?',
        'difficulty' => 2,
        'explanation' => 'The occipital lobe, at the back of the brain, contains the visual cortex. '
            .'Damage there causes loss of vision even when the eyes themselves are healthy.',
        'options' => [
            ['value' => 'frontal', 'label' => 'The frontal lobe'],
            ['value' => 'temporal', 'label' => 'The temporal lobe'],
            ['value' => 'occipital', 'label' => 'The occipital lobe', 'correct' => true],
            ['value' => 'parietal', 'label' => 'The parietal lobe'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'A patient walks unsteadily and overshoots when reaching for a cup, but the '
            .'strength in their arms and legs is normal. Which structure is most likely affected?',
        'difficulty' => 3,
        'explanation' => 'The cerebellum. It fine-tunes movement while it happens; damage makes '
            .'movement clumsy and poorly aimed rather than weak.',
        'options' => [
            ['value' => 'frontal', 'label' => 'The frontal lobe'],
            ['value' => 'cerebellum', 'label' => 'The cerebellum', 'correct' => true],
            ['value' => 'occipital', 'label' => 'The occipital lobe'],
            ['value' => 'medulla', 'label' => 'The medulla oblongata'],
        ],
    ],
    [
        'type' => 'mcq',
        'question' => 'What fluid surrounds the brain and cushions it inside the skull?',
        'difficulty' => 1,
        'explanation' => 'Cerebrospinal fluid (CSF). It is made in the ventricles of the brain and '
            .'flows around the brain and spinal cord, absorbing shocks.',
        'options' => [
            ['value' => 'plasma', 'label' => 'Blood plasma'],
            ['value' => 'lymph', 'label' => 'Lymph'],
            ['value' => 'csf', 'label' => 'Cerebrospinal fluid', 'correct' => true],
            ['value' => 'synovial', 'label' => 'Synovial fluid'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'Which part of the brain coordinates balance and smooth movement?',
        'difficulty' => 1,
        'explanation' => 'The cerebellum, tucked under the back of the cerebrum. It compares the '
            .'movement you intended with the movement you are making and corrects the difference.',
        'metadata' => [
            'rubric' => ['accepted' => ['cerebellum']],
        ],
        'examples' => [
            'pass' => ['Cerebellum', 'the cerebellum'],
            'fail' => ['cerebrum', 'medulla'],
        ],
    ],
    [
        'type' => 'short_answer',
        'question' => 'What name is given to the folded outer layer of grey matter covering the cerebrum?',
        'difficulty' => 2,
        'explanation' => 'The cerebral cortex. Its folds (gyri) and grooves (sulci) pack a large '
            .'surface area of neurons into the skull.',
        'metadata' => [
            'rubric' => ['accepted' => ['cortex']],
        ],
        'examples' => [
            'pass' => ['Cerebral cortex', 'the cortex'],
            'fail' => ['white matter', 'meninges'],
        ],
    ],
];
