<?php

declare(strict_types=1);

use App\Contracts\AIProviderInterface;
use App\Enums\ConditionCategory;
use App\Enums\PathologyPreset;
use App\Enums\StructureRelationType;
use App\Models\AnatomicalStructure;
use App\Models\ConversationMessage;
use App\Models\Organ;
use App\Models\OrganCondition;
use App\Models\OrganStory;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\StructureRelation;
use App\Models\User;
use App\Services\AI\PromptBuilder;
use Tests\Support\RecordingProvider;

/*
| The bilingual tutor — handover 19, lane B-TUTOR-BN.
|
| With AI_PROVIDER=null the tutor answers a Bangla reader in Bangla, built from
| the translated rows (C3) and the organ's story and conditions (C4) plus the
| Phrasebook's Bangla sentences. The language follows the request's locale
| (Accept-Language here; SetLocale reads it), turn by turn.
*/

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());

    // ---- Heart: two structures and a relation ---------------------------
    $this->heart = Organ::factory()->published()->create([
        'slug' => 'heart',
        'name' => 'Heart',
        'scientific_name' => 'Cor',
        'description' => 'A four-chambered muscular pump.',
        'tagline' => 'The body\'s tireless pump.',
    ]);
    $this->heart->setTranslations('bn', [
        'name' => 'হৃৎপিণ্ড',
        'description' => 'চার প্রকোষ্ঠবিশিষ্ট একটি পেশিময় পাম্প।',
        'tagline' => 'শরীরের অক্লান্ত পাম্প।',
    ]);

    $this->ventricle = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Left Ventricle',
        'ta_term' => 'Ventriculus sinister',
        'description' => 'The lower left chamber of the heart.',
        'function' => 'Ejects oxygenated blood through the aortic valve into the aorta.',
        'location' => 'Lower left of the heart, running down to the apex.',
    ]);
    $this->ventricle->setTranslations('bn', [
        'name' => 'বাম নিলয়',
        'description' => 'হৃৎপিণ্ডের নিচের বাম দিকের প্রকোষ্ঠ।',
        'function' => 'অক্সিজেনসমৃদ্ধ রক্ত মহাধমনির কপাটিকা দিয়ে মহাধমনিতে পাঠিয়ে দেয়।',
        'location' => 'হৃৎপিণ্ডের নিচের বাম দিকে, শীর্ষবিন্দু পর্যন্ত বিস্তৃত।',
    ]);

    $this->aorta = AnatomicalStructure::factory()->published()->for($this->heart)->create([
        'name' => 'Aorta',
        'ta_term' => 'Aorta',
        'description' => 'The largest artery in the body.',
        'function' => 'Carries oxygenated blood out of the left ventricle to the body.',
        'location' => 'Arches over the top of the heart.',
    ]);
    $this->aorta->setTranslations('bn', [
        'name' => 'মহাধমনি',
        'description' => 'দেহের সবচেয়ে বড় ধমনি।',
        'function' => 'বাম নিলয় থেকে অক্সিজেনসমৃদ্ধ রক্ত সারা দেহে বয়ে নিয়ে যায়।',
        'location' => 'হৃৎপিণ্ডের ওপর দিয়ে ধনুকের মতো বেঁকে থাকে।',
    ]);

    StructureRelation::factory()->create([
        'structure_id' => $this->ventricle->id,
        'related_structure_id' => $this->aorta->id,
        'relation_type' => StructureRelationType::FlowsInto,
    ]);

    // ---- Stomach: story and conditions ----------------------------------
    $this->stomach = Organ::factory()->published()->create(['slug' => 'stomach', 'name' => 'Stomach']);
    $this->stomach->setTranslations('bn', ['name' => 'পাকস্থলী']);

    AnatomicalStructure::factory()->published()->for($this->stomach)->create([
        'name' => 'Fundus',
        'function' => 'Stores food and holds swallowed air.',
    ])->setTranslations('bn', ['name' => 'ফান্ডাস', 'function' => 'খাবার জমা রাখে আর গিলে ফেলা বাতাস ধরে রাখে।']);

    $story = OrganStory::factory()->for($this->stomach)->create([
        'how_it_works' => 'Three layers of muscle churn food while glands add gastric juice. The pylorus lets chyme out a little at a time.',
        'needs' => [
            ['icon' => 'clock', 'title' => 'Regular meals', 'detail' => 'Eating at steady times lets acid rise when food arrives.'],
            ['icon' => 'droplet', 'title' => 'Enough water', 'detail' => 'Water helps make the protective mucus.'],
        ],
        'harms' => [
            ['icon' => 'flame', 'title' => 'Smoking', 'detail' => 'Slows healing of the lining and makes ulcers more likely.'],
            ['icon' => 'x-circle', 'title' => 'Too much alcohol', 'detail' => 'Irritates and inflames the lining.'],
        ],
        'communication' => [
            ['partner' => 'Brain', 'organ' => 'brain', 'channel' => 'nerve', 'message' => 'Through the vagus nerve, the brain tells me to start making acid before you even eat.'],
            ['partner' => 'Liver', 'organ' => 'liver', 'channel' => 'blood', 'message' => 'The little I absorb drains through the portal vein to the liver first.'],
        ],
        'narration' => 'I am your stomach.',
        'daily_numbers' => [['label' => 'Gastric juice made', 'value' => 'About 2 litres a day']],
    ]);
    $story->setTranslations('bn', [
        'how_it_works' => 'তিন স্তরের পেশি খাবার মন্থন করে, আর গ্রন্থিগুলো পাচক রস যোগ করে। পাইলোরাস একটু একটু করে কাইম বাইরে যেতে দেয়।',
        'needs' => [
            ['title' => 'নিয়মিত খাবার', 'detail' => 'নির্দিষ্ট সময়ে খেলে অ্যাসিড খাবার আসার সময়েই বাড়ে।'],
            ['title' => 'যথেষ্ট পানি', 'detail' => 'পানি সুরক্ষাদায়ী শ্লেষ্মা তৈরিতে সাহায্য করে।'],
        ],
        'harms' => [
            ['title' => 'ধূমপান', 'detail' => 'আস্তরণ সেরে ওঠা ধীর করে এবং আলসারের ঝুঁকি বাড়ায়।'],
            ['title' => 'অতিরিক্ত অ্যালকোহল', 'detail' => 'আস্তরণে জ্বালা ও প্রদাহ তৈরি করে।'],
        ],
        'communication' => [
            ['partner' => 'মস্তিষ্ক', 'message' => 'ভেগাস স্নায়ুর মাধ্যমে মস্তিষ্ক আপনার খাওয়ার আগেই আমাকে অ্যাসিড তৈরি শুরু করতে বলে।'],
            ['partner' => 'যকৃৎ', 'message' => 'আমি যে সামান্য কিছু শোষণ করি, তা পোর্টাল শিরা দিয়ে প্রথমে যকৃতে যায়।'],
        ],
        'daily_numbers' => [['label' => 'তৈরি হওয়া পাচক রস', 'value' => 'দিনে প্রায় ২ লিটার']],
    ]);

    OrganCondition::factory()->for($this->stomach)->create([
        'slug' => 'gastritis',
        'name' => 'Gastritis',
        'category' => ConditionCategory::Lifestyle,
        'visual_preset' => PathologyPreset::Inflammation,
        'summary' => 'Inflammation of the stomach lining.',
        'is_published' => true,
        'position' => 1,
    ])->setTranslations('bn', ['name' => 'গ্যাস্ট্রাইটিস', 'summary' => 'পাকস্থলীর আস্তরণের প্রদাহ।']);

    OrganCondition::factory()->for($this->stomach)->create([
        'slug' => 'peptic-ulcer',
        'name' => 'Peptic ulcer',
        'category' => ConditionCategory::Disease,
        'visual_preset' => PathologyPreset::Ulceration,
        'summary' => 'An open sore in the lining.',
        'is_published' => true,
        'position' => 2,
    ])->setTranslations('bn', ['name' => 'পেপটিক আলসার', 'summary' => 'আস্তরণে একটি খোলা ক্ষত।']);

    // ---- Lungs: a story with needs --------------------------------------
    $this->lungs = Organ::factory()->published()->create(['slug' => 'lungs', 'name' => 'Lungs']);
    $this->lungs->setTranslations('bn', ['name' => 'ফুসফুস']);

    OrganStory::factory()->for($this->lungs)->create([
        'needs' => [
            ['icon' => 'wind', 'title' => 'Clean air', 'detail' => 'Smoke-free air keeps the airways clear.'],
            ['icon' => 'activity', 'title' => 'Exercise', 'detail' => 'Regular exercise strengthens the breathing muscles.'],
        ],
    ])->setTranslations('bn', ['needs' => [
        ['title' => 'পরিষ্কার বাতাস', 'detail' => 'ধোঁয়ামুক্ত বাতাস শ্বাসপথ পরিষ্কার রাখে।'],
        ['title' => 'ব্যায়াম', 'detail' => 'নিয়মিত ব্যায়াম শ্বাসের পেশিকে শক্তিশালী করে।'],
    ]]);
});

