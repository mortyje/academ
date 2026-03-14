<?php

namespace Tests\Unit\DTOs;

use App\DTOs\Question\CreateQuestionDTO;
use App\DTOs\Question\UpdateQuestionDTO;
use PHPUnit\Framework\TestCase;

class QuestionDTOTest extends TestCase
{
    public function test_create_question_dto_defaults_theme_and_normalizes_tags(): void
    {
        $dto = CreateQuestionDTO::fromRequest([
            'prompt' => 'Solve x + 2 = 4',
            'type' => 'single_choice',
            'options' => [['text' => '1'], ['text' => '2']],
            'correct_indices' => [1],
            'tags' => [' equations ', 'equations', ' basics ', '', 12],
        ]);

        $this->assertSame('general', $dto->theme);
        $this->assertSame(['equations', 'basics'], $dto->tags);
    }

    public function test_update_question_dto_preserves_nullable_theme_and_tags_semantics(): void
    {
        $withoutTaxonomy = UpdateQuestionDTO::fromRequest('question-1', [
            'prompt' => 'Updated prompt',
        ]);

        $this->assertNull($withoutTaxonomy->theme);
        $this->assertNull($withoutTaxonomy->tags);

        $withTaxonomy = UpdateQuestionDTO::fromRequest('question-2', [
            'theme' => '  ALGEBRA ',
            'tags' => [' linear ', 'linear', '  '],
        ]);

        $this->assertSame('algebra', $withTaxonomy->theme);
        $this->assertSame(['linear'], $withTaxonomy->tags);
    }
}
