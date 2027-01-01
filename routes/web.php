<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\TwoFactorLoginController;
use App\Http\Controllers\SecuritySettingsController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserSettingsController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LibraryTransferController;
use App\Http\Controllers\MissingCoverController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\InvitationController as AdminInvitationController;
use App\Models\Book;
use Illuminate\Support\Facades\Route;

// Landing page
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('books.index');
    }
    // PROJECT_REPOSITORY set: this instance hosts the project's public landing page
    return view(config('app.project_repository') ? 'landing' : 'welcome');
})->name('welcome');

Route::get('/sitemap.xml', function () {
    abort_unless(config('app.project_repository'), 404);

    return response()->view('sitemap')->header('Content-Type', 'application/xml');
})->name('sitemap');

Route::get('/robots.txt', function () {
    abort_unless(config('app.project_repository'), 404);

    return response("User-agent: *\nAllow: /\n\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n")
        ->header('Content-Type', 'text/plain; charset=utf-8');
})->name('robots');

// Short project description for AI assistants (llmstxt.org), always in English
Route::get('/llms.txt', function () {
    abort_unless(config('app.project_repository'), 404);

    return response()->view('llms')->header('Content-Type', 'text/plain; charset=utf-8');
})->name('llms');

// Legal notice, privacy policy and terms of use (public once published under Admin → System Settings)
Route::get('/impressum', [LegalController::class, 'imprint'])->name('legal.imprint');
Route::get('/datenschutz', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/nutzungsbedingungen', [LegalController::class, 'terms'])->name('legal.terms');

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.submit')->middleware('throttle:register');

    // Request an invitation (registration mode "invitation")
    Route::get('/invitation', [InvitationController::class, 'create'])->name('invitations.request');
    Route::post('/invitation', [InvitationController::class, 'store'])->name('invitations.request.submit')->middleware('throttle:invitation-request');

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit')->middleware('throttle:login');

    // Magic Link (Standard Abschnitt 11): nur verfügbar, wenn SMTP konfiguriert ist
    Route::get('/login/magic', [MagicLinkController::class, 'showRequestForm'])->name('login.magic');
    Route::post('/login/magic', [MagicLinkController::class, 'send'])->name('login.magic.send')->middleware('throttle:login');
    Route::get('/login/magic/{token}', [MagicLinkController::class, 'confirm'])->name('login.magic.confirm')->middleware(['signed', 'throttle:login']);
    Route::post('/login/magic/consume', [MagicLinkController::class, 'consume'])->name('login.magic.consume')->middleware('throttle:login');

    // Zweiter Faktor nach korrektem Passwort (Standard Abschnitt 11: Passwort nur mit 2FA)
    Route::get('/two-factor-challenge', [TwoFactorLoginController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorLoginController::class, 'challenge'])->name('two-factor.challenge.submit')->middleware('throttle:login');
    Route::get('/two-factor-setup', [TwoFactorLoginController::class, 'showSetup'])->name('two-factor.setup');
    Route::post('/two-factor-setup', [TwoFactorLoginController::class, 'setup'])->name('two-factor.setup.submit')->middleware('throttle:login');
});

// Links from mails: confirm the address of a request, accept an invitation (also for members who are signed in)
Route::get('/invitation/confirm/{token}', [InvitationController::class, 'showConfirm'])->name('invitations.confirm')->middleware('throttle:verify-email');
Route::post('/invitation/confirm/{token}', [InvitationController::class, 'confirm'])->name('invitations.confirm.submit')->middleware('throttle:verify-email');
Route::get('/invitation/{token}', [InvitationController::class, 'accept'])->name('invitations.accept')->middleware('throttle:verify-email');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// E-Mail-Adresse bestätigen. Der Link aus der Mail geht ohne Anmeldung, auch auf einem anderen Gerät.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verify', [EmailVerificationController::class, 'resend'])->name('verification.resend')->middleware('throttle:verify-email');
});
Route::get('/email/confirm', [EmailVerificationController::class, 'show'])->name('verification.confirm')->middleware('throttle:verify-email');
Route::post('/email/confirm', [EmailVerificationController::class, 'confirm'])->name('verification.confirm.submit')->middleware('throttle:verify-email');

