<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'institution_id',
    'student_code',
    'enrollment_date',
    'graduation_date',
    'status',
])]
class Student extends Model
{
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'enrollment_date' => 'date',
            'graduation_date' => 'date',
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
