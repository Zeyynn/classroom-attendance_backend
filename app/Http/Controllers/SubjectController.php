<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;

class SubjectController extends Controller
{
    public function index()
    {
        return SubjectResource::collection(Subject::with('lecturer')->latest('id')->paginate(15));
    }

    public function store(SubjectRequest $request)
    {
        $subject = Subject::create($request->validated());
        return (new SubjectResource($subject->load('lecturer')))->response()->setStatusCode(201);
    }

    public function show(Subject $subject)
    {
        return new SubjectResource($subject->load('lecturer'));
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $subject->update($request->validated());
        return new SubjectResource($subject->load('lecturer'));
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();
        return response()->noContent();
    }
}
