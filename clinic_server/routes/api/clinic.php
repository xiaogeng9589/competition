<?php

use App\Http\Controllers\Clinic\ClinicController;
use App\Http\Controllers\Clinic\ClinicOperationsController;
use App\Http\Controllers\Clinic\ClinicTeamController;
use App\Http\Controllers\Clinic\DashboardController;
use App\Http\Controllers\Clinic\DoctorScheduleRequestController;
use App\Http\Controllers\Clinic\EmployeeSalaryController;
use App\Http\Controllers\Clinic\EmployeeScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/clinic-operations', ClinicOperationsController::class)
    ->middleware(['auth:sanctum', 'workspace:clinic']);

Route::middleware(['auth:sanctum', 'workspace:clinic'])->prefix('clinic-team')->group(function () {
    Route::get('/', [ClinicTeamController::class, 'show']);
    Route::post('/nurses', [ClinicTeamController::class, 'store']);
    Route::put('/nurses/{membership}', [ClinicTeamController::class, 'update'])->whereNumber('membership');
});

// ==================== 诊所工作台概览接口 ====================
Route::middleware(['auth:sanctum', 'workspace:clinic', 'permission:DASHBOARD'])->group(function () {
    Route::get('/dashboard/overview', [DashboardController::class, 'overview']);
    Route::get('/dashboard/sidebar-badges', [DashboardController::class, 'sidebarBadges']);
});

// ==================== 诊所管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('clinics')->middleware('workspace:organization')->group(function () {
        Route::get('/', [ClinicController::class, 'index'])->middleware('permission:CLINIC_LIST');
        Route::post('/', [ClinicController::class, 'store'])->middleware('permission:CLINIC_CREATE');
        Route::get('/{id}', [ClinicController::class, 'show'])->middleware('permission:CLINIC_VIEW');
        Route::put('/{id}', [ClinicController::class, 'update'])->middleware('permission:CLINIC_EDIT');
    });
});

// ==================== 科室管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('departments')->middleware('workspace:organization,clinic')->group(function () {
        Route::get('/', [ClinicController::class, 'departmentIndex'])->middleware('permission:DEPARTMENT_LIST');
        Route::post('/', [ClinicController::class, 'departmentStore'])->middleware('permission:DEPARTMENT_CREATE');
        Route::put('/{id}', [ClinicController::class, 'departmentUpdate'])->middleware('permission:DEPARTMENT_EDIT');
        Route::delete('/{id}', [ClinicController::class, 'departmentDestroy'])->middleware('permission:DEPARTMENT_DELETE');
        Route::post('/{id}/bind-doctors', [ClinicController::class, 'departmentBindDoctors'])->middleware('permission:DEPARTMENT_EDIT');
        Route::get('/{id}/doctors', [ClinicController::class, 'departmentDoctors']);
    });
});

// ==================== 员工工资管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('employee-salaries')->middleware('workspace:organization')->group(function () {
        Route::get('/', [EmployeeSalaryController::class, 'index'])->middleware('permission:EMPLOYEE_SALARY');
        Route::post('/', [EmployeeSalaryController::class, 'store'])->middleware('permission:EMPLOYEE_SALARY_SET');
        Route::put('/{id}', [EmployeeSalaryController::class, 'update'])->middleware('permission:EMPLOYEE_SALARY_SET');
        Route::put('/{id}/pay', [EmployeeSalaryController::class, 'pay'])->middleware('permission:EMPLOYEE_SALARY_PAY');
        Route::post('/batch-pay', [EmployeeSalaryController::class, 'batchPay'])->middleware('permission:EMPLOYEE_SALARY_PAY');
        Route::delete('/{id}', [EmployeeSalaryController::class, 'destroy'])->middleware('permission:EMPLOYEE_SALARY_SET');
    });
});

// ==================== 历史排班申请与审批 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('doctor-schedule-requests')->group(function () {
        Route::get('/mine', [DoctorScheduleRequestController::class, 'mine'])->middleware(['workspace:clinic', 'permission:DOCTOR_SCHEDULE']);
        Route::post('/mine', [DoctorScheduleRequestController::class, 'submit'])->middleware(['workspace:clinic', 'permission:DOCTOR_SCHEDULE']);
        Route::get('/', [DoctorScheduleRequestController::class, 'pending'])->middleware(['workspace:organization', 'permission:EMPLOYEE_SCHEDULE']);
        Route::post('/{id}/review', [DoctorScheduleRequestController::class, 'review'])->middleware(['workspace:organization', 'permission:EMPLOYEE_SCHEDULE']);
    });
});

// ==================== 员工排班管理接口 ====================
Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('employee-schedules')->middleware('workspace:organization,clinic')->group(function () {
        Route::get('/shifts', [EmployeeScheduleController::class, 'shifts']);
        Route::put('/shifts', [EmployeeScheduleController::class, 'saveShifts']);
        Route::get('/doctors', [EmployeeScheduleController::class, 'doctors']);
        Route::get('/weekly', [EmployeeScheduleController::class, 'weekly']);
        Route::post('/weekly', [EmployeeScheduleController::class, 'saveWeekly']);

        Route::get('/temporary', [EmployeeScheduleController::class, 'tempList']);
        Route::post('/temporary', [EmployeeScheduleController::class, 'saveTemp']);
        Route::delete('/temporary/{id}', [EmployeeScheduleController::class, 'deleteTemp']);

        Route::get('/merged', [EmployeeScheduleController::class, 'merged']);
        Route::post('/copy-last-week', [EmployeeScheduleController::class, 'copyLastWeek']);
        Route::post('/batch-set', [EmployeeScheduleController::class, 'batchSet']);
        Route::post('/one-click-rest', [EmployeeScheduleController::class, 'oneClickRest']);
    });
});
