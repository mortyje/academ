<?php

namespace App\Http\Controllers;

use App\DTOs\Attempt\StartAttemptDTO;
use App\DTOs\Test\CreateTestDTO;
use App\DTOs\Test\UpdateTestDTO;
use App\Http\Requests\Test\ListTestsRequest;
use App\Http\Requests\Test\ShowStudentTestSummaryRequest;
use App\Http\Requests\Test\StoreTestRequest;
use App\Http\Requests\Test\UpdateTestDraftRequest;
use App\Http\Resources\TestResource;
use App\Services\IdempotencyService;
use App\Services\TestService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class TestController extends Controller
{
    public function __construct(private readonly TestService $testService, private readonly IdempotencyService $idempotencyService) {}

    public function index(ListTestsRequest $request)
    {
        $validated = $request->validated();

        return TestResource::collection($this->testService->index(
            (int) ($validated['per_page'] ?? 15),
            Arr::only($validated, ['search', 'theme', 'tags']),
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        ));
    }

    public function show(Request $request, string $tId)
    {
        return new TestResource($this->testService->show(
            $tId,
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        ));
    }

    public function studentSummary(ShowStudentTestSummaryRequest $request, string $tId)
    {
        $validated = $request->validated();

        return new TestResource($this->testService->showStudentSummary(
            new StartAttemptDTO(
                userId: (string) $request->attributes->get('user_id'),
                lessonId: $validated['lesson_id'],
                groupId: $validated['group_id'] ?? null,
                testId: $tId,
            ),
        ));
    }

    public function store(StoreTestRequest $request)
    {
        $dto = CreateTestDTO::fromRequest($request->validated());
        $res = $this->idempotencyService->execute('tests:create', $request->header('Idempotency-Key'), $request->validated(), fn () => [
            'body' => $this->testService->create(
                $dto,
                (string) $request->attributes->get('user_id'),
                (string) $request->attributes->get('role'),
            ),
            'status' => 201,
        ]);

        return (new TestResource($res['body']))->response()->setStatusCode($res['status']);
    }

    public function updateDraft(UpdateTestDraftRequest $request, string $tId)
    {
        $dto = UpdateTestDTO::fromRequest($tId, $request->validated());
        $res = $this->idempotencyService->execute("tests:draft:$tId", $request->header('Idempotency-Key'), $request->validated(), fn () => [
            'body' => $this->testService->updateDraft(
                $dto,
                (string) $request->attributes->get('role'),
                (string) $request->attributes->get('user_id'),
            ),
            'status' => 200,
        ]);

        return new TestResource($res['body']);
    }

    public function publish(Request $request, string $tId)
    {
        $res = $this->idempotencyService->execute("tests:publish:$tId", $request->header('Idempotency-Key'), [], fn () => [
            'body' => $this->testService->publish(
                $tId,
                (string) $request->attributes->get('role'),
                (string) $request->attributes->get('user_id'),
            ),
            'status' => 200,
        ]);

        return new TestResource($res['body']);
    }

    public function destroy(Request $request, string $tId)
    {
        $this->testService->delete(
            $tId,
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        );

        return response()->noContent();
    }
}
