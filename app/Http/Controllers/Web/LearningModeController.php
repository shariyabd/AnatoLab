<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\LearningMode;
use App\Enums\NarratorPersona;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\UpdateLearningModeRequest;
use App\Models\User;
use App\Services\Learning\LearningModeResolver;
use App\Services\Learning\ModeSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Learning-mode settings — handover 24.
 *
 * The page reads the current values; the update redirects back, so Inertia
 * reloads the shared `learningMode` prop and the layout's
 * `data-learning-mode` changes without a full page load.
 */
final class LearningModeController extends Controller
{
    public function edit(Request $request, LearningModeResolver $resolver): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Settings/Learning', [
            'current' => [
                'mode' => $resolver->for($user)->value,
                'narrator' => $resolver->narrator($user)->value,
                'explicit' => $resolver->hasExplicitMode($user),
            ],
            'modes' => LearningMode::values(),
            'narrators' => NarratorPersona::values(),
        ]);
    }

    public function update(UpdateLearningModeRequest $request, ModeSettingsService $settings): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $settings->update($user, $request->mode(), $request->narrator());

        return back();
    }
}
