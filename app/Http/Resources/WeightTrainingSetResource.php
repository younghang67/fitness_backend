<?php

namespace App\Http\Resources;

use App\Models\WeightTrainingSet;
use App\Services\WeightTrainingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WeightTrainingSet
 */
class WeightTrainingSetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $metrics = app(WeightTrainingService::class)->metricsForSet($this->resource);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'exercise_name' => $this->exercise_name,
            'set_number' => $this->set_number,
            'reps' => $this->reps,
            'weight' => (float) $this->weight,
            'weight_unit' => $this->weight_unit->value,
            'rpe' => $this->rpe !== null ? (float) $this->rpe : null,
            'rest_seconds' => $this->rest_seconds,
            'performed_at' => $this->performed_at?->toISOString(),
            'notes' => $this->notes,
            'metrics' => $metrics,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