/**
 * @param  array<string, mixed>  $body
 */
function banglaTutor(array $body, string $task = 'ask'): Illuminate\Testing\TestResponse
{
    return test()->withHeader('Accept-Language', 'bn')
        ->postJson("/api/v1/ai/tutor/{$task}", $body)
        ->assertOk()
        ->assertJsonPath('data.source', 'offline');
}

it('answers six varied Bangla questions across organs from the translated content', function (
    string $question,
    ?string $organSlug,
    array $mustContain,
): void {
    $response = banglaTutor(array_filter(['question' => $question, 'organSlug' => $organSlug]));
    $answer = (string) $response->json('data.answer');

    foreach ($mustContain as $fact) {
        expect($answer)->toContain($fact);
    }

    // Bangla, not English with a Bangla name in it.
    preg_match_all('/\p{Bengali}/u', $answer, $bangla);
    preg_match_all('/[A-Za-z]/', $answer, $latin);
    expect(count($bangla[0]))->toBeGreaterThan(count($latin[0]) * 3);

    // Follow-up chips are Bangla too.
    foreach ($response->json('data.followUpQuestions') as $chip) {
        expect($chip)->toMatch('/\p{Bengali}/u');
    }
})->with([
    'function of a named structure' => [
        'বাম নিলয় কী কাজ করে?',
        null,
        ['**বাম নিলয়** · *Ventriculus sinister*', '**কী কাজ করে:** অক্সিজেনসমৃদ্ধ রক্ত মহাধমনির কপাটিকা দিয়ে'],
    ],
    'location of a structure inside the organ on screen' => [
        'মহাধমনি কোথায় থাকে?',
        'heart',
        ['**মহাধমনি**', '**কোথায় থাকে:** হৃৎপিণ্ডের ওপর দিয়ে ধনুকের মতো বেঁকে থাকে।'],
    ],
    'what harms the organ' => [
        'পাকস্থলীর ক্ষতি করে কী কী?',
        null,
        ['**যেসব জিনিস পাকস্থলীর ক্ষতি করে**', '- **ধূমপান:** আস্তরণ সেরে ওঠা ধীর করে', '**গ্যাস্ট্রাইটিস**'],
    ],
    'how the organ communicates with a named partner' => [
        'পাকস্থলী মস্তিষ্কের সঙ্গে কীভাবে যোগাযোগ করে?',
        null,
        ['**পাকস্থলী আর মস্তিষ্ক যেভাবে যোগাযোগ করে**', 'ভেগাস স্নায়ুর মাধ্যমে', '*স্নায়ুর মাধ্যমে*'],
    ],
    'what the organ needs to stay healthy' => [
        'ফুসফুস সুস্থ রাখতে কী দরকার?',
        null,
        ['**সুস্থ থাকতে ফুসফুসের যা দরকার**', '- **পরিষ্কার বাতাস:**', '- **ব্যায়াম:**'],
    ],
    'which conditions affect the organ' => [
        'পাকস্থলীর কী কী রোগ হতে পারে?',
        null,
        ['**পাকস্থলীর কয়েকটি সাধারণ রোগ**', '- **গ্যাস্ট্রাইটিস:** পাকস্থলীর আস্তরণের প্রদাহ।', '- **পেপটিক আলসার:**', 'চিকিৎসকের সঙ্গে কথা বলুন'],
    ],
]);

