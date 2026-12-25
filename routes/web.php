<?php

use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\SiteContentController as AdminSiteContentController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AssistantCaseController;
use App\Http\Controllers\ClinicalSnippetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorCaseController;
use App\Http\Controllers\DoctorWorkspaceController;
use App\Http\Controllers\MedicalCaseController;
use App\Http\Controllers\MedicalGuideController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PatientOnboardingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\SeoFilesController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Localized Medical Consultation & Patient Onboarding Routes
|--------------------------------------------------------------------------
*/

// SEO XML Sitemap & Dynamic Tenant Crawler Files
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SeoFilesController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [SeoFilesController::class, 'llms'])->name('seo.llms');

// Public QR Report Verification (Strictly Non-PHI Metadata Only, Throttled)
Route::get('/verify/{token}', [ReportVerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('reports.verify');

// PayPal Capture Return (locale-aware via query parameter)
Route::get('/payment/paypal/return', [PaymentController::class, 'paypalReturn'])
    ->name('payment.paypal.return');

// Language Switcher Redirect Helper
Route::get('/locale/{locale}', function (string $locale) {
    $safeLocale = in_array($locale, ['fr', 'en', 'ar'], true) ? $locale : 'fr';
    session(['locale' => $safeLocale]);

    return redirect()->back();
})->name('locale.switch');

// Default Locale: French (/ and /fr alias, plus /fr/articles and /fr/guides)
Route::redirect('/fr', '/')->name('home.fr.alias');
Route::redirect('/articles', '/fr/articles')->name('articles.fr.alias');
Route::redirect('/guides', '/fr/guides')->name('guides.fr.alias');
Route::redirect('/faq-medicale', '/fr/guides')->name('faq-medicale.alias');
Route::middleware('set.locale:fr')->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home.fr');
    Route::get('/fr/articles', [ArticleController::class, 'index'])->name('articles.index.fr');
    Route::get('/fr/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show.fr');
    Route::get('/fr/guides', [MedicalGuideController::class, 'index'])->name('guides.index.fr');
    Route::get('/fr/guides/{slug}', [MedicalGuideController::class, 'show'])->name('guides.show.fr');
    Route::post('/open-file', [PatientOnboardingController::class, 'store'])->name('open-file.fr');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success.fr');
    Route::get('/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel.fr');
});

// Alternate Locale: English (/en, /en/articles, /en/guides)
Route::prefix('en')->middleware('set.locale:en')->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home.en');
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index.en');
    Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show.en');
    Route::get('/guides', [MedicalGuideController::class, 'index'])->name('guides.index.en');
    Route::get('/guides/{slug}', [MedicalGuideController::class, 'show'])->name('guides.show.en');
    Route::post('/open-file', [PatientOnboardingController::class, 'store'])->name('open-file.en');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success.en');
    Route::get('/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel.en');
});

// Alternate Locale: Arabic RTL (/ar, /ar/articles, /ar/guides)
Route::prefix('ar')->middleware('set.locale:ar')->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home.ar');
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index.ar');
    Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show.ar');
    Route::get('/guides', [MedicalGuideController::class, 'index'])->name('guides.index.ar');
    Route::get('/guides/{slug}', [MedicalGuideController::class, 'show'])->name('guides.show.ar');
    Route::post('/open-file', [PatientOnboardingController::class, 'store'])->name('open-file.ar');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success.ar');
    Route::get('/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel.ar');
});

// Authenticated Consultation Eligibility & Fees View (never exposed publicly to guests)
Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/pricing', [PricingController::class, 'index'])->name('pricing');
    Route::get('/plans', [PricingController::class, 'index'])->name('plans');
});

// Patient Portal (/dashboard)
Route::middleware(['auth', 'verified', 'role:patient,doctor,admin'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/cases/create', [MedicalCaseController::class, 'create'])->name('cases.create');
    Route::post('/dashboard/cases', [MedicalCaseController::class, 'store'])->name('cases.store');
    Route::post('/dashboard/drafts', [MedicalCaseController::class, 'storeDraft'])->name('cases.draft.store');
    Route::patch('/dashboard/cases/{case}', [MedicalCaseController::class, 'updateDraft'])->name('cases.draft.update');
    Route::post('/dashboard/cases/{case}/triage', [MedicalCaseController::class, 'submitTriage'])->name('cases.triage.submit');
    Route::post('/dashboard/cases/{case}/checkout', [PaymentController::class, 'checkoutCase'])->name('cases.checkout');
    Route::post('/dashboard/drafts/{case}/submit', [MedicalCaseController::class, 'submitDraft'])->name('cases.draft.submit');
    Route::delete('/dashboard/drafts/{case}', [MedicalCaseController::class, 'destroyDraft'])->name('cases.draft.destroy');
    Route::post('/dashboard/notifications/read', [MedicalCaseController::class, 'markNotificationsRead'])->name('notifications.read');
});

