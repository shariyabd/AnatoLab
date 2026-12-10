<?php

declare(strict_types=1);

return [
    App\Providers\AppServiceProvider::class,

    // APPEND ONLY. Order is load order, and a later bind() wins: AiServiceProvider
    // must come after AppServiceProvider so it can replace the platform's
    // baseline null bindings. Handover 11 appends RagServiceProvider below this
    // line; never reorder.
    App\Providers\AiServiceProvider::class,

    // Handover 11. After AiServiceProvider so it can rebind
    // VectorStoreInterface over the platform's baseline NullVectorStore without
    // disturbing the AIProviderInterface binding above it.
    App\Providers\RagServiceProvider::class,

    // Handover 10. Binds nothing; it attaches the analytics observers to two
    // other lanes' models and registers the events endpoint's rate limiter, so
    // its position in this list does not matter.
    App\Providers\ProgressServiceProvider::class,

    // Handover 13. Registers the admin authorization map (policies). Binds
    // nothing else, so its position in this list does not matter.
    App\Providers\AdminServiceProvider::class,

    // Handover 36. Health content service binding, cache observers, policies.
    App\Providers\HealthServiceProvider::class,
    // Handover 44. Teacher middleware alias, classroom policies and gates.
    App\Providers\ClassroomServiceProvider::class,
    // Handover 24. Tags the learning-mode and narrator prompt fragments.
    App\Providers\LearningServiceProvider::class,
    // Handover 23. Speech contracts, the `voice` limiter, the voiceProvider prop.
    App\Providers\VoiceServiceProvider::class,
    // Handover 30. The `show-me` limiter and the demo offer sources.
    App\Providers\DemoServiceProvider::class,
    // Handover 31. Tags the tour offer source into the demo offer registry.
    App\Providers\TourServiceProvider::class,
];
