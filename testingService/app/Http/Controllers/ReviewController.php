<?php

namespace App\Http\Controllers;

use App\DTOs\Review\ClaimReviewTaskDTO;
use App\DTOs\Review\GradeReviewTaskDTO;
use App\DTOs\Review\ReleaseReviewTaskDTO;
use App\Http\Requests\Review\ClaimReviewTaskRequest;
use App\Http\Requests\Review\GradeReviewTaskRequest;
use App\Http\Requests\Review\ReleaseReviewTaskRequest;
use App\Http\Requests\Review\ReviewQueueRequest;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\ReviewTaskResource;
use App\Services\IdempotencyService;
use App\Services\ReviewService;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
        private readonly IdempotencyService $idempotencyService,
    ) {}

    public function queue(ReviewQueueRequest $request)
    {
        $validated = $request->validated();

        return response()->json($this->reviewService->queue(
            $validated['group_id'] ?? null,
            $validated['status'] ?? null,
            $validated['cursor'] ?? null,
            (int) ($validated['per_page'] ?? 20),
            (string) $request->attributes->get('role'),
            (string) $request->attributes->get('user_id'),
            $request->cookie('jwt_token'),
        ));
    }

    public function claim(ClaimReviewTaskRequest $request, string $rId)
    {
        $dto = ClaimReviewTaskDTO::fromRequest($rId, (string) $request->attributes->get('user_id'));
        $res = $this->idempotencyService->execute("review:claim:$rId", $request->header('Idempotency-Key'), $request->validated(), fn() => [
            'body' => $this->reviewService->claim($dto),
            'status' => 200,
        ]);

        return new ReviewTaskResource($res['body']);
    }

    public function grade(GradeReviewTaskRequest $request, string $rId)
    {
        $dto = GradeReviewTaskDTO::fromRequest($rId, $request->validated());
        $res = $this->idempotencyService->execute("review:grade:$rId", $request->header('Idempotency-Key'), $request->validated(), fn() => [
            'body' => $this->reviewService->grade($dto),
            'status' => 200,
        ]);

        return new AttemptResource($res['body']);
    }

    public function release(ReleaseReviewTaskRequest $request, string $rId)
    {
        $dto = ReleaseReviewTaskDTO::fromRequest($rId, (string) $request->attributes->get('user_id'));
        $res = $this->idempotencyService->execute("review:release:$rId", $request->header('Idempotency-Key'), $request->validated(), fn() => [
            'body' => $this->reviewService->release($dto),
            'status' => 200,
        ]);

        return new ReviewTaskResource($res['body']);
    }
}
