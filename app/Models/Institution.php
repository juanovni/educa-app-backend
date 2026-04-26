<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'code',
    'email',
    'phone',
    'country',
    'city',
    'address',
    'website_url',
    'status',
])]
class Institution extends Model
{
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function userProfiles(): HasMany
    {
        return $this->hasMany(UserProfile::class);
    }
}
