<?php

namespace App\Http\Resources;

use App\Models\UserGoal;
use App\Services\GoalProgressService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserGoal
 */
class UserGoalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $progress = app(GoalProgressService::class)->summaryForGoal($this->resource);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'type' => $this->type->value,
            'title' => $this->title,
            'exercise_name' => $this->exercise_name,
            'direction' => $this->direction->value,
            'start_value' => (float) $this->start_value,
            'current_value' => (float) $this->current_value,
            'target_value' => (float) $this->target_value,
            'unit' => $this->unit->value,
            'status' => $this->status->value,
            'target_date' => $this->target_date?->toDateString(),
            'achieved_at' => $this->achieved_at?->toISOString(),
            'notes' => $this->notes,
            'progress' => $progress,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
