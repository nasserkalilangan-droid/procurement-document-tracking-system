<?php

use App\Http\Controllers\Admin\UserApprovalController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProcurementDocumentController;
use App\Http\Controllers\ProcurementDocumentMovementController;
use App\Http\Controllers\ProcurementWorkflowController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/admin/account-approvals', [UserApprovalController::class, 'index'])
        ->middleware('can:manage-user-accounts')
        ->name('admin.user-approvals.index');
    Route::post('/admin/account-approvals/{user}/approve', [UserApprovalController::class, 'approve'])
        ->middleware('can:manage-user-accounts')
        ->name('admin.user-approvals.approve');
    Route::post('/admin/account-approvals/{user}/reject', [UserApprovalController::class, 'reject'])
        ->middleware('can:manage-user-accounts')
        ->name('admin.user-approvals.reject');

    Route::get('/documents', [ProcurementDocumentController::class, 'index'])
        ->middleware('can:viewAny,App\Models\ProcurementDocument')
        ->name('documents.index');
    Route::get('/documents/create', [ProcurementDocumentController::class, 'create'])
        ->middleware('can:create,App\Models\ProcurementDocument')
        ->name('documents.create');
    Route::post('/documents', [ProcurementDocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}', [ProcurementDocumentController::class, 'show'])->name('documents.show');
    Route::post('/documents/{document}/movements', [ProcurementDocumentMovementController::class, 'store'])
        ->name('documents.movements.store');
    Route::post('/documents/{document}/movements/{movement}/receive', [ProcurementDocumentMovementController::class, 'receive'])
        ->scopeBindings()
        ->name('documents.movements.receive');
    Route::put('/documents/{document}', [ProcurementDocumentController::class, 'resubmit'])->name('documents.resubmit');
    Route::get('/documents/{document}/attachments/{attachment}', [ProcurementDocumentController::class, 'download'])
        ->name('documents.attachments.download');
    Route::post('/documents/{document}/workflow/{step}', [ProcurementWorkflowController::class, 'update'])
        ->name('documents.workflow.update');
});
