<?php

namespace App\Http\Requests\UserProfile;

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserProfileRequest extends FormRequest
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
            'date_of_birth' => ['sometimes', 'required', 'date', 'before:today', 'after:1900-01-01'],
            'height_cm' => ['sometimes', 'required', 'numeric', 'min:50', 'max:300'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:20', 'max:500'],
            'body_fat_percentage' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:75'],
            'gender' => ['sometimes', 'nullable', Rule::enum(Gender::class)],
            'activity_level' => ['sometimes', 'required', Rule::enum(ActivityLevel::class)],
            'experience_level' => ['sometimes', 'required', Rule::enum(ExperienceLevel::class)],
        ];
    }
}
