<?php

namespace App\Services;

use App\Repositories\Contracts\IdempotencyRepositoryInterface;
use Illuminate\Support\Facades\DB;

readonly class IdempotencyService
{
    public function __construct(private IdempotencyRepositoryInterface $idempotencyRepository) {}

    public function execute(string $scope, ?string $key, array $requestPayload, callable $callback): array
    {
        if (!$key) {
            return $callback();
        }

        return DB::transaction(function () use ($scope, $key, $requestPayload, $callback) {
            $hash = hash('sha256', json_encode($requestPayload));
            $existing = $this->idempotencyRepository->findByScopeAndKeyForUpdate($scope, $key);
            if ($existing) {
                if ($existing->request_hash !== $hash) {
                    ApiErrorService::throw('Idempotency conflict', 409);
                }

                return ['body' => $existing->response, 'status' => (int) $existing->status_code];
            }

            $response = $callback();
            $this->idempotencyRepository->create([
                'scope' => $scope,
                'idempotency_key' => $key,
                'request_hash' => $hash,
                'response' => $response['body'],
                'status_code' => $response['status'],
            ]);

            return $response;
        }, 3);
    }
}
