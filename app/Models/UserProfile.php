<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'profile_type',
    'institution_id',
    'first_name',
    'last_name',
    'birth_date',
    'gender',
    'phone',
    'avatar_url',
    'bio',
    'country',
    'city',
    'address',
    'latitude',
    'longitude',
    'education_level',
    'institution_name',
    'career',
])]
class UserProfile extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'institution_id' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
