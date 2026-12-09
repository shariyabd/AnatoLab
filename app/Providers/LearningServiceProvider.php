<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\AI\Prompt\Fragments\LearningModeFragment;
use App\Services\AI\Prompt\Fragments\NarratorFragment;
use App\Services\AI\Prompt\PromptFragmentRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Handover 24: learning modes.
 *
 * Tags this handover's prompt fragments `ai.prompt-fragments` so the tutor's
 * language follows the learner's mode and narrator. Registered after
 * AiServiceProvider; the registry resolves tagged services lazily, so order
 * does not change the prompt (fragments sort by key).
 */
final class LearningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag([LearningModeFragment::class, NarratorFragment::class], PromptFragmentRegistry::TAG);
    }
}
