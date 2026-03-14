<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewTaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'] ?? $this->resource['id'] ?? null,
            'attempt_id' => $this['attempt_id'] ?? null,
            'item_id' => $this['item_id'] ?? null,
            'status' => $this['status'] ?? null,
            'claimed_by' => $this['claimed_by'] ?? null,
        ];
    }
}
