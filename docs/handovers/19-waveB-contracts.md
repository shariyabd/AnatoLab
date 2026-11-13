# Wave B (handover 19) delivered contracts

## B0-GLOSSARY

### Summary
I created /Users/6amtech/Downloads/anatony/lang/bn-glossary.json. It is the single source of Bangla terms for every lane and uses the format in the brief: {style, systems, organs, structures, terms}.

What it holds:
- **style**: 19 rules. They cover audience, register (standard Bangladeshi Bangla, no সাধু forms), how to address the reader (আপনি), Bangla Academy/NCTB spelling, when to add the English in parentheses the first time a term appears, and how to use `alt`. Also: ডান/বাম in structure names, Bangla digits everywhere except inside codes like C1, CO₂ and pH, decimals and ranges, units (মিলিলিটার/মিলি, কেজি, and mmHg and mg/dL kept in Latin script), sentence case for the English, the দাঁড়ি and other punctuation, plurals and counters, a clinical tone for reproductive topics, answer keys never reaching the client in Bangla either, the label "Illustrative visualisation" (প্রতীকী চিত্রায়ণ), and the key conventions.
- **systems**: all 11 body systems.
- **organs**: all 44 organ slugs in the manifest, each with en and bn, plus an optional `alt` for a common everyday word (e.g. বৃক্ক, alt কিডনি; সুষুম্নাকাণ্ড, alt মেরুরজ্জু).
- **structures**: 407 entries. That is every one of the 383 manifest nodes, plus the 24 AnatomySeeder structures that have no manifest node (e.g. kidneys__cortex, liver__falciform-ligament, pancreas__islets, the skin layers, brain__longitudinal-fissure). Each has en, bn and showEnglish. For manifest nodes the en text is copied exactly from the manifest.
- **terms**: 489 entries. They cover general anatomy and biology, physiology (blood pressure, heart rate, O₂/CO₂, hormones including insulin, adrenaline and ADH, nerve impulse, digestion, absorption, filtration, enzyme, immune, inflammation…), anatomical directions, about 90 health and condition terms (everything the brief listed plus common reproductive, eye, ear, bone, skin and infectious conditions), and all 18 C5 pathology preset keys. They also cover the 8 body layers, the 8 living-body scenarios, vitals and units, the C4 condition categories and communication channels, living-body events, and the learning-interface words.

I built the file with a throwaway script in the scratchpad. It checks that every manifest node, every AnatomySeeder structure, every organ and every system is covered, that keys are unique and well-formed, and that no Latin digit appears in any Bangla value except inside codes. It passed.

### Contract notes
Structure keys use the C1 node name `<organ-slug>__<structure-slug>`, not the bare slug. Slugs such as body, head, apex, fundus and right-lobe repeat across organs, so a bare slug would clash. Seeder-only structures use the same `<organ>__<seeder-slug>` form (e.g. liver__portal, kidneys__ureter). Beyond the brief's {en,bn} format I added one optional field: `alt` on systems, organs and terms. It holds a common everyday or alternative word; bn stays the main term for labels and questions. Term keys are grouped by prefix: layer_*, preset_* (the C5 keys with - changed to _), scenario_*, channel_*, category_*, vital_*, unit_*, dir_*. I added no `version` key, to keep exactly the top-level keys in the brief. showEnglish=false marks everyday words (ত্বক, দাঁত, পিত্তথলি, ডান বৃক্ক…) that never take the English in parentheses.

### Gaps
- The existing database/seeders/data/body/stomach/bn.php (not my file) writes the stomach body as 'বডি (দেহ)'. The glossary uses 'দেহ', to match pancreas, uterus and bladder. That file writes ধমনি and the other stomach names the same way the glossary does.
- Of the terms the brief asked for, none lacked a standard term. These are my own choices, based on common Bangladeshi textbook or clinical usage, and are worth a native-speaker review: কাচসদৃশ রস (vitreous), আংটাকৃতি প্রবর্ধক (uncinate process), বিপরীতক্রিয়া পেশি (antagonist), ব্রঙ্কাই-বৃক্ষ (bronchial tree), মহাশিরা-ছিদ্র (caval opening), প্রতীকী চিত্রায়ণ (illustrative visualisation), পরীক্ষা তদারকি (proctoring), পরীক্ষার সততা (integrity), টানা দিন (streak), দক্ষতা (mastery), and the preset labels.
- No one has reviewed the whole file as a native speaker; the Bangla was checked only against the NCTB terms I know.

## B5-LYMPH-IMMUNE

### Summary
I wrote the full English and Bangla content for the four lymphatic and immune organs: spleen, thymus, tonsils and lymphatic-system. All four GLBs are on disk, so all four publish on the next seed.

Each organ has:
- **Organ copy:** tagline, description, 6 key facts, did-you-know and medical importance.
- **Structures:** one per node in public/models/bp3d/manifest.json, using the exact node names. That is 8 for spleen, 7 for thymus, 8 for tonsils and 14 for lymphatic-system (spleen and thymus appear there as structures too). Each has a Terminologia Anatomica term, description, function, location and a difficulty of 1–3.
- **Story:** how_it_works is 142–156 words. There are 5–6 needs, 5 harms, 5 communication links using valid channels and partner organ slugs (null for bone marrow and skeletal muscles), a first-person narration of 111–124 words that ends with a health tip, and 3–4 daily numbers.
- **Conditions:** 3–4 per organ, using only C5 presets, with a real target node wherever the effect is local:
  - spleen: splenomegaly (enlargement), ruptured spleen (haemorrhage), splenic infarction (discolouration)
  - thymus: thymic involution (atrophy), thymoma (tumour-mass), thymic hyperplasia (enlargement)
  - tonsils: tonsillitis (inflammation), enlarged adenoids (enlargement), quinsy (swelling), tonsil stones (stones)
  - lymphatic-system: swollen nodes (enlargement), lymphoedema (swelling), lymphoma (tumour-mass), TB of the lymph nodes (nodular-scarring)
- **Lesson:** one guided 7-step lesson using real structure slugs, an ordered-selection activity, and a knowledge check with exactly one correct option.
- **Questions:** 12 per organ — 4 spatial, 6 MCQ (2 of them scenario-based) and 2 short answers with English and Bangla rubrics. Every organ has questions at difficulty 1, 2 and 3.

The content is pitched at ages 13–18 and includes Bangladesh-specific context: kala-azar, malaria, thalassaemia carrier screening, filariasis in the northern districts, TB of the neck nodes, the diphtheria vaccine, brick-kiln air pollution, and free treatment at government TB centres.

bn.php translates every text field: organ, key facts, structures, story lists (item by item), conditions, lesson steps including outcomes, blocks and the knowledge-check options, question stems, explanations, hints, option labels and Bangla rubrics. It uses আপনি in the narration (the tonsils speak as আমরা, "we"), Bangla digits, the glossary terms, and English or Latin in parentheses the first time a scientific term appears.

The new test, tests/Feature/Content/BodyLymphImmuneContentTest.php, runs the real BodyContentSeeder in memory against the real manifest rows (40 tests, 1373 assertions). It checks:
- each organ is published when its GLB exists
- published structures match the manifest nodes exactly
- the story is complete within its limits, with every list item in Bangla
- conditions use C5 presets and their own nodes, with Bangla text
- there are at least 12 questions with the required type and difficulty mix
- every Bangla question, option, hint, rubric and lesson field is present, and lesson structure slugs are real
- every Bangla rubric phrase is marked correct by the real attempt endpoint, and a wrong Bangla answer is marked wrong
- the Explore props and the quiz payload carry no answer key, rubric or explanation, in both en and bn

Two tests in tests/Feature/Body/BodyContentSeederTest.php currently fail ("publishes a new organ…" and "seeds every question type the stomach bank declares"). They expect 14 questions and 5 MCQs for the stomach, but the stomach content now has 16 and 7. Those files belong to another lane and I did not touch them. The shared test "ships only body content that validates" passes.

### Contract notes
- Follows the README and the stomach example exactly. The validator allows structure and question difficulty of 1–3 only (the brief said 1–5), so I used 1–3.
- Structure nodes and slugs are taken from the manifest unchanged.
- Question keys use `<organ-slug>.<type>.<name>`.
- Lesson slugs are prefixed with the organ so they stay unique across lanes: spleen-the-blood-filter, thymus-school-for-t-cells, tonsils-ring-of-guards, lymphatic-system-journey-of-lymph.
- Knowledge-check references use `<lesson-slug>.<something>`.
- Communication partner `organ` slugs point only to existing organs: liver, brain, stomach, lymphatic-system, adrenal-glands, heart, ear, tongue, intestine, diaphragm, thymus. Bone marrow, testes/ovaries and skeletal muscles use null.
- The tonsils narration is first-person plural ("We are your tonsils"; Bangla আমরা), because the organ is plural. The validator counts only words; if strictly singular "I" is required, say so and I will change it.
- Invariant 4: Bangla rubrics are stored only as metadata.rubric_bn. The test shows no rubric, answer key or explanation reaches the Explore props or the quiz payload in either locale.
- No shared registries touched, no DB migrate/seed, no npm or composer changes.

### Gaps
- Bangla terms not in lang/bn-glossary.json, where I used the standard textbook or clinical form. Please review and add them: বক্ষাস্থি (Sternum); লোহিত পাল্প (Red pulp) / শ্বেত পাল্প (White pulp); ম্যাক্রোফেজ; বিলিরুবিন; অস্থিমজ্জা (bone marrow); কালাজ্বর (kala-azar); গ্ল্যান্ডুলার ফিভার; স্প্লিনোমেগালি; প্লীহার ইনফার্কশন; পেরিকার্ডিয়াম; কর্টেক্স/মেডুলা (thymic); হ্যাসালের কণিকা; মায়াস্থেনিয়া গ্রাভিস; থাইমোমা; থাইমাসের সংকোচন (ইনভল্যুশন); থাইমাসের হাইপারপ্লাসিয়া; ডিজর্জ সিনড্রোম; গলবিল / নাসাগলবিল; কোমল তালু; ক্রিপ্ট; ওয়ালডেয়ারের বলয়; বাতজ্বর (rheumatic fever); টনসিলের পাশে ফোড়া (কোয়িনসি); টনসিল-পাথর (টনসিলোলিথ); ডিপথেরিয়া; এইচপিভি; কাইল (chyle); ল্যাকটিয়াল; লিম্ফিডিমা; লিম্ফ্যাটিক ফাইলেরিয়াসিস (গোদ রোগ); লিম্ফাডেনোপ্যাথি; হজকিন লিম্ফোমা; সাবক্ল্যাভিয়ান শিরা; অভ্যন্তরীণ জুগুলার শিরা; মেসেন্টারি; কঙ্কালপেশি; প্লীহা শিরা/ধমনি (already in the glossary, noted for consistency).
- tests/Feature/Body/BodyContentSeederTest.php has 2 failing tests caused by the stomach content now having 16 bank questions (7 MCQ) instead of the hard-coded 14 (5 MCQ). The stomach directory and that test belong to other owners and are out of this lane's scope; the orchestrator should reconcile them.
- Thumbnails (images/organs/<slug>.webp) for the four organs are not rendered; that is the npm run models:thumbnails step, outside this lane. Until they are rendered, the cards show the accent colour.

## B2-NEURO-SENSE

### Summary
Full English and Bangla body content is written for the four new organs: spinal-cord, peripheral-nerves, ear and tongue. Each organ has an en.php and a bn.php in the stomach reference format. Every structure maps one-to-one to the organ's node list in public/models/bp3d/manifest.json: 7 for spinal-cord, 10 for peripheral-nerves, 10 for ear and 6 for tongue.

Each organ has:
- the organ block (5–6 key facts, did-you-know, medical importance)
- a full story: how_it_works of 142–159 words, 5 needs, 5 harms, 5 communication links using real organ slugs, a first-person narration of 101–117 words ending with a health tip, and 4 daily numbers
- 4 conditions using only C5 presets, with a real node as target_structure or null
- 1 guided lesson of 7 steps using real structure slugs, with a knowledge check
- 12 bank questions: 6 MCQs (2 of them scenarios), 4 spatial, 2 short answer. Difficulty covers 1, 2 and 3 on every organ.

The Bangla files translate every field: organ block, structures, story, conditions, lesson steps and knowledge-check options, question stems, explanations, hints, option labels, and a Bangla rubric for each short answer. They use the bn-glossary terms, give the English in parentheses on first use, use Bangla digits and আপনি-form narration. All four organs pass BodyContentValidator.

The new Pest test runs the real BodyContentSeeder in memory against copies of the shipped files and the real manifest rows. For each organ it checks:
- the organ is published and structures match the manifest nodes and anchors exactly
- the story is complete in en and bn, with list counts and channels checked
- conditions use valid presets and real nodes
- there are at least 12 questions with the right type mix, 1 correct option per MCQ, spatial answers that resolve, and a lesson whose checks are stripped
- every bn field is present, checked by Bengali script on every prose leaf
- all 8 short-answer rubrics accept an English and a Bangla answer and reject a wrong Bangla one
- /explore/{slug} in en and bn has no answer-key fields, no 'rubric' and no '"correct"' in the organ, story and conditions props.

### Contract notes
- **Format and loader:** follows database/seeders/data/body/README.md and BodyContentSeeder/BodyContentValidator exactly.
- **Structure difficulty:** kept to 1–3, because the validator rejects anything above 3. The brief said 1–5.
- **Communication partners:** use real taxonomy slugs: brain, peripheral-nerves, spinal-cord, diaphragm, urinary-bladder, adrenal-glands, heart, stomach, eyeball, nose, larynx, salivary-glands, esophagus.
- **Conditions:** each organ has 4, and each target_structure is a real manifest node or null:
  - spinal-cord: haemorrhage, atrophy, nodular-scarring, cysts
  - peripheral-nerves: atrophy, swelling, inflammation, enlargement
  - ear: inflammation, swelling, atrophy, nodular-scarring
  - tongue: tumour-mass, discolouration, inflammation, ulceration
