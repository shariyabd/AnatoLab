<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MissionStatus;
use App\Enums\MissionType;
use App\Models\AnatomicalStructure;
use App\Models\Mission;
use App\Models\Organ;
use Illuminate\Database\Seeder;

/**
 * Missions for every organ (docs/handovers/18-showcase-program.md, W1-BANK-A).
 *
 * MissionSeeder ships two: "Trace the Blood" (heart, trace_pathway) and
 * "Name the Airways" (lungs, identify). This adds an `identify` mission to
 * every other organ that lacks one — the heart included — and a
 * `trace_pathway` wherever the organ's seeded structures form a real route
 * something travels along: air into the lungs, blood through the liver, urine
 * out of the kidney, food through the gut, light into the eye. The brain,
 * pancreas and skin get none; their structures are a map, not a route.
 *
 * Everything MissionSeeder's docblock says is load-bearing is kept verbatim:
 * targets are organ-scoped structure slugs; a prompt or hint never contains
 * its own target's name (they reach the browser — describe the function, not
 * the label); a mission whose targets do not all resolve to published
 * structures is skipped; and rows are idempotent by slug. The seeding code is
 * the same shape as MissionSeeder's on purpose — two seeders that validate
 * differently are two definitions of "a runnable mission".
 */
final class OrganMissionSeeder extends Seeder
{
    /** The same table MissionSeeder authors, so every mission scores alike. */
    private const SCORING = ['correct' => 10, 'after_hint' => 6, 'wrong' => 0];

