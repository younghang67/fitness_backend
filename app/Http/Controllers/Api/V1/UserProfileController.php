<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserProfile\StoreUserProfileRequest;
use App\Http\Requests\UserProfile\UpdateUserProfileRequest;
use App\Http\Resources\UserProfileResource;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\GoalProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserProfileController extends Controller
{
    public function show(Request $request): UserProfileResource
    {
        $profile = $this->resolveProfileOrFail($request);

        Gate::authorize('view', $profile);

        return UserProfileResource::make($profile);
    }

    public function store(StoreUserProfileRequest $request, GoalProgressService $goalProgress): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->profile()->exists()) {
            return response()->json([
                'message' => 'User profile already exists.',
            ], Response::HTTP_CONFLICT);
        }

        $profile = DB::transaction(function () use ($user, $request, $goalProgress): UserProfile {
            $profile = $user->profile()->create($request->validated());

            $goalProgress->syncWeightGoalsForUser($user, (float) $profile->weight_kg);

            return $profile;
        });

        return UserProfileResource::make($profile)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateUserProfileRequest $request, GoalProgressService $goalProgress): UserProfileResource
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $this->resolveProfileOrFail($request);

        Gate::authorize('update', $profile);

        DB::transaction(function () use ($user, $profile, $request, $goalProgress): void {
            $profile->update($request->validated());

            if ($profile->wasChanged('weight_kg')) {
                $goalProgress->syncWeightGoalsForUser($user, (float) $profile->weight_kg);
            }
        });

        return UserProfileResource::make($profile->fresh());
    }

    public function destroy(Request $request): Response
    {
        $profile = $this->resolveProfileOrFail($request);

        Gate::authorize('delete', $profile);

        $profile->delete();

        return response()->noContent();
    }

    private function resolveProfileOrFail(Request $request): UserProfile
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->profile;

        if ($profile === null) {
            abort(Response::HTTP_NOT_FOUND, 'User profile not found.');
        }

        return $profile;
    }
}
