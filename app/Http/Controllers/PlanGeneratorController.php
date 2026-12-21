<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeneratePlanRequest;
use App\Models\User;
use App\Services\PlanGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PlanGeneratorController extends Controller
{
    public function store(GeneratePlanRequest $request, PlanGeneratorService $planGenerator): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $plan = $planGenerator->generate($user, $request->validated());

        return response()->json([
            'calorie_summary' => [
                'bmi' => $plan->bmi,
                'needs_low_impact' => $plan->needs_low_impact,
                'bmr' => $plan->bmr,
                'tdee' => $plan->tdee,
                'target_calories' => $plan->target_calories,
                'protein_grams' => $plan->protein_grams,
            ],
            'plan' => $plan,
        ], Response::HTTP_CREATED);
    }
}
