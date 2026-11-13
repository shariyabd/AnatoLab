<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Organ;
use Illuminate\Database\Seeder;

/**
 * Editorial copy, thumbnails and Body Atlas placement for the nine published
 * organs — handover 18, contract C1.
 *
 * Runs after AnatomySeeder, which creates the rows this only updates. An organ
 * that is not there is skipped rather than created: this seeder owns copy, not
 * the anatomy taxonomy, and a stray row with no model would break the frozen
 * OrganDto contract.
 *
 * Idempotent by slug: every run writes the same values. Saved through Eloquent
 * rather than a mass update so OrganObserver fires and the anatomy cache drops
 * the stale organ graph (docs/architecture.md §11).
 *
 * Facts are standard textbook values pitched at 13–18 year-old students; where
 * sources disagree the common range is given rather than a false-precision
 * single number.
 *
 * Atlas placement (C1): y up, body height 10 units (soles −5, crown +5, so one
 * unit ≈ 17.5 cm), +x is the patient's LEFT, +z anterior. `size` is the organ's
 * largest real dimension in those units; the viewer scales the FIT_SIZE model
 * by `size / 3.8`. Rotations were chosen from the vertex distribution of each
 * GLB in public/models — only the brain was authored side-on (frontal pole at
 * −x, brainstem and cerebellum toward +x), so it alone turns a quarter-turn
 * about y to face +z. The others were authored in anterior view already: the
 * heart's apex sits toward +x/+z, the liver's right lobe and the pancreatic
 * head toward −x. The skin is the body shell itself and has no placement.
 */
final class OrganEditorialSeeder extends Seeder
{
    private const QUARTER_TURN = 1.5708;

