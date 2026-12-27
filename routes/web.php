<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CurrentUserController;
use App\Http\Controllers\LoginSessionController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TrustedDeviceController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Services\ActivityService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// React renders these pages. The names are required by the auth middleware
// and by the password reset email.
Route::view('/login', 'welcome')->name('login');
Route::view('/reset-password/{token}', 'welcome')->name('password.reset');

// These use the Fortify session, so they need the "web" middleware group.
Route::middleware(['auth', 'throttle:api'])->prefix('api')->group(function () {
    Route::get('user', CurrentUserController::class);

    Route::controller(ProfileController::class)->prefix('profile')->group(function () {
        Route::get('/', 'show');
        Route::get('picture', 'picture');
        Route::post('picture', 'storePicture');
        Route::delete('picture', 'destroyPicture');
    });

    Route::get('two-factor', [TwoFactorController::class, 'show']);

    Route::apiResource('users', UserController::class);
    Route::delete('users/{user}/two-factor', [TwoFactorController::class, 'destroy'])->can('update', 'user');
    Route::controller(LoginSessionController::class)->prefix('users/{user}/session')->middleware('can:update,user')->group(function () {
        Route::get('/', 'show');
        Route::delete('/', 'destroy');
    });
    Route::controller(TrustedDeviceController::class)->prefix('users/{user}/trusted-devices')->middleware('can:update,user')->group(function () {
        Route::get('/', 'index');
        Route::delete('{id}', 'destroy')->whereNumber('id');
    });

    Route::get('branch-options', [BranchController::class, 'options'])->can('list-branches');
    Route::apiResource('branches', BranchController::class);

    Route::apiResource('students', StudentController::class);
    Route::apiResource('teachers', TeacherController::class);

    Route::get('role-options', [RoleController::class, 'options'])->can('assign-roles');
    Route::apiResource('roles', RoleController::class);

    Route::get('permission-modules', [PermissionController::class, 'modules'])->can('list-modules');
    Route::apiResource('permissions', PermissionController::class)->only('index', 'show');

    Route::get('portal-options', [PortalController::class, 'options'])->can('list-portals');
    Route::apiResource('portals', PortalController::class);
    Route::controller(PortalController::class)->prefix('portals/{portal}')->middleware('can:update,portal')->group(function () {
        Route::post('take-down', 'takeDown');
        Route::post('bring-up', 'bringUp');
        Route::post('regenerate-key', 'regenerateKey');
    });

    Route::apiResource('modules', ModuleController::class)->only('index', 'show');
    Route::controller(ModuleController::class)->prefix('modules/{module}')->middleware('can:update,module')->group(function () {
        Route::post('show', 'reveal');
        Route::post('hide', 'hide');
    });

    Route::controller(ActivityController::class)->prefix('activity-logs')->middleware('can:activity-logs.view')->group(function () {
        Route::get('/', 'index');
        Route::get('{activity}', 'show')->whereNumber('activity');
    });
    Route::get('{resource}/{id}/activities', [ActivityController::class, 'forRecord'])
        ->whereIn('resource', array_keys(ActivityService::RECORDS))->whereNumber('id');
});

// React shows every other page. An unknown /api address is a 404 instead.
Route::view('/{any}', 'welcome')->where('any', '(?!api(/|$)).*');
