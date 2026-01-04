<?php

declare(strict_types=1);

namespace Modules\Core\Abstracts;

use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseResource extends JsonResource
{
    /**
     * Customize the response for single resources.
     */
    public function with($request): array
    {
        return [
            'meta' => [
                'timestamp' => now()->toIso8601String(),
                'version' => config('api.version', 'v1'),
            ],
        ];
    }

    /**
     * Get common attributes that should be included in all resources.
     */
    protected function getCommonAttributes(): array
    {
        return [
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
