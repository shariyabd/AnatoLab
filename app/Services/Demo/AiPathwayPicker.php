<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Contracts\AIProviderInterface;
use App\Services\Anatomy\Graph\PathwaySummary;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The one thing a language model may do in "Show me" (handover 30): choose
 * which published pathway the student's words mean, from a closed list.
 *
 * One chat call, temperature 0, a handful of tokens. The reply is accepted
 * only when it is exactly one of the candidate slugs; anything else — prose,
 * `none`, an offline provider, an exception — is null. The model never sees or
 * produces actions, and never writes the demonstration.
 */
final class AiPathwayPicker
{
    public const MAX_TOKENS = 20;

    public function __construct(private readonly AIProviderInterface $provider) {}

    /**
     * @param  list<PathwaySummary>  $candidates  the stage organ's demonstrable pathways
     */
    public function pick(string $text, string $locale, array $candidates): ?string
    {
        if ($candidates === [] || trim($text) === '') {
            return null;
        }

        $slugs = array_map(static fn (PathwaySummary $candidate): string => $candidate->slug, $candidates);

        try {
            $response = $this->provider->chat(
                messages: [['role' => 'user', 'content' => mb_substr(trim($text), 0, 500)]],
                options: [
                    'system' => $this->systemPrompt($candidates, $locale),
                    'max_tokens' => self::MAX_TOKENS,
                    'temperature' => 0,
                ],
            );
        } catch (Throwable $exception) {
            Log::info('Show-me pathway picker fell back to no match.', ['reason' => $exception->getMessage()]);

            return null;
        }

        if ($response->offline) {
            return null;
        }

        $answer = trim($response->content);

        return in_array($answer, $slugs, true) ? $answer : null;
    }

    /**
     * @param  list<PathwaySummary>  $candidates
     */
    private function systemPrompt(array $candidates, string $locale): string
    {
        $lines = array_map(
            static fn (PathwaySummary $candidate): string => "- {$candidate->slug}: {$candidate->name}",
            $candidates,
        );

        return implode("\n", [
            'You match a student\'s request to one anatomy pathway from a fixed list.',
            "The student may write in English or Bangla (page language: {$locale}).",
            'Pathways (slug: name):',
            ...$lines,
            'Reply with exactly one slug from the list, or the single word none if no pathway fits.',
            'Reply with nothing else.',
        ]);
    }
}
