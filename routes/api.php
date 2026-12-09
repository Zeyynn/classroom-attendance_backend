<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;




/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/*
________  ________  ___          ________  ________  ___  ___  _________  _______
|\   __  \|\   __  \|\  \        |\   __  \|\   __  \|\  \|\  \|\___   ___\\  ___ \
\ \  \|\  \ \  \|\  \ \  \       \ \  \|\  \ \  \|\  \ \  \\\  \|___ \  \_\ \   __/|
\ \   __  \ \   ____\ \  \       \ \   _  _\ \  \\\  \ \  \\\  \   \ \  \ \ \  \_|/__
\ \  \ \  \ \  \___|\ \  \       \ \  \\  \\ \  \\\  \ \  \\\  \   \ \  \ \ \  \_|\ \
\ \__\ \__\ \__\    \ \__\       \ \__\\ _\\ \_______\ \_______\   \ \__\ \ \_______\
\|__|\|__|\|__|     \|__|        \|__|\|__|\|_______|\|_______|    \|__|  \|_______|


⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡤⠚⣷⠀⠀⣀⣤⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⢀⡞⣟⢀⡴⠋⠀⠀⣿⠖⠋⢀⡏⠀⠀⠀⡀⡀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⢀⡀⡼⠀⢸⡟⡸⠀⠀⠀⠃⠀⠀⢸⡧⠜⠛⠛⣻⠃⠀⠀
⠀⠀⠀⠀⠀⠀⠀⢺⢾⡃⠀⠈⣴⠁⢻⡀⠀⠀⢀⡠⠀⠀⠀⠀⢸⣇⣤⡀⠀
⠀⠀⠀⠀⠀⠀⠀⠸⡜⠂⠀⠀⣟⠀⢸⠑⠀⠰⠁⠀⠀⠀⠀⠀⠛⠉⡼⠁⠀
⠀⠀⠀⠀⠀⠀⠀⠈⣷⣾⣿⣿⣿⣿⣾⣶⣶⣤⣀⡀⢰⠕⠋⠀⠀⠸⠧⣤⡄
⠀⠀⠀⠀⠀⠀⠀⢀⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣷⣦⣔⠈⣤⣶⡚⠁⠀
⠀⠀⠀⠀⣠⣶⡀⢸⡟⠿⡿⠿⡟⠻⠿⣿⣿⣿⣿⣿⣿⣿⠿⣿⠋⠁⠀⠀⠀
⠀⠀⠀⢰⢧⡷⡿⢘⡎⠀⠀⠐⣶⢶⣲⠈⠙⠋⠉⠉⠁⡘⡯⣿⡶⣆⡀⠀⠀
⠀⠀⠀⢾⢈⣼⣿⣤⣿⣶⣶⣶⣿⣿⣧⣤⣄⣀⣀⣤⣾⣿⣿⢯⢇⣿⢳⠀⠀
⠀⠀⠀⠈⠙⠿⢿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣌⣷⣬⠏⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠉⠙⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⠿⠿⠻⠟⠋⠁⠀⠀⠀
⠀⠀⠀⠀⢀⣀⣀⡀⣰⣿⣿⣿⣿⣿⣿⣿⡿⠉⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⣾⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⣿⠁⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⣿⣿⣿⣿⢿⣿⣿⣿⣿⣿⣿⡿⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀
⢀⣤⣶⣴⣿⣿⣿⡧⠀⠉⠙⢿⣿⣿⣿⣿⣾⣶⣿⣿⣧⠀⠀⠀⠀⠀⠀⠀⠀
⠀⠉⠛⠛⠿⣿⣿⡇⠀⠀⠀⠀⠻⣿⣿⣿⡿⠿⣿⣿⣿⡀⠀⠀⠀⠀⠀⠀⠀
⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠀⠉⠁⠀⠀⠸⣿⣿⠁⠀⠀⠀⠀⠀⠀⠀

*/




// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Any authenticated user (students see only their own attendance)
    Route::apiResource('subjects', SubjectController::class)->only(['index', 'show']);
    Route::apiResource('classrooms', ClassroomController::class)->only(['index', 'show']);
    Route::apiResource('attendances', AttendanceController::class)->only(['index', 'show']);
    Route::get('/students/{student}/report', [ReportController::class, 'student']); // own or staff
    Route::post('/checkin', [CheckInController::class, 'submit']);

    // Staff: admin + lecturer
    Route::middleware('role:admin|lecturer')->group(function () {
        Route::apiResource('students', StudentController::class)->only(['index', 'show']);
        Route::apiResource('lecturers', LecturerController::class)->only(['index', 'show']);
        Route::apiResource('classrooms', ClassroomController::class)->only(['store', 'update', 'destroy']);
        Route::post('/classrooms/{classroom}/students', [ClassroomController::class, 'enroll']);
        Route::delete('/classrooms/{classroom}/students/{student}', [ClassroomController::class, 'unenroll']);
        Route::apiResource('attendances', AttendanceController::class)->only(['store', 'update', 'destroy']);
        Route::post('/classrooms/{classroom}/attendances/bulk', [AttendanceController::class, 'bulk']);
        Route::post('/classrooms/{classroom}/checkin-code', [CheckInController::class, 'open']);
        Route::get('/classrooms/{classroom}/report', [ReportController::class, 'classroom']);
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('students', StudentController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('lecturers', LecturerController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('subjects', SubjectController::class)->only(['store', 'update', 'destroy']);
        Route::put('/users/{user}/roles', [AuthController::class, 'setRoles']);
    });
});