// Private Medical File Stream (Authorized Owner or Doctor Only — Never Publicly Exposed)
Route::middleware(['auth', 'verified'])->get('/cases/{case}/download/{type}', [MedicalCaseController::class, 'download'])
    ->whereIn('type', ['dicom', 'report'])
    ->name('cases.download');

// Assistant Clinical Intake Workspace (scoped pre-screening only — no medical reports/unlocks)
Route::prefix('assistant')->name('assistant.')->middleware(['auth', 'verified', 'role:assistant,doctor,admin'])->group(function (): void {
    Route::get('/cases', [AssistantCaseController::class, 'index'])->name('cases.index');
    Route::get('/cases/{case}', [AssistantCaseController::class, 'show'])->name('cases.show');
    Route::post('/cases/{case}/intake', [AssistantCaseController::class, 'updateIntake'])->name('cases.intake');
});

// Doctor & Admin Evaluation + Triage Workspace
Route::prefix('doctor')->name('doctor.')->middleware(['auth', 'verified', 'role:doctor,admin'])->group(function (): void {
    Route::get('/cases', [DoctorCaseController::class, 'index'])->name('cases.index');
    Route::get('/cases/{case}', [DoctorCaseController::class, 'show'])->name('cases.show');
    Route::post('/cases/{case}/triage', [DoctorCaseController::class, 'triage'])->name('cases.triage');
    Route::patch('/cases/{case}', [DoctorCaseController::class, 'update'])->name('cases.update');

    // Split-Screen Second-Opinion Workspace, Private Inline Files, Draft Auto-Save & Snippets
    Route::get('/dossiers/{dossier}/workspace', [DoctorWorkspaceController::class, 'workspace'])->name('dossiers.workspace');
    Route::get('/dossiers/{dossier}/files/{file}', [DoctorWorkspaceController::class, 'streamFile'])->name('dossiers.files');
    Route::patch('/reports/{report}/draft', [DoctorWorkspaceController::class, 'saveDraft'])->name('reports.draft');
    Route::post('/reports/{report}/sign', [DoctorWorkspaceController::class, 'signAndLock'])->name('reports.sign');

    Route::get('/snippets', [ClinicalSnippetController::class, 'index'])->name('snippets.index');
    Route::post('/snippets', [ClinicalSnippetController::class, 'store'])->name('snippets.store');
    Route::delete('/snippets/{snippet}', [ClinicalSnippetController::class, 'destroy'])->name('snippets.destroy');
});

// Admin CMS Content & Medical Articles Manager (Doctor/Admin Only via EnsureUserIsAdmin)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'admin'])->group(function (): void {
    Route::get('/content', [AdminSiteContentController::class, 'edit'])->name('content.edit');
    Route::put('/content', [AdminSiteContentController::class, 'update'])->name('content.update');

    Route::get('/posts', [AdminPostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create', [AdminPostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [AdminPostController::class, 'store'])->name('posts.store');
    Route::get('/posts/{post}/edit', [AdminPostController::class, 'edit'])->name('posts.edit');
    Route::put('/posts/{post}', [AdminPostController::class, 'update'])->name('posts.update');
    Route::patch('/posts/{post}/toggle-publish', [AdminPostController::class, 'togglePublish'])->name('posts.toggle');
    Route::delete('/posts/{post}', [AdminPostController::class, 'destroy'])->name('posts.destroy');

    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');

    Route::get('/staff', [AdminStaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{staff}', [AdminStaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [AdminStaffController::class, 'destroy'])->name('staff.destroy');
});

// Platform SaaS Admin Dashboard (Platform Admin Only — Zero Commission Management)
Route::prefix('admin-platform')->name('platform.admin.')->middleware(['auth', 'verified', 'platform.admin'])->group(function (): void {
    Route::get('/', [PlatformAdminController::class, 'index'])->name('index');
    Route::get('/doctors/create', [PlatformAdminController::class, 'create'])->name('doctors.create');
    Route::post('/doctors', [PlatformAdminController::class, 'store'])->name('doctors.store');
    Route::get('/doctors/{doctor}/edit', [PlatformAdminController::class, 'edit'])->name('doctors.edit');
    Route::put('/doctors/{doctor}', [PlatformAdminController::class, 'update'])->name('doctors.update');
    Route::patch('/doctors/{doctor}/toggle-active', [PlatformAdminController::class, 'toggleActive'])->name('doctors.toggle');
    Route::patch('/doctors/{doctor}/status', [PlatformAdminController::class, 'updateStatus'])->name('doctors.status');
    Route::post('/doctors/{doctor}/subscriptions', [PlatformAdminController::class, 'storeSubscription'])->name('doctors.subscriptions.store');
});

// Profile Routes (Breeze)
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Server-Verified Payment Webhooks (CSRF-exempt in bootstrap/app.php)
Route::post('/webhooks/chargily', [PaymentController::class, 'chargilyWebhook'])->name('webhooks.chargily');
Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook'])->name('webhooks.stripe');
Route::post('/webhooks/paypal', [PaymentController::class, 'paypalWebhook'])->name('webhooks.paypal');

require __DIR__.'/auth.php';
