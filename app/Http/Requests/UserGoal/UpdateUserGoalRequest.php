<?php

namespace App\Http\Requests\UserGoal;

use App\Enums\GoalDirection;
use App\Enums\GoalStatus;
use App\Enums\GoalType;
use App\Enums\MeasurementUnit;
use App\Models\UserGoal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('goal');

        return $goal instanceof UserGoal && ($this->user()?->can('update', $goal) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var UserGoal $goal */
        $goal = $this->route('goal');
        $effectiveType = (string) $this->input('type', $goal->type->value);
        $isPersonalRecord = $effectiveType === GoalType::PersonalRecord->value;

        return [
            'type' => ['sometimes', 'required', Rule::enum(GoalType::class)],
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'exercise_name' => [
                Rule::when(
                    $isPersonalRecord,
                    ['sometimes', 'required', 'string', 'max:100'],
                    ['sometimes', 'nullable', 'prohibited'],
                ),
            ],
            'direction' => ['sometimes', 'required', Rule::enum(GoalDirection::class)],
            'start_value' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'current_value' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'target_value' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            'unit' => ['sometimes', 'required', Rule::enum(MeasurementUnit::class)],
            'status' => ['sometimes', 'required', Rule::enum(GoalStatus::class)],
            'target_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['type', 'unit', 'exercise_name'])) {
                    return;
                }

                /** @var UserGoal $goal */
                $goal = $this->route('goal');

                $effectiveType = GoalType::tryFrom((string) $this->input('type', $goal->type->value));
                $effectiveUnit = MeasurementUnit::tryFrom((string) $this->input('unit', $goal->unit->value));
                $effectiveExerciseName = $this->has('exercise_name')
                    ? $this->input('exercise_name')
                    : $goal->exercise_name;

                if ($effectiveType === GoalType::Weight && $effectiveUnit !== null && ! $effectiveUnit->isWeightUnit()) {
                    $validator->errors()->add('unit', 'Weight goals must use kg or lb as the measurement unit.');
                }

                if ($effectiveType === GoalType::PersonalRecord && empty($effectiveExerciseName)) {
                    $validator->errors()->add('exercise_name', 'The exercise name field is required for personal record goals.');
                }
            },
        ];
    }
}