it('filters a communication answer to the partner the student named, in English too', function (): void {
    $answer = test()->postJson('/api/v1/ai/tutor/ask', ['question' => 'How do you communicate with the liver?', 'organSlug' => 'stomach'])
        ->assertOk()
        ->json('data.answer');

    expect($answer)
        ->toContain('**How the Stomach and the Liver communicate**')
        ->toContain('portal vein')
        ->not->toContain('vagus');
});

it('answers "what harms you" and "what do you need" in English from the story, even with a part selected', function (): void {
    $fundus = AnatomicalStructure::query()->where('name', 'Fundus')->firstOrFail();

    $harms = test()->postJson('/api/v1/ai/tutor/ask', ['question' => 'What harms you?', 'organSlug' => 'stomach'])
        ->assertOk()
        ->json('data');

    expect($harms['answer'])
        ->toContain('**What harms the Stomach**')
        ->toContain('- **Smoking:** Slows healing of the lining')
        ->toContain('**Gastritis**')
        ->and($harms['followUpQuestions'])->toContain('What does the Stomach need to stay healthy?');

    $needs = test()->postJson('/api/v1/ai/tutor/ask', ['question' => 'What do you need to stay healthy?', 'structureId' => $fundus->id])
        ->assertOk()
        ->json('data.answer');

    expect($needs)
        ->toContain('**What the Stomach needs to stay healthy**')
        ->toContain('- **Regular meals:**');
});

