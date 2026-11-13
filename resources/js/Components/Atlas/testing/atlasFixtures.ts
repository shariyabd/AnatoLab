import type { AtlasLayer, AtlasOrgan, AtlasSystem } from '@/types/atlas'

/** A page-shaped atlas organ, drawn by the organs layer. Overrides win. */
export function atlasOrganFixture(overrides: Partial<AtlasOrgan> = {}): AtlasOrgan {
  const slug = overrides.slug ?? 'heart'
  return {
    id: '1',
    slug,
    name: 'Heart',
    system: { slug: 'cardiovascular', name: 'Cardiovascular', color: '#C8553D' },
    accentColor: '#E5484D',
    sex: null,
    source: { kind: 'layer', parts: [{ layer: 'organs', node: slug }] },
    published: true,
    illustrative: false,
    tagline: 'A tireless four-chambered pump.',
    thumbnailUrl: null,
    structureCount: 9,
    keyFacts: [
      { icon: 'heart-pulse', label: 'Beats a day', value: '~100,000' },
      { icon: 'weight', label: 'Weight', value: '~300 g' },
      { icon: 'droplet', label: 'Pumped a day', value: '~7,500 L' },
    ],
    ...overrides,
  }
}

export const ATLAS_ORGANS: AtlasOrgan[] = [
  atlasOrganFixture(),
  atlasOrganFixture({
    id: '2',
    slug: 'lungs',
    name: 'Lungs',
    system: { slug: 'respiratory', name: 'Respiratory', color: '#4F86B0' },
    accentColor: '#3E9EDB',
    tagline: 'Where air meets blood.',
    illustrative: true,
  }),
  atlasOrganFixture({
    id: '3',
    slug: 'liver',
    name: 'Liver',
    system: { slug: 'digestive', name: 'Digestive', color: '#C0852A' },
    tagline: null,
  }),
  atlasOrganFixture({
    id: '4',
    slug: 'pancreas',
    name: 'Pancreas',
    system: { slug: 'digestive', name: 'Digestive', color: '#C0852A' },
  }),
  atlasOrganFixture({
    id: '5',
    slug: 'skull',
    name: 'Skull',
    system: { slug: 'musculoskeletal', name: 'Musculoskeletal', color: '#9A5B3F' },
    source: {
      kind: 'layer',
      parts: [
        { layer: 'skeleton', node: 'skeleton__skull' },
        { layer: 'skeleton', node: 'skeleton__mandible' },
      ],
    },
    published: false,
    tagline: null,
    structureCount: 0,
    keyFacts: [],
  }),
  atlasOrganFixture({
    id: '6',
    slug: 'uterus',
    name: 'Uterus',
    system: { slug: 'reproductive', name: 'Reproductive', color: '#B0607A' },
    sex: 'female',
    illustrative: true,
    published: false,
    keyFacts: [],
  }),
  atlasOrganFixture({
    id: '7',
    slug: 'testes',
    name: 'Testes',
    system: { slug: 'reproductive', name: 'Reproductive', color: '#B0607A' },
    sex: 'male',
    keyFacts: [],
  }),
]

export const ATLAS_LAYERS: AtlasLayer[] = [
  {
    key: 'skin',
    url: '/models/bp3d/body/skin.glb',
    bytes: 371632,
    visible: true,
    system: 'integumentary',
  },
  {
    key: 'skeleton',
    url: '/models/bp3d/body/skeleton.glb',
    bytes: 856156,
    visible: true,
    system: 'musculoskeletal',
  },
  {
    key: 'nerves',
    url: '/models/bp3d/body/nerves.glb',
    bytes: 318964,
    visible: false,
    system: 'nervous',
  },
  {
    key: 'organs',
    url: '/models/bp3d/body/organs.glb',
    bytes: 2238884,
    visible: true,
    system: null,
    sexNodes: { uterus: 'female', testes: 'male' },
  },
]

export const ATLAS_SYSTEMS: AtlasSystem[] = [
  { slug: 'cardiovascular', name: 'Cardiovascular', color: '#C8553D', organCount: 1 },
  { slug: 'digestive', name: 'Digestive', color: '#C0852A', organCount: 2 },
  { slug: 'musculoskeletal', name: 'Musculoskeletal', color: '#9A5B3F', organCount: 1 },
  { slug: 'reproductive', name: 'Reproductive', color: '#B0607A', organCount: 2 },
  { slug: 'respiratory', name: 'Respiratory', color: '#4F86B0', organCount: 1 },
]
