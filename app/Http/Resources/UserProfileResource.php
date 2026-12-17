<?php

namespace App\Http\Resources;

use App\Models\UserProfile;
use App\Services\FitnessMetricsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserProfile
 */
class UserProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $metrics = app(FitnessMetricsService::class)->forProfile($this->resource);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'date_of_birth' => $this->date_of_birth->toDateString(),
            'height_cm' => (float) $this->height_cm,
            'weight_kg' => (float) $this->weight_kg,
            'body_fat_percentage' => $this->body_fat_percentage !== null ? (float) $this->body_fat_percentage : null,
            'gender' => $this->gender?->value,
            'activity_level' => $this->activity_level->value,
            'experience_level' => $this->experience_level->value,
            'metrics' => $metrics,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
