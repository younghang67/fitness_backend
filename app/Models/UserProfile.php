<?php

namespace App\Models;

use App\Enums\ActivityLevel;
use App\Enums\ExperienceLevel;
use App\Enums\Gender;
use Database\Factories\UserProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'date_of_birth',
    'height_cm',
    'weight_kg',
    'body_fat_percentage',
    'gender',
    'activity_level',
    'experience_level',
])]
class UserProfile extends Model
{
    /** @use HasFactory<UserProfileFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'height_cm' => 'decimal:2',
            'weight_kg' => 'decimal:2',
            'body_fat_percentage' => 'decimal:2',
            'gender' => Gender::class,
            'activity_level' => ActivityLevel::class,
            'experience_level' => ExperienceLevel::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
