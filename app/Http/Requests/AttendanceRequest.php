<?php

namespace App\Http\Requests;

use App\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'student_id' => [$req, 'exists:students,id'],
            'classroom_id' => [$req, 'exists:classrooms,id'],
            'status' => [$req, Rule::enum(AttendanceStatus::class)],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->isMethod('POST') && ! $validator->errors()->any()
                && \App\Models\Attendance::where('student_id', $this->student_id)
                    ->where('classroom_id', $this->classroom_id)->exists()) {
                $validator->errors()->add('student_id', 'Attendance already recorded for this student in this class.');
            }
        }];
    }
}