    public function run(): void
    {
        foreach (self::definitions() as $slug => $attributes) {
            $organ = Organ::query()->where('slug', $slug)->first();

            if (! $organ instanceof Organ) {
                continue;
            }

            $organ->fill([
                ...$attributes,
                'thumbnail_path' => 'images/organs/'.$slug.'.webp',
            ]);
            $organ->save();
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'heart' => [
                'tagline' => 'The tireless pump',
                'key_facts' => [
                    self::fact('ruler', 'Size', 'About 12 cm long — roughly a closed fist'),
                    self::fact('weight', 'Weight', '250–350 g in adults'),
                    self::fact('activity', 'Resting rate', '60–100 beats per minute'),
                    self::fact('clock', 'Beats per day', 'About 100,000'),
                    self::fact('droplet', 'Output', 'About 5 litres of blood a minute at rest'),
                    self::fact('map-pin', 'Location', 'Middle of the chest, two-thirds left of the midline'),
                ],
                'did_you_know' => 'The heart sets its own rhythm. A cluster of cells called the sinoatrial '
                    .'node fires an electrical impulse on its own; nerves from the brain only speed it up '
                    .'or slow it down.',
                'medical_importance' => 'Heart disease — including coronary artery disease, heart attacks '
                    .'and heart failure — is the leading cause of death worldwide. Knowing the chambers, '
                    .'valves and coronary arteries is the foundation for understanding ECGs, heart '
                    .'murmurs and CPR.',
                'atlas_placement' => self::place([0.12, 2.3, 0.12], 0.75),
            ],

            'lungs' => [
                'tagline' => 'The body’s air exchange',
                'key_facts' => [
                    self::fact('layers', 'Lobes', 'Right lung 3, left lung 2'),
                    self::fact('lungs', 'Alveoli', 'Around 300–500 million air sacs'),
                    self::fact('ruler', 'Surface area', 'About 50–75 m² — close to half a tennis court'),
                    self::fact('activity', 'Breathing rate', '12–20 breaths a minute at rest'),
                    self::fact('info', 'Quiet breath', 'About 500 mL of air in and out'),
                    self::fact('map-pin', 'Location', 'Chest cavity, one either side of the heart'),
                ],
                'did_you_know' => 'The left lung is smaller than the right. It has a hollow called the '
                    .'cardiac notch that makes room for the heart, and only two lobes instead of three.',
                'medical_importance' => 'Asthma, pneumonia, COPD and lung cancer affect hundreds of millions '
                    .'of people, and smoking is the leading preventable cause of lung disease. Anatomy '
                    .'explains why an inhaled object usually lodges in the right main bronchus: it is '
                    .'wider, shorter and more vertical than the left.',
                'atlas_placement' => self::place([0.0, 2.58, 0.0], 1.55),
            ],

            'brain' => [
                'tagline' => 'Command centre of the body',
                'key_facts' => [
                    self::fact('weight', 'Weight', 'About 1.3–1.4 kg — around 2% of body weight'),
                    self::fact('brain', 'Neurons', 'About 86 billion'),
                    self::fact('zap', 'Energy use', 'About 20% of the body’s energy at rest'),
                    self::fact('droplet', 'Blood flow', 'About 750 mL a minute'),
                    self::fact('shield', 'Protection', 'Skull, three meninges and cerebrospinal fluid'),
                    self::fact('map-pin', 'Location', 'Cranial cavity of the skull'),
                ],
                'did_you_know' => 'Each side of the brain mostly controls the opposite side of the body. '
                    .'Most motor pathways cross over in the lower brainstem, so the left hemisphere moves '
                    .'your right hand.',
                'medical_importance' => 'Stroke, concussion, epilepsy and dementia all begin here. Because '
                    .'different regions have different jobs, doctors can predict symptoms from where an '
                    .'injury is — damage to Broca’s area in the left frontal lobe, for example, can make '
                    .'speaking difficult.',
                'atlas_placement' => self::place([0.0, 4.42, 0.02], 0.9, [0.0, self::QUARTER_TURN, 0.0]),
            ],

            'liver' => [
                'tagline' => 'The body’s chemical factory',
                'key_facts' => [
                    self::fact('weight', 'Weight', 'About 1.5 kg — the largest internal organ'),
                    self::fact('layers', 'Lobes', 'Right, left, caudate and quadrate'),
                    self::fact('droplet', 'Blood supply', 'About 1.5 L a minute, three-quarters via the portal vein'),
                    self::fact('flame', 'Workload', 'Hundreds of jobs, from bile to clotting proteins'),
                    self::fact('lightbulb', 'Regeneration', 'Can regrow from as little as a quarter of its tissue'),
                    self::fact('map-pin', 'Location', 'Upper right abdomen, under the diaphragm'),
                ],
                'did_you_know' => 'The liver can regenerate. If part of it is removed, the rest grows back '
                    .'to nearly full size within weeks — which is what makes living-donor liver '
                    .'transplants possible.',
                'medical_importance' => 'Hepatitis, fatty liver disease and cirrhosis can damage the liver '
                    .'silently for years. Because it filters blood arriving from the gut, it is also one of '
                    .'the most common places for cancer to spread to.',
                'atlas_placement' => self::place([-0.14, 1.62, 0.04], 0.85),
            ],

            'kidneys' => [
                'tagline' => 'The body’s filtration plant',
                'key_facts' => [
                    self::fact('ruler', 'Size', 'About 10–12 cm long each'),
                    self::fact('weight', 'Weight', 'About 150 g each'),
                    self::fact('droplet', 'Filtered daily', 'About 180 litres of blood plasma'),
                    self::fact('info', 'Urine', 'About 1–2 litres a day'),
                    self::fact('layers', 'Nephrons', 'About 1 million filtering units per kidney'),
                    self::fact('map-pin', 'Location', 'Back of the abdomen, T12–L3; the right sits a little lower'),
                ],
                'did_you_know' => 'You can live a healthy life with just one kidney. That is why a person '
                    .'can donate a kidney to a family member.',
                'medical_importance' => 'Kidney stones, urinary infections and chronic kidney disease — often '
                    .'caused by diabetes and high blood pressure — are common. When both kidneys fail, '
                    .'dialysis or a transplant has to take over cleaning the blood.',
                // The model is the pair, side by side along x — one placement covers both.
                'atlas_placement' => self::place([0.0, 1.45, -0.15], 0.95),
            ],

            'pancreas' => [
                'tagline' => 'Two glands in one',
                'key_facts' => [
                    self::fact('ruler', 'Length', 'About 12–15 cm'),
                    self::fact('weight', 'Weight', 'About 80–100 g'),
                    self::fact('droplet', 'Digestive juice', 'About 1.5 litres a day'),
                    self::fact('zap', 'Hormones', 'Insulin and glucagon control blood sugar'),
                    self::fact('layers', 'Islets', 'About 1 million islets of Langerhans'),
                    self::fact('map-pin', 'Location', 'Behind the stomach, head cradled by the duodenum'),
                ],
                'did_you_know' => 'Insulin was discovered in 1921 by Frederick Banting and Charles Best. '
                    .'Before that, type 1 diabetes was always fatal.',
                'medical_importance' => 'Type 1 diabetes happens when the immune system destroys the '
                    .'insulin-making beta cells. Pancreatitis and pancreatic cancer are serious partly '
                    .'because the organ lies so deep that symptoms often appear late.',
                'atlas_placement' => self::place([0.1, 1.35, -0.05], 0.9),
            ],

            'intestine' => [
                'tagline' => 'Where digestion is finished',
                'key_facts' => [
                    self::fact('ruler', 'Small intestine', 'About 6–7 m long'),
                    self::fact('ruler', 'Large intestine', 'About 1.5 m long'),
                    self::fact('layers', 'Absorbing surface', 'Folds, villi and microvilli give about 30 m²'),
                    self::fact('clock', 'Transit time', 'Food takes about 1–3 days to pass through'),
                    self::fact('shield', 'Microbiome', 'Trillions of helpful bacteria live in the colon'),
                    self::fact('map-pin', 'Location', 'Abdomen and pelvis, framed by the colon'),
                ],
                'did_you_know' => 'The cells lining the small intestine are replaced every 3–5 days — one '
                    .'of the fastest turnover rates of any tissue in the body.',
                'medical_importance' => 'Appendicitis, coeliac disease, inflammatory bowel disease and '
                    .'colorectal cancer all affect the intestines. Screening for colorectal cancer is one '
                    .'of the most effective ways to prevent cancer deaths.',
                'atlas_placement' => self::place([0.0, 0.55, 0.1], 1.5),
            ],

            'eyeball' => [
                'tagline' => 'Your window on the world',
                'key_facts' => [
                    self::fact('ruler', 'Diameter', 'About 24 mm'),
                    self::fact('weight', 'Weight', 'About 7–8 g'),
                    self::fact('eye', 'Photoreceptors', 'About 120 million rods and 6 million cones'),
                    self::fact('zap', 'Optic nerve', 'About 1.2 million nerve fibres to the brain'),
                    self::fact('clock', 'Blinking', 'About 15–20 times a minute'),
                    self::fact('map-pin', 'Location', 'The orbit, moved by six extraocular muscles'),
                ],
                'did_you_know' => 'Each eye has a blind spot where the optic nerve leaves, because there are '
                    .'no rods or cones there. You never notice it — your brain fills in the gap.',
                'medical_importance' => 'Short-sightedness, cataracts, glaucoma and diabetic eye disease are '
                    .'major causes of poor vision. Many can be treated or prevented if a routine eye test '
                    .'catches them early.',
                // Placed at the right eye (patient's right is −x); `mirror` asks the
                // atlas for the left eye as the reflection across x = 0.
                'atlas_placement' => self::place([-0.17, 4.33, 0.41], 0.14, mirror: true),
            ],

            'skin' => [
                'tagline' => 'The body’s living shield',
                'key_facts' => [
                    self::fact('layers', 'Layers', 'Epidermis, dermis and the fatty hypodermis'),
                    self::fact('ruler', 'Area', 'About 1.5–2 m² in adults'),
                    self::fact('weight', 'Weight', 'About 3.5–4 kg — the body’s largest organ'),
                    self::fact('info', 'Thickness', 'From 0.5 mm on the eyelids to about 4 mm on the back'),
                    self::fact('clock', 'Renewal', 'The outer layer replaces itself about every 4 weeks'),
                    self::fact('flame', 'Temperature', 'Sweat and blood flow hold the core near 37 °C'),
                ],
                'did_you_know' => 'You shed around 30,000–40,000 dead skin cells every minute, and a large '
                    .'share of household dust is made of them.',
                'medical_importance' => 'Skin cancer is the most common type of cancer, and sun protection '
                    .'greatly lowers the risk. Burns are graded by how many layers of skin they destroy, '
                    .'which decides how they are treated.',
                // The skin is the atlas's body shell, not an organ placed inside it.
                'atlas_placement' => null,
            ],
        ];
    }

    /**
     * @return array{icon: string, label: string, value: string}
     */
    private static function fact(string $icon, string $label, string $value): array
    {
        return ['icon' => $icon, 'label' => $label, 'value' => $value];
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $position
     * @param  array{0: float, 1: float, 2: float}  $rotation
     * @return array<string, mixed>
     */
    private static function place(array $position, float $size, array $rotation = [0.0, 0.0, 0.0], bool $mirror = false): array
    {
        $placement = ['position' => $position, 'size' => $size, 'rotation' => $rotation];

        if ($mirror) {
            $placement['mirror'] = true;
        }

        return $placement;
    }
}
