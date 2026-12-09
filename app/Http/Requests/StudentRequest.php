<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // access is enforced by route role middleware
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $student = $this->route('student');

        return [
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('students', 'user_id')->ignore($student)],
            'name' => [$req, 'string', 'max:255'],
            'email' => [$req, 'email', Rule::unique('students', 'email')->ignore($student)],
            'matric_no' => [$req, 'string', Rule::unique('students', 'matric_no')->ignore($student)],
        ];
    }
}