    public function run(): void
    {
        foreach (self::missions() as $definition) {
            $this->seedMission($definition);
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedMission(array $definition): void
    {
        $organ = Organ::query()->where('slug', $definition['organ'])->first();

        if (! $organ instanceof Organ) {
            return;
        }

        /** @var list<array<string, string>> $steps */
        $steps = $definition['steps'];

        $slugs = array_map(static fn (array $step): string => $step['structure_id'], $steps);

        $resolved = AnatomicalStructure::query()
            ->where('organ_id', $organ->getKey())
            ->where('is_published', true)
            ->whereIn('slug', $slugs)
            ->pluck('slug');

        // Every step, or none of it (MissionSeeder rule 3).
        if ($resolved->count() !== count(array_unique($slugs))) {
            return;
        }

        Mission::query()->updateOrCreate(
            ['slug' => $definition['slug']],
            [
                'organ_id' => $organ->getKey(),
                'title' => $definition['title'],
                'description' => $definition['description'],
                'type' => $definition['type'],
                'difficulty' => $definition['difficulty'],
                'configuration' => [
                    'steps' => $steps,
                    'scoring' => self::SCORING,
                ],
                'status' => MissionStatus::Published,
            ],
        );
    }

    /**
     * Public and static so the seeder's test checks the same definitions.
     *
     * @return list<array<string, mixed>>
     */
    public static function missions(): array
    {
        return [
            ...self::identifyMissions(),
            ...self::pathwayMissions(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function identifyMissions(): array
    {
        return [
            [
                'slug' => 'four-chambers',
                'organ' => 'heart',
                'title' => 'Four Chambers',
                'description' => 'Find the two receiving chambers and the two pumping chambers of '
                    .'the heart. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 1,
                'steps' => [
                    [
                        'structure_id' => 'right-atrium',
                        'prompt' => 'Find the chamber that deoxygenated blood from the whole body '
                            .'flows into through the two great veins.',
                        'hint' => 'It is a thin-walled receiving chamber, high up on the side of the '
                            .'heart that serves the lungs.',
                        'explanation' => 'The right atrium, which both venae cavae drain into.',
                    ],
                    [
                        'structure_id' => 'right-ventricle',
                        'prompt' => 'Find the chamber that pumps deoxygenated blood out towards the '
                            .'lungs.',
                        'hint' => 'It forms most of the front of the heart, and its wall is far '
                            .'thinner than its partner\'s because the lungs are close by.',
                        'explanation' => 'The right ventricle, which pumps into the pulmonary trunk.',
                    ],
                    [
                        'structure_id' => 'left-atrium',
                        'prompt' => 'Find the chamber that the four pulmonary veins drain into.',
                        'hint' => 'It sits high at the back of the heart, on the side that pumps to '
                            .'the body.',
                        'explanation' => 'The left atrium, which receives oxygenated blood from the '
                            .'lungs.',
                    ],
                    [
                        'structure_id' => 'left-ventricle',
                        'prompt' => 'Find the chamber with the thickest muscular wall.',
                        'hint' => 'It forms the tip of the heart and pushes blood around the whole '
                            .'body.',
                        'explanation' => 'The left ventricle, which pumps into the aorta.',
                    ],
                ],
            ],
            [
                'slug' => 'lobes-of-the-brain',
                'organ' => 'brain',
                'title' => 'Lobes of the Brain',
                'description' => 'Find the four lobes of the cerebrum from what each one does. Any '
                    .'order.',
                'type' => MissionType::Identify,
                'difficulty' => 1,
                'steps' => [
                    [
                        'structure_id' => 'frontal-lobe',
                        'prompt' => 'Find the region behind the forehead that plans, makes decisions '
                            .'and starts voluntary movement.',
                        'hint' => 'It is the largest lobe and the last part of the brain to finish '
                            .'maturing.',
                        'explanation' => 'The frontal lobe.',
                    ],
                    [
                        'structure_id' => 'parietal-lobe',
                        'prompt' => 'Find the region on top of the brain that receives touch, '
                            .'temperature and pain signals.',
                        'hint' => 'It lies just behind the groove that separates movement from '
                            .'sensation.',
                        'explanation' => 'The parietal lobe, home of the somatosensory cortex.',
                    ],
                    [
                        'structure_id' => 'temporal-lobe',
                        'prompt' => 'Find the region at the side of the head that processes hearing '
                            .'and helps form memories.',
                        'hint' => 'It sits low on each side, roughly level with the ears.',
                        'explanation' => 'The temporal lobe, which holds the auditory cortex.',
                    ],
                    [
                        'structure_id' => 'occipital-lobe',
                        'prompt' => 'Find the region that processes what you see.',
                        'hint' => 'It is at the very back of the brain, as far from the eyes as it '
                            .'can be.',
                        'explanation' => 'The occipital lobe, which holds the visual cortex.',
                    ],
                ],
            ],
            [
                'slug' => 'around-the-liver',
                'organ' => 'liver',
                'title' => 'Around the Liver',
                'description' => 'Find the landmarks that store and carry bile and blood around the '
                    .'liver. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'gallbladder',
                        'prompt' => 'Find the pear-shaped sac that stores bile between meals.',
                        'hint' => 'It hangs in a hollow on the underside of the larger lobe.',
                        'explanation' => 'The gallbladder, which concentrates bile and releases it '
                            .'after a fatty meal.',
                    ],
                    [
                        'structure_id' => 'falciform-ligament',
                        'prompt' => 'Find the thin sickle-shaped fold that anchors the front of the '
                            .'liver to the diaphragm.',
                        'hint' => 'It runs up the front surface near the midline, between the two '
                            .'lobes.',
                        'explanation' => 'The falciform ligament.',
                    ],
                    [
                        'structure_id' => 'portal',
                        'prompt' => 'Find the wide vessel that brings nutrient-rich blood up from the '
                            .'gut.',
                        'hint' => 'It enters the underside of the liver and supplies about three '
                            .'quarters of its blood.',
                        'explanation' => 'The hepatic portal vein.',
                    ],
                    [
                        'structure_id' => 'common-bile-duct',
                        'prompt' => 'Find the tube that carries bile down towards the duodenum.',
                        'hint' => 'It descends from the underside of the liver and passes through '
                            .'the head of the pancreas.',
                        'explanation' => 'The common bile duct.',
                    ],
                ],
            ],
            [
                'slug' => 'parts-of-the-kidney',
                'organ' => 'kidneys',
                'title' => 'Parts of the Kidney',
                'description' => 'Find the kidney\'s protective wrapping, its filtering shell and '
                    .'the two vessels that serve it. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 1,
                'steps' => [
                    [
                        'structure_id' => 'renal-capsule',
                        'prompt' => 'Find the tough, smooth fibrous wrapping on the outside of the '
                            .'kidney.',
                        'hint' => 'It is the very outermost layer of the organ itself.',
                        'explanation' => 'The renal capsule, which protects the soft tissue inside.',
                    ],
                    [
                        'structure_id' => 'cortex',
                        'prompt' => 'Find the outer shell of tissue where blood is first filtered.',
                        'hint' => 'It lies just under the wrapping and holds the glomeruli.',
                        'explanation' => 'The renal cortex.',
                    ],
                    [
                        'structure_id' => 'renal-artery',
                        'prompt' => 'Find the vessel that brings blood straight from the aorta to be '
                            .'cleaned.',
                        'hint' => 'It enters at the hilum, behind its partner vessel.',
                        'explanation' => 'The renal artery.',
                    ],
                    [
                        'structure_id' => 'renal-vein',
                        'prompt' => 'Find the vessel that returns cleaned blood towards the inferior '
                            .'vena cava.',
                        'hint' => 'It leaves the hilum in front of the vessel that brought the blood '
                            .'in.',
                        'explanation' => 'The renal vein.',
                    ],
                ],
            ],
            [
                'slug' => 'parts-of-the-pancreas',
                'organ' => 'pancreas',
                'title' => 'Parts of the Pancreas',
                'description' => 'Find the regions of the gland from right to left, and the cells '
                    .'that make its hormones. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'head',
                        'prompt' => 'Find the widest part of the gland, cradled in the C-shaped loop '
                            .'of the duodenum.',
                        'hint' => 'It is at the right-hand end, next to the gut.',
                        'explanation' => 'The head of the pancreas.',
                    ],
                    [
                        'structure_id' => 'body',
                        'prompt' => 'Find the long middle section that crosses in front of the aorta.',
                        'hint' => 'It lies behind the stomach, between the narrow waist and the '
                            .'far end.',
                        'explanation' => 'The body of the pancreas.',
                    ],
                    [
                        'structure_id' => 'tail',
                        'prompt' => 'Find the narrow end that reaches over towards the spleen.',
                        'hint' => 'It is the left-hand tip of the gland.',
                        'explanation' => 'The tail of the pancreas.',
                    ],
                    [
                        'structure_id' => 'islets',
                        'prompt' => 'Find the clusters of cells that release insulin and glucagon '
                            .'into the blood.',
                        'hint' => 'They are scattered through the gland but packed most densely at '
                            .'its left end.',
                        'explanation' => 'The islets of Langerhans — the endocrine part of the gland.',
                    ],
                ],
            ],
            [
                'slug' => 'gut-landmarks',
                'organ' => 'intestine',
                'title' => 'Gut Landmarks',
                'description' => 'Find four landmarks of the intestine that clinicians refer to '
                    .'every day. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'duodenum',
                        'prompt' => 'Find the short C-shaped first stretch of the small intestine '
                            .'that receives bile and pancreatic juice.',
                        'hint' => 'It curves around the head of the pancreas, high in the abdomen.',
                        'explanation' => 'The duodenum.',
                    ],
                    [
                        'structure_id' => 'caecum',
                        'prompt' => 'Find the blind-ended pouch where the large intestine begins.',
                        'hint' => 'It sits in the lower right of the abdomen, just below where the '
                            .'small intestine joins.',
                        'explanation' => 'The caecum.',
                    ],
                    [
                        'structure_id' => 'appendix',
                        'prompt' => 'Find the narrow worm-like tube that becomes inflamed in '
                            .'appendicitis.',
                        'hint' => 'It hangs from the lower end of the pouch that starts the large '
                            .'intestine.',
                        'explanation' => 'The vermiform appendix.',
                    ],
                    [
                        'structure_id' => 'rectum',
                        'prompt' => 'Find the final straight stretch of the gut, whose stretching '
                            .'triggers the urge to defecate.',
                        'hint' => 'It is the lowest part, in the midline of the pelvis.',
                        'explanation' => 'The rectum.',
                    ],
                ],
            ],
            [
                'slug' => 'inside-the-eye',
                'organ' => 'eyeball',
                'title' => 'Inside the Eye',
                'description' => 'Find the eye\'s protective coat, its blood supply, its aperture '
                    .'control and its point of sharpest vision. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'sclera',
                        'prompt' => 'Find the tough white outer coat that holds the eye in shape.',
                        'hint' => 'It is the "white of the eye" and wraps almost the whole globe.',
                        'explanation' => 'The sclera.',
                    ],
                    [
                        'structure_id' => 'choroid',
                        'prompt' => 'Find the dark, blood-rich middle coat that feeds the outer '
                            .'retina.',
                        'hint' => 'It lies between the white outer coat and the light-sensitive '
                            .'inner layer.',
                        'explanation' => 'The choroid.',
                    ],
                    [
                        'structure_id' => 'iris',
                        'prompt' => 'Find the coloured ring of muscle that widens and narrows the '
                            .'pupil.',
                        'hint' => 'It sits just behind the clear front window of the eye.',
                        'explanation' => 'The iris.',
                    ],
                    [
                        'structure_id' => 'macula',
                        'prompt' => 'Find the small yellowish patch that gives the sharpest central '
                            .'vision.',
                        'hint' => 'It lies at the back of the eye, directly in line with the pupil.',
                        'explanation' => 'The macula, packed with cones.',
                    ],
                ],
            ],
            [
                'slug' => 'layers-of-the-skin',
                'organ' => 'skin',
                'title' => 'Layers of the Skin',
                'description' => 'Find the skin\'s three layers and two of the structures built into '
                    .'them. Any order.',
                'type' => MissionType::Identify,
                'difficulty' => 1,
                'steps' => [
                    [
                        'structure_id' => 'epidermis',
                        'prompt' => 'Find the outermost layer — the one in contact with the air.',
                        'hint' => 'It has no blood vessels of its own and constantly renews itself '
                            .'from its base.',
                        'explanation' => 'The epidermis.',
                    ],
                    [
                        'structure_id' => 'dermis',
                        'prompt' => 'Find the tough middle layer that holds the blood vessels, nerve '
                            .'endings and hair roots.',
                        'hint' => 'It is built from collagen and elastic fibres and gives skin its '
                            .'strength and stretch.',
                        'explanation' => 'The dermis.',
                    ],
                    [
                        'structure_id' => 'hypodermis',
                        'prompt' => 'Find the deepest layer, made largely of fat, that insulates and '
                            .'cushions the body.',
                        'hint' => 'It anchors the skin to the muscles underneath.',
                        'explanation' => 'The hypodermis (subcutaneous layer).',
                    ],
                    [
                        'structure_id' => 'sweat-gland',
                        'prompt' => 'Find the tightly coiled tube that releases a dilute salt '
                            .'solution to cool you down.',
                        'hint' => 'Its coil sits deep in the middle layer and its duct opens on the '
                            .'surface as a pore.',
                        'explanation' => 'The sweat gland.',
                    ],
                    [
                        'structure_id' => 'pacinian-corpuscle',
                        'prompt' => 'Find the onion-like receptor that detects deep pressure and '
                            .'vibration.',
                        'hint' => 'At about 1 mm long it is the largest touch receptor, and it lies '
                            .'deep.',
                        'explanation' => 'The Pacinian corpuscle.',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function pathwayMissions(): array
    {
        return [
            [
                'slug' => 'follow-the-breath',
                'organ' => 'lungs',
                'title' => 'Follow the Breath',
                'description' => 'Follow one breath of air from the neck down into the lower part '
                    .'of the left lung.',
                'type' => MissionType::TracePathway,
                'difficulty' => 1,
                'steps' => [
                    [
                        'structure_id' => 'trachea',
                        'prompt' => 'Air has passed the larynx. Click the single tube, held open by '
                            .'rings of cartilage, that it travels down next.',
                        'hint' => 'It is the only airway on the model that is not yet divided.',
                        'explanation' => 'The trachea carries every breath down into the chest.',
                    ],
                    [
                        'structure_id' => 'left-main-bronchus',
                        'prompt' => 'The airway splits in two. Click the branch that heads towards '
                            .'the side the heart sits on.',
                        'hint' => 'It is longer, narrower and more horizontal than its partner, '
                            .'because it has to pass the heart.',
                        'explanation' => 'The left main bronchus.',
                    ],
                    [
                        'structure_id' => 'left-inferior-lobe',
                        'prompt' => 'Click the lower of the two lobes on this side, where the air '
                            .'finally reaches the alveoli.',
                        'hint' => 'It sits below the oblique fissure and rests on the diaphragm.',
                        'explanation' => 'The left inferior lobe — here oxygen crosses into the '
                            .'blood.',
                    ],
                ],
            ],
            [
                'slug' => 'through-the-liver',
                'organ' => 'liver',
                'title' => 'Through the Liver',
                'description' => 'Follow blood from the gut, through the liver\'s processing tissue '
                    .'and back out towards the heart.',
                'type' => MissionType::TracePathway,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'portal',
                        'prompt' => 'Blood full of freshly absorbed nutrients leaves the intestines. '
                            .'Click the vessel that carries it into the liver.',
                        'hint' => 'It enters the underside of the liver and brings most of its '
                            .'blood.',
                        'explanation' => 'The hepatic portal vein.',
                    ],
                    [
                        'structure_id' => 'right-lobe',
                        'prompt' => 'The blood spreads out through the liver tissue to be processed. '
                            .'Click the larger of the two lobes it filters through.',
                        'hint' => 'It is by far the bigger lobe, under the dome of the diaphragm on '
                            .'the patient\'s right.',
                        'explanation' => 'The right lobe, where hepatocytes strip out nutrients and '
                            .'toxins.',
                    ],
                    [
                        'structure_id' => 'hepatic-veins',
                        'prompt' => 'Processed blood is ready to return to the heart. Click the '
                            .'vessels that drain it into the inferior vena cava.',
                        'hint' => 'They leave from the top and back of the liver, not its underside.',
                        'explanation' => 'The hepatic veins.',
                    ],
                ],
            ],
            [
                'slug' => 'make-urine',
                'organ' => 'kidneys',
                'title' => 'Make Urine',
                'description' => 'Follow fluid from the moment it is filtered out of the blood to the '
                    .'moment it leaves the kidney as urine.',
                'type' => MissionType::TracePathway,
                'difficulty' => 3,
                'steps' => [
                    [
                        'structure_id' => 'cortex',
                        'prompt' => 'Blood pressure forces water and small molecules out of the '
                            .'glomeruli. Click the region where this filtering happens.',
                        'hint' => 'It is the outer shell, just under the fibrous wrapping.',
                        'explanation' => 'The renal cortex.',
                    ],
                    [
                        'structure_id' => 'medulla',
                        'prompt' => 'The filtrate runs down the loops of Henle, where water is drawn '
                            .'back out. Click the region of cone-shaped pyramids.',
                        'hint' => 'It lies deeper, between the outer shell and the collecting '
                            .'funnels.',
                        'explanation' => 'The renal medulla, which concentrates the urine.',
                    ],
                    [
                        'structure_id' => 'major-calyx',
                        'prompt' => 'Urine drips from the tips of the pyramids. Click one of the '
                            .'short funnels that gathers it.',
                        'hint' => 'There are only two or three of these in each kidney.',
                        'explanation' => 'A major calyx.',
                    ],
                    [
                        'structure_id' => 'renal-pelvis',
                        'prompt' => 'The funnels merge. Click the flattened chamber they empty into.',
                        'hint' => 'It narrows as it leaves the kidney at the hilum.',
                        'explanation' => 'The renal pelvis.',
                    ],
                    [
                        'structure_id' => 'ureter',
                        'prompt' => 'Click the muscular tube that carries the urine down towards the '
                            .'bladder.',
                        'hint' => 'It squeezes urine along in waves, so it works even when you lie '
                            .'down.',
                        'explanation' => 'The ureter — and from here the urine is on its way to the '
                            .'bladder.',
                    ],
                ],
            ],
            [
                'slug' => 'the-digestive-journey',
                'organ' => 'intestine',
                'title' => 'The Digestive Journey',
                'description' => 'Follow a meal from the moment it leaves the stomach to the moment '
                    .'it is ready to leave the body.',
                'type' => MissionType::TracePathway,
                'difficulty' => 3,
                'steps' => [
                    [
                        'structure_id' => 'duodenum',
                        'prompt' => 'Acidic chyme leaves the stomach. Click the short curved stretch '
                            .'where bile and pancreatic juice are added.',
                        'hint' => 'It is the first and shortest part of the small intestine.',
                        'explanation' => 'The duodenum.',
                    ],
                    [
                        'structure_id' => 'jejunum',
                        'prompt' => 'Click the middle stretch of the small intestine, where most '
                            .'sugars and amino acids are absorbed.',
                        'hint' => 'It lies mainly in the upper left of the abdomen.',
                        'explanation' => 'The jejunum.',
                    ],
                    [
                        'structure_id' => 'ileum',
                        'prompt' => 'Click the last and longest part of the small intestine, where '
                            .'vitamin B12 is absorbed.',
                        'hint' => 'It coils mainly in the lower right of the abdomen.',
                        'explanation' => 'The ileum.',
                    ],
                    [
                        'structure_id' => 'caecum',
                        'prompt' => 'Click the pouch the small intestine empties into.',
                        'hint' => 'It is blind-ended, and the appendix hangs from it.',
                        'explanation' => 'The caecum, the start of the large intestine.',
                    ],
                    [
                        'structure_id' => 'colon',
                        'prompt' => 'Click the long tube that frames the small intestine and absorbs '
                            .'most of the remaining water.',
                        'hint' => 'It runs up the right side, across the top and down the left.',
                        'explanation' => 'The colon.',
                    ],
                    [
                        'structure_id' => 'sigmoid-colon',
                        'prompt' => 'Click the S-shaped stretch in the lower left that holds the '
                            .'waste until it is time to go.',
                        'hint' => 'It links the descending part to the final straight section.',
                        'explanation' => 'The sigmoid colon.',
                    ],
                    [
                        'structure_id' => 'rectum',
                        'prompt' => 'Click the final straight section, whose stretching tells you it '
                            .'is time.',
                        'hint' => 'It is the lowest part of the gut, in the midline of the pelvis.',
                        'explanation' => 'The rectum — the end of the journey.',
                    ],
                ],
            ],
            [
                'slug' => 'follow-the-light',
                'organ' => 'eyeball',
                'title' => 'Follow the Light',
                'description' => 'Follow light from the page you are reading, through the eye, to '
                    .'the signal that leaves for the brain.',
                'type' => MissionType::TracePathway,
                'difficulty' => 2,
                'steps' => [
                    [
                        'structure_id' => 'cornea',
                        'prompt' => 'Light reaches the eye. Click the clear dome it passes through '
                            .'first, where most of the bending happens.',
                        'hint' => 'It is the transparent front surface of the eye.',
                        'explanation' => 'The cornea.',
                    ],
                    [
                        'structure_id' => 'lens',
                        'prompt' => 'After passing through the pupil, the light is fine-tuned by a '
                            .'flexible structure the ciliary muscle reshapes. Click it.',
                        'hint' => 'It sits directly behind the pupil.',
                        'explanation' => 'The lens.',
                    ],
                    [
                        'structure_id' => 'retina',
                        'prompt' => 'The focused image lands on the light-sensitive layer lining the '
                            .'back of the eye. Click it.',
                        'hint' => 'It is the innermost of the eye\'s three coats and holds the rods '
                            .'and cones.',
                        'explanation' => 'The retina.',
                    ],
                    [
                        'structure_id' => 'optic',
                        'prompt' => 'The photoreceptors have turned light into signals. Click the '
                            .'cable that carries them to the brain.',
                        'hint' => 'It leaves the back of the eye, slightly towards the nose.',
                        'explanation' => 'The optic nerve.',
                    ],
                ],
            ],
        ];
    }
}
