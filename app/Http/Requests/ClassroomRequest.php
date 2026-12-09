<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'subject_id' => [$req, 'exists:subjects,id'],
            'lecturer_id' => [$req, 'exists:lecturers,id'],
            'name' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
        ];
    }
}
