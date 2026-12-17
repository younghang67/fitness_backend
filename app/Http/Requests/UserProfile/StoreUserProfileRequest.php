<?php

namespace App\Http\Requests\UserProfile;

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use App\Models\UserProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', UserProfile::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'height_cm' => ['required', 'numeric', 'min:50', 'max:300'],
            'weight_kg' => ['required', 'numeric', 'min:20', 'max:500'],
            'body_fat_percentage' => ['nullable', 'numeric', 'min:1', 'max:75'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'activity_level' => ['required', Rule::enum(ActivityLevel::class)],
            'experience_level' => ['required', Rule::enum(ExperienceLevel::class)],
        ];
    }
}
