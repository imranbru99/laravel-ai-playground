<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\ConversationExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestDemoController;
use App\Http\Controllers\PlaygroundStreamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPagesController;
use App\Http\Controllers\RunCodeExportController;
use App\Http\Controllers\RunDetailController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SharedLinkController;
use App\Livewire\Compare\CompareWorkspace;
use App\Livewire\History\RunHistory;
use App\Livewire\Keys\ApiKeyManager;
use App\Livewire\Labs\AdvancedLabs;
use App\Livewire\Playground\Workspace as PlaygroundWorkspace;
use App\Livewire\Templates\TemplateLibrary;
use Illuminate\Support\Facades\Route;

// Public marketing, catalog, docs, blog, legal & SEO routes
Route::get('/', [PublicPagesController::class, 'home'])->name('home');
Route::get('/features', [PublicPagesController::class, 'features'])->name('features');
Route::get('/models', [PublicPagesController::class, 'models'])->name('models.index');
Route::get('/compare', [PublicPagesController::class, 'compare'])->name('public.compare');
Route::get('/templates', [PublicPagesController::class, 'templates'])->name('public.templates');
Route::get('/docs', [PublicPagesController::class, 'docs'])->name('docs');
Route::get('/blog', [PublicPagesController::class, 'blogIndex'])->name('blog.index');
Route::get('/blog/{slug}', [PublicPagesController::class, 'blogShow'])->name('blog.show');
Route::get('/about', fn () => app(PublicPagesController::class)->page('about'))->name('about');
Route::get('/privacy', fn () => app(PublicPagesController::class)->page('privacy'))->name('privacy');
Route::get('/terms', fn () => app(PublicPagesController::class)->page('terms'))->name('terms');
Route::get('/contact', [PublicPagesController::class, 'contactShow'])->name('contact.show');
Route::post('/contact', [PublicPagesController::class, 'contactStore'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/s/{token}', SharedLinkController::class)->name('share.show');
Route::post('/demo/run', GuestDemoController::class)->name('demo.run');

// Authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'createLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'storeLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])->name('password.update');
});

// Authenticated workspace routes
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::middleware('verified')->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/keys', ApiKeyManager::class)->name('keys.index');
        Route::get('/playground', PlaygroundWorkspace::class)->name('playground');
        Route::post('/playground/stream', [PlaygroundStreamController::class, 'stream'])->name('playground.stream');
        Route::get('/conversations/{conversation}/export/markdown', [ConversationExportController::class, 'markdown'])->name('conversations.export.markdown');
        Route::get('/conversations/{conversation}/export/json', [ConversationExportController::class, 'json'])->name('conversations.export.json');
        Route::get('/app/compare', CompareWorkspace::class)->name('compare');
        Route::get('/app/templates', TemplateLibrary::class)->name('templates.index');
        Route::get('/labs', AdvancedLabs::class)->name('labs.index');
        Route::get('/runs/{run}/code', RunCodeExportController::class)->name('runs.export-code');
        Route::get('/history', RunHistory::class)->name('history.index');
        Route::get('/history/{run}', [RunDetailController::class, 'show'])->name('history.show');
        Route::post('/history/{run}/share', [RunDetailController::class, 'createShare'])->name('history.share.store');
        Route::delete('/share/{shareLink}', [RunDetailController::class, 'revokeShare'])->name('share.revoke');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/two-factor', [ProfileController::class, 'enableTwoFactor'])->name('profile.two-factor.enable');
    Route::post('/profile/two-factor/confirm', [ProfileController::class, 'confirmTwoFactor'])->name('profile.two-factor.confirm');
    Route::post('/profile/two-factor/recovery-codes', [ProfileController::class, 'regenerateRecoveryCodes'])->name('profile.two-factor.recovery-codes');
    Route::delete('/profile/two-factor', [ProfileController::class, 'disableTwoFactor'])->name('profile.two-factor.disable');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
