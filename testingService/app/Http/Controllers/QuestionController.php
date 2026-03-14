<?php

namespace App\Http\Controllers;

use App\DTOs\Question\CreateQuestionDTO;
use App\DTOs\Question\UpdateQuestionDTO;
use App\Http\Requests\Question\ListQuestionsRequest;
use App\Http\Requests\Question\StoreQuestionRequest;
use App\Http\Requests\Question\UpdateQuestionDraftRequest;
use App\Http\Resources\QuestionResource;
use App\Services\IdempotencyService;
use App\Services\QuestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class QuestionController extends Controller
{
    public function __construct(private readonly QuestionService $questionService, private readonly IdempotencyService $idempotencyService) {}

    public function index(ListQuestionsRequest $request)
    {
        $validated = $request->validated();

        return QuestionResource::collection($this->questionService->index(
            (int) ($validated['per_page'] ?? 15),
            Arr::only($validated, ['search', 'theme', 'tags']),
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        ));
    }

    public function show(Request $request, string $qId)
    {
        return new QuestionResource($this->questionService->show(
            $qId,
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        ));
    }

    public function store(StoreQuestionRequest $request)
    {
        $dto = CreateQuestionDTO::fromRequest($request->validated());
        $res = $this->idempotencyService->execute('questions:create', $request->header('Idempotency-Key'), $request->validated(), fn() => [
            'body' => $this->questionService->create($dto, (string) $request->attributes->get('user_id')),
            'status' => 201,
        ]);
        return (new QuestionResource($res['body']))->response()->setStatusCode($res['status']);
    }

    public function updateDraft(UpdateQuestionDraftRequest $request, string $qId)
    {
        $dto = UpdateQuestionDTO::fromRequest($qId, $request->validated());
        $res = $this->idempotencyService->execute("questions:draft:$qId", $request->header('Idempotency-Key'), $request->validated(), fn() => [
            'body' => $this->questionService->updateDraft(
                $dto,
                (string) $request->attributes->get('role'),
                (string) $request->attributes->get('user_id'),
            ),
            'status' => 200,
        ]);
        return new QuestionResource($res['body']);
    }

    public function publish(Request $request, string $qId)
    {
        $res = $this->idempotencyService->execute("questions:publish:$qId", $request->header('Idempotency-Key'), [], fn() => [
            'body' => $this->questionService->publish(
                $qId,
                (string) $request->attributes->get('role'),
                (string) $request->attributes->get('user_id'),
            ),
            'status' => 200,
        ]);
        return new QuestionResource($res['body']);
    }

    public function destroy(Request $request, string $qId)
    {
        $this->questionService->delete(
            $qId,
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
        );

        return response()->noContent();
    }
}
