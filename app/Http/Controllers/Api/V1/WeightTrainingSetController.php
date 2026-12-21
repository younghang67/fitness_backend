<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\WeightTrainingSet\StoreWeightTrainingSetRequest;
use App\Http\Requests\WeightTrainingSet\UpdateWeightTrainingSetRequest;
use App\Http\Resources\WeightTrainingSetResource;
use App\Models\User;
use App\Models\WeightTrainingSet;
use App\Services\GoalProgressService;
use App\Services\WeightTrainingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class WeightTrainingSetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', WeightTrainingSet::class);

        /** @var User $user */
        $user = $request->user();
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $isAdmin = $user->hasRole('admin');
        $query = $isAdmin
            ? WeightTrainingSet::query()->with('user')
            : $user->weightTrainingSets();

        if ($isAdmin && $request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($isAdmin && $request->filled('user_name')) {
            $userName = Str::lower($request->string('user_name')->trim()->toString());

            if ($userName !== '') {
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', ["%{$userName}%"]));
            }
        }

        $sets = $query
            ->filter(
                exerciseName: $request->filled('exercise_name') ? $request->string('exercise_name')->toString() : null,
                weightUnit: $request->filled('weight_unit') ? $request->string('weight_unit')->toString() : null,
                minReps: $request->filled('min_reps') ? $request->integer('min_reps') : null,
                performedFrom: $request->filled('performed_from') ? $request->string('performed_from')->toString() : null,
                performedTo: $request->filled('performed_to') ? $request->string('performed_to')->toString() : null,
            )
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return WeightTrainingSetResource::collection($sets);
    }

    public function store(
        StoreWeightTrainingSetRequest $request,
        WeightTrainingService $weightTraining,
        GoalProgressService $goalProgress,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $attributes = $weightTraining->prepareForCreate($request->validated());

        $set = DB::transaction(function () use ($user, $attributes, $goalProgress): WeightTrainingSet {
            $set = $user->weightTrainingSets()->create($attributes);
            $goalProgress->syncPersonalRecordGoalsForSet($user, $set);

            return $set;
        });

        return WeightTrainingSetResource::make($set)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, WeightTrainingSet $weightTrainingSet): WeightTrainingSetResource
    {
        Gate::authorize('view', $weightTrainingSet);

        if ($request->user()?->hasRole('admin')) {
            $weightTrainingSet->loadMissing('user');
        }

        return WeightTrainingSetResource::make($weightTrainingSet);
    }

    public function update(
        UpdateWeightTrainingSetRequest $request,
        WeightTrainingSet $weightTrainingSet,
        WeightTrainingService $weightTraining,
        GoalProgressService $goalProgress,
    ): WeightTrainingSetResource {
        $attributes = $weightTraining->prepareForUpdate($request->validated());

        DB::transaction(function () use ($weightTrainingSet, $attributes, $goalProgress): void {
            $weightTrainingSet->update($attributes);
            $weightTrainingSet->refresh();

            $goalProgress->syncPersonalRecordGoalsForSet($weightTrainingSet->user, $weightTrainingSet);
        });

        $fresh = $weightTrainingSet->fresh();

        return WeightTrainingSetResource::make($fresh);
    }

    public function destroy(WeightTrainingSet $weightTrainingSet): Response
    {
        Gate::authorize('delete', $weightTrainingSet);

        $weightTrainingSet->delete();

        return response()->noContent();
    }
}
