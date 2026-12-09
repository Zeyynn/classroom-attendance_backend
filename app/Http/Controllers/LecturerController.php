<?php

namespace App\Http\Controllers;

use App\Http\Requests\LecturerRequest;
use App\Http\Resources\LecturerResource;
use App\Models\Lecturer;
use App\Models\User;
use App\Role;

class LecturerController extends Controller
{
    public function index()
    {
        return LecturerResource::collection(Lecturer::latest('id')->paginate(15));
    }

    public function store(LecturerRequest $request)
    {
        $lecturer = Lecturer::create($request->validated());
        User::find($lecturer->user_id)->assignRole(Role::Lecturer->value);

        return (new LecturerResource($lecturer))->response()->setStatusCode(201);
    }

    public function show(Lecturer $lecturer)
    {
        return new LecturerResource($lecturer);
    }

    public function update(LecturerRequest $request, Lecturer $lecturer)
    {
        $lecturer->update($request->validated());
        return new LecturerResource($lecturer);
    }

    public function destroy(Lecturer $lecturer)
    {
        $lecturer->user?->removeRole(Role::Lecturer->value);
        $lecturer->delete();
        return response()->noContent();
    }
}