it('answers how an organ works from its story, with its daily numbers', function (): void {
    $answer = banglaTutor(['question' => 'পাকস্থলী কীভাবে কাজ করে?'])->json('data.answer');

    expect($answer)
        ->toContain('**পাকস্থলী কীভাবে কাজ করে**')
        ->toContain('তিন স্তরের পেশি খাবার মন্থন করে')
        ->toContain('- **তৈরি হওয়া পাচক রস:** দিনে প্রায় ২ লিটার');
});

it('explains a structure in Bangla with Bangla connections and no English corpus', function (): void {
    $response = banglaTutor(['structureId' => $this->ventricle->id], 'explain');

    expect($response->json('data.answer'))
        ->toContain('হৃৎপিণ্ডের নিচের বাম দিকের প্রকোষ্ঠ।')
        ->toContain('- **কীভাবে যুক্ত:** এখান থেকে প্রবাহ যায় **মহাধমনি**তে')
        ->toContain('- **যে অঙ্গের অংশ:** হৃৎপিণ্ড')
        ->and($response->json('data.sources'))->toBe([])
        ->and($response->json('data.sourceNote'))->toMatch('/\p{Bengali}/u');
});

it('keeps the thread when the student switches language mid-conversation', function (): void {
    $first = test()->withHeader('Accept-Language', 'en')
        ->postJson('/api/v1/ai/tutor/ask', ['question' => 'What does it do?', 'structureId' => $this->ventricle->id])
        ->assertOk();

    expect($first->json('data.answer'))->toContain('**What it does:** Ejects oxygenated blood');

    $conversationId = $first->json('data.conversationId');

    $second = banglaTutor([
        'question' => 'এটি কোথায় থাকে?',
        'structureId' => $this->ventricle->id,
        'conversationId' => $conversationId,
    ]);

    expect($second->json('data.conversationId'))->toBe($conversationId)
        ->and($second->json('data.answer'))->toContain('**কোথায় থাকে:** হৃৎপিণ্ডের নিচের বাম দিকে')
        ->and($second->json('data.answer'))->not->toContain('Lower left');

    // And back to English on the same thread.
    $third = test()->withHeader('Accept-Language', 'en')
        ->postJson('/api/v1/ai/tutor/ask', [
            'question' => 'What is it connected to?',
            'structureId' => $this->ventricle->id,
            'conversationId' => $conversationId,
        ])
        ->assertOk();

    expect($third->json('data.conversationId'))->toBe($conversationId)
        ->and($third->json('data.answer'))->toContain('**How it connects:** the Left Ventricle flows into **Aorta**.')
        ->and(ConversationMessage::query()->where('conversation_id', $conversationId)->count())->toBe(6);
});

