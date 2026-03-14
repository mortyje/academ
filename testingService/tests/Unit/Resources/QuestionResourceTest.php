<?php

namespace Tests\Unit\Resources;

use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\QuestionRevision;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class QuestionResourceTest extends TestCase
{
    public function test_to_array_uses_active_revision_fields_when_list_item_has_no_prompt(): void
    {
        $question = new Question([
            'status' => 'published',
            'current_draft_revision_id' => null,
            'current_published_revision_id' => 'rev-1',
            'published_revision' => 4,
        ]);
        $question->id = 'question-1';
        $question->setRelation('currentDraftRevision', null);
        $question->setRelation('currentPublishedRevision', new QuestionRevision([
            'id' => 'rev-1',
            'revision' => 4,
            'prompt' => 'Сколько будет 2 + 2?',
            'type' => 'single_choice',
            'theme' => 'algebra',
            'tags' => ['basics', 'equations'],
            'options' => [['text' => '3'], ['text' => '4']],
            'correct_indices' => [1],
            'explanation' => 'Базовая арифметика',
        ]));

        $payload = (new QuestionResource($question))->toArray(Request::create('/api/questions', 'GET'));

        $this->assertSame('question-1', $payload['question_id']);
        $this->assertSame('Сколько будет 2 + 2?', $payload['prompt']);
        $this->assertSame('single_choice', $payload['type']);
        $this->assertSame('algebra', $payload['theme']);
        $this->assertSame(['basics', 'equations'], $payload['tags']);
        $this->assertSame([['text' => '3'], ['text' => '4']], $payload['options']);
        $this->assertSame([1], $payload['correct_indices']);
        $this->assertSame(4, $payload['revision']);
    }
}
