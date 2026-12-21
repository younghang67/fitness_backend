<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserGoal\StoreUserGoalRequest;
use App\Http\Requests\UserGoal\UpdateUserGoalRequest;
use App\Http\Resources\UserGoalResource;
use App\Models\User;
use App\Models\UserGoal;
use App\Services\GoalProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class UserGoalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UserGoal::class);

        /** @var User $user */
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $isAdmin = $user->hasRole('admin');
        $query = $isAdmin
            ? UserGoal::query()->with('user')
            : $user->goals();

        if ($isAdmin && $request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($isAdmin && $request->filled('user_name')) {
            $userName = Str::lower($request->string('user_name')->trim()->toString());

            if ($userName !== '') {
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', ["%{$userName}%"]));
            }
        }

        $goals = $query
            ->filter(
                type: $request->filled('type') ? $request->string('type')->toString() : null,
                status: $request->filled('status') ? $request->string('status')->toString() : null,
                exerciseName: $request->filled('exercise_name') ? $request->string('exercise_name')->toString() : null,
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return UserGoalResource::collection($goals);
    }

    public function store(StoreUserGoalRequest $request, GoalProgressService $goalProgress): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attributes = $goalProgress->prepareForCreate($user, $request->validated());

        $goal = $user->goals()->create($attributes);

        return UserGoalResource::make($goal)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, UserGoal $goal): UserGoalResource
    {
        Gate::authorize('view', $goal);

        if ($request->user()?->hasRole('admin')) {
            $goal->loadMissing('user');
        }

        return UserGoalResource::make($goal);
    }

    public function update(UpdateUserGoalRequest $request, UserGoal $goal, GoalProgressService $goalProgress): UserGoalResource
    {
        $attributes = $goalProgress->prepareForUpdate($goal, $request->validated());

        $goal->update($attributes);

        return UserGoalResource::make($goal->fresh());
    }

    public function destroy(UserGoal $goal): Response
    {
        Gate::authorize('delete', $goal);

        $goal->delete();

        return response()->noContent();
    }
}
