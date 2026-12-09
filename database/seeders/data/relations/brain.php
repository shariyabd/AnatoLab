<?php

declare(strict_types=1);

/*
| Extended relations — brain pilot (handover 20). [subject, type, related].
*/

return [
    // Continuous at the foramen magnum.
    ['brain/medulla-oblongata', 'connects_to', 'spinal-cord/cervical-part'],
    // The vagus nerve leaves the brainstem from the medulla.
    ['peripheral-nerves/vagus-nerve', 'connects_to', 'brain/medulla-oblongata'],

    // Internal carotid → anterior and middle cerebral arteries. The occipital
    // lobe and cerebellum are mostly vertebrobasilar, so they are left out.
    ['vascular-system/carotid-arteries', 'supplies', 'brain/frontal-lobe'],
    ['vascular-system/carotid-arteries', 'supplies', 'brain/parietal-lobe'],
    ['vascular-system/carotid-arteries', 'supplies', 'brain/temporal-lobe'],

    // Cerebral veins → dural sinuses → internal jugular veins.
    ['vascular-system/jugular-veins', 'drains', 'brain/frontal-lobe'],
    ['vascular-system/jugular-veins', 'drains', 'brain/parietal-lobe'],
    ['vascular-system/jugular-veins', 'drains', 'brain/temporal-lobe'],
    ['vascular-system/jugular-veins', 'drains', 'brain/occipital-lobe'],
    ['vascular-system/jugular-veins', 'drains', 'brain/cerebellum'],

    // Releasing hormones (anterior); neurosecretory axons (posterior).
    ['pituitary-gland/hypothalamus', 'regulates', 'pituitary-gland/anterior-lobe'],
    ['pituitary-gland/hypothalamus', 'regulates', 'pituitary-gland/posterior-lobe'],
    // TSH.
    ['pituitary-gland/anterior-lobe', 'regulates', 'thyroid-gland/right-lobe'],
    ['pituitary-gland/anterior-lobe', 'regulates', 'thyroid-gland/left-lobe'],
    // ACTH.
    ['pituitary-gland/anterior-lobe', 'regulates', 'adrenal-glands/right-adrenal-gland'],
    ['pituitary-gland/anterior-lobe', 'regulates', 'adrenal-glands/left-adrenal-gland'],
];
