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

class StoreUserGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', UserGoal::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isPersonalRecord = $this->input('type') === GoalType::PersonalRecord->value;
        $isWeight = $this->input('type') === GoalType::Weight->value;
        $hasProfileWeight = $this->user()?->profile?->weight_kg !== null;

        return [
            'type' => ['required', Rule::enum(GoalType::class)],
            'title' => ['required', 'string', 'max:120'],
            'exercise_name' => [
                Rule::when($isPersonalRecord, ['required', 'string', 'max:100'], ['prohibited']),
            ],
            'direction' => ['nullable', Rule::enum(GoalDirection::class)],
            'start_value' => [
                'nullable',
                Rule::requiredIf(! ($isWeight && $hasProfileWeight)),
                'numeric',
                'gt:0',
                'max:999999.99',
            ],
            'current_value' => ['nullable', 'numeric', 'gt:0', 'max:999999.99'],
            'target_value' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
            'unit' => ['required', Rule::enum(MeasurementUnit::class)],
            'status' => ['nullable', Rule::enum(GoalStatus::class)],
            'target_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['type', 'unit'])) {
                    return;
                }

                $type = GoalType::tryFrom((string) $this->input('type'));
                $unit = MeasurementUnit::tryFrom((string) $this->input('unit'));

                if ($type === GoalType::Weight && $unit !== null && ! $unit->isWeightUnit()) {
                    $validator->errors()->add('unit', 'Weight goals must use kg or lb as the measurement unit.');
                }
            },
        ];
    }
}