- **Lesson slugs** are globally unique and prefixed with the organ: spinal-cord-highway-and-reflexes, peripheral-nerves-the-bodys-wiring, ear-journey-of-a-sound, tongue-taste-and-movement.
- **Question keys** use `<organ>.<type>.<name>`. Each knowledge-check reference is `<lesson-slug>.<x>`.
- **Answer keys:** the bn rubrics go to metadata.rubric_bn only. Every Bangla string is written so it never reveals the correct option.
- **accent_color:** not set, so each organ keeps its taxonomy colour.
- **Glossary gaps:** I used these standard NCTB-style Bangla terms that are not in lang/bn-glossary.json. Please add them:
  - ধূসর পদার্থ (grey matter), শ্বেত পদার্থ (white matter)
  - পৃষ্ঠমূল (dorsal root), অঙ্কমূল (ventral root)
  - সংবেদী নিউরন, মোটর নিউরন, সংযোজক নিউরন (relay neuron), প্রতিবর্ত চাপ (reflex arc)
  - মেনিনজেস, সেরিব্রোস্পাইনাল তরল (CSF), মেরুনালি (vertebral canal)
  - গ্রীবীয় / বক্ষীয় / কটিদেশীয় (cervical/thoracic/lumbar, as adjectives), করোটি স্নায়ু (cranial nerve)
  - মায়েলিন, অ্যাক্সন, স্বয়ংক্রিয় (অটোনমিক) তন্তু
  - কর্ণাস্থি (ossicles), ডিম্বাকার জানালা (oval window), রোম কোষ (hair cell), কর্টির অঙ্গ, বহিঃকর্ণ / মধ্যকর্ণ / অন্তঃকর্ণ
  - স্বাদকোরক (taste bud), প্যাপিলা, উপজিহ্বা (epiglottis), উমামি
  - কুষ্ঠ (leprosy), ডায়াবেটিক নিউরোপ্যাথি, কারপাল টানেল সিনড্রোম, সায়াটিকা (these last three are already present as terms), মাল্টিপল স্ক্লেরোসিস, স্পাইনা বিফিডা, লিউকোপ্লাকিয়া, গ্লসাইটিস, অটোস্ক্লেরোসিস.

### Gaps
- tests/Feature/Body/BodyContentSeederTest.php has 2 stomach-only count assertions that now fail. They expect 14 bank questions and 5 MCQs, but the shipped stomach/en.php now has 16 questions with 7 MCQs. This is outside my lane; whoever owns the stomach directory or that test needs to line them up.
- No dev-DB seed was run, as instructed. The content reaches the running app on the orchestrator's next `db:seed`. All four GLBs are already on disk, so all four organs will publish.
- The shared scratchpad check.php was overwritten by another agent mid-run. I moved my own checker to scratchpad/b2neuro/; no project files were affected.

## B1-CARDIO-RESP

### Summary
I wrote the full English and Bangla content for all four new organs: vascular-system, larynx, diaphragm and nose. Each organ has an en.php and a bn.php in database/seeders/data/body/<slug>/. I also wrote a lane Pest test that runs BodyContentSeeder in the in-memory database against the real manifest rows. All 30 tests pass (2569 assertions). One unrelated result: 2 existing stomach-count tests in BodyContentSeederTest fail because stomach now has 16 bank questions (7 MCQ) instead of the 14 those tests expect. That is someone else's edit to stomach/en.php, not a file I touched.

Per organ:
- **Structures:** one for every manifest node, with the exact node names. Counts are 10, 10, 7 and 6. Each has a Terminologia Anatomica term where one exists, an accurate description, function and location, and a difficulty of 1–3. The validator rejects anything above 3, so the brief's "1–5" could not be used.
- **Story:** how_it_works is 142–169 words. needs has 5–6 items, harms 5, communication 5–6 links with real partner slugs and valid channels, and daily_numbers 4. The first-person narration is 101–113 words and ends with a health tip.
- **Conditions:** 3–4 per organ, using only C5 presets, with target_structure set to a real node or null:
  - vascular-system: atherosclerosis (plaque-narrowing on the coronary vessels), aortic aneurysm (enlargement), varicose veins (swelling)
  - larynx: laryngitis (inflammation), vocal fold nodules (nodular-scarring), laryngeal cancer (tumour-mass), epiglottitis (swelling)
  - diaphragm: hiatus hernia (enlargement at the oesophageal hiatus), paralysis (atrophy, whole organ), traumatic rupture (haemorrhage on the left dome)
  - nose: common cold (inflammation), allergic rhinitis (swelling on the conchae), broken nose (fracture), nosebleed (haemorrhage on the septal cartilage)
- **Lesson:** one guided lesson of 7 steps (objective, two explorations, explanation, activity, knowledge check with exactly one correct option, reflection). Every structure it names is a real slug.
- **Questions:** 12–13 in the bank. Each organ has 6 MCQs (2 of them scenarios), 4–5 spatial questions on real slugs and 2 short answers with English and Bangla rubrics. Difficulty is spread over 1–3 and every question has an explanation.

Every bn.php translates every text field: organ, key facts, structures, story lists by position, conditions, lesson steps, knowledge-check options, questions, option labels, hints and Bangla rubrics. The Bangla uses the glossary terms, আপনি forms and Bangla digits. Latin characters appear only in vertebra and spinal-segment labels (C3, T8), mmHg and the first-mention English terms in parentheses.

The Pest test (tests/Feature/Content/BodyCardioRespContentTest.php) asserts, for each organ:
- it is published with its bp3d model, and its structures exactly match the manifest nodes
- the English story meets the limits and the Bangla story is complete, item by item
- conditions use only C5 presets and real nodes
- there is at least one lesson and at least 12 questions (6 MCQ, 4 spatial, 2 short answer, difficulties 1–3), and the lessons name only real slugs
- every translatable field on the organ, structures, story, conditions, lessons, questions and options has a Bangla row that contains Bangla script, and questions with hints or rubrics have Bangla ones
- the grader accepts the English and Bangla sample answers for every short answer and rejects wrong ones
- the Explore props and the /api/v1/organs/{slug}/story response carry no answer key (is_correct, correct_*, rubric, "answer") in either locale

### Contract notes
This follows the README format (C4) exactly. BodyContentSeeder finds the directories itself, so no registry entry is needed. The four organs are published on the next db:seed, once BodyContentSeeder is registered and migrations have run, because all four GLBs exist in public/models/bp3d/organs.

Identifiers:
- Lesson slugs: vascular-system-the-bodys-highways, larynx-voice-and-airway-guard, diaphragm-the-breathing-muscle, nose-filter-and-smell.
- Knowledge-check references: <lesson-slug>.capillaries / .opening-muscles / .breathing-in / .conchae.
- Question keys follow <organ>.<type>.<topic>, for example larynx.mcq.scenario-hoarse-smoker.

Communication partners are linked by these organ slugs: heart, brain, kidneys, adrenal-glands, lungs, skin, tongue, esophagus, testes, spinal-cord, eyeball, tonsils.

Model gaps handled in prose only:
- The diaphragm manifest has no aortic hiatus node, so the aortic opening (T12) is taught in text.
- The nose GLB has no nasal cavity lining or olfactory epithelium, so those are taught in text.

