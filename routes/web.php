<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DssController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\PartnershipController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\StakeholderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');

    // Module 1: Stakeholder Management
    Route::resource('stakeholders', StakeholderController::class)->except(['destroy']);
    Route::post('/stakeholders/{stakeholder}/verify', [StakeholderController::class, 'verify'])->name('stakeholders.verify');

    // Module 2: Network Mapping
    Route::get('/network', [NetworkController::class, 'index'])->name('network.index');
    Route::get('/network/data', [NetworkController::class, 'data'])->name('network.data');

    // Module 3: Partnership Management
    Route::resource('partnerships', PartnershipController::class)->except(['destroy']);
    Route::post('/partnerships/{partnership}/verify', [PartnershipController::class, 'verify'])->name('partnerships.verify');
    Route::post('/partnerships/{partnership}/approve-party', [PartnershipController::class, 'approveParty'])->name('partnerships.approve_party');
    Route::post('/partnerships/{partnership}/renew', [PartnershipController::class, 'renew'])->name('partnerships.renew');

    // Module 4 & 6: Collaborative Programs & Resource/Benefit Distribution
    Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
    Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{program}', [ProgramController::class, 'show'])->name('programs.show');
    Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
    Route::post('/programs/{program}/allocations', [ProgramController::class, 'storeAllocation'])->name('programs.allocations.store');
    Route::post('/programs/{program}/progress', [ProgramController::class, 'storeProgress'])->name('programs.progress.store');
    Route::post('/progress-updates/{progressUpdate}/validate', [ProgramController::class, 'validateProgress'])->name('progress.validate');
    Route::get('/resources', [ProgramController::class, 'resources'])->name('resources.index');

    // Module 5: Communication & Coordination
    Route::get('/communications', [CommunicationController::class, 'index'])->name('communications.index');
    Route::post('/communications', [CommunicationController::class, 'store'])->name('communications.store');
    Route::post('/communications/{communication}/reply', [CommunicationController::class, 'reply'])->name('communications.reply');
    Route::post('/meetings', [CommunicationController::class, 'storeMeeting'])->name('meetings.store');
    Route::put('/meetings/{meeting}', [CommunicationController::class, 'updateMeeting'])->name('meetings.update');

    // Module 7: Risk Management
    Route::get('/risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/risks', [RiskController::class, 'store'])->name('risks.store');
    Route::put('/risks/{risk}', [RiskController::class, 'update'])->name('risks.update');

    // Modules 8, 9, 11: Performance, Sustainability (TBL), CHSE & Shared Value
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
    Route::post('/assessments/{assessment}/verify', [AssessmentController::class, 'verify'])->name('assessments.verify');

    // Module 10: Policy & Governance
    Route::get('/policies', [PolicyController::class, 'index'])->name('policies.index');
    Route::post('/policies', [PolicyController::class, 'store'])->name('policies.store');
    Route::put('/policies/{policy}', [PolicyController::class, 'update'])->name('policies.update');

    // Module 12: Decision Support System (WSM & Readiness Gate)
    Route::get('/dss', [DssController::class, 'index'])->name('dss.index');
    Route::post('/dss/wsm', [DssController::class, 'storeWsm'])->name('dss.wsm.store');
    Route::post('/dss/decisions', [DssController::class, 'storeDecision'])->name('dss.decisions.store');
    Route::put('/action-items/{actionItem}', [DssController::class, 'updateActionItem'])->name('action-items.update');

    // Reports, System Design Analysis & Excel/PDF Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/excel/{type}', [ReportController::class, 'exportExcel'])->name('reports.excel');
    Route::get('/reports/pdf/{type}', [ReportController::class, 'exportPdf'])->name('reports.pdf');

    // Arsip Dokumen Real (MoU, PKS, Poster Kegiatan, Notulensi, Kebijakan, Bukti)
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('/documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    // Administrator Panel (Backend RBAC protected!)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::post('/indicators', [AdminController::class, 'storeIndicator'])->name('indicators.store');
        Route::put('/indicators/{indicator}', [AdminController::class, 'updateIndicator'])->name('indicators.update');
        Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    });
});
