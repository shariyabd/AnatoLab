<?php

declare(strict_types=1);

/*
| Extended relations — heart pilot (handover 20).
|
| Each row reads as a sentence: [subject, relation_type, related]. Ends are
| `organ-slug/structure-slug`. Only the types appended in handover 20; when
| an edge is uncertain it is left out.
*/

return [
    ['heart/pulmonary-trunk', 'connects_to', 'vascular-system/pulmonary-vessels'],
    ['vascular-system/pulmonary-vessels', 'connects_to', 'heart/left-atrium'],
    ['heart/aorta', 'connects_to', 'vascular-system/aorta'],
    ['vascular-system/venae-cavae', 'connects_to', 'heart/right-atrium'],
    // The brachiocephalic veins (in this row) unite to form the SVC.
    ['vascular-system/jugular-veins', 'connects_to', 'heart/superior-vena-cava'],
    // The coronary arteries arise from the root of the aorta.
    ['vascular-system/coronary-vessels', 'connects_to', 'heart/aorta'],

    ['vascular-system/coronary-vessels', 'supplies', 'heart/right-atrium'],
    ['vascular-system/coronary-vessels', 'supplies', 'heart/right-ventricle'],
    ['vascular-system/coronary-vessels', 'supplies', 'heart/left-atrium'],
    ['vascular-system/coronary-vessels', 'supplies', 'heart/left-ventricle'],

    ['vascular-system/coronary-vessels', 'drains', 'heart/right-ventricle'],
    ['vascular-system/coronary-vessels', 'drains', 'heart/left-ventricle'],

    // Parasympathetic fibres to the SA and AV nodes, both in the atria.
    ['peripheral-nerves/vagus-nerve', 'innervates', 'heart/right-atrium'],
    ['peripheral-nerves/vagus-nerve', 'innervates', 'heart/left-atrium'],
];
