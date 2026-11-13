<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One question slot in an assessment session and the current answer to it.
 *
 * `was_correct` and `attempt_id` are not fillable: they are written by the
 * session service from AssessmentService's verdict, never from a request.
 *
 * @property int $id
 * @property int $assessment_session_id
 * @property int $question_id
 * @property int $position
 * @property int|null $selected_option_id
 * @property int|null $selected_structure_id
 * @property string|null $answer_text
 * @property \Illuminate\Support\Carbon|null $answered_at
 * @property bool $flagged
 * @property int|null $time_spent_ms
 * @property bool $hint_used
 * @property bool|null $was_correct
 * @property int|null $attempt_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read AssessmentSession $session
 * @property-read Question $question
 * @property-read QuestionOption|null $selectedOption
 * @property-read AnatomicalStructure|null $selectedStructure
 */
class AssessmentSessionAnswer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'question_id',
        'position',
        'selected_option_id',
        'selected_structure_id',
        'answer_text',
        'answered_at',
        'flagged',
        'time_spent_ms',
        'hint_used',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'answered_at' => 'datetime',
            'flagged' => 'boolean',
            'time_spent_ms' => 'integer',
            'hint_used' => 'boolean',
            'was_correct' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AssessmentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class, 'assessment_session_id');
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * @return BelongsTo<QuestionOption, $this>
     */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }

    /**
     * @return BelongsTo<AnatomicalStructure, $this>
     */
    public function selectedStructure(): BelongsTo
    {
        return $this->belongsTo(AnatomicalStructure::class, 'selected_structure_id');
    }
}
