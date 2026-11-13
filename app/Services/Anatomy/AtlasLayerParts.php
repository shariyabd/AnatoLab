<?php

declare(strict_types=1);

namespace App\Services\Anatomy;

/**
 * Which layer parts each organ owns in the Body Atlas (handover 19, B-ATLAS-V2).
 *
 * The C1 organs layer leaves out the twelve organs another layer already draws
 * (`coveredBy`: the skull is in the skeleton layer, the vascular system is the
 * arteries and veins layers). For those, this map names the layer nodes that
 * *are* the organ, so a click on the skull selects the skull. It also gives a
 * few organs-layer organs a second home, where a layer repeats them (the
 * lymphatic layer's spleen), so a click there selects the organ too.
 *
 * `'*'` means "every node of that layer no other organ claims".
 *
 * The node names are C1's (docs/handovers/19-waveA-contracts.md, A1-CORE
 * "Layer nodes"); a node missing from the shipped manifest is skipped.
 */
final class AtlasLayerParts
{
    public const ALL = '*';

    /**
     * @var array<string, array<string, list<string>|'*'>>
     */
    public const PARTS = [
        'skin' => ['skin' => ['skin__whole-body']],
        'skull' => ['skeleton' => ['skeleton__skull', 'skeleton__mandible']],
        'rib-cage' => ['skeleton' => ['skeleton__sternum', 'skeleton__ribs-left', 'skeleton__ribs-right']],
        // The sacrum and coccyx are fused vertebrae: they count with the column.
        'vertebral-column' => ['skeleton' => [
            'skeleton__cervical-spine',
            'skeleton__thoracic-spine',
            'skeleton__lumbar-spine',
            'skeleton__sacrum-coccyx',
            'skeleton__intervertebral-discs',
        ]],
        'pelvis' => ['skeleton' => ['skeleton__hip-bone-left', 'skeleton__hip-bone-right']],
        'hand' => ['skeleton' => ['skeleton__hand-left', 'skeleton__hand-right']],
        // The kneecap is the part of the knee a student can point at from the front.
        'knee-joint' => ['skeleton' => ['skeleton__patella-left', 'skeleton__patella-right']],
        'biceps-brachii' => ['muscles' => ['muscles__upper-limb-left', 'muscles__upper-limb-right']],
        'vascular-system' => ['arteries' => self::ALL, 'veins' => self::ALL],
        'spinal-cord' => ['nerves' => ['nerves__spinal-cord']],
        'peripheral-nerves' => ['nerves' => self::ALL],
        'lymphatic-system' => ['lymphatic' => self::ALL],
        // Second homes of organs the organs layer draws.
        'larynx' => ['skeleton' => ['skeleton__larynx-cartilages', 'skeleton__hyoid']],
        'spleen' => ['lymphatic' => ['lymphatic__spleen']],
        'thymus' => ['lymphatic' => ['lymphatic__thymus']],
    ];

    /**
     * Layer nodes the organs layer also draws. The atlas hides them while the
     * organs layer is on, so the same bone or gland is never drawn twice.
     *
     * @var array<string, list<string>>
     */
    public const REDUNDANT = [
        'skeleton' => ['skeleton__larynx-cartilages', 'skeleton__hyoid'],
        'lymphatic' => ['lymphatic__spleen', 'lymphatic__thymus'],
    ];

    /**
     * The system of every layer node no organ claims (the femur is
     * musculoskeletal). The organs layer names a system per node instead.
     *
     * @var array<string, string|null>
     */
    public const LAYER_SYSTEMS = [
        'skin' => 'integumentary',
        'skeleton' => 'musculoskeletal',
        'muscles' => 'musculoskeletal',
        'arteries' => 'cardiovascular',
        'veins' => 'cardiovascular',
        'nerves' => 'nervous',
        'lymphatic' => 'lymphatic',
        'organs' => null,
    ];

    /**
     * Shown on first load; the rest download when first switched on. Skin,
     * skeleton and organs are 3.5 MB together; the other five layers 2.2 MB.
     *
     * @var list<string>
     */
    public const INITIALLY_VISIBLE = ['skin', 'skeleton', 'organs'];

    /**
     * Resolves every organ's layer parts against the nodes the manifest ships.
     *
     * @param  array<string, list<string>>  $layerNodes  layer key => node names
     * @return array<string, list<array{layer: string, node: string}>> organ slug => parts
     */
    public static function resolve(array $layerNodes): array
    {
        $claimed = [];
        $parts = [];

        // Named nodes first, so '*' means "what is left".
        foreach (self::PARTS as $slug => $layers) {
            foreach ($layers as $layer => $nodes) {
                if ($nodes === self::ALL) {
                    continue;
                }

                foreach ($nodes as $node) {
                    if (in_array($node, $layerNodes[$layer] ?? [], true) && ! isset($claimed[$layer][$node])) {
                        $claimed[$layer][$node] = true;
                        $parts[$slug][] = ['layer' => $layer, 'node' => $node];
                    }
                }
            }
        }

        foreach (self::PARTS as $slug => $layers) {
            foreach ($layers as $layer => $nodes) {
                if ($nodes !== self::ALL) {
                    continue;
                }

                foreach ($layerNodes[$layer] ?? [] as $node) {
                    if (! isset($claimed[$layer][$node])) {
                        $claimed[$layer][$node] = true;
                        $parts[$slug][] = ['layer' => $layer, 'node' => $node];
                    }
                }
            }
        }

        return $parts;
    }
}
