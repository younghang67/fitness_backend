<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $roles = $this->getRoleNames()->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'is_active' => $this->isActive(),
            'deactivated_at' => $this->deactivated_at?->toISOString(),
            'role' => $roles->contains('admin') ? 'admin' : $roles->first(),
            'roles' => $roles->all(),
            'profile' => UserProfileResource::make($this->whenLoaded('profile')),
            'goals' => UserGoalResource::collection($this->whenLoaded('goals')),
            'goals_count' => $this->whenCounted('goals'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
