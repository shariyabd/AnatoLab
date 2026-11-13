<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Contracts\AIProviderInterface;
use App\Exceptions\AIProviderException;
use App\Models\User;
use App\Services\AI\AIContextBuilder;
use App\Services\AI\AIResponseValidator;
use App\Services\AI\Phrasebook;
use App\Services\AI\PromptBuilder;
use Illuminate\Support\Facades\Log;

/**
 * The one sentence-writing job the Study Coach and the Examiner share.
 *
 * The agents decide everything structural themselves — focus areas, steps,
 * links — from the database. The model is only asked to phrase a short summary
 * of facts it is handed, so it cannot invent a step or a link. Offline, on a
 * provider failure, or when the safety validator rejects the text, the agent's
 * own templated summary is used instead; a plan is never lost to an outage.
 */
final class SummaryWriter
{
    public const SOURCE_AI = 'ai';

    public const SOURCE_OFFLINE = 'offline';

    public function __construct(
        private readonly AIProviderInterface $provider,
        private readonly AIContextBuilder $contextBuilder,
        private readonly AIResponseValidator $validator,
    ) {}

    /**
     * @param  list<string>  $facts  plain statements the summary may use, and nothing else
     * @return array{text: string, source: string}
     */
    public function write(User $user, string $task, array $facts, string $fallback, string $locale = 'en'): array
    {
        $context = $this->contextBuilder->build($user, locale: $locale);
        $bangla = Phrasebook::isBangla($locale);

        try {
            $response = $this->provider->chat(
                messages: [[
                    'role' => 'user',
                    'content' => $task."\n\nFacts:\n".implode("\n", array_map(
                        static fn (string $fact): string => "- {$fact}",
                        $facts,
                    )).($bangla ? "\n\nসারাংশটি বাংলায় লিখুন (Write the summary in Bangla)." : ''),
                ]],
                options: [
                    'system' => $bangla
                        ? PromptBuilder::BANGLA_INSTRUCTION."\n\n"
                            .'আপনি ১৩ থেকে ১৮ বছর বয়সী শারীরস্থানের শিক্ষার্থীদের একজন উৎসাহদাতা স্টাডি কোচ। '
                            .'শিক্ষার্থীকে আপনি সম্বোধন করে সহজ ভাষায় সর্বোচ্চ ৬০ শব্দে লিখুন; কোনো শিরোনাম বা তালিকা নয়। '
                            .'শুধু দেওয়া তথ্যগুলো ব্যবহার করুন; কোনো নম্বর, বিষয় বা লিংক বানাবেন না। কখনো চিকিৎসা-পরামর্শ দেবেন না।'
                        : 'You are an encouraging study coach for anatomy students aged 13 to 18. Write in '
                            .'the second person, plain words, at most 60 words, no headings, no lists. Use only the '
                            .'facts given; never invent a score, a topic or a link. Never give medical advice.',
                    'max_tokens' => (int) config('ai.agents.coach.max_tokens', 400),
                    'temperature' => 0.4,
                ],
            );
        } catch (AIProviderException $exception) {
            Log::warning('Agent summary fell back to the template.', ['reason' => $exception->getMessage()]);

            return ['text' => $fallback, 'source' => self::SOURCE_OFFLINE];
        }

        if ($response->offline) {
            return ['text' => $fallback, 'source' => self::SOURCE_OFFLINE];
        }

        $validated = $this->validator->validate($response->content, $context, $response->truncated, $locale);

        if ($validated->replaced) {
            return ['text' => $fallback, 'source' => self::SOURCE_OFFLINE];
        }

        return ['text' => $validated->answer, 'source' => self::SOURCE_AI];
    }
}
