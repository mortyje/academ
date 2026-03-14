<?php

namespace Tests\Unit\Resources;

use App\Http\Resources\TestResource;
use App\Models\TestModel;
use App\Models\TestVersion;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class TestResourceTest extends TestCase
{
    public function test_to_array_uses_active_version_fields_when_list_item_has_no_title(): void
    {
        $test = new TestModel([
            'status' => 'published',
            'current_draft_version_id' => null,
            'current_published_version_id' => 'ver-1',
            'published_version' => 3,
        ]);
        $test->id = 'test-1';
        $test->setRelation('currentDraftVersion', null);
        $test->setRelation('currentPublishedVersion', new TestVersion([
            'id' => 'ver-1',
            'version' => 3,
            'title' => 'Physics final',
            'description' => 'Mechanics and optics',
            'time_limit_sec' => 1800,
            'items' => [['question_id' => 'q-1', 'weight' => 2, 'order' => 0]],
            'settings' => ['shuffle_questions' => true, 'shuffle_options' => false, 'scoring_policy' => 'sum'],
            'themes' => ['physics'],
            'tags' => ['group-11'],
            'max_score' => 2,
        ]));

        $payload = (new TestResource($test))->toArray(Request::create('/api/tests', 'GET'));

        $this->assertSame('test-1', $payload['test_id']);
        $this->assertSame('Physics final', $payload['title']);
        $this->assertSame(3, $payload['version']);
        $this->assertEquals(2, $payload['max_score']);
        $this->assertSame(1800, $payload['time_limit_sec']);
        $this->assertSame([['question_id' => 'q-1', 'weight' => 2, 'order' => 0]], $payload['items']);
        $this->assertSame(1, $payload['questions_count']);
        $this->assertSame(['physics'], $payload['themes']);
        $this->assertSame(['group-11'], $payload['tags']);
    }
}
