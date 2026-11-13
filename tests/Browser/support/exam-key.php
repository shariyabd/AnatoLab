<?php

declare(strict_types=1);

/*
| Test-only answer oracle for tests/Browser/showcase-journey.spec.ts.
|
| A browser test cannot pass an exam honestly without knowing anatomy, and the
| client is (rightly) never sent an answer key (invariant 4). So the journey
| spec asks this script, run on the machine that owns the database, for the key
| to one session it has just started. It is never served over HTTP.
|
|   php tests/Browser/support/exam-key.php <session-uuid>
|
| Prints {"<questionId>": {"optionLabel"|"structureName"|"answerText": "..."}}.
*/

use App\Enums\QuestionType;
use App\Models\AssessmentSession;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$uuid = $argv[1] ?? '';

$session = AssessmentSession::query()
    ->where('uuid', $uuid)
    ->with(['answers.question.options', 'answers.question.correctStructure'])
    ->firstOrFail();

$key = [];

foreach ($session->answers as $slot) {
    $question = $slot->question;

    $key[(string) $question->getKey()] = match ($question->type) {
        QuestionType::Mcq => ['optionLabel' => (string) $question->options->firstWhere('is_correct', true)?->label],
        QuestionType::Spatial => ['structureName' => (string) $question->correctStructure?->name],
        QuestionType::ShortAnswer => ['answerText' => (string) ($question->metadata['rubric']['accepted'][0] ?? '')],
    };
}

echo json_encode($key, JSON_THROW_ON_ERROR);
