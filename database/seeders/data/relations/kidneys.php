<?php

declare(strict_types=1);

/*
| Extended relations — kidneys pilot (handover 20). [subject, type, related].
*/

return [
    // Branches of the abdominal aorta / tributaries of the inferior vena cava.
    ['kidneys/renal-artery', 'connects_to', 'vascular-system/aorta'],
    ['kidneys/renal-vein', 'connects_to', 'vascular-system/venae-cavae'],
    // The ureteric orifices sit at the corners of the trigone.
    ['kidneys/ureter', 'connects_to', 'urinary-bladder/trigone'],

    ['kidneys/renal-artery', 'supplies', 'kidneys/cortex'],
    ['kidneys/renal-artery', 'supplies', 'kidneys/medulla'],
    ['kidneys/renal-vein', 'drains', 'kidneys/cortex'],
    ['kidneys/renal-vein', 'drains', 'kidneys/medulla'],

    // ADH (stored in the posterior lobe) acts on the medullary collecting ducts.
    ['pituitary-gland/posterior-lobe', 'regulates', 'kidneys/medulla'],
    // Aldosterone acts on the distal tubules and collecting ducts of the cortex.
    ['adrenal-glands/right-adrenal-gland', 'regulates', 'kidneys/cortex'],
    ['adrenal-glands/left-adrenal-gland', 'regulates', 'kidneys/cortex'],
];
