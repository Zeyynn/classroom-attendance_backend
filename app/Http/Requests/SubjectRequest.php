<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'code' => [$req, 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($this->route('subject'))],
            'name' => [$req, 'string', 'max:255'],
            'lecturer_id' => ['nullable', 'exists:lecturers,id'],
        ];
    }
}
