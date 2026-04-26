<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->user()?->hasRole('admin') === true
            && $this->user()?->profile?->institution_id !== null
            && $student?->institution_id === $this->user()?->profile?->institution_id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $institutionId = $this->integer('institution_id') ?: $student?->institution_id;

        return [
            'user_id' => [
                'sometimes',
                'integer',
                'exists:users,id',
                Rule::unique('students', 'user_id')->ignore($student?->id),
            ],
            'institution_id' => ['sometimes', 'integer', 'exists:institutions,id'],
            'student_code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('students', 'student_code')
                    ->where('institution_id', $institutionId)
                    ->ignore($student?->id),
            ],
            'enrollment_date' => ['sometimes', 'nullable', 'date'],
            'graduation_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:enrollment_date'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'graduated', 'suspended'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $adminInstitutionId = $this->user()?->profile?->institution_id;

            if ($this->has('institution_id') && $this->integer('institution_id') !== $adminInstitutionId) {
                $validator->errors()->add('institution_id', 'The institution_id must match the authenticated admin institution.');
            }

            if (!$this->has('user_id')) {
                return;
            }

            $studentUser = User::with('profile')->find($this->integer('user_id'));

            if (!$studentUser || $studentUser->profile?->profile_type !== 'student') {
                $validator->errors()->add('user_id', 'The selected user must have a student profile.');
                return;
            }

            if ($studentUser->profile?->institution_id !== $adminInstitutionId) {
                $validator->errors()->add('user_id', 'The selected user must belong to the same institution as the authenticated admin.');
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'This action is unauthorized.',
            'errors' => [
                'authorization' => ['Only institution admins can manage students from their own institution.'],
            ],
        ], 403));
    }
}