Bangla terms not in lang/bn-glossary.json. I used the standard textbook forms; please add them to the glossary:
- সিলিয়া (cilia)
- ঘ্রাণ স্নায়ু / অলফ্যাক্টরি স্নায়ু (olfactory nerve)
- কণ্ঠমণি (Adam's apple)
- নাসাগহ্বর (nasal cavity)
- নাসাপর্দা (nasal septum)
- নাসাচক্র (nasal cycle)
- ঘ্রাণ-গ্রাহক / ঘ্রাণ-আবরণী (olfactory receptors / epithelium)
- গ্লটিস (glottis)
- ফ্রেনিক স্নায়ু (phrenic nerve)
- ভেগাস স্নায়ু (vagus nerve)
- রিকারেন্ট ল্যারিঞ্জিয়াল স্নায়ু (recurrent laryngeal nerve)
- মস্তিষ্ককাণ্ড (brainstem)
- হেঁচকি (hiccup)
- হায়াটাস হার্নিয়া (hiatus hernia)
- অ্যালার্জিক রাইনাইটিস (allergic rhinitis)
- এপিগ্লটাইটিস (epiglottitis)
- স্বররজ্জুর নডিউল (vocal fold nodules)
- অ্যানজাইনা (angina)
- রেনিন (renin), অ্যানজিওটেনসিন (angiotensin)
- ব্রাকিয়াল / রেডিয়াল ধমনি (brachial / radial artery)
- গ্রীবাদেশীয় / বক্ষদেশীয় / কটিদেশীয় কশেরুকা (cervical / thoracic / lumbar vertebra)
- করোটিক স্নায়ু (cranial nerve)
- স্থিতিস্থাপক (elastic)
- হাইমলিখ পদ্ধতি (Heimlich manoeuvre)
- পেরিকার্ডিয়াম (pericardium)

### Gaps
- The brief allowed structure difficulty 1–5, but BodyContentValidator accepts only 1–3, so every structure uses 1–3.
- The accuracy of the content is my own synthesis from standard anatomy and physiology references. No clinician has reviewed it, and no one has checked the Bangla in a browser.
- BodyContentSeederTest has 2 failing stomach-only count assertions, caused by another lane's edit to stomach/en.php (16 bank questions against 14 expected). This lane did not touch stomach, and those tests belong to whoever owns stomach content.
- The shared scratchpad's check.php was overwritten by another agent while I was using it. I moved my checker to scratchpad/b1cardio/b1check.php. No repo files were affected.
- I did not migrate or seed the dev database, as the rules require. The organs go live when the orchestrator next runs db:seed with BodyContentSeeder registered.

## B3-DIGESTIVE

### Summary
The English and Bangla content for all four organs is written, and the lane test passes (34 tests, 2,716 assertions). One side effect: 2 assertions in A5's test file `tests/Feature/Body/BodyContentSeederTest.php` now fail, because the stomach question bank grew as the brief asked. The two one-line fixes are under gaps.

**Oesophagus, salivary glands, urinary bladder (new files):** `database/seeders/data/body/{esophagus,salivary-glands,urinary-bladder}/{en,bn}.php`
- **Structures:** one per manifest node, using the real node names — oesophagus 6, salivary glands 8, bladder 7. Each has a name, Latin term (or null), description, function, location, and difficulty 1–3 (the validator only accepts 1–3, not 1–5).
- **Story:** "how it works" is 158–178 words. Each organ has 5 needs, 5 harms, 5 links to other organs (all partners are real organ slugs), 4 daily numbers, and a first-person narration of 120–133 words that ends with a health tip. The salivary glands speak as "We are your salivary glands", because there are several of them.
- **Conditions:** 4 per organ, using only the allowed visual effects, each targeted at a real node:
  - Oesophagus: reflux oesophagitis (inflammation), Barrett's oesophagus (discolouration), oesophageal cancer (tumour mass), varices (haemorrhage).
  - Salivary glands: mumps (swelling), salivary stones (stones), parotid tumour (tumour mass), dry mouth (atrophy, whole organ).
  - Bladder: cystitis (inflammation), bladder stones (stones), bladder cancer (tumour mass), urinary retention (enlargement, whole organ).
- **Lesson:** one guided lesson per organ, 7 steps, using only real structure slugs, with a knowledge check that has exactly one correct option.
- **Questions:** 12 per organ — 6 multiple choice (2 of them scenario-based), 4 locate-it-on-the-model, 2 short answer with English and Bangla marking lists. Difficulties 1–3 are all covered.
- Content fits Bangladesh where relevant (betel quid, zarda and gul for oesophageal cancer; tannery chemicals for bladder cancer) and names reproductive anatomy plainly (mumps in the testes, the prostate).

**Stomach (upgraded):**
- "How it works" expanded from 80 to 168 words.
- The organ-link messages are now first person ("tells me …"), to match the new organs and the brief's example.
- Two scenario questions added: a bleeding ulcer from daily ibuprofen, and cancer warning signs. The bank now has 16 questions (7 multiple choice, 6 locate, 3 short answer).
- Bangla updated to match, and "বডি (দেহ)" is now "দেহ" everywhere, as the glossary requires.
- The header comment now points at `viscera.json` instead of the deleted pilot map.

**Bangla:** every text field is translated, using the glossary terms, আপনি forms and Bangla digits. It keeps মূত্রনালি (ureter) and মূত্রপথ (urethra) distinct, and the urethra question's marking list rejects "ureter" in both languages.

**Test:** `tests/Feature/Content/BodyDigestiveContentTest.php` runs BodyContentSeeder in memory against a scratch copy of these four organs' real manifest rows, and first checks that each real `.glb` file exists in `public/`. For each organ it checks:
- The content files pass the validator.
- The organ is published, and its published structures and anchors match the manifest exactly.
- The story is complete in both languages, within the word limits.
- Conditions use valid effects and real nodes.
- The question bank has at least 12 questions in the required mix, every multiple-choice question has exactly one correct option, and the lesson steps reference real structures.
- Every English text field has a Bangla counterpart that is actually Bangla.
- The grader accepts realistic English and Bangla answers to every short-answer question.
- A 10-question exam can be started at each difficulty.
- The Explore page props, in both English and Bangla, contain no answer-key fields (none of is_correct, correct_structure_id, correct_option_id, correct_sequence, rubric, rubric_bn or answer).

### Contract notes
- **Data format:** follows `database/seeders/data/body/README.md` exactly. Structure `node` values match `public/models/bp3d/manifest.json` exactly; all four GLBs exist, so `db:seed` publishes all four organs once BodyContentSeeder is registered.
- **Global lesson slugs** (Lesson.slug is unique across all organs): stomach-regions-and-a-meal, stomach-acid-and-its-defences, oesophagus-one-swallow-top-to-bottom, salivary-glands-where-saliva-comes-from, urinary-bladder-fill-hold-empty.
- **Question keys:** `<organ>.<type>.<name>`. Scenario multiple-choice keys contain `.scenario-`.
- **New stomach question keys:** stomach.mcq.scenario-painkillers, stomach.mcq.scenario-warning-signs. Existing stomach keys, option values, lesson slugs and the stomach Bangla strings BodyContentSeederTest checks are unchanged.
- **Organ-link targets:** brain, tongue, stomach, diaphragm, liver, esophagus, adrenal-glands, kidneys, spinal-cord, pituitary-gland, prostate-gland, intestine. All are real taxonomy slugs.
- **Illustrative parts:** the parotid glands and both duct pairs are illustrative models (PRC-03). The mumps and parotid-tumour conditions target the parotid nodes, so the UI's "Illustrative" label applies there.
- **Short-answer marking lists** stay in `metadata.rubric` / `metadata.rubric_bn` only. The Explore props in both locales were checked for answer-key fields.
- **Test helpers:** the test file uses a constant and function prefix (`B3_*`, `b3*`) to avoid global name clashes with other lanes' Pest files.

### Gaps
- tests/Feature/Body/BodyContentSeederTest.php belongs to A5 and is not mine to edit. The brief's upgrade to the stomach (6+ multiple-choice questions, 2 of them scenario-based) breaks 2 of its hard-coded counts. The orchestrator or A5 needs to change line 78 from `->toBe(14)` to `->toBe(16)`, and line 247 from `QuestionType::Mcq->value => 5,` to `QuestionType::Mcq->value => 7,`.
- Structure difficulty is 1–3, not the brief's 1–5, because BodyContentValidator only accepts integers 1–3.
- Glossary gaps: these Bangla terms are not in lang/bn-glossary.json. I used standard NCTB or textbook forms; please add them.
- Muscle and anatomy: কঙ্কালপেশি (skeletal muscle), অনৈচ্ছিক (মসৃণ) পেশি (smooth muscle), হৃৎপেশি (cardiac muscle), ডিট্রুসর (detrusor), ইউরোথেলিয়াম (urothelium), শ্রোণি (pelvis), শ্রোণিতল (pelvic floor), মলাশয় (rectum), স্বরযন্ত্র (larynx), এপিগ্লটিস (epiglottis), পনস (pons), অ্যাসিনাই (acini), পিউবিক সিমফাইসিস, ইউরাকাস.
- Physiology and substances: টায়ালিন (ptyalin), শ্বেতসার (starch), মিউসিন (mucin), লাইসোজাইম (lysozyme), অ্যালডোস্টেরন (aldosterone), ব্যাপন (diffusion), অভিস্রবণ (osmosis).
- Conditions: মাম্পস (mumps), সিস্টাইটিস (cystitis), জেরোস্টোমিয়া (xerostomia), ব্যারেটস ইসোফেগাস (Barrett’s oesophagus), ভেরিক্স (varices), হায়াটাস হার্নিয়া (hiatus hernia), গ্যাস্ট্রো-ইসোফেজিয়াল রিফ্লাক্স ডিজিজ (GERD).
- Glossary conflict: for the glossary's `acid_reflux`, I used its alt বুক জ্বালাপোড়া to mean heartburn, the symptom. Someone should check that this is the intended use.
- The Bangla narration word count is not validated (the 80–140 rule is English only). My Bangla narrations run 110–116 words.
- The content is my own synthesis from standard anatomy, physiology and public-health sources, written for ages 13–18. No clinical or Bangla-language reviewer has checked it.
- Nothing was checked in a browser: not the Bangla rendering, the narration voice, or how the condition visuals look on these BodyParts3D meshes. The mumps swelling targets only the right parotid, although real mumps is often on both sides.

## T1-EXISTING-A

### Summary
Heart, lungs, brain, eyeball and skin now have a story and conditions in English, and a complete Bangla translation of all their existing content, checked by a new test.

**English (`en.php`).** Each file adds only `story` and `conditions`, as the rules for existing organs require.
- Every `how_it_works` is 152–170 words. Narrations are first person and 113–124 words, and each ends with a health tip. Each story has 5–6 needs, 5–6 harms, 4–5 communication links (partners are real organ slugs) and 4 daily numbers.
- There are 16 conditions, all using C5 preset keys:
  - **Heart:** coronary artery disease (plaque-narrowing, `heart__coronary-arteries`), heart attack (discolouration, `heart__left-ventricle`), enlarged heart (enlargement, whole organ).
  - **Lungs:** smoker's lungs (tar-deposits), pneumonia (inflammation, right lower lobe), tuberculosis (nodular-scarring, right upper lobe), lung cancer (tumour-mass, left upper lobe).
  - **Brain:** stroke (haemorrhage, parietal lobe), dementia (atrophy, ageing), traumatic brain injury (swelling, frontal lobe).
  - **Eyeball:** cataract (clouding, `eyeball__cornea` as the pathology notes require), conjunctivitis (inflammation), diabetic retinopathy (haemorrhage, retina).
  - **Skin:** melanoma (tumour-mass), sunburn (inflammation), acne (inflammation), jaundice (discolouration). All skin conditions cover the whole organ, because the Tripo skin is built from layers and the BodyParts3D skin from body regions, so no node exists on both.
- The content is Bangladesh-aware: jorda/gul tobacco, brick-kiln and cooking-fire smoke, BCG and free TB treatment, rheumatic fever, skin-lightening creams, and hepatitis A/E from water.

**Bangla (`bn.php`).** Everything is translated, keyed the way the loader expects:
- organ fields, editorial text and key facts
- all 42 structures
- all 14 lessons, every step (body, outcomes, instructions, blocks, prompts, placeholders), and the knowledge-check explanations and options
- all 86 questions, keyed by exact English stem, with stems, explanations, option labels and hints
- a Bangla rubric for all 15 short answers
- all 8 missions and both simulations (labels, units, actions, thresholds and explanations)
- the stories and conditions

A knowledge check and the graded question behind it share one Bangla string, so the two can never drift apart. Narration uses আপনি; all numbers use Bangla digits; terms follow `bn-glossary.json`.

**Test (`BodyT1EXISTINGATest.php`, 14 tests, all passing).** It seeds the real content seeders in memory, then runs BodyContentSeeder on a scratch copy of only these five directories. Its helper lists every translatable (model, field) with no Bangla, down to each text item inside JSON fields, and checks that result is empty. It also:
- runs the validator on each file
- checks for Bangla script and Bangla digits
- grades a realistic Bangla answer against every short-answer rubric with the real grader, and checks that a wrong answer fails
- confirms answer keys and identifiers come from English
- confirms a second seed run changes nothing

### Contract notes
- **Condition targets are node names.** The validator requires `target_structure` to start with `<organ>__`, so every target here is a C1 node (`eyeball__cornea`, `heart__left-ventricle`, `lungs__right-inferior-lobe`, and so on).
- **These targets do not resolve on the Tripo models.** Those structures have a null `model_object_name`. `AnatomyViewer.#conditionSubject` matches the target against the structure's id, slug or modelObjectName, then a GLB node name, so `eyeball__cornea` finds nothing. It falls back to the whole organ and emits `capability:degraded`. The cataract would then cloud the wrong side of the eyeball.
- **Fix, for B-EXPLORE-HEALTH or the viewer.** When the Tripo model is loaded, strip the `<organ-slug>__` prefix before calling `applyCondition` (for example `eyeball__cornea` → `cornea`), or have the viewer also match `organ__slug` against the structure slug. On BodyParts3D models the node names resolve directly.
- **`heart__coronary-arteries` exists only on the BodyParts3D heart.** On the Tripo heart it will stay whole-organ even after the prefix fix, which is acceptable because the coronaries run over the whole heart surface.
- **Questions are keyed by exact English stem.** A lesson knowledge check and the MCQ behind it use the same Bangla stem, defined once in the file's `$check` variable.
- **The blind-spot check has no lesson link.** The eyeball "Why does each eye have a blind spot?" question has `lesson_id` null in the database, so it is translated through the `questions` map, not through its lesson step.
- **Bangla rubrics are stored in `metadata.rubric_bn`.** They use word stems where inflection varies: `বাষ্প` for evaporation, `বা` + `পিণ্ড` for left + heart. The upstream heart question "Which structure marks the point where the heartbeat is most easily felt?" has an option with value `carina` labelled "The right atrium"; I translated the label faithfully as ডান অলিন্দ.

### Gaps
- The Explore view cannot place a condition on the Tripo organs until the node-name prefix is mapped to the structure slug (see contract notes). This matters most for the cataract, which is aimed at the cornea on purpose. The fix belongs in B-EXPLORE-HEALTH or the viewer, not in my files.
- Two BodyContentSeederTest tests fail because of the stomach directory, owned by another lane. They are unrelated to my five organs.
- Bangla terms I used that are missing from lang/bn-glossary.json, all standard textbook usage. **Heart:** সাইনোঅ্যাট্রিয়াল নোড (SA node), সেপটাম, ট্রাইকাসপিড কপাটিকা, অ্যাওর্টিক কপাটিকা, পালমোনারি কপাটিকা, করোনারি সাইনাস, ফুসফুসীয় শিরা, নিম্ন মহাশিরা, এএনপি (ANP), বাতজ্বর (রিউমাটিক ফিভার), অ্যানজাইনা, মায়োকার্ডিয়াল ইনফার্কশন, কার্ডিওমেগালি, কার্ডিওমায়োপ্যাথি. **Lungs:** স্বরযন্ত্র, অন্ননালি, ডায়াফ্রাম, সিলিয়া, প্লুরা, ব্রঙ্কিওল, আনুভূমিক বিদার, তির্যক বিদার, হাইলাম, কার্ডিয়াক নচ, লিঙ্গুলা, ইন্টারকোস্টাল পেশি, ফ্রেনিক স্নায়ু. **Brain:** গুরুমস্তিষ্ক, গোলার্ধ, মস্তিষ্ককাণ্ড, সেন্ট্রাল সালকাস, পার্শ্বীয় খাঁজ, হিপোক্যাম্পাস, ব্রোকা অঞ্চল, ভার্নিকে অঞ্চল, মেনিনজেস, সেরিব্রোস্পাইনাল তরল, সেরিব্রাল কর্টেক্স, সোমাটোসেনসরি কর্টেক্স, মোটর কর্টেক্স, হাইপোথ্যালামাস, ভেগাস স্নায়ু. **Eye:** তারারন্ধ্র (পিউপিল), রড কোষ, কোন কোষ, ফোভিয়া, অপটিক ডিস্ক, অন্ধবিন্দু, অক্ষিকোটর, সিলিয়ারি পেশি, উপযোজন, কনজাংটিভা, অপটিক কায়াজমা, করোটিক স্নায়ু, ডায়াবেটিক রেটিনোপ্যাথি. **Skin:** কেরাটিন, মেলানিন, মেলানোসাইট, কোলাজেন, ইলাস্টিন, সিবাম, অ্যারেক্টর পিলি পেশি, মেলানোমা, বিলিরুবিন.
- The content is my own synthesis from standard anatomy and physiology references. No clinician or Bangla editor has reviewed it, and no browser check of the Bangla rendering was done.
- To see the content I seeded a scratch SQLite file in my scratchpad, never the dev DB. Nothing is migrated or seeded in the dev DB. BodyContentSeeder is already in DatabaseSeeder, so no registry change is needed.

## B4-ENDOCRINE

### Summary
All five endocrine organs now have complete English and Bangla content: thyroid-gland, adrenal-glands, pituitary-gland, parathyroid-glands and pineal-gland. Each is written to database/seeders/data/body/README.md, and all five pass BodyContentValidator. The new test, tests/Feature/Content/BodyEndocrineContentTest.php, gives 42 passed and 0 failed (3270 assertions).

What each organ has:
- **Organ block:** 6 key facts, did-you-know and medical importance.
- **Structures:** one per manifest node, using the real node names — thyroid 9, adrenal 8, pituitary 7, parathyroid 7, pineal 9. Each has a Terminologia Anatomica term and a difficulty from 1 to 3. The README validator only allows 1–3, so the brief's 1–5 could not be used.
- **Story:**
  - how_it_works runs 152–172 words and the narration 120–127 words. The narration is first person and ends with a health tip. The parathyroids speak as "We are your…"; the others say "I am your…".
  - 5 needs and 5 harms each, specific to the organ (iodised salt, a steroid taper, deep sleep and growth hormone, daylight and vitamin D, screen light and melatonin).
  - 4–6 communication links with real channels and partner organ slugs.
  - 4 daily numbers each.
- **Conditions:** 3–4 per organ, using only C5 presets. Where the effect is local, target_structure is a real node.
  - Thyroid: iodine goitre (enlargement), Hashimoto's (inflammation), Graves' (swelling), nodule (tumour-mass on the right lobe).
  - Adrenal: Addison's (atrophy), Cushing's (enlargement), phaeochromocytoma (tumour-mass on the right gland).
  - Pituitary: adenoma (tumour-mass on the anterior lobe), growth hormone deficiency (atrophy), diabetes insipidus (thinning on the infundibulum).
  - Parathyroid: primary hyperparathyroidism (tumour-mass), hypoparathyroidism (atrophy), vitamin D overwork (enlargement).
  - Pineal: cyst (cysts), calcification (stones), pineal-region tumour (tumour-mass).
- **Lesson:** one per organ with 7 steps (objective, two explorations using real structure slugs, explanation, ordering activity, knowledge check, reflection).
- **Questions:** 12 per organ — 6 MCQ (2 of them scenario-based), 4 spatial and 2 short answer. Each organ covers difficulties 1, 2 and 3, and every question has an explanation.

**Bangla (bn.php):** every text field is translated, including step payloads, knowledge-check options, hints and a Bangla rubric for each short answer. It is standard Bangladeshi Bangla using আপনি forms, glossary terms, Bangla digits in prose, and the English in parentheses the first time a scientific term appears.

**What the test checks,** for each organ after running BodyContentSeeder in memory against the real manifest rows:
- The organ is published, and its GLB exists in public/.
- Structures equal the manifest nodes, with matching anchors.
- The story is complete in both languages and within word limits.
- Condition presets and targets are valid.
- There are at least 12 questions with the required type and difficulty mix, and at least one lesson whose step structures are real slugs.
- Every Bangla field is present and is Bangla script.
- Short answers are graded correctly in both languages, and tempting wrong answers are rejected (cortex vs medulla, thalamus vs hypothalamus, thyroxine vs PTH, calcitonin vs thyroxine).
- A 10-question exam can be started for each organ at every difficulty.
- Explore props at /explore/{slug} contain no answer-key fields in either locale.

### Contract notes
The files follow the C4 format exactly, so no loader changes were needed.
- Question keys are `<organ-slug>.<type>.<name>`. Scenario MCQs use `.mcq.scenario-*`.
- Lesson slugs are thyroid-gland-butterfly-in-the-neck, adrenal-glands-two-glands-in-one, pituitary-gland-master-gland, parathyroid-glands-calcium-guardians and pineal-gland-clock-keeper.
- Knowledge-check references are `<lesson-slug>.<id>`.
- Communication partner slugs used: pituitary-gland, brain, liver, heart, parathyroid-glands, kidneys, thyroid-gland, adrenal-glands, ovaries, testes, intestine, eyeball, spinal-cord and skin. "Bones" has organ null.
- Short-answer Bangla rubrics use word stems (for example হাইপোথ্যালাম / হাইপোথেলাম and মেলাটোনি) so they match common spelling variants.
- Some Bangla MCQ option labels are the shared acronym alone (TSH, ADH, FSH, ACTH). They are correct in both languages; my test allows them.
- The parathyroid narration speaks in the plural ("We are your parathyroid glands…" / "আমরা আপনার…"), as the salivary-glands lane did.
- Organ names use sentence case ("Thyroid gland", per the glossary). The draft taxonomy rows say "Thyroid Gland"; the seeder overwrites the name on publish.

### Gaps
- Bangla terms I used that are missing from lang/bn-glossary.json (all standard NCTB or medical usage), to add:
- Thyroid: ফলিকল (follicle), থাইরোগ্লোবিউলিন, কলয়েড, থাইরয়েড-উদ্দীপক হরমোন (TSH), ট্রাইআয়োডোথাইরোনিন (T3), ক্যালসিটোনিন, কণ্ঠমণি (Adam's apple), হাশিমোটো থাইরয়েডাইটিস, গ্রেভস রোগ, থাইরয়েড নডিউল (গুটি), রিকারেন্ট ল্যারিঞ্জিয়াল স্নায়ু, হাইঅয়েড অস্থি.
- Adrenal: কর্টেক্স / মেডুলা, অ্যালডোস্টেরন, নরঅ্যাড্রিনালিন, অ্যান্ড্রোজেন, অ্যাড্রিনোকর্টিকোট্রপিক হরমোন (ACTH), রেনিন, অ্যাডিসন রোগ, কুশিং সিনড্রোম, ফিওক্রোমোসাইটোমা, নিম্ন মহাশিরা (inferior vena cava).
- Pituitary: সেলা টারসিকা, রিলিজিং হরমোন, পোর্টাল ব্যবস্থা, প্রোল্যাকটিন, অক্সিটোসিন, FSH / LH, ডায়াবেটিস ইনসিপিডাস, পিটুইটারি অ্যাডেনোমা, মাতৃদুগ্ধ, ডিম্বস্ফোটন, লঘুমস্তিষ্ক (cerebellum).
- Parathyroid: অস্টিওক্লাস্ট, অস্টিওব্লাস্ট, ক্যালসিট্রায়োল, টিটানি, রিকেটস, অস্টিওম্যালাসিয়া, হাইপারপ্যারাথাইরয়েডিজম, হাইপোপ্যারাথাইরয়েডিজম.
- Pineal: সুপ্রাকায়াজম্যাটিক নিউক্লিয়াস, দেহঘড়ি (body clock), সেরোটোনিন, মস্তিষ্ক-বালি (brain sand), সেরিব্রোস্পাইনাল তরল, সেরিব্রাল অ্যাকুইডাক্ট, এপিথ্যালামাস, স্নায়ুগ্রন্থি (ganglion), জেট ল্যাগ.
- General: ঋণাত্মক ফিডব্যাক (negative feedback).
- Structure difficulty uses 1–3, not the brief's 1–5, because BodyContentValidator rejects anything outside 1–3.
- Two BodyContentSeederTest assertions are now stale: 14 stomach bank questions and 5 MCQs, after the digestive lane's changes. That test file is not mine, so I left it; the owner or the orchestrator should update the expected counts.
- vue-tsc currently fails in resources/js/anatomy/living/ (EffectContext.branches), which is another lane's code. It is unrelated to this lane.
- No clinical reviewer has checked the content. Facts are my own synthesis from standard secondary-level and undergraduate physiology texts. I did not check how the Bangla renders in a browser, and I did not seed the dev DB (not allowed).

## B7-REPRODUCTIVE

### Summary
I wrote complete English and Bangla body content for all seven reproductive organs: uterus, ovaries, uterine-tubes, vagina, testes, prostate-gland and penis. Each is a `database/seeders/data/body/<slug>/{en,bn}.php` pair in the stomach reference format, and each passes BodyContentValidator.

**What every organ has**
- An organ block with 5–6 key facts and an accent colour of #b76e8f.
- A structure for every manifest node, using the real node names, with TA terms and difficulty 1–3.
- A story:
  - how_it_works of 147–173 words
  - 4–5 needs and 4–5 harms
  - 4–5 communication links using the existing slugs brain, pituitary-gland, spinal-cord, heart, urinary-bladder and skin, plus sibling reproductive organs
  - a first-person narration of 106–110 words that ends with a health tip
  - 4 daily numbers
- 3 conditions (4 for testes), using only C5 preset keys, with target_structure set to a real node where the effect is local.
- One 7-step lesson: objective, two explorations, explanation, activity, knowledge check with exactly one correct option, and reflection. It uses real structure slugs.
- 12 bank questions: 6 MCQ (2 of them scenario-based), 4 spatial and 2 short answer, with difficulties 1–3, explanations and hints. Each short answer has an English rubric and a Bangla rubric.

**Illustrative models**
The descriptions of uterus, ovaries, uterine-tubes and vagina say the 3D model is an illustrative reconstruction, not a scan. These are the PRC-02 procedural organs.

**Content approach**
- Age-appropriate topics: puberty, the menstrual cycle, ovulation and fertility basics, hygiene, STI prevention with condoms and the HPV vaccine, testicular self-examination, and emergencies (torsion, ectopic pregnancy, priapism).
- Clinical wording throughout, with no euphemism.
- The Bangla uses আপনি forms and glossary terms, gives the English once in parentheses where the glossary marks it, and writes every quantity in Bangla digits. The test enforces the digits rule.

**Test**
tests/Feature/Content/BodyReproductiveContentTest.php runs BodyContentSeeder in memory. Its inputs are a scratch copy of my 7 directories, the real manifest rows (read only), and a placeholder model file for each organ whose GLB exists in public/. For every organ it checks:
- the files validate, and the structures equal the manifest nodes
- how_it_works is 120–200 words, and the question mix and difficulty spread are right
- every English text field has a Bangla translation, including lesson payloads, option labels, hints and rubrics, and no Bangla quantity uses a Latin digit
- the organ is published with exactly the manifest structures published and the Bangla names written
- the story, conditions (valid presets, targets that are real nodes), at least 1 lesson and at least 12 questions are in the database
- ShortAnswerGrader accepts a realistic model answer in English and in Bangla for every short answer, and rejects a wrong one
- GET /explore/{slug} in English and in Bangla shows translated organ, story and conditions, with no is_correct, correct_structure_id, correct_option_id, correct_sequence, rubric, rubric_bn, accepted or "correct": anywhere in the props
- a 10-question exam at difficulty 1, 2 and 3 returns 10 questions
- all seven seed together idempotently.

Result: 43 passed (6944 assertions).

### Contract notes
- **Slugs and nodes.** Organ slugs are uterus, ovaries, uterine-tubes, vagina, testes, prostate-gland and penis. Every structure node is `<slug>__<structure>` exactly as in public/models/bp3d/manifest.json, which has 8, 8, 10, 8, 8, 7 and 8 nodes. Every manifest node has a DB structure, and there are no extras.
- **GLBs.** All 7 GLBs exist, so the next db:seed with BodyContentSeeder registered publishes all 7.
- **Lesson slugs.** They are globally unique; I checked all other seeders for collisions:
  - uterus-parts-and-the-monthly-cycle
  - ovaries-eggs-and-hormones
  - uterine-tubes-where-life-begins
  - vagina-structure-and-self-care
  - testes-sperm-and-testosterone
  - prostate-and-seminal-vesicles
  - penis-structure-and-blood-flow
- **Question keys.** They follow `<slug>.<type>.<name>`. Checkpoint references are `<lesson-slug>.<x>`.
- **Condition presets used:** tumour-mass, ulceration, inflammation, cysts, swelling, nodular-scarring, thinning, atrophy, enlargement, haemorrhage.
- **Communication organ slugs used:** ovaries, uterus, uterine-tubes, vagina, testes, prostate-gland, penis, pituitary-gland, brain, heart, urinary-bladder, spinal-cord and skin. Two partners have `organ` null: Bones and "Muscles and bones".
- **Bangla rubrics.** They are stems, for example এন্ডোমেট্রি, ডিম্বস্ফোটন, এপিডিডাইম, ক্যাভার্নোস. They are stored as rubric_bn and never reach the client; the test proves this for Explore in both locales.

### Gaps
- Structure difficulty is 1–3, not 1–5. BodyContentValidator rejects anything outside 1–3, so I followed the validator rather than the brief.
- Bangla terms not in lang/bn-glossary.json, so I used the standard NCTB textbook form (please add them): ডিম্বস্ফোটন (ovulation), রজঃনিবৃত্তি (menopause), অণ্ডথলি (scrotum), শুক্রনালি (ductus deferens), বীর্যস্খলন নালি (ejaculatory duct), বীর্য / বীর্যপাত (semen / ejaculation), অগ্রত্বক (foreskin), সতীচ্ছদ (hymen), উত্থান / উত্থানক্ষম টিস্যু (erection / erectile tissue), শ্রোণিচক্র (pelvis), শ্রোণিতল (pelvic floor), ভগোষ্ঠ (labia), শুক্ররজ্জু (spermatic cord), ভ্রূণ (embryo), প্রোথিত হওয়া (implantation), সিলিয়া, ফলিকল, সেমিনিফেরাস নালিকা, লেডিগ কোষ, সার্টোলি কোষ, ল্যাকটোব্যাসিলাস, স্মেগমা, স্যালপিঞ্জাইটিস, এপিডিডাইমাইটিস, প্রোস্টেটাইটিস, ব্যালানাইটিস, প্রায়াপিজম.
- The uterus, ovaries, uterine-tubes and vagina models are procedural and illustrative (PRC-02), and the organ descriptions say so. The structure 'location' text describes real adult anatomy, not the exact procedural geometry.
- Lobes and epididymis regions on the prostate-gland, testes and penis models are planar region splits (A1 gap note), not true segmentations. The prostate's zones (peripheral, transition, central) are explained in prose only, because the manifest has lobe nodes.
- The content is my own synthesis from standard anatomy, physiology and public-health sources (WHO, NHS-style guidance). No clinician or Bangla-language reviewer has checked it, and I did not check the Bangla rendering in a browser.
- BodyContentSeederTest has 2 failures in stomach-only count assertions, because another lane changed stomach/en.php to 16 questions and 7 MCQ. It is not my lane, and I did not touch those files.
- Dev DB not migrated or seeded, per the rules. Publishing needs the orchestrator to register BodyContentSeeder (A5 registry line) and run db:seed. Thumbnails images/organs/<slug>.webp are produced by models:thumbnails, which is outside this lane.

## B6-SKELETAL-MUSCLE

### Summary
I wrote the full English and Bangla content for all 7 organs in this lane: skull, rib-cage, vertebral-column, pelvis, hand, knee-joint and biceps-brachii. Each one lives at database/seeders/data/body/<slug>/{en.php,bn.php} and follows the README format, using the stomach files as the pattern.

Per organ:
- **Organ block**: the organ copy (tagline, description, 5–6 key facts, did-you-know, medical importance).
- **Structures**: every structure node listed in public/models/bp3d/manifest.json, with node names matching the manifest exactly. Each has a Terminologia Anatomica term, description, function, location and a difficulty of 1–3. The seeder's validator only accepts 1–3, so I didn't use the 1–5 range from the brief.
- **Story**:
  - how_it_works of 131–148 words.
  - 5–6 needs and 5 harms.
  - 4–5 communication links, each naming a real partner organ slug and a valid channel.
  - First-person narration of 114–120 words that ends with a health tip.
  - 3–4 daily numbers.
- **Conditions**: 3 per organ, using only C5 preset keys, each with a target_structure that is a real manifest node, or null for sarcopenia.
  - skull: fracture on the temporal bones, tooth decay (demineralisation) on the teeth, sinusitis (inflammation) on the maxillae.
  - rib-cage: rib fracture, costochondritis, thoracic osteoporosis.
  - vertebral-column: herniated disc (swelling) on the lumbar discs, vertebral osteoporosis, cervical spondylosis (thinning).
  - pelvis: pubic fracture, pelvic floor weakness (atrophy), sacroiliitis.
  - hand: carpal tunnel syndrome (swelling) on the flexor retinaculum, boxer's fracture, rheumatoid arthritis.
  - knee-joint: ACL tear (fracture preset), osteoarthritis (thinning) on the medial meniscus, Osgood–Schlatter (inflammation) on the patellar ligament.
  - biceps-brachii: tendinitis, sarcopenia (atrophy), humerus fracture.
- **Lesson**: one guided lesson of 7 steps (objective, 2 explorations using real structure slugs, explanation, activity, knowledge check with exactly one correct option, reflection). All 7 lesson slugs are unique across the repo.
- **Questions**: 12 per organ — 4 spatial, 6 MCQ (2 of them scenarios with named Bangladeshi students), and 2 short answers with English and Bangla rubrics written as word stems. Difficulty covers 1, 2 and 3 for every organ.

The Bangla files translate every text field, including key facts, story lists, condition lists, lesson steps and knowledge-check options, MCQ option labels, hints and short-answer rubrics. Terms come from lang/bn-glossary.json. The narration speaks as আমি and addresses the student with আপনি, all numbers in Bangla text use Bangla digits (except labels such as C1 and L5), and a technical term is followed by its English name in parentheses the first time it appears.

I also wrote tests/Feature/Content/BodySkeletalMuscleContentTest.php. It runs AnatomySeeder and BodyTaxonomySeeder, then runs BodyContentSeeder in memory against a scratch copy of the lane's 7 directories (via the existing BodyContentFixture) with the real manifest rows. For each organ it checks:
- the real GLB exists and the organ is published;
- published structure nodes equal the manifest nodes, with manifest anchors;
- the story is complete in English and Bangla (list sizes, narration word count, first-person openings in both languages);
- conditions use real preset keys and real target nodes, with Bangla translations;
- there is at least one lesson of 5–7 steps with Bangla titles;
- there are at least 12 bank questions with the right mix and all three difficulties, each with exactly one correct MCQ option, a Bangla stem, explanation and option labels, and both rubrics on short answers;
- the organ and every structure field has Bangla text.

It also checks that the grader accepts a Bangla short answer, and that GET /explore/{slug} returns no answer key and no rubric in either en or bn, with Bangla names and story in bn.

All 57 tests in that file pass.

### Contract notes
No registry changes are needed. BodyContentSeeder already loads every data/body/<slug> directory, and the 7 GLBs are on disk, so the next `db:seed` publishes all 7 organs with manifest placement and anchors.

- **Structures**: slugs are the manifest node suffix, e.g. knee-joint__anterior-cruciate-ligament → `anterior-cruciate-ligament`. Structure difficulty is 1–3 because BodyContentValidator rejects anything else; the brief said 1–5.
- **Question keys**: `<organ>.<type>.<name>`, e.g. `knee-joint.short.patella`, `hand.mcq.scenario-typing`.
- **Lesson slugs**: skull-helmet-and-face, rib-cage-a-cage-that-breathes, vertebral-column-regions-and-curves, pelvis-ring-and-floor, hand-bones-and-grip, knee-joint-bones-and-ligaments, biceps-brachii-a-muscle-pair.
- **Knowledge-check references**: `<lesson-slug>.<x>`.
- **Condition presets and targets** (all C5 keys, all targets real nodes):
  - fracture → skull__temporal-bones, rib-cage__true-ribs, pelvis__right-pubis, hand__metacarpals, knee-joint__anterior-cruciate-ligament (ACL tear drawn as a crack), biceps-brachii__humerus
  - demineralisation → skull__teeth, rib-cage__thoracic-vertebrae, vertebral-column__thoracic-vertebrae
  - inflammation → skull__maxillae, rib-cage__costal-cartilages, pelvis__sacrum, hand__proximal-phalanges, knee-joint__patellar-ligament, biceps-brachii__long-head
  - swelling → vertebral-column__lumbar-discs, hand__flexor-retinaculum
  - thinning → vertebral-column__cervical-discs, knee-joint__medial-meniscus
  - atrophy → pelvis__pelvic-floor, and the whole biceps-brachii organ (target null)
- **Communication partner slugs used**: brain, vertebral-column, eyeball, ear, parathyroid-glands, diaphragm, lungs, heart, spinal-cord, skull, pelvis, rib-cage, urinary-bladder, uterus, ovaries, peripheral-nerves, biceps-brachii, skin, adrenal-glands. "Bone marrow" uses organ null. The test checks that every named partner organ exists after AnatomySeeder and BodyTaxonomySeeder.

For B-EXPLORE-HEALTH: the Bangla story JSON is stored as a prose-only copy, so structural keys like channel and organ come from English only through the Resource's LocalizedJson overlay. Read stories through the Resource, not with raw translated().

### Gaps
- Some Bangla terms I used are missing from lang/bn-glossary.json. I wrote them the way a Bangladeshi textbook would and they should be added or checked by a reviewer: সেলাই (Suture) for the skull sutures — the one I'm least sure of; some NCTB editions may use a different term. The rest: ফন্টানেল; মস্তিষ্ক-কোটর (Neurocranium); কশেরুকা-নালি (vertebral canal); সুষুম্না স্নায়ু (spinal nerve); প্রকোষ্ঠ (forearm); কণ্ঠাস্থি (clavicle); অস্থিমজ্জা (bone marrow); শ্রোণি-অস্থি (hip bone); তন্তুময় তরুণাস্থি (fibrocartilage); কবজা-সন্ধি (hinge joint); বল-কোটর সন্ধি (ball-and-socket joint); পিভট সন্ধি (ঘূর্ণন-সন্ধি); কৃন্তক/ছেদক/অগ্রপেষক/পেষক দাঁত (incisor/canine/premolar/molar); বৃদ্ধি-পাত (growth plate); টান-গ্রাহক (stretch receptor); হাঁটু-ঝাঁকুনি প্রতিবর্ত (knee-jerk reflex); সুপিনেশন; অপোজিশন; সারকোপেনিয়া; ফ্লেক্সন (ভাঁজন).
- The Bangla narration word count (98–116 words) is not validated anywhere, as the contract says; the English narration is checked.
- No clinical reviewer has checked the content. It is my own synthesis from standard anatomy and physiology texts, and I rechecked facts such as bone counts, ligament functions, fusion ages and reflex levels (C5–C6 biceps).
- Knee-joint menisci and ligaments are illustrative models (PRC-02). The content describes them anatomically and does not repeat the illustrative label; the viewer or asset attribution is expected to show it.
- Pre-existing failures outside this lane: 2 stomach assertions in tests/Feature/Body/BodyContentSeederTest.php (the stomach bank now has 7 MCQs, not 5), and vue-tsc errors in the atlas lane's BodyAtlasViewer.ts, BodyAtlasViewer.test.ts and useBodyAtlas.ts.
- The scratchpad directory is shared between agents, and another lane overwrote my first scratchpad/check.php. My checker now lives in scratchpad/b6/check.php. The project files I own were not affected.

## T2-EXISTING-B

### Summary
The four existing Tripo organs (liver, pancreas, intestine and kidneys) now have a story, conditions and a complete Bangla translation. `_shared/bn.php` covers all 11 body systems and all 14 achievements. My lane test passes: `BodyT2EXISTINGBTest`, 15 tests, 2,543 assertions. The coverage helper finds no missing (model, field) pairs for any of the four organs or for the shared rows.

**en.php, one per organ** (only `story` and `conditions`, as README requires for existing organs):
- Every story has how_it_works (163–185 words), 5 needs, 5 harms, 4–6 communication links on valid channels, a first-person narration (123–129 words) that ends with a health tip, and 4 daily numbers.
- Conditions, using C5 preset keys only:
  - Liver: fatty liver (fatty-infiltration), viral hepatitis (inflammation), cirrhosis (nodular-scarring), gallstones (stones → `liver__gallbladder`).
  - Pancreas: acute pancreatitis (inflammation), type 1 diabetes (atrophy at 0.4), pancreatic cancer (tumour-mass → `pancreas__head`).
  - Intestine: appendicitis (inflammation → `intestine__appendix`), typhoid fever (ulceration → `intestine__ileum`), colorectal cancer (tumour-mass → `intestine__sigmoid-colon`).
  - Kidneys: kidney stones (stones → `kidneys__renal-pelvis`), kidney infection / pyelonephritis (inflammation), chronic kidney disease (atrophy).
- Content chosen for Bangladeshi students where accurate: hepatitis A/E from water and the hepatitis B vaccine, aflatoxin, typhoid, worms, dehydration in hot weather.

**bn.php, one per organ**, written in standard Bangladeshi Bangla with আপনি forms, Bangla digits, and glossary terms with the English in parentheses on first use:
- Organ copy, including key_facts, did_you_know and medical_importance.
- All 8 structures (name, description, function, location).
- Both lessons, every step: titles, body, outcomes, instructions, explanation blocks, prompts and placeholders. Each knowledge check also carries its Bangla explanation and option labels.
- Every bank question: stem, explanation, options, `hint_bn` wherever a hint exists, and a Bangla rubric for all 12 short answers.
- All missions (the organs have no simulations), plus the story and conditions.
- Keys are English stems or slugs taken from the in-memory seeded rows, never ids.

**The test** seeds the real content seeders in memory, then BodyContentSeeder from a fixture copy of my 4 directories plus `_shared`. It checks:
- file validity and the story limits;
- that Bangla list lengths match the English;
- Bangla script everywhere, with no Latin digits;
- full coverage for every row of the four organs, and for body systems and achievements;
- that each condition target (`<organ>__<slug>`) names a published Tripo structure;
- read-back of Bangla values, with option correctness still coming from English;
- a realistic Bangla answer passes every short-answer rubric; "আমি জানি না" is rejected, and so is মূত্রপথ (urethra) as an answer about the ureter;
- idempotency.

### Contract notes
Keys and shapes:
- Existing-organ questions are keyed by their exact English stem.
- Lesson knowledge checks are translated through the lesson `steps` by position. Each check step carries `question{explanation, options{value:label}}`.
- Mission translations are `{title, description, steps:[{prompt, hint, explanation}]}`. `structure_id` and scoring always stay English (checked in the test through LocalizedJson).
- Condition `target_structure` uses the node form `<organ>__<structure-slug>`, which BodyContentValidator requires. The test proves every target's slug is a published Tripo structure of that organ.
- `_shared/bn.php` holds only `systems` (11) and `achievements` (14), because `seedShared` reads nothing else. No mission or simulation has a null organ, so every mission is translated in its organ's bn.php.

Data quirk (existing seed data, not mine): the intestine lesson `large-intestine-and-appendix` knowledge check "What is the main job of the colon?" has a graded MCQ with lesson_id null and no reference metadata. The loader's `translateCheckpoint` therefore cannot find it through the lesson. I translated it both in the lesson steps and under `questions` by stem, with identical Bangla.

Bangla rubric phrases are word stems wherever inflection varies. Examples: পোর্টাল/প্রতিহারী; অবদ্রব/ইমালসি/ফোঁটা/কণা; ডিওডেনাম/ডুওডেনাম/গ্রহণী; বি১২/b12/কোবালামিন; required [হরমোন, রক্ত]; মূত্রনালি/ইউরেটার (মূত্রপথ is correctly rejected); বড়/বৃহৎ.

Terms I used that are not in lang/bn-glossary.json (standard NCTB or textbook forms; please add them):
- পৌষ্টিকনালি (alimentary canal), যকৃৎকোষ/হেপাটোসাইট, পোর্টা হেপাটিস, পোর্টাল ত্রয়ী, পেরিটোনিয়াম, লেসার ওমেন্টাম, সিলিয়াক ট্রাঙ্ক
- পিত্তলবণ, বিলিরুবিন, অবদ্রবণ (ইমালসিফিকেশন), অ্যাসিনাস, বহিঃক্ষরা/অন্তঃক্ষরা, বিটা/আলফা কোষ, প্রোটিয়েজ, বাইকার্বোনেট, সিক্রেটিন, কোলেসিস্টোকাইনিন
- ঊর্ধ্ব মেসেন্টেরিক ধমনি/শিরা, বৃহৎ/ক্ষুদ্র ডিওডেনাল প্যাপিলা, হেপাটোপ্যানক্রিয়াটিক অ্যাম্পুলা, কটিদেশীয় কশেরুকা, স্প্লিনোরেনাল লিগামেন্ট, ভিলাই/মাইক্রোভিলাই, মেসেন্টারি, পেয়ারস প্যাচ, ইলিওসিকাল কপাটিকা, হস্ট্রা, ডাইভার্টিকুলা, স্যাক্রাম, ল্যাকটিয়াল, ইনট্রিনসিক ফ্যাক্টর
- গ্লোমেরুলাস, হেনলির লুপ, সংগ্রাহী নালিকা, বৃক্কীয় পিরামিড, ক্ষুদ্র ক্যালিক্স, হাইলাম, ছাঁকা তরল (filtrate), ইউরিয়া, ইরিথ্রোপয়েটিন, অ্যালডোস্টেরন, অস্থিমজ্জা, রেনাল কলিক
- পাইলোনেফ্রাইটিস, গ্লোমেরুলোনেফ্রাইটিস, অ্যাফ্লাটক্সিন, অ্যাসাইটিস, ডায়াবেটিক কিটোঅ্যাসিডোসিস, সিলিয়াক রোগ, প্রদাহজনিত অন্ত্ররোগ

### Gaps
- Viewer target resolution on Tripo organs: condition targets are stored as `<organ>__<slug>`, which BodyContentValidator requires. AnatomyViewer#conditionSubject matches the target against a structure's id, slug or modelObjectName. Tripo structures have `model_object_name` null, so `liver__gallbladder` matches nothing on the Tripo liver. The viewer then falls back to 'whole' and emits capability:degraded, instead of drawing the region around the gallbladder anchor. The same affects T1-EXISTING-A's eyeball__cornea and the others. Either B-EXPLORE-HEALTH strips the `<organ>__` prefix before calling applyCondition, or the pathology library also tries the part after `__` as a slug. Neither is in my lane.
- BodyContentSeederTest has 2 failures from stomach/en.php, now 16 questions against the test's expected 14 and 6/5/3 split. Another lane edited that file; it is not mine.
- vue-tsc --noEmit fails, only in atlas files that other lanes are working on (BodyAtlasViewer.test.ts, atlasFixtures.ts, useBodyAtlas.test.ts, Atlas.test.ts). This lane changed no TS/Vue.
- BodyContentSeeder does not validate Bangla narration word counts, and no clinical reviewer has checked the content. Medical facts come from standard anatomy/physiology sources I know well, but they are my own synthesis.
- The dev DB was neither seeded nor migrated, as instructed. The content reaches it once the orchestrator runs db:seed with BodyContentSeeder registered.

## B-SERVICE-I18N

### Summary
Prose that services build and enum labels are now written in the reader's locale (en and bn). Services take the locale as a `string $locale` argument (invariant 1), and the one-line controller edits pass `App::getLocale()` to them. Numbers inside Bangla text use Bangla digits. With no locale given, output is the same English as before.

- **Helper:** new `App\Support\I18n\Phrase` with `get`, `choice` (plural forms) and `digits`. It wraps Laravel `__()`/`trans_choice` with an explicit locale and renders int or float parameters in Bangla digits for bn.
- **Enum labels:** new trait `App\Enums\Concerns\TranslatesLabel`. `label(?string $locale = null)` reads `enums.<snake_enum>.<value>` from `lang/{en,bn}/enums.php`; with no locale it uses the app locale, so Resources localise without being edited. The trait replaces the hard-coded `label()` in all 20 enums that had one. It also adds labels to AssessmentStatus, AssessmentScope, IntegrityEventType and AchievementCriterion. `MasteryFactor::reason(?string $locale)` now reads `progress.factor.*`, and its exhaustive match is kept.
- **RecommendationService:** `recommend(..., ?string $currentOrganSlug, string $locale = 'en')`. The title is the translated lesson title, or `progress.recommendation.quiz_title` ("হৃৎপিণ্ড কুইজ"). The reason is the Bangla opening sentence or the factor sentence. Organ and lesson names are preloaded in one query.
- **ProgressService:** `summaryFor` and `recommendFor` take `$locale`. The activity feed uses `progress.activity.*` and looks up organ, structure and lesson names with `withTranslations($locale)`, still one batched read per table.
- **MissionService:** `score(..., string $locale = 'en')` builds feedback from `missions.feedback.{ordered|unordered}.*`.
- **Simulation:** `SimulationExplainer::explain(..., ?int $conversationId, string $locale)`. The deterministic summary, the readings (Bangla digits, no lower-casing outside English) and the "unchanged" text all come from `simulation.php`. The tutor prompt stays in English but carries the translated organ name and readings, and for bn it adds an instruction to answer in Bangladeshi Bangla. `SimulationConfiguration::fromArray($raw, $locale)` localises the default baseline label. `SimulationService` passes `$locale` through everywhere. The disclaimer in `SimulationStepResource` now comes from `__('simulation.notice')`; the NOTICE constant stays as the English text.
- **AssessmentSessionService (title and label code only):**
  - `start()` and `startWithQuestions()` take `$locale`. Scope labels use the translated organ or system name ("All organs" becomes "সব অঙ্গ"). The generated title is written once in that locale and stored ("হৃৎপিণ্ড পরীক্ষা", "মিশ্র পুনরালোচনা অনুশীলন", "AI অনুশীলন: …").
  - The difficulty top-up notice is localised in `view()`, with proper plurals.
  - Certificates are titled once, in the issuing locale, and stored in `title` and `scope_label`. The issuing locale is the submit or answer locale; if the clock closed the exam unseen, it is the holder's saved `users.locale`, then en. Switching language later does not rename an issued certificate; a test checks this.
  - `settleExpiry(..., ?string $locale = null)` and `finalise(..., ?string $locale)` carry the locale through.
- **Tests:** two new test files, 22 tests. They check that en and bn have the same keys and placeholders, that bn text has no ASCII digits, that every case of every translated enum has a label in both locales, digit and plural rendering, and full HTTP flows for a user whose saved locale is bn (recommendation, activity feed, mission feedback, simulation summary, exam title plus stored certificate, mixed-review title).

The full Pest suite has 8 failures, none in code this lane touched:
- AtlasPageTest (3) and LivingBodyPageTest (2): other lanes' work in progress.
- BodyContentSeederTest (2): expects 14 questions and 5 MCQs but the content data now has 16 and 7, a content-lane count change.
- StartSessionTest "ten-question exam for every seeded organ": gets a 429 rate-limit response, because more seeded organs now mean more requests in that loop than the throttle allows.

vue-tsc also reports errors, all in Atlas-lane TypeScript files; it reports none elsewhere.

### Contract notes
- **Enum labels:** `$enum->label(?string $locale = null)` on every enum using `App\Enums\Concerns\TranslatesLabel`. Keys are `enums.<snake_enum>.<value>`. With no locale it reads `app()->getLocale()`, so Resources and Blade can call it bare. Services must pass their `$locale`. `MasteryFactor::reason(?string $locale = null)` works the same way.
- **Server prose:** `App\Support\I18n\Phrase::get($key, $params, $locale)`, `::choice($key, $count, $params, $locale)` and `::digits($text, $locale)`. Numeric parameters become Bangla digits for bn.
- **New optional trailing `$locale` parameters (default 'en'):**
  - `RecommendationService::recommend($user, $asOf, $slug, $locale)`
  - `ProgressService::summaryFor(..., $locale)` and `recommendFor(..., $locale)`
  - `MissionService::score($user, $def, $data, $locale)`
  - `SimulationExplainer::explain(..., $conversationId, $locale)`
  - `SimulationConfiguration::fromArray($raw, $locale)`
  - `AssessmentSessionService::start($user, $options, $locale)` and `startWithQuestions($user, $ids, $options, $locale)`
  - `AssessmentSessionService::settleExpiry($session, ?$locale)`: null falls back to the holder's `users.locale`, then en.
- **Stored text:** session titles are stored in the locale they were started in. Certificate `title` and `scope_label` are stored in the issuing locale and never re-derived.
- **Bangla terms not in lang/bn-glossary.json** (NCTB or standard usage), for the glossary owner to add:
  - lesson steps: শিখনফল (objective), জ্ঞান যাচাই (knowledge check), ভেবে দেখুন (reflection)
  - statuses: খসড়া (draft), প্রকাশিত (published), পর্যালোচনার অপেক্ষায় (awaiting review), চলমান (in progress), সম্পন্ন (completed)
  - levels: নিম্ন মাধ্যমিক / মাধ্যমিক / উচ্চ মাধ্যমিক (education levels); প্রাথমিক / মাঝারি / উচ্চতর (difficulty)
  - relations: সংলগ্ন / যার অংশ / যেখানে প্রবাহিত হয় / বিপরীত পাশের প্রতিরূপ
  - condition category: জীবনযাপন (lifestyle), আঘাত (injury)
  - other: মিশ্র পুনরালোচনা (mixed review), প্রশাসক (administrator), পাঠ্যবই (textbook), শিক্ষাক্রম-উপকরণ (curriculum material), কাঠিন্য-স্তর (difficulty level)
- **No answer keys are emitted anywhere.**

### Gaps
- The AI lane still calls with the English default. `StudyCoachAgent` uses `recommend($user, $asOf)` and `AgentSessionService` uses `startWithQuestions(...)`; they should pass the student's locale. `PromptBuilder` calls `EducationLevel->label()` with no locale, so under a bn request that label becomes Bangla inside the English prompt. The AI lane should call `label('en')` if it wants English there.
- `LessonSteps` (Lessons lane) calls `$type->label()` without its `$locale`. It still localises correctly in a request through the app locale, but should pass `$locale` explicitly.
- Certificates have no `locale` column. The issued locale is captured by storing the localised title and scope label at issue time, which needed no migration. If the certificate page should also set `lang` on the title, a nullable `certificates.locale` column is needed (orchestrator-owned migration).
- `AnalyticsService` (the admin analytics overview) still returns English organ names; it is admin-only and was not requested. The student dashboard's charts are numeric, and their labels are the page lane's.
- Exception messages (NoQuestionsAvailableException texts, simulation configuration validation errors) remain English. They are error or admin text, not student prose built by the services in scope.
- Simulation explanations already recorded in a session's event log stay in the language they were written in, by design.

## B-TUTOR-BN

### Summary
The AI tutor and all four agents now work in English and Bangla. Every targeted gate passes: Pest 253/253 across tests/Feature/AI and tests/Feature/I18n, Vitest 86/86 for the tutor, coach and voice specs plus the Explore and Dashboard specs that embed these components, and PHPStan and Pint are clean on every PHP path this lane owns. vue-tsc shows no errors in lane files. Its 45 remaining errors all belong to other lanes' in-progress work (atlas, living body, Explore health).

**Backend**
- Every service now takes `string $locale` as an argument; only the controllers call `App::getLocale()`.
- Sentences the server composes itself live in a new `app/Services/AI/Phrasebook.php`, with one English and one Bangla template per phrase. The English templates keep the old wording exactly, so the existing tests still pass unchanged.
- A new `app/Services/AI/BanglaText.php` handles Bangla case endings (পাকস্থলীর, হৃৎপিণ্ডের, যকৃতের, মহাধমনিতে), Bangla digits and Bangla lists (ক, খ ও গ).
- **Offline tutor:**
  - Reads translated content from the database: names, descriptions, functions, locations, key facts.
  - Matches Bangla structure and organ names in the question, including names with case endings.
  - Recognises question types in either language, with the subject's own name taken out first. Without this, "মহাধমনি কোথায়?" was read as a blood-supply question because the name contains ধমনি.
  - New question types answered from the organ's story and conditions: how it communicates (filtered to the organ the student names), what harms it, what it needs, how it works, and which conditions affect it. These work in both languages and even when one part of the organ is selected.
  - Follow-up chips are in the current language.
  - In Bangla it does not quote or cite the English course reference; it shows a Bangla note instead.
- **Real AI providers:** in Bangla they get a full Bangla system prompt that starts with an explicit English language instruction (`PromptBuilder::BANGLA_INSTRUCTION`), plus a Bangla reminder at the end of each question.
- **Safety check on replies:** added Bangla patterns for "I am your doctor", diagnosis and treatment advice, a Bangla fallback reply, and the Bangla full stop (।) when trimming.
- **Quiz hints** use the translated question, the translated options and `hint_bn`.
- **Quizmaster:**
  - Offline questions are written in English and Bangla side by side, with the options in the same order, so one stored answer key serves both languages.
  - Bangla is stored as translations of the question, its explanation and each option label.
  - It writes Bangla whenever the organ's content has been translated, whatever the request language.
  - A question whose options would come out partly English is used only if nothing fully bilingual is left.
  - With a real model in Bangla it asks for `stem_bn`, `options_bn` and `explanation_bn`, and drops items where these are missing or invalid.
- **Study Coach and Examiner:** plans, reasons, steps and summaries come out in the current language, with Bangla digits.
- **Agent list and practice errors:** the agent list is localised, and so are the practice validation message and the "no questions" message.

**Frontend**
- New catalogs `lang/{en,bn}/ui/tutor.json` and `coach.json`, which pass the catalog test.
- New `useTutorI18n.ts`. It reads the shared catalog and falls back to bundled English text if a page shares none. That keeps the Explore and Dashboard specs, which mock Inertia without `usePage`, showing English instead of raw keys.
- Converted the Tutor page, TutorPanel, TutorMessage, TutorSources, StudyPlanCard and every composable's error messages. The Tutor page and the study-plan card fetch their data again when the language changes.
- **Voice:**
  - Speech recognition listens in bn-BD for a Bangla page and retries once as bn-IN if the browser refuses bn-BD.
  - Read-aloud picks a Bangla voice (bn-BD first, then bn-IN). If the device has none it stays silent and the panel says so.
  - Added `hasVoiceFor()`.
- An organ with no part selected gets an extra "what harms it" starter question.

**Tests added**
- `BanglaTutorTest` (16 tests): six Bangla questions across heart, stomach and lungs, each checked for its key facts. Also the English story questions, explain, switching language mid-conversation (en → bn → en on one thread), a Bangla quiz hint that does not leak the answer, a scan of replies for answer keys, the real-provider Bangla prompt, and the Bangla safety fallback.
- `BanglaAgentsTest` (8 tests).
- New Bangla specs in the TutorPanel, Tutor page, StudyPlanCard and useVoice test files.

### Contract notes
**New signatures (all additive; `locale` is always last and defaults to 'en'):**
- `AITutorService::respond(User, TutorRequestData, string $locale = 'en')`
- `AIContextBuilder::build(..., string $locale = 'en')`, `curatedNotesFor($organ, $structure, $locale)`, `recentMistakesFor($user, $organ, $locale)`
- `PromptBuilder::messages(..., locale:)`, `systemPrompt($context, $task, $locale)`, `chatOptions($context, $task, $locale)`. New public constant `PromptBuilder::BANGLA_INSTRUCTION`.
- `AIResponseValidator::validate($content, $context, $truncated = false, $locale = 'en')`
- `OfflineTutorComposer::compose(..., locale:)`, `subjectFrom($question, $organ, $structure, ?$locale)`
- `QuizmasterAgent::generate/generateBatch(..., string $locale = 'en')`
- `OfflineMcqGenerator::generate(..., bool $withBangla = false)`
- `McqValidator::validate(..., bool $requireBangla = false)`
- `McqDraft` gains `translations: array<locale, {stem, options, explanation}>`, options in the same order as the English.
- `StudyCoachAgent::plan($user, ?$asOf, string $locale = 'en')`
- `ExamDebriefAgent::debrief($user, $payload, string $locale = 'en')`
- `SummaryWriter::write(..., string $locale = 'en')`
- `AgentRegistry::all(string $locale = 'en')`, `find($key, $locale)`
- `AgentSessionService::startPractice($user, $data, $locale)`, `debrief($user, $session, $locale)`. The latter passes `$locale` to `AssessmentSessionService::result`.

**Other contract points:**
- `Phrasebook::text(key, locale, params)` supports the filters `{x|of}`, `{x|ofb}`, `{x|in}` and `{x|inb}`, and turns digits into Bangla digits under bn. `BanglaText` exposes `genitive()`, `digits()`, `list()` and `isBangla()`.
- Question types: `QuestionIntent` gains COMMUNICATION, HARMS, NEEDS and WORKS (`STORY_INTENTS`). Every type is recognised in English and Bangla.
- Quizmaster storage: Bangla is saved through `Question::setTranslations('bn', [question, explanation])` and `QuestionOption::setTranslation('bn', 'label')`. The answer key stays on `is_correct` only.
- Frontend:
  - `useTutorI18n()` returns `{ t, n, locale, speechLang }` and is only for the `tutor.*` and `coach.*` keys.
  - `useVoice({ lang: string | () => string })`. `speak(text, lang?)` now returns a boolean, and `hasVoiceFor(lang?)` is new.
  - `TutorPanel` and `StudyPlanCard` keep their props. `heading` now defaults to the catalog string, and host pages need no change.
  - `defaultAgents(t)` replaces the old `DEFAULT_AGENTS` constant, which nothing else used.
- Invariants: every service still takes its locale as an argument; `resources/js/anatomy/**` is untouched; no answer key reaches the client. The last point is checked in the Bangla tests for hints, practice and replies.

### Gaps
- Bangla terms used that are missing from lang/bn-glossary.json, written with standard Bangladeshi textbook or UI wording: শারীরস্থানিক (anatomical, adjective), শারীরস্থানবিদ (anatomist), প্রকোষ্ঠ (heart chamber, used only in test fixtures), বহুনির্বাচনি (multiple-choice), কথোপকথন (conversation), উচ্চস্বরে পড়া (read aloud), সূচিবদ্ধ উৎস (indexed source), স্টাডি কোচ / কুইজমাস্টার / পরীক্ষক (agent names), এআই পাঠকক্ষ (AI study room), সততা-বিষয়ক ঘটনা (integrity event).
- The offline Bangla tutor does not quote the knowledge corpus, which is English only, and it sends no citations. A Bangla reply therefore rests on the translated database content and the organ's story and conditions alone. A real provider still receives English passages as grounding and is told to explain them in Bangla.
- Examiner debriefs in Bangla leave out the stored session title, because stored titles stay English (A5 rule). AI practice sessions are still created with an English title ('AI practice · …').
- When a student is in Bangla and the Study Coach falls back to RecommendationService's lesson suggestion, it looks up that lesson's Bangla title with one extra query and writes its own Bangla reason, because RecommendationService only writes English.
- The Bangla quality of answers from a real LLM was not checked live: no provider key is available here, so only the prompt construction and parsing are tested.
- No visual browser check of the Bangla tutor or study-plan UI, and no check of Bangla speech on a real device.
- Seen once each while running the whole tests/Feature/AI suite several times: 'returns a study plan in the C3 shape' (AgentEndpointsTest) and 'returns an educational-tone message' (ProviderFailureTest) each failed once. Both pass alone and on every other full run. They look like pre-existing timing/rate-limiter flakes: that endpoints test file runs before the new Bangla test files, and the provider-failure test does not touch any code this lane changed. Not fixed.
- Other lanes' specs that mount TutorPanel or StudyPlanCard (Explore.test, Dashboard.test) still pass unchanged thanks to the bundled English fallback. To show Bangla they only need to spread i18nPageProps into their usePage mock, per the A2 convention.

## B-ATLAS-V2

### Summary
The Body Atlas now draws the real BodyParts3D body. Nothing is placed by hand any more. All 44 organs can be selected, all 11 systems can be hidden or isolated, and every Atlas string is in the atlas catalog in English and Bangla.

**Library (resources/js/anatomy/atlas/)**
- BodyAtlasViewer is rewritten. It draws the C1 layer GLBs as they are, in atlas space. Skin, skeleton and organs load at start (about 3.5 MB). Muscles, arteries, veins, nerves and lymphatics download the first time they are switched on.
- Every direct child node of a layer is one part, and each part gets its own copy of the material. So selecting the rib cage lights only the rib cage, even where the GLB shared one material.
- An organ owns the layer nodes its DTO names. For example, the heart is the `heart` node in the organs layer, and the skull is `skeleton__skull` plus `skeleton__mandible`.
- An organ the manifest does not know is still placed from its own GLB and `atlas_placement`, as before.
- The skin is a new lit, translucent shader (layers.ts). The opacity slider runs from invisible, through a clear film (default 0.3), to opaque skin. X-ray turns the skin into an outline and makes the other layers see-through at set levels.
- New methods:
  - `loadBody`, `setLayerVisible` (lazy download), `layerStatus`
  - `setSex` (only one reproductive set is drawn)
  - `setSystemVisible`, which also hides parts no organ owns, such as the femur
  - `isolateSystem`, which switches on the layers that system lives in
  - `relabel`: a language switch updates names without reloading the models
  - New `layer:changed` event
- Selecting or focusing an organ whose layer is off switches that layer on first.
- Parts the organs layer already draws (hyoid, larynx cartilages, and the spleen and thymus in the lymphatic layer) are hidden while the organs layer is on, so nothing is drawn twice.
- Clicking picks the nearest part you can actually see. See-through parts let the click pass on. An opaque part no organ owns stops it. The skin is only tested when nothing else was hit.
- The hover chip uses the page font, so Bangla names render in the Bangla face.
- Frames are still drawn only when something changes. `bodyShell.ts` and `placement.ts` are unchanged because the living library imports them; the body shell now only stands in when the skin layer fails.

**Backend**
- New AtlasBodyManifest reads the small part of manifest.json the Atlas needs. A missing manifest means an empty body.
- New AtlasLayerParts maps the 12 organs another layer draws (the manifest's `coveredBy` list) to that layer's nodes. `*` means "every node of that layer no other organ claims".
- AtlasService returns every organ the manifest has, including taxonomy drafts. Drafts come back with `published:false`, and their card says "coming soon" instead of offering library links. Published organs outside the manifest still appear if they have a valid placement.
- New AtlasEntry DTO and AtlasLayerResource. AtlasOrganResource adds `sex`, `source`, `published` and `illustrative`. The controller stays thin and now also sends a `layers` prop.

**UI**
- The desktop left panel has a search box plus Systems, Layers and Organs tabs.
- The new AtlasLayerPanel has a switch per layer. A layer not yet downloaded shows its size, then "Loading…" while it downloads. The Male/Female toggle and its note are here.
- Search matches the shown name or the slug, so typing "heart" on the Bangla page still finds হৃৎপিণ্ড.
- System counts follow the sex shown.
- The organ card shows the translated name, tagline, three key facts and the structure count. It has "Explore in 3D", "See it live" (`/living-body?organ=slug`) and "Practice quiz", plus "Illustrative model" and "Coming soon" badges.
- `?organ=` deep links to a female organ switch to the female body first.
- On phones the card sits between the body and three tabs (four did not fit at 390 px).

**Visual QA** (checked against real assets on a private server on port 8931, since stopped; screenshots in scratchpad/atlasv2/)
- Checked: default view, X-ray with vessels and nerves, muscles layer, nervous-system isolation, hover chip, canvas click selection, a Bangla organ card, the female body, and English and Bangla layouts at 1440 and 390.
- After the checks I lowered the default camera a little and pulled the organ close-up back so more of the surroundings show.
- No horizontal page scroll in any shot.

### Contract notes
**Atlas page props:** `organs: AtlasOrgan[]`, `layers: AtlasLayer[]`, `systems: AtlasSystem[]`.

**AtlasOrgan** = `{ id, slug, name, system: {slug, name, color}, accentColor, sex: 'male'|'female'|null, source, published, illustrative, tagline, thumbnailUrl, structureCount, keyFacts }`.
- `source` is either `{kind:'layer', parts:[{layer, node}]}` or `{kind:'model', url, placement}`.
- `published: false` marks a taxonomy draft that the body still draws.

**AtlasLayer** = `{ key, url, bytes, visible, system, nodeSystems?, sexNodes?, redundantNodes }`.
- Initially visible: skin, skeleton, organs.

**Organ-to-part mapping:** `App\Services\Anatomy\AtlasLayerParts::PARTS`.
- skull → skeleton__skull, skeleton__mandible
- rib-cage → sternum, ribs-left, ribs-right
- vertebral-column → cervical, thoracic and lumbar spine, sacrum-coccyx, intervertebral discs
- pelvis → hip-bone-left, hip-bone-right
- hand → hand-left, hand-right
- knee-joint → patella-left, patella-right
- biceps-brachii → muscles__upper-limb-left and -right
- vascular-system → every node in arteries and veins
- spinal-cord → nerves__spinal-cord
- peripheral-nerves → every other nerves node
- lymphatic-system → every lymphatic node except spleen and thymus
- skin → skin__whole-body
- Second homes: larynx also owns skeleton__larynx-cartilages and skeleton__hyoid; spleen and thymus also own their lymphatic-layer nodes.
- A Pest test fails if any of the 44 manifest organs has no node to draw.

**Library API (only through useBodyAtlas):** `loadBody({layers, organs})`, `setLayerVisible(key, bool): Promise<bool>`, `isLayerVisible`, `layerStatus`, `setSex`, `setSystemVisible`, `setOrganVisible`, `isolateSystem`, `selectOrgan`, `hoverOrgan`, `focusOrgan`, `setBodyOpacity`, `setXray`, `setAutoRotate`, `resetView`, `relabel`, `on`, `dispose`.
- Events: `organ:selected`, `organ:hovered`, `load:progress`, `load:failed {reason, detail, layer, slug}`, `layer:changed {key, visible, status}`, `ready`.
- The library never localises. Names arrive translated, and the canvas label is passed in as `canvasLabel`.

**Other contract points:**
- The card's "See it live" links to `/living-body?organ=<slug>` for every organ (the B-LIVING-PAGE route).
- `useBodyAtlasPractice.error` is now an i18n key (`atlas.practice.*`), not English copy.
- UI strings live in lang/{en,bn}/ui/atlas.json under the namespace `atlas.*`.

**Bangla terms not in lang/bn-glossary.json** (standard usage; please add):
- পুরুষ / নারী (Male / Female, for the body toggle)
- ত্বকের অস্বচ্ছতা (Skin opacity)
- নিজে থেকে ঘুরুক (Auto-rotate)
- মেগাবাইট (MB)
- পূর্ণ পর্দা থেকে বের হন (Exit full screen)
- অঙ্গ-লাইব্রেরি (organ library)
- চিহ্নিত গঠন (labelled structure)
- প্রতীকী মডেল (Illustrative model), derived from the glossary's প্রতীকী চিত্রায়ণ

### Gaps
- The BodyParts3D skin is a male body. In the female view the translucent skin still shows the male external genital outline. The atlas cannot fix this without a female skin mesh; the note beside the sex toggle says the female organs are illustrative.
- Deep organs such as the uterus and the pancreas sit behind the intestines and ribs. Focusing on one flies to it, but the student may need X-ray or to switch layers off to see it clearly. No automatic cut-away was added.
- The dev database is not seeded with wave-B content: 10 organs are published and only the stomach has Bangla. In the Bangla screenshots, organ and system names therefore still appear in English and 34 organs show 'coming soon'. They will translate and publish once BodyContentSeeder runs.
- I kept tests/Feature/Atlas/AtlasPlacementsTest.php, resources/js/composables/useBodyAtlas.placements.test.ts and tests/Fixtures/atlas-placements.json. They still pass, but they check the old hand-placed layout, which the atlas now uses only for organs outside the manifest. The integration lane may retire them.
- Outside the strict lane list I edited resources/js/composables/useBodyAtlasPractice.ts and its test, only to turn its English error strings into atlas.* i18n keys. It is used only by the Atlas.
- npx vue-tsc --noEmit still reports two errors in other lanes' files: Pages/Explore.health.test.ts:375 and Pages/LivingBody.test.ts:379.

## B-ASSET-POLISH

### Summary
All 35 BodyParts3D thumbnails were re-rendered and shipped to public/images/organs/. The 9 Tripo thumbnails were not touched. I checked every one on contact sheets over both light and dark backgrounds: the original, four rounds of tuning, and the final shipped set.

**Renderer (scripts/render-thumbnails.mjs)**
- Each structure now gets the Explore viewer's own tissue material. At start-up the renderer transpiles resources/js/anatomy/tissue.ts with esbuild and serves it to the page, then calls its createTissueMaterial. The classification is identical to Explore: muscle, bone, cartilage, ligament, mucosa, gland, artery, vein, nerve and so on.
- On top of that sits a thumbnail finish layer:
  - FINISH, per tissue kind: more lightness spread between structures so the regions of one organ read apart; a wetter clearcoat on linings and glands; bone a shade warmer so it separates from white ligament and cartilage; gland lobule rims softened because they read as cracks at card size.
  - STRUCTURE_FINISH, per structure:
    - Tongue dorsum: pink mucosa with a papilla-scale surface.
    - Stomach and bladder: deeper serosal pink with mottle.
    - Uterus: the broad ligament is a see-through veil instead of a white board.
    - Testes and ovaries: smooth, pearly capsules.
    - Networks: deeper nerve yellow and lymph green.
  - CLASSIFY_AS works around one tissue.ts bug (below).
  - THUMB_TURN gives two organs a better view: nose in profile (-75°), pineal gland from behind (160°).
- Whole-body networks (vascular-system, lymphatic-system, peripheral-nerves):
  - Thickened by a small inflation along the vertex normals, in the shader.
  - Drawn over a faint rim-lit silhouette of the skin layer. The silhouette is rendered first, then the network with a fresh depth buffer, so no vessel is dimmed.
  - Framed from the crown down to about 55% of body height, with the lower edge faded out. Readable on both light and dark cards.
- New --out-dir option for QA renders that must not replace shipped files.
- Lighting, FILL framing, 384 px transparent WebP output and the Tripo-skip rule are unchanged, so the new thumbnails share the Tripo set's framing and light.

**Results by organ**
- Tongue: pink.
- Biceps: red-brown muscle, pale bones.
- Hand and knee: muscle, ivory bone, white ligament, bluish menisci.
- Nose and larynx: bluish-white cartilage against pink mucosa and red muscle.
- Stomach, bladder, vagina and uterus: tinted and wet.

**Models**
1. **Lung bronchial tips** (procedural/lungs.mjs): the bronchial tree is now clipped against the lobe fields. Any triangle with a vertex less than about 3 mm inside a lobe, or lying in a fissure, is dropped. The hilum is exempt: within 26 mm of a main bronchus the lobar bronchi stay, so the tree still joins the main bronchi. Leftover specks are dropped. The tree went from 14,449 to 12,965 vertices. Renders from four angles show no stubs left.
2. **Urinary bladder** was faceted because its source mesh is very coarse. I added an opt-in Loop subdivision, used only by the bladder: `"subdivision": "loop"` in its map entry. I also added an optional `smoothing` pass count to `refine`. Both are documented in README.md and the resolve.mjs header. No other organ's geometry changed. The bladder is now smoothly rounded; I checked its seven regions with a debug render.
3. **Illustrative flags made consistent:**
   - knee-joint had illustrative structures but no organ-level `illustrative`.
   - ovaries, uterine-tubes, uterus and vagina lacked `illustrativeRegisterId`.
   - frame-repro-kit.mjs now writes the same row shape as the other lanes: `illustrative: true` plus `illustrativeRegisterId: 'PRC-02'` whenever any structure is illustrative. Its fragment is patched to match.
   - verify.mjs now enforces, for every organ: GLB node extras equal the manifest's illustrative structures; the row is illustrative (with a PRC-* register id) exactly when any structure is; and the top-level `illustrative` list agrees. For the organs layer: the illustrative node list equals the GLB's flagged nodes, and each organ entry agrees with its organ row.

After the lungs and bladder rebuilds I reran `--organs-layer`, then `--paths`, then verify.mjs. It passes: 44 organs, 8 layers, 7 paths, 38 network polylines.

### Contract notes
**Manifest organ-row shape (C1), now uniform and enforced by verify.mjs.** An organ with any illustrative structure carries `illustrative: true` and `illustrativeRegisterId: 'PRC-0x'`. For a wholly procedural organ this equals its `registerId`. Which structures are illustrative is read from `structures[].illustrative`. The knee-only field `illustrativeStructures` is removed; no consumer in app/, resources/, database/ or tests/ referenced it. knee-joint is now in the manifest's top-level `illustrative` list.

**Changed geometry, so reseed from the manifest (BodyContentSeeder already reads anchors from it):**
- urinary-bladder: every anchor moved by up to about 0.07 FIT units, and its placement changed slightly.
- lungs: every anchor moved by about 0.006 FIT units in x; bronchial-tree moved about 0.15 units; placement.position x changed from 0.0075 to 0.0047.

**New optional map fields:** `smoothing` (number of Taubin passes, default 6) and `subdivision: "loop"` (default is midpoint). Only urinary-bladder uses them.

**Renderer:** scripts/render-thumbnails.mjs now imports `esbuild`, which is present only as vite's dependency and is not declared in package.json. The orchestrator may want to add it as a devDependency. The renderer depends on resources/js/anatomy/tissue.ts at render time, so a change to tissue.ts changes the next thumbnail render.

### Gaps
- Bug in resources/js/anatomy/tissue.ts, which belongs to the Explore lane and which I did not edit. Its /duct/ name rule matches "adductor", so hand__adductor-pollicis is classed as mucosa in the viewer. Moving the muscle rule ahead of the duct rule, or anchoring the regex (/(^|-)duct/), would fix it. The thumbnails work around it with CLASSIFY_AS.
- The pineal-gland and pituitary-gland thumbnails are dominated by their context structures: large thalami, and the hypothalamus. The better views help, but the structure set belongs to the map lane.
- Esophagus, spinal-cord and vertebral-column stay thin vertical subjects. I kept them upright, the anatomical convention, rather than rolling them diagonally.
- The bladder, lungs and organs.glb changed, so the dev database needs reseeding for its anchor_position values to match (the orchestrator runs seeding). I did not migrate or seed.
- Two failing Pest tests (the BodyContentSeederTest stomach question counts) and one vue-tsc error (LivingBody.test.ts) come from other lanes' concurrent edits, not this lane.
- Checks were headless SwiftShader thumbnail renders only. I did not visually check the lungs or bladder in the live viewer.

## B-EXPLORE-HEALTH

### Summary
Explore is now the learning page for every body part, in English and Bangla. I tested each part below and looked at screenshots of each in a real browser.

1. **Realistic tissue on BodyParts3D organs.**
   - New file `resources/js/anatomy/tissue.ts`. Each structure node (`<organ>__<structure>`) gets its own MeshPhysicalMaterial, chosen by tissue type: muscle, bone, enamel, cartilage, ligament, artery, vein, nerve, brain/cord tissue, gland, lining, lung, fat, fluid, skin, lymph.
   - The type comes from the structure name first (vessels and nerves by name, as in render-thumbnails.mjs), then the pipeline's material name, then the organ.
   - Colours are specimen colours, not the flat system colour. Liver, spleen and kidney each have their own colour. Arteries are red, and veins and the pulmonary trunk are blue. The gallbladder, iris and similar structures have their own colours.
   - The surface detail is drawn in the shader, because the models have no UVs: fibres on muscle, pits on bone, lobules on glands, folds on linings, spongy lung, fine skin pores. It also adds sheen and a wet clearcoat.
   - The detail fades out when zoomed out so it does not speckle. All structures of one organ share one noise pattern, so region cuts show no seams.
   - Only untextured materials named `*-tissue` are changed. The 9 Tripo organs are untouched.
   - It is switched on only for the organ viewer, through the AssetManager option `tissueMaterials`. The atlas and Living Body keep their own look.
   - Tissue colours are not washed with the organ's accent colour. Pathology conditions keep the tissue surface, get their own shader program key, and survive the hover highlight's material copy.
   - Checked in the browser on the knee, thyroid, larynx, uterus, stomach and biceps:
     - Hover highlight and name chip work ("Femur (lower end)").
     - Clicking a part selects it and fills the Structure tab.
     - Focus truly hides the other structures.
     - Labels show on the biceps.
     - The Tripo heart still falls back to dots.
2. **Organ library.**
   - Grouped by body system. Above 12 organs it gains a search box that matches the name in the current language, the Latin name, the slug (so an English word still works in Bangla) and the system name. There is also a system filter, a result count and a clear "nothing matches" state.
   - Organ names wrap instead of being cut off.
3. **Right panel: Overview | Structure | Body story | Health | Tutor.**
   - The tabs are a five-column grid, so none overflow in either language.
   - **Body story** (`StoryPanel`): how it works, needs, harms, and communication partners. Each partner chip has a channel icon and colour (nerve, hormone, blood, lymph, mechanical). A chip opens `/explore/<partner>` with the same quick organ switch as the library, and only when that organ can be opened. Then a day in numbers.
   - **Health** (`HealthPanel`):
     - The "Illustrative visualisation" note is shown up front in both languages.
     - Picking a condition calls `applyCondition` with that condition's preset, intensity and target.
     - The chosen condition opens in place with a severity slider, "Compare with healthy" (`setCompareMode`) and "Show the healthy organ".
     - It then lists causes, signs and prevention, plus a "talk to a doctor" note.
     - On the stage: a draggable `CompareDivider` labelled Healthy | condition (keyboard accessible), and a chip reading "Illustrative visualisation · condition" with a clear button.
     - With no 3D, the list and details still work.
4. **"Let <organ> speak".**
   - `useNarration` (contract C7) splits the narration into sentences (on . ! ? and ।, keeping decimals whole in both digit sets). It speaks one utterance per sentence, preferring bn-BD, then bn-IN, then en voices, and notices voices that load late.
   - The caption highlights the current sentence and scrolls with it. Pause, resume and stop work, and it stops on an organ or language change and on unmount.
   - If the device has no voice for the language, or no speech at all, the caption still plays on a reading-pace timer and a note says why.
   - An Overview button, "Hear its story", jumps to the story and starts it.
5. **All Explore strings are now i18n keys** (`lang/{en,bn}/ui/explore.json` and `health.json`, with complete Bangla).
   - Covers: Explore page, InfoPanel, ToolRail, StructurePanel, StructureIndex, TipNote, callout, coming soon, toast, auto-rotate switch, flashcard and quiz messages.
   - ViewerStage and the callout translate their load-failure text by the viewer's failure reason.
   - For Bangla, the viewer's English explanation notes are replaced with catalogue notes.
   - Bangla polish: the organ heading gets looser line height, section labels are larger under `:lang(bn)`, rail captions are sized for Bangla, and numbers use Bangla digits.

**Visual QA.** I shot /explore/stomach (overview, story, health+compare), /explore/heart (health+compare) and /explore/biceps-brachii (labels) in en and bn at 1440 and 390, and looked at each one.
- The live servers on 8000 and 8123 were down during QA. The dev DB also has only 10 published organs, and heart and biceps there have no story. So I also ran my own `php artisan serve` on 8198 against a scratch SQLite database (migrate:fresh --seed plus BodyContentSeeder, all 44 organs published, 149 conditions). I used `CACHE_STORE=array` so the dev file cache was never touched.
- Things the screenshots caught, all fixed:
  - five tabs overflowing the panel
  - dotty-looking bone and pixelated glands (fixed with lower pattern frequency and the zoom fade)
  - colour seams on the stomach region cuts
  - the stage chip wrapping onto two lines
  - the condition note being crossed by the divider line
  - the tool rail showing on a coming-soon page

Screenshots are in the scratchpad's explore-qa folder.

### Contract notes
C7 useNarration (resources/js/composables/useNarration.ts):
- Returns `{ supported, speak(text, 'en'|'bn') → 'voice'|'captions', stop, pause, resume, toggle, hasVoiceFor(locale), status, speaking, paused, mode, sentences, current, locale }`.
- Also exports `splitSentences`, `pickNarrationVoice` and `captionDuration`.
- Other lanes (Living Body, tutor) can reuse it for captioned speech.

Viewer:
- New option `new AnatomyAssetManager({ tissueMaterials: true })`. Only AnatomyViewer (the organ viewer) turns it on.
- Exported from the anatomy library: `isTissueMaterial`, `classifyTissue`, `createTissueMaterial`, `applyTissueMaterials`.
- The pathology patch chains the tissue patch. A patched tissue material's program key is `anatolab-pathology-v1|anatolab-tissue-v1`.

ViewerStage now exposes:
- `conditionState`
- `compareDividerX` (reactive, re-measured when the stage resizes)
- `applyCondition`, `clearCondition`, `setCompareMode`
- `dragCompareTo(clientX)`, `nudgeCompare(delta)`

ViewerStage and StructureCallout use `useStageI18n()`. It falls back to the English explore catalogue when a host page has no shared i18n props or no usePage mock, so pages not yet converted still render.

Explore:
- The organ-switch `only` list is `['organ','comingSoon','pathways','story','conditions']`.
- `ExplorePanelTab` adds 'story' and 'health'.
- The `health.*` namespace is shared with anyone showing conditions. Keys: heading, illustrative_title/note, healthy, category.*, intensity, compare, show_healthy, causes, signs, prevention.
- `explore.story.channel.*` holds the five channel names.

Spec helper: `Components/Explore/testing/i18nPage.ts` (testPage + setTestLocale).

Bangla terms not in lang/bn-glossary.json (standard textbook or UI wording used):
- প্রস্থচ্ছেদ (cross-section)
- ওয়্যারফ্রেম (wireframe)
- নির্দেশিত ভ্রমণ (guided tour)
- কণ্ঠস্বর (voice)
- ক্যাপশন (captions)
- তীব্রতা, মৃদু, তীব্র (severity, mild, severe)
- দেহের গল্প (Body story)
- এক দিনের হিসাব (a day in numbers; the glossary has daily_numbers)

### Gaps
- The dev DB has only 10 published organs, and only the stomach has a story and conditions there. I did visual QA for heart and biceps on a scratch SQLite database I seeded myself, served on 8198. The shared dev servers on 8000 and 8123 were down during QA. I did not migrate or seed the dev DB, and my two private `php artisan serve` processes (8198 and 8199) end when this session ends. The scratch DB is at scratchpad/explore-qa/qa.sqlite.
- The hover highlight on tissue materials is subtle on pale tissue (bone): it keeps the existing 22% tint toward the accent colour plus a small glow. I did not change StructureMeshes' hover strength.
- Pre-existing behaviours I left alone: on per-structure BP3D organs the hotspot dots still show alongside real mesh picking; the callout fades when its anchor is occluded.
- Library search and filter only appear above 12 organs, which matches the grouping threshold. With the dev DB's 10 organs it is hidden; with all 44 it shows.
- Unselected condition cards cut their summary preview to 2 lines, but the full text shows once the card is selected. All labels, organ names and headings wrap and are never cut off.
- Two BodyContentSeederTest failures come from a content lane changing stomach question counts, not from this lane.
- A Bangla narration is spoken only when the device has a bn-BD or bn-IN voice. Otherwise it plays as captions only, with a note saying so (decision D5). I could not test real Bangla speech because the headless browser has no voices.

## B-LIVING-PAGE

### Summary
The Living Body page (contract C6) is built. It runs on the real BodyParts3D assets in English and Bangla, and all of its tests pass.

**The page (`/living-body`, route `living.index`, auth)**
- A full-height stage with a warm-dark lab backdrop and a translucent skin.
- **Top bar:** the 8 scenarios as a keyboard-friendly radio group, play/pause, and speed from 0.25× to 8×.
- **Left panel:** the 8 layer switches (each with its size), X-ray, a male/female toggle, low-power mode, reset view and "empty the bladder".
- **Right panel:** live vitals. Heart rate has an ECG-style trace; breathing rate has a breath wave; then BP, SpO₂, glucose, temperature, the digestion phase and the bladder (with the two urge marks).
- **Event feed:** translated text, an icon and colour per channel, and filters. Heartbeat and breath lines replace their own previous line, so a meal or hormone event is not pushed out by a stream of heartbeats.
- **Organ drawer** (on click): system, tagline, "Right now in <scenario>" with live numbers, and the story (how it works, needs, harms, communication, daily numbers). The story is fetched on demand from `/api/v1/organs/{slug}/story`.
- **"Let it speak"** uses `composables/useNarration.ts`, which exists, with captions. When the device has no voice (or no Bangla voice), the drawer says why it is silent.
- **Guided tours:** "Follow a meal" (7 steps), "Follow a breath" (6) and "Follow a heartbeat" (6). Each sets the scenario, turns X-ray on (and back to its old setting on exit), flies to and highlights each organ, and explains step by step.
- **Communication arcs:** labelled arcs between organs for insulin, adrenaline, ADH, the four nerve reflexes and glucose absorption. They follow the camera while visible.
- **Phone layout:** stage first with a small heart-rate/breathing display on it; the panels become tabs underneath (the organ tab goes first when an organ is selected).
- **Performance and fallbacks:**
  - The page pauses while the tab is hidden and resumes when it comes back.
  - Low power is on by default on touch devices and machines with 4 or fewer cores.
  - With no WebGL, the physiology model runs without 3D, so the vitals and the feed still respond to the scenarios.
  - There is an empty state for when no body models exist.

**Changes to the living library (`resources/js/anatomy/living/**`)**
- `types.ts`: added `pathNetworks`, `LivingLoadInput.networks`, `LivingOrganDto.sex`, the `sex` and `branchParticles` options, and `LivingScreenPoint`. `manifest.ts` maps the networks and each organ's `sex`.
- The blood flow now also runs through the branch vessels (carotids, arms, the other leg, the kidney vessels). There are 260 extra particles, halved in low power.
- New viewer methods:
  - `setSex` hides the other set of reproductive organs and releases a selection that disappears.
  - `setLowPower`: pixel ratio 1, half the particles, a 30 fps cap while playing.
  - `projectOrgan` gives an organ's screen position (used by the arcs).
  - `focusOrgan(slug, {distanceScale})`.
- **Fix:** the rib-node pattern missed BodyParts3D's `skeleton__ribs-left/right` (`_` counts as a word character), so the rib cage did not move with breathing. It now also catches `skeleton__sternum`; a test covers both.
- Heart, lungs, diaphragm, bladder, stomach and intestine all match the real `organs.glb` node names.
- The default camera now shows from the crown to mid-thigh, clear of the top bar.

**Backend**
- `LivingBodyController` and `LivingBodyService`, which takes the locale as an argument.
- `LivingBodyManifest` reads the layer list and each organs-layer node's sex. A missing or broken manifest shows an empty body instead of an error page.
- `LivingBodyResource` and `LivingOrganResource` return, per organ: slug, translated name, system with colour, accent colour, sex, tagline, published, hasStory, narration and exploreUrl. Translations load in one query. Draft organs are included and marked unpublished.
- The flow paths are about 140 KB, so the browser fetches `/models/bp3d/manifest.json` itself rather than getting them as page props.

**Strings (`lang/{en,bn}/ui/living.json`)**
- 344 strings in each language: all 24 event keys the library sends, page strings, 8 scenario hints, per-organ "right now" lines, tour steps, and organ/system names for all 44 organs and 11 systems from the glossary.
- On a Bangla page, an organ name the database has not translated yet is replaced with the glossary term.

**Visual check (Playwright, 1440 and 390, en and bn)**
- Rest, run, eat, stress, X-ray, a meal tour, female body and a tapped organ all render the real body. Checks were on a private server on port 8947 against the dev DB (8123 and 8000 were not running); I stopped that server afterwards.
- Fixed after looking: the head was hidden under the top bar, the feed was squeezed, tours were below the fold, tour close-ups had no surrounding body, the oesophagus was hidden behind the ribs during tours, a Bangla page showed English organ names, and English sentences read "adrenal Glands".
- Screenshots are in `scratchpad/living/`.

### Contract notes
**Page props for `LivingBody`**
- `organs`: `LivingOrgan[]` = `{slug, name, system{slug,name,color}, accentColor, sex: 'male'|'female'|null, tagline|null, published, hasStory, narration|null, exploreUrl|null}`.
- `layers`: `{key, url, bytes, triangles}[]`, in the order skin, skeleton, muscles, arteries, veins, nerves, lymphatic, organs.
- `manifestUrl` = `/models/bp3d/manifest.json`.
- Types are in `resources/js/types/living.ts`.
- `useLivingBody` checks at compile time that the page types still fit the library types.
- The organ list is the organs-layer nodes (manifest) that also have a database row.

**Library additions (`@/anatomy/living`)**
- `LivingBodyOptions`: `sex` (default 'male') and `branchParticles` (default 260).
- `LivingLoadInput.networks` (the C1 pathNetworks) and `LivingOrganDto.sex`.
- Viewer methods: `setSex(sex)` / getter `sex`, `setLowPower(bool)` / getter `lowPower`, `projectOrgan(slug)`, `focusOrgan(slug, {distanceScale?})`.
- New exports: `resolveBranches`, `DEFAULT_BRANCH_PARTICLES`, and `RIB_NODE` (from the viewer file).
- `toLivingLoadInput` now returns `networks` and tags organs with the organs-layer `sex`.

**Composable (`useLivingBody`)**
- Test seams: `createViewer` and `fetchManifest`.
- `on.event` / `on.selected` / `on.ready` callbacks.
- `focusOrgan(slug, distanceScale)`.

**i18n (`lang/<locale>/ui/living.json`)**
- Event keys are camelCase exactly as the library sends them (for example `living.event.heartbeat.atrialSystole`).
- Catalog parity holds (same placeholders in en and bn).
- `living.organ_names.*` covers all 44 organs and `living.system_names.*` all 11 systems, taken from `lang/bn-glossary.json`.

No Bangla terms had to be added outside the glossary; everything used is either in it or plain everyday Bangla.

### Gaps
- Frame rate was not measured on real hardware. SwiftShader in headless Chromium draws at about 3 fps. The 60 fps target rests on the library's design (instanced particles, no per-frame allocation) plus the low-power mode (30 fps cap, pixel ratio 1, half the particles).
- The skin shell is BodyParts3D's male surface. In the female body, the male internal organs are hidden, but the skin's outer outline is still male (faintly visible in X-ray). Fixing that needs a female or neutral skin asset from the asset lanes.
- In the dev DB only one organ has a story row, and there are no Bangla organ rows. So most drawers show 'story still being written', and 'Let it speak' stays disabled until the content lanes seed stories. Taglines stay English on Bangla pages until translated; names and system names already use the glossary fallback.
- The 12 organs that other layers already draw (skin, skull, rib cage, spinal cord, peripheral nerves, vascular system and others; the manifest's `coveredBy` list) have no node in organs.glb, so they cannot be clicked on this page. I did not map a selection of them through `coveredBy`.
- Organ names in the 3D hover chip are set when the page mounts. After switching language without a full page load, the chip keeps the old language until the next visit. All other text updates straight away.
- The heart sits behind the sternum and lungs in the normal view, so its beat is best seen in X-ray (the guided tours switch X-ray on).
- Nav entry and `shell.nav.living` (en and bn) are orchestrator/shell-lane files; the exact lines are under registryLines. Until they are added, the page is reachable only by URL.
- Tests in Components/Living and the page test import `@/anatomy/living` directly (runtime imports in livingText.test.ts and a mock factory in LivingBody.test.ts; type-only in the fake viewer). All are test files, as the Atlas page test already does; no app code imports the library except `useLivingBody.ts`.
