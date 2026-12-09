<?php

declare(strict_types=1);

/*
| Extended relations — lungs pilot (handover 20). [subject, type, related].
*/

return [
    // The trachea begins at the lower border of the cricoid cartilage.
    ['lungs/trachea', 'connects_to', 'larynx/cricoid-cartilage'],

    ['vascular-system/pulmonary-vessels', 'connects_to', 'lungs/right-superior-lobe'],
    ['vascular-system/pulmonary-vessels', 'connects_to', 'lungs/right-middle-lobe'],
    ['vascular-system/pulmonary-vessels', 'connects_to', 'lungs/right-inferior-lobe'],
    ['vascular-system/pulmonary-vessels', 'connects_to', 'lungs/left-superior-lobe'],
    ['vascular-system/pulmonary-vessels', 'connects_to', 'lungs/left-inferior-lobe'],

    // Pulmonary plexus: vagal fibres constrict the airways.
    ['peripheral-nerves/vagus-nerve', 'innervates', 'lungs/trachea'],
    ['peripheral-nerves/vagus-nerve', 'innervates', 'lungs/right-main-bronchus'],
    ['peripheral-nerves/vagus-nerve', 'innervates', 'lungs/left-main-bronchus'],

    // The phrenic nerve is the sole motor nerve of the diaphragm.
    ['peripheral-nerves/phrenic-nerve', 'innervates', 'diaphragm/right-dome'],
    ['peripheral-nerves/phrenic-nerve', 'innervates', 'diaphragm/left-dome'],
];
