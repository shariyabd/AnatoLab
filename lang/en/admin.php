<?php

declare(strict_types=1);

/*
| Admin area — server-side strings (handover 19, lane C4).
|
| Flash messages the admin controllers send after a write, validation
| messages the admin FormRequests add, and the attribute names those
| requests give Laravel's own messages. The page strings live in
| lang/<locale>/ui/admin.json.
*/

return [

    'flash' => [
        'saved' => 'Saved.',

        'organ' => [
            'created' => '“:name” created as a draft.',
            'published' => '“:name” is now visible to students.',
            'unpublished' => '“:name” is back to draft.',
            'deleted' => '“:name” deleted.',
        ],

        'structure' => [
            'created' => '“:name” added as an unpublished hotspot.',
            'published' => '“:name” is now visible on the model.',
            'unpublished' => '“:name” is hidden from students.',
            'deleted' => '“:name” deleted.',
        ],

        'lesson' => [
            'created' => '“:name” created as a draft.',
            'published' => '“:name” is now visible to students.',
            'published_organ_draft' => '“:name” is published, but its organ is still a draft — students will not see it yet.',
            'unpublished' => '“:name” is back to draft.',
            'deleted' => '“:name” deleted.',
        ],

        'question' => [
            'created' => 'Question created.',
            'approved' => 'Approved — this question is now in the pool.',
            'moved' => 'Moved to :status.',
            'deleted' => 'Question deleted.',
        ],

        'mission' => [
            'created' => '“:name” created as a draft.',
            'published' => '“:name” is now available to students.',
            'unpublished' => '“:name” is back to draft.',
            'deleted' => '“:name” deleted.',
        ],

        'knowledge' => [
            'queued' => '“:name” queued for indexing.',
            'requeued' => '“:name” queued for re-indexing.',
            'deleted' => '“:name” removed from the knowledge base.',
        ],
    ],

    'validation' => [
        'mcq_needs_correct' => 'A multiple-choice question needs exactly one correct option marked.',
        'spatial_needs_structure' => 'A spatial question needs the structure that answers it.',
        'structure_slug_taken' => 'This organ already has a structure with that slug.',
        'file_or_text' => 'Upload a file or paste the text — one or the other, not both and not neither.',
        'question_unanswerable' => 'A question cannot be published until it has an answer: multiple choice needs a correct option, spatial needs a published structure.',
        'mission_unresolvable' => 'This mission cannot be published: its configuration does not resolve against the organ\'s published structures.',
    ],

    'attributes' => [
        // A translated field's name: "Bangla name".
        'translated' => 'Bangla :field',

        // A row of a repeating list: "option 3 text".
        'row' => ':item :position :field',

        'rows' => [
            'options' => 'option',
            'steps' => 'step',
        ],

        'row_fields' => [
            'body' => 'body',
            'explanation' => 'explanation',
            'hint' => 'hint',
            'is_correct' => 'correct mark',
            'label' => 'text',
            'prompt' => 'prompt',
            'structureSlug' => 'structure slug',
            'structure_id' => 'structure slug',
            'title' => 'title',
            'type' => 'type',
            'value' => 'key',
        ],

        'fields' => [
            'accent_color' => 'accent colour',
            'anchor_position' => 'anchor position',
            'body_system_id' => 'body system',
            'configuration' => 'configuration',
            'content' => 'content',
            'correct_structure_id' => 'correct structure',
            'description' => 'description',
            'did_you_know' => 'did you know',
            'difficulty' => 'difficulty',
            'document' => 'file',
            'estimated_minutes' => 'estimated minutes',
            'explanation' => 'explanation',
            'function' => 'function',
            'location' => 'location',
            'marker_color' => 'marker colour',
            'medical_importance' => 'medical importance',
            'model_format' => 'model format',
            'model_path' => 'model path',
            'name' => 'name',
            'objective' => 'objective',
            'option' => 'option text',
            'options' => 'options',
            'organ_id' => 'organ',
            'question' => 'question',
            'scientific_name' => 'scientific name',
            'slug' => 'slug',
            'source' => 'citation',
            'source_type' => 'source type',
            'steps' => 'steps',
            'status' => 'status',
            'ta_term' => 'Terminologia Anatomica term',
            'tagline' => 'tagline',
            'text' => 'pasted text',
            'thumbnail_path' => 'thumbnail path',
            'title' => 'title',
            'type' => 'type',
        ],
    ],

];
