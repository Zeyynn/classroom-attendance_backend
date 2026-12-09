<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'date' => $this->date,
            'location' => $this->location,
            'subject_id' => $this->subject_id,
            'lecturer_id' => $this->lecturer_id,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'lecturer' => new LecturerResource($this->whenLoaded('lecturer')),
            'students' => StudentResource::collection($this->whenLoaded('students')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
