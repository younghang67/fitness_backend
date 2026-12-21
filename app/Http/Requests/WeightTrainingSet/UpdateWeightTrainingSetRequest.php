<?php

namespace App\Http\Requests\WeightTrainingSet;

use App\Enums\MeasurementUnit;
use App\Models\WeightTrainingSet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateWeightTrainingSetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $weightTrainingSet = $this->route('weight_training_set');

        return $weightTrainingSet instanceof WeightTrainingSet
            && ($this->user()?->can('update', $weightTrainingSet) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exercise_name' => ['sometimes', 'required', 'string', 'max:100'],
            'set_number' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
            'reps' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000'],
            'weight' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999.99'],
            'weight_unit' => ['sometimes', 'required', Rule::enum(MeasurementUnit::class)],
            'rpe' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:10'],
            'rest_seconds' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:3600'],
            'performed_at' => ['sometimes', 'required', 'date'],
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
                if ($validator->errors()->has('weight_unit') || ! $this->filled('weight_unit')) {
                    return;
                }

                $unit = MeasurementUnit::tryFrom((string) $this->input('weight_unit'));

                if ($unit !== null && ! $unit->isWeightUnit()) {
                    $validator->errors()->add('weight_unit', 'Weight training sets must use kg or lb as the weight unit.');
                }
            },
        ];
    }
}
