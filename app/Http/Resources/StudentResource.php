<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'institution_id' => $this->institution_id,
            'student_code' => $this->student_code,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'graduation_date' => $this->graduation_date?->toDateString(),
            'status' => $this->status,
            'institution' => $this->whenLoaded('institution', fn () => [
                'id' => $this->institution->id,
                'name' => $this->institution->name,
                'code' => $this->institution->code,
                'status' => $this->institution->status,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'profile' => $this->user->relationLoaded('profile') ? [
                    'id' => $this->user->profile?->id,
                    'first_name' => $this->user->profile?->first_name,
                    'last_name' => $this->user->profile?->last_name,
                    'profile_type' => $this->user->profile?->profile_type,
                    'institution_id' => $this->user->profile?->institution_id,
                    'institution_name' => $this->user->profile?->institution_name,
                    'education_level' => $this->user->profile?->education_level,
                    'career' => $this->user->profile?->career,
                ] : null,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
