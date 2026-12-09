<?php

namespace App\Http\Requests;

use App\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LecturerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'user_id' => [$req, 'exists:users,id', Rule::unique('lecturers', 'user_id')->ignore($this->route('lecturer'))],
            'name' => [$req, 'string', 'max:255'],
            'department' => ['sometimes', Rule::enum(Department::class)],
        ];
    }
}
