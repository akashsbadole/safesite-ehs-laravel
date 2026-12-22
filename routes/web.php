<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SetupController;
use App\Http\Controllers\CapaController;
use App\Http\Controllers\ChecklistTemplateController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PermitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RiskAssessmentController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ToolboxTalkController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    Route::get('/setup', [SetupController::class, 'show'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'site'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/site/switch', [SiteController::class, 'switch'])->name('site.switch');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/tokens', [ProfileController::class, 'tokenStore'])->name('profile.tokens.store');
    Route::delete('/profile/tokens/{token}', [ProfileController::class, 'tokenDestroy'])->name('profile.tokens.destroy');

    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');

    Route::resource('incidents', IncidentController::class);
    Route::patch('/incidents/{incident}/investigate', [IncidentController::class, 'investigate'])->name('incidents.investigate');
    Route::post('/incidents/{incident}/capa', [IncidentController::class, 'capa'])->name('incidents.capa');

    Route::resource('capas', CapaController::class);
    Route::post('/capas/{capa}/{action}', [CapaController::class, 'transition'])->whereIn('action', ['start', 'submit', 'close', 'reject', 'reopen'])->name('capas.transition');

    Route::get('/inspections', [InspectionController::class, 'index'])->name('inspections.index');
    Route::post('/inspections/start', [InspectionController::class, 'start'])->name('inspections.start');
    Route::get('/inspections/{inspection}', [InspectionController::class, 'show'])->name('inspections.show');
    Route::post('/inspections/{inspection}/save', [InspectionController::class, 'save'])->name('inspections.save');
    Route::delete('/inspections/{inspection}', [InspectionController::class, 'destroy'])->name('inspections.destroy');
    Route::resource('templates', ChecklistTemplateController::class)->except('show');
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('/schedules/{schedule}/toggle', [ScheduleController::class, 'toggle'])->name('schedules.toggle');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::resource('permits', PermitController::class);
    Route::post('/permits/{permit}/{action}', [PermitController::class, 'transition'])->whereIn('action', ['submit', 'approve', 'reject', 'activate', 'close'])->name('permits.transition');

    Route::post('/risk/generate', [RiskAssessmentController::class, 'generate'])->middleware('throttle:ai')->name('risk.generate');
    Route::resource('risk', RiskAssessmentController::class)->parameters(['risk' => 'risk']);
    Route::post('/risk/{risk}/approve', [RiskAssessmentController::class, 'approve'])->name('risk.approve');

    Route::get('/training', [TrainingController::class, 'index'])->name('training.index');
    Route::post('/training/records', [TrainingController::class, 'storeRecord'])->name('training.records.store');
    Route::delete('/training/records/{record}', [TrainingController::class, 'destroyRecord'])->name('training.records.destroy');
    Route::get('/training/people/{user}', [TrainingController::class, 'person'])->name('training.person');
    Route::put('/training/people/{user}', [TrainingController::class, 'requirements'])->name('training.requirements');
    Route::post('/talks/generate', [ToolboxTalkController::class, 'generate'])->middleware('throttle:ai')->name('talks.generate');
    Route::resource('talks', ToolboxTalkController::class)->parameters(['talks' => 'talk']);

    Route::prefix('ai')->group(function () {
        Route::get('/photo', [AiController::class, 'photoIndex'])->name('ai.photo.index');
        Route::post('/photo', [AiController::class, 'photoStore'])->middleware('throttle:ai')->name('ai.photo.store');
        Route::get('/photo/{ai}', [AiController::class, 'photoShow'])->name('ai.photo.show');
        Route::get('/photo/{ai}/image', [AiController::class, 'photoImage'])->name('ai.photo.image');
        Route::post('/photo/{ai}/capa', [AiController::class, 'photoCapa'])->name('ai.photo.capa');
        Route::get('/copilot', [AiController::class, 'copilot'])->name('ai.copilot');
        Route::post('/copilot', [AiController::class, 'copilotSend'])->middleware('throttle:ai')->name('ai.copilot.send');
        Route::post('/copilot/clear', [AiController::class, 'copilotClear'])->name('ai.copilot.clear');
        Route::get('/tools', [AiController::class, 'tools'])->name('ai.tools');
        Route::post('/run/{task}', [AiController::class, 'run'])->middleware('throttle:ai')->name('ai.run');
    });

    // Session-auth alias for the analyze-safety endpoint (same contract as POST /api/analyze-safety).
    Route::post('/analyze-safety', \App\Http\Controllers\Api\AnalyzeSafetyController::class)->middleware('throttle:ai')->name('analyze-safety.web');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/shift-audit', [ReportController::class, 'shiftAudit'])->name('reports.shift-audit');

    Route::prefix('admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/test', [SettingsController::class, 'testAi'])->name('settings.test');
    });

    Route::prefix('r/{register}')->where(['register' => '[a-z\-]+', 'id' => '[0-9]+'])->group(function () {
        Route::get('/', [RegistryController::class, 'index'])->name('registry.index');
        Route::get('/create', [RegistryController::class, 'create'])->name('registry.create');
        Route::post('/', [RegistryController::class, 'store'])->name('registry.store');
        Route::get('/{id}', [RegistryController::class, 'show'])->name('registry.show');
        Route::get('/{id}/edit', [RegistryController::class, 'edit'])->name('registry.edit');
        Route::put('/{id}', [RegistryController::class, 'update'])->name('registry.update');
        Route::delete('/{id}', [RegistryController::class, 'destroy'])->name('registry.destroy');
        Route::post('/{id}/{action}', [RegistryController::class, 'action'])->name('registry.action');
    });
});