// Protected routes
Route::middleware(['auth', 'verified'])->group(function () {
    // CRITICAL: Cover routes MUST be first to avoid being caught by destroy route
    Route::delete('/books/{book}/delete-cover', [BookController::class, 'deleteCover'])->name('books.delete-cover')->where('book', Book::ROUTE_PATTERN);
    Route::post('/books/{book}/covers', [BookController::class, 'uploadCover'])->name('books.covers.upload')->where('book', Book::ROUTE_PATTERN);
    Route::delete('/books/{book}/covers/{cover}', [BookController::class, 'deleteSingleCover'])->name('books.covers.delete')->where(['book' => Book::ROUTE_PATTERN, 'cover' => '[0-9]+']);
    Route::patch('/books/{book}/covers/{cover}/primary', [BookController::class, 'setPrimaryCover'])->name('books.covers.primary')->where(['book' => Book::ROUTE_PATTERN, 'cover' => '[0-9]+']);

    // Books routes - specific routes MUST come before resource routes
    Route::post('/books/scrape-amazon', [BookController::class, 'scrapeAmazon'])->name('books.scrape-amazon');
    Route::post('/books/store-from-api', [BookController::class, 'storeFromApi'])->name('books.store-from-api');
    Route::post('/books/bulk-delete', [BookController::class, 'bulkDelete'])->name('books.bulk-delete');
    Route::post('/books/bulk-add-tags', [BookController::class, 'bulkAddTags'])->name('books.bulk-add-tags');
    Route::post('/books/bulk-remove-tag', [BookController::class, 'bulkRemoveTag'])->name('books.bulk-remove-tag');
    Route::get('/series/{series}', [BookController::class, 'showSeries'])->name('books.series');

    // Book view mode toggle
    Route::post('/books/toggle-view-mode', [BookController::class, 'toggleViewMode'])->name('books.toggle-view-mode');
    Route::post('/books/update-column-settings', [BookController::class, 'updateColumnSettings'])->name('books.update-column-settings');

    // Book-specific routes with numeric ID constraint
    Route::patch('/books/{book}/progress', [BookController::class, 'updateProgress'])->name('books.progress')->where('book', Book::ROUTE_PATTERN);
    Route::patch('/books/{book}/status', [BookController::class, 'updateStatus'])->name('books.status')->where('book', Book::ROUTE_PATTERN);
    Route::patch('/books/{book}/rating', [BookController::class, 'updateRating'])->name('books.update-rating')->where('book', Book::ROUTE_PATTERN);
    Route::delete('/books/{book}/progress/{entry}', [BookController::class, 'deleteProgressEntry'])->name('books.progress.delete')->where(['book' => Book::ROUTE_PATTERN, 'entry' => '[0-9]+']);
    Route::get('/books/{book}/fetch-api-data', [BookController::class, 'fetchApiData'])->name('books.fetch-api-data')->where('book', Book::ROUTE_PATTERN);
    Route::post('/books/{book}/refresh-from-api', [BookController::class, 'refreshFromApi'])->name('books.refresh-from-api')->where('book', Book::ROUTE_PATTERN);

    // Resource route MUST come AFTER all specific routes to avoid conflicts
    Route::resource('books', BookController::class)->where(['book' => Book::ROUTE_PATTERN])->except(['destroy']);

    // Define destroy route explicitly AFTER cover route to ensure proper ordering
    Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy')->where('book', Book::ROUTE_PATTERN);

    // Find missing covers, one book at a time. store() needs no limit: it only downloads what next() offered.
    Route::get('/covers/missing', [MissingCoverController::class, 'index'])->name('covers.missing');
    Route::get('/covers/missing/next', [MissingCoverController::class, 'next'])->name('covers.missing.next')->middleware('throttle:external-api');
    Route::post('/covers/missing', [MissingCoverController::class, 'store'])->name('covers.missing.store');

    // Tags routes
    Route::resource('tags', TagController::class);
    Route::post('/tags/{tag}/books/{book}', [TagController::class, 'addBook'])->name('tags.add-book');
    Route::delete('/tags/{tag}/books/{book}', [TagController::class, 'removeBook'])->name('tags.remove-book');

    // User settings routes
    Route::get('/settings', [UserSettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [UserSettingsController::class, 'update'])->name('settings.update');
    Route::delete('/settings/account', [UserSettingsController::class, 'destroy'])->name('settings.account.destroy')->middleware('throttle:login');

    // Passwort bestätigen (Ziel der Middleware password.confirm, z. B. für Passkey-Verwaltung)
    Route::get('/confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])->name('password.confirm.submit')->middleware('throttle:login');

    // Anmeldung & Sicherheit: Passkeys (Routen aus laravel/passkeys) und 2FA
    Route::middleware('password.confirm')->prefix('settings/security')->name('settings.')->group(function () {
        Route::get('/', [SecuritySettingsController::class, 'show'])->name('security');
        Route::post('/two-factor', [SecuritySettingsController::class, 'startTwoFactor'])->name('two-factor.start');
        Route::post('/two-factor/confirm', [SecuritySettingsController::class, 'confirmTwoFactor'])->name('two-factor.confirm');
        Route::post('/two-factor/recovery-codes', [SecuritySettingsController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery-codes');
        Route::delete('/two-factor', [SecuritySettingsController::class, 'disableTwoFactor'])->name('two-factor.disable');
    });

    // Import routes
    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import/upload', [ImportController::class, 'upload'])->name('import.upload')->middleware('throttle:expensive');
    Route::post('/import/execute', [ImportController::class, 'execute'])->name('import.execute')->middleware('throttle:expensive');
    Route::post('/import/cancel', [ImportController::class, 'cancel'])->name('import.cancel');
    Route::get('/import/history', [ImportController::class, 'history'])->name('import.history');
    Route::get('/import/result/{importHistory}', [ImportController::class, 'result'])->name('import.result');
    Route::delete('/import/{importHistory}', [ImportController::class, 'destroy'])->name('import.destroy');

    // Library export/import routes
    Route::get('/library/export', [LibraryTransferController::class, 'export'])->name('library.export')->middleware('throttle:expensive');
    Route::get('/library/import', [LibraryTransferController::class, 'showImportForm'])->name('library.import');
    Route::post('/library/import/upload', [LibraryTransferController::class, 'upload'])->name('library.import.upload')->middleware('throttle:expensive');
    Route::post('/library/import/execute', [LibraryTransferController::class, 'execute'])->name('library.import.execute')->middleware('throttle:expensive');
    Route::post('/library/import/cancel', [LibraryTransferController::class, 'cancel'])->name('library.import.cancel');
    Route::get('/library/import/result/{importHistory}', [LibraryTransferController::class, 'result'])->name('library.import.result');

    // Reading Challenge routes
    Route::get('/challenge', [App\Http\Controllers\ReadingChallengeController::class, 'index'])->name('challenge.index');
    Route::post('/challenge', [App\Http\Controllers\ReadingChallengeController::class, 'store'])->name('challenge.store');
    Route::patch('/challenge/{challenge}', [App\Http\Controllers\ReadingChallengeController::class, 'update'])->name('challenge.update');
    Route::delete('/challenge/{challenge}', [App\Http\Controllers\ReadingChallengeController::class, 'destroy'])->name('challenge.destroy');

    // Statistics route
    Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');

    // Family routes
    Route::get('/family', [FamilyController::class, 'index'])->name('family.index');
    Route::get('/family/create', [FamilyController::class, 'create'])->name('family.create');
    Route::post('/family', [FamilyController::class, 'store'])->name('family.store');
    Route::get('/family/join', [FamilyController::class, 'showJoinForm'])->name('family.join');
    Route::post('/family/join', [FamilyController::class, 'join'])->name('family.join.submit');
    Route::post('/family/leave', [FamilyController::class, 'leave'])->name('family.leave');
    Route::delete('/family', [FamilyController::class, 'destroy'])->name('family.destroy');
    Route::post('/family/regenerate-code', [FamilyController::class, 'regenerateCode'])->name('family.regenerate-code');
    Route::post('/family/invitations', [FamilyController::class, 'invite'])->name('family.invitations.store');
    Route::delete('/family/invitations/{invitation}', [FamilyController::class, 'withdrawInvitation'])->name('family.invitations.destroy');
});

// Admin routes
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
    Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::patch('/users/{user}/toggle-admin', [AdminController::class, 'toggleAdmin'])->name('users.toggle-admin');
    Route::patch('/users/{user}/reset-two-factor', [AdminController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');

    Route::get('/invitations', [AdminInvitationController::class, 'index'])->name('invitations');
    Route::post('/invitations/{invitation}/invite', [AdminInvitationController::class, 'invite'])->name('invitations.invite');
    Route::post('/invitations/{invitation}/reject', [AdminInvitationController::class, 'reject'])->name('invitations.reject');
    Route::delete('/invitations/{invitation}', [AdminInvitationController::class, 'destroy'])->name('invitations.destroy');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::patch('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    Route::patch('/settings/legal', [AdminController::class, 'updateLegal'])->name('settings.legal');
    Route::patch('/settings/mail', [AdminController::class, 'updateMail'])->name('settings.mail');
    Route::post('/settings/mail/test', [AdminController::class, 'testMail'])->name('settings.mail.test')->middleware('throttle:expensive');
    Route::patch('/settings/api-keys', [AdminController::class, 'updateApiKeys'])->name('settings.api-keys');
    Route::post('/settings/api-keys/test-google', [AdminController::class, 'testGoogleBooks'])->name('settings.api-keys.test-google')->middleware('throttle:expensive');
});

// Backward compatibility: Redirect old locale-prefixed URLs to non-prefixed versions
// This handles browser cache issues where old URLs like /de/login are still cached
Route::redirect('/{locale}', '/', 301)->where('locale', 'de|en|fr|it|es|pl');
Route::redirect('/{locale}/{path}', '/{path}', 301)
    ->where('locale', 'de|en|fr|it|es|pl')
    ->where('path', '.*');
