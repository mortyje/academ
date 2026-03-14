<?php

namespace App\Http\Controllers;

use App\DTOs\Attempt\PutAnswersDTO;
use App\DTOs\Attempt\StartAttemptDTO;
use App\Http\Requests\Attempt\ListAttemptsRequest;
use App\Http\Requests\Attempt\PutAttemptAnswersRequest;
use App\Http\Requests\Attempt\StartAttemptRequest;
use App\Http\Resources\AttemptResource;
use App\Services\AttemptService;
use App\Services\IdempotencyService;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    public function __construct(
        private readonly AttemptService $attemptService,
        private readonly IdempotencyService $idempotencyService,
    ) {}

    public function index(ListAttemptsRequest $request)
    {
        $validated = $request->validated();
        $role = (string) $request->attributes->get('role');
        $userId = (string) $request->attributes->get('user_id');

        $filters = [
            'user_id' => $validated['user_id'] ?? null,
            'group_id' => $validated['group_id'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        if ($role === 'student') {
            $filters['user_id'] = $userId;
            $filters['group_id'] = null;
        }

        return response()->json($this->attemptService->list(
            $filters,
            $validated['cursor'] ?? null,
            (int) ($validated['per_page'] ?? 20),
        ));
    }

    public function start(StartAttemptRequest $request)
    {
        $dto = StartAttemptDTO::fromRequest(
            $request->validated(),
            (string) $request->attributes->get('user_id'),
        );
        $res = $this->idempotencyService->execute('attempts:start:'.$dto->contextKey(), $request->header('Idempotency-Key'), $request->validated(), function () use ($dto) {
            [$body, $status] = $this->attemptService->start($dto);
            return ['body' => $body, 'status' => $status];
        });

        return (new AttemptResource($res['body']))->response()->setStatusCode($res['status']);
    }

    public function show(string $aId)
    {
        return new AttemptResource($this->attemptService->show($aId));
    }

    public function putAnswers(PutAttemptAnswersRequest $request, string $aId)
    {
        return new AttemptResource($this->attemptService->putAnswers(PutAnswersDTO::fromRequest($aId, $request->validated())));
    }

    public function submit(Request $request, string $aId)
    {
        $res = $this->idempotencyService->execute("attempts:submit:$aId", $request->header('Idempotency-Key'), [], fn() => [
            'body' => $this->attemptService->submit($aId),
            'status' => 200,
        ]);

        return new AttemptResource($res['body']);
    }

    public function result(string $aId)
    {
        return new AttemptResource($this->attemptService->result($aId));
    }
}
