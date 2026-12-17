<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserGoalResource;
use App\Http\Resources\UserProfileResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = User::query()
            ->with([
                'profile',
                'roles',
                'goals' => fn (HasMany $goalsQuery) => $goalsQuery->orderByDesc('created_at')->orderByDesc('id'),
            ])
            ->withCount('goals');

        if ($request->filled('role')) {
            $role = $request->string('role')->trim()->toString();
            $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', $role));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
            $user->assignRole($memberRole);

            return $user;
        });

        return UserResource::make($user->loadMissing('roles'))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        $user->load([
            'profile',
            'roles',
            'goals' => fn (HasMany $goalsQuery) => $goalsQuery->orderByDesc('created_at')->orderByDesc('id'),
        ])->loadCount('goals');

        return UserResource::make($user);
    }

    public function profile(User $user): UserProfileResource
    {
        Gate::authorize('view', $user);

        $profile = $user->profile;

        if ($profile === null) {
            abort(Response::HTTP_NOT_FOUND, 'User profile not found.');
        }

        Gate::authorize('view', $profile);

        return UserProfileResource::make($profile);
    }

    public function goals(Request $request, User $user): AnonymousResourceCollection
    {
        Gate::authorize('view', $user);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $goals = $user->goals()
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

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $user->update($request->safe()->only(['name', 'email', 'password']));

        return UserResource::make($user->fresh()->loadMissing(['profile', 'roles']));
    }

    public function destroy(User $user): Response
    {
        Gate::authorize('delete', $user);

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}