it('gives a Bangla quiz hint from the translated stem without giving the answer away', function (): void {
    $question = Question::factory()->published()->for($this->heart)->create([
        'question' => 'Which vessel leaves the left ventricle?',
        'explanation' => 'SECRET-EXPLANATION the aorta is the answer',
        'metadata' => ['hint' => 'Think about the biggest artery.', 'hint_bn' => 'দেহের সবচেয়ে বড় ধমনির কথা ভাবুন।'],
    ]);
    $question->setTranslations('bn', [
        'question' => 'বাম নিলয় থেকে কোন রক্তনালি বের হয়?',
        'explanation' => 'গোপন-ব্যাখ্যা মহাধমনিই উত্তর',
    ]);

    foreach (['Aorta' => ['মহাধমনি', true], 'Pulmonary trunk' => ['ফুসফুসীয় ধমনিকাণ্ড', false], 'Vena cava' => ['মহাশিরা', false], 'Coronary sinus' => ['করোনারি সাইনাস', false]] as $label => [$bangla, $correct]) {
        QuestionOption::factory()->for($question)->create([
            'label' => $label,
            'value' => strtolower(str_replace(' ', '-', $label)),
            'is_correct' => $correct,
        ])->setTranslation('bn', 'label', $bangla);
    }

    $response = banglaTutor(['question_id' => $question->getKey()], 'hint');
    $answer = (string) $response->json('data.answer');
    $raw = (string) $response->getContent();

    expect($answer)
        ->toContain('**ইঙ্গিত:** দেহের সবচেয়ে বড় ধমনির কথা ভাবুন।')
        ->toContain('প্রতিটি বিকল্পের বেলায়')
        ->not->toContain('মহাধমনি')
        ->not->toContain('গোপন-ব্যাখ্যা')
        ->not->toContain('SECRET');

    foreach (['is_correct', 'isCorrect', 'correct_structure_id', 'correct_option_id', 'correct_sequence', 'correctOption'] as $key) {
        expect($raw)->not->toContain($key);
    }
});

it('never sends an answer key in any Bangla tutor reply', function (): void {
    $replies = [
        banglaTutor(['question' => 'বাম নিলয় কী কাজ করে?']),
        banglaTutor(['question' => 'পাকস্থলীর কী কী রোগ হতে পারে?']),
        banglaTutor(['structureId' => $this->aorta->id], 'hint'),
    ];

    foreach ($replies as $reply) {
        foreach (['is_correct', 'isCorrect', 'correct_structure_id', 'correct_option_id', 'correct_sequence'] as $key) {
            expect((string) $reply->getContent())->not->toContain($key);
        }
    }
});

it('gives a real provider a Bangla system prompt and an explicit language instruction', function (): void {
    $provider = RecordingProvider::answering("মহাধমনি (Aorta) দেহের সবচেয়ে বড় ধমনি।\nFOLLOW-UP: মহাধমনি কোথায় থাকে? || বাম নিলয় কী কাজ করে?");
    app()->instance(AIProviderInterface::class, $provider);

    $response = test()->withHeader('Accept-Language', 'bn')
        ->postJson('/api/v1/ai/tutor/ask', ['question' => 'মহাধমনি কী?', 'structureId' => $this->aorta->id])
        ->assertOk()
        ->assertJsonPath('data.source', 'ai');

    expect($response->json('data.followUpQuestions'))->toBe(['মহাধমনি কোথায় থাকে?', 'বাম নিলয় কী কাজ করে?']);

    $turn = (string) collect($provider->seen)->last()['content'];

    expect($turn)
        ->toContain("Selected structure:\nমহাধমনি")
        ->toContain('Function of মহাধমনি: বাম নিলয় থেকে অক্সিজেনসমৃদ্ধ রক্ত')
        ->toEndWith('উত্তরটি বাংলায় দিন (Answer in Bangla).');

    $context = app(App\Services\AI\AIContextBuilder::class)->build(User::factory()->create(), locale: 'bn');
    $system = app(PromptBuilder::class)->systemPrompt($context, App\Enums\TutorTask::Ask, 'bn');

    expect($system)
        ->toStartWith(PromptBuilder::BANGLA_INSTRUCTION)
        ->toContain('আপনি চিকিৎসক নন')
        ->toContain(PromptBuilder::FOLLOW_UP_MARKER);
});

it('replaces a clinical Bangla reply with the Bangla fallback', function (): void {
    app()->instance(AIProviderInterface::class, RecordingProvider::answering('আমি আপনার ডাক্তার, চিন্তা করবেন না।'));

    $answer = test()->withHeader('Accept-Language', 'bn')
        ->postJson('/api/v1/ai/tutor/ask', ['question' => 'আমার বুকে ব্যথা কেন?'])
        ->assertOk()
        ->json('data.answer');

    expect($answer)->toStartWith('প্রশ্নটির উত্তর এভাবে দিতে পারছি না।');
});
