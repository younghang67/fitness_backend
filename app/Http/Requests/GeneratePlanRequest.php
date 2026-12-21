<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gender' => ['required', 'in:male,female'],
            'age' => ['required', 'integer', 'min:16', 'max:85'],
            'height_cm' => ['required', 'numeric', 'min:120', 'max:230'],
            'weight_kg' => ['required', 'numeric', 'min:35', 'max:250'],
            'experience_level' => ['required', 'in:beginner,intermediate'],
            'equipment' => ['required', 'in:none,basic_home,gym'],
            'free_time' => ['required', 'in:15_min,30_min,45_min'],
            'days_per_week' => ['required', 'integer', 'in:3,4,5'],
            'activity_level' => ['sometimes', 'in:sedentary,light,moderate'],
        ];
    }
}
