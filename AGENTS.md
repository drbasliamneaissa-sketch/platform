# AGENTS.md — Repository Rules & Engineering Guide

> **Single Source of Truth for AI Coding Agents**
> Every AI agent operating in `draissabaslimane-platform` MUST read and follow this document before inspecting, modifying, or creating any file.

---

## 1. Repository Analysis & Verified Stack

### 1.1 Technology Stack & Versions
- **Backend Framework:** Laravel 12 (`laravel/framework: ^12.0`, `composer.json`) with Laravel Breeze (`laravel/breeze: *`, dev)
- **Runtime Language:** PHP `^8.2` (running locally on PHP `8.2.12`)
- **PDF & QR Generation:** `mpdf/mpdf` (`v8.3.2`, Arabic RTL shaping via `dejavusans`) and `simplesoftwareio/simple-qrcode` (`4.2.0`, SVG Base64 — note: flagged abandoned upstream in favor of `defectivecode/qrcode`)
- **Frontend Templating:** Laravel Blade (`resources/views/**/*.blade.php`) + Alpine.js (`alpinejs: ^3.4.2`)
- **CSS Framework:** Tailwind CSS v4 (`tailwindcss: ^4.3.5`, `@tailwindcss/vite: ^4.0.0`, `@tailwindcss/forms: ^0.5.2`) configured in `resources/css/app.css` with runtime `--brand` CSS variable override
- **Asset Bundler & JS:** Vite (`vite: ^7.0.7`, `laravel-vite-plugin: ^2.0.0`) + Axios (`axios: ^1.11.0`)
- **Database & ORM:** SQLite (`database/database.sqlite`, `DB_CONNECTION=sqlite` default in `.env`) using Laravel Eloquent ORM and schema migrations (`database/migrations/`); MySQL/MariaDB supported for production shared hosting
- **HTTP Client & External APIs:** Laravel `Illuminate\Support\Facades\Http` + `App\Contracts\BillingService` integrating:
  - **Chargily Pay V2** (`ChargilyBillingService` — DZD checkouts & HMAC webhooks resolved per tenant secret)
  - **Stripe Checkout REST API** (`StripeBillingService` — EUR / USD checkouts & signed webhooks resolved per tenant secret)
  - **PayPal REST API v2** (`PaymentController` — OAuth 2.0 + Orders v2 CAPTURE & webhook verification)
- **Testing & Code Style:** PHPUnit (`phpunit/phpunit: ^11.5.50`), Laravel Pint (`laravel/pint: ^1.24`), Mockery (`mockery/mockery: ^1.6`)

### 1.2 Entry Points, Commands & Build Scripts
- **HTTP Entry Point:** `public/index.php` -> bootstraps `bootstrap/app.php` -> `IdentifyDoctor` (prepended to `web`) -> `SetLocale:session` -> dispatches `routes/web.php` and `routes/auth.php`
- **Autoloaded Helper:** `app/helpers.php` (defines `currentDoctor(): ?Doctor`)
- **CLI & Scheduler Entry Point:** `artisan` + `routes/console.php` (`dossiers:purge-expired` scheduled daily); one-shot storage migration command `doctors:migrate-storage`
- **Frontend Entry Points:** `resources/css/app.css` and `resources/js/app.js` bundled via `vite.config.js` into `public/build/`
- **Composer Scripts (`composer.json`):** `composer run setup`, `composer run dev`, `composer run test`
- **NPM Scripts (`package.json`):** `npm run dev`, `npm run build`

### 1.3 Existing Database Tables (22 migrations in `database/migrations/`)
- **Multi-Tenancy & Platform SaaS:**
  - `doctors` (`slug` unique, `full_name`, `full_name_ar`, `specialty`, `specialty_ar`, `specialties` JSON, `intake_topics` JSON, `order_number`, `clinic_name`, `clinic_city`, `clinic_country`, `email`, `phone`, `whatsapp_url`, `same_as` JSON, `alumni_of` JSON, `signature_path`, `photo_path`, `brand_color`, `locales_allowed` JSON, `purge_days`, `default_sla_hours`, `subscription_status`, `subscription_ends_at`, `is_active`, `onboarded_at`, plus encrypted/hidden `chargily_*`, `stripe_*`, `paypal_*` credentials)
  - `platform_subscriptions` (`doctor_id` FK -> `doctors`, `plan_name`, `billing_cycle`, `amount` fixed SaaS fee, `currency`, `status`, `starts_at`, `ends_at`, `notes`) — **zero commission per patient dossier**
- **Auth & System (NOT globally scoped by `BelongsToDoctor`):**
  - `users` (`doctor_id` nullable FK -> `doctors`, `is_platform_admin` bool, `name`, `email`, `phone`, `role` [`patient`, `assistant`, `doctor`, `admin`], `locale`, `password`), `password_reset_tokens`, `sessions`
  - `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`
  - `subscriptions` (`user_id`, `plan_id`, `provider`, `provider_subscription_id`, `status`, `starts_at`, `ends_at`)
  - `dossier_purge_audits` (`medical_case_id`, `triage_status`, `payment_status`, `privacy_consent_at`, `triage_disclaimer_at`, `consent_version`, `purged_at`) — anonymized audit log
- **Tenant-Scoped Clinical & CMS Tables (`doctor_id` NOT NULL FK -> `doctors` + `BelongsToDoctor`):**
  - `plans` (composite unique `['doctor_id', 'slug']`, `name` JSON, `description` JSON, `price_dzd`, `price_eur`, `price_usd`, `billing_cycle`, `sla_hours`, `stripe_price_id`, `features` JSON, `is_active`)
  - `medical_cases` (`doctor_id`, `user_id`, `assigned_doctor_id` FK -> `users`, `plan_id`, `anatomical_region`, `patient_age`, `patient_gender`, `pain_duration`, `clinical_summary`, `patient_questions`, `dicom_archive_path`, `status`, `doctor_report_path`, `doctor_notes`, `payment_provider`, `payment_reference`, `paid_at`, `triaged_at`, `triage_note`, `assistant_notes`, `intake_verified_at`, `intake_verified_by`, `privacy_consent_at`, `triage_disclaimer_at`, `consent_version`, `consent_ip`, `triage_status`, `triage_reviewed_at`, `payment_status`, `files_purged_at`)
  - `medical_case_files` (`doctor_id`, `medical_case_id`, `original_name`, `file_path`, `mime_type`, `file_size`)
  - `medical_reports` (`doctor_id`, `dossier_id` unique, `doctor_user_id` FK -> `users`, `language`, `plain_summary`, `scan_verification`, `treatment_options`, `next_steps`, `local_doctor_questions`, `is_locked`, `verification_token` unique nullable, `pdf_path`, `signed_at`)
  - `clinical_snippets` (`doctor_id`, `doctor_user_id` FK -> `users`, `section`, `language`, `title`, `content`)
  - `site_contents` (composite unique `['doctor_id', 'section_key']`, `content_ar` JSON, `content_fr` JSON, `content_en` JSON, `updated_by`)
  - `posts` (`doctor_id`, `author_id`, `category`, `cover_image`, `title_{ar,fr,en}`, composite unique `['doctor_id', 'slug_{ar,fr,en}']`, `excerpt_{ar,fr,en}`, `body_{ar,fr,en}`, `is_published`, `published_at`)
  - `medical_guides` (`doctor_id`, `category`, composite unique `['doctor_id', 'slug_{ar,fr}']`, `title_{ar,fr}`, `direct_answer_{ar,fr}`, `body_{ar,fr}`, `meta_description_{ar,fr}`, `last_reviewed_at`, `is_published`)

> **Storage Separation Rule (`App\Services\DoctorStorage`):**
> - **Private medical files** (patient DICOM/PDF uploads and signed PDF reports) MUST always be stored on the `local` disk under `storage/app/private/doctors/{doctor_id}/cases/{case_id}/`, NEVER under `public/`.
> - **Private doctor signature PNG** lives at `storage/app/private/doctors/{doctor_id}/signature.png`.
> - **Public article cover images & doctor portraits** live on the `public` disk under `storage/app/public/doctors/{doctor_id}/posts/` and `storage/app/public/doctors/{doctor_id}/profile/`, symlinked via `php artisan storage:link`.

### 1.4 Environment & Configuration
- **Environment Files:** `.env` (gitignored secrets) and `.env.example` (template).
- **App & Locale Config:** `config/app.php` (`APP_URL`, `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=fr`).
- **Tenancy Config:** `config/tenancy.php` (`TENANCY_BASE_DOMAIN`, `DEFAULT_DOCTOR_SLUG`, `reserved_subdomains`).
- **Third-Party Gateway & Clinic/GEO Config:** `config/services.php` defines fallback credentials for the default tenant (`chargily`, `stripe`, `paypal`) and `medical_desk` metadata. Never read `env()` directly outside `config/`.

---

## 2. Architecture and Structure Rules

### 2.1 Directory Purpose & Boundaries
| Directory | Purpose & Permitted Contents |
| :--- | :--- |
| `app/Console/Commands/` | `PurgeExpiredDossiersCommand` (`dossiers:purge-expired`), `MigrateDoctorStorageCommand` (`doctors:migrate-storage`). |
| `app/Contracts/` | Service interfaces (`BillingService`). |
| `app/Http/Controllers/` | Thin HTTP controllers (public/SEO incl. `SeoFilesController`, onboarding, dashboard, cases, assistant intake, doctor cases, split-screen workspace, snippets, QR verification, payments, pricing, sitemap, `PlatformAdminController`, `Admin/{SiteContent,Post,Settings,Staff}Controller`, `Auth/*`). |
| `app/Http/Middleware/` | `IdentifyDoctor`, `SetLocale` (`fr`, `en`, `ar`), `EnsureUserHasRole` (`role`), `EnsureUserIsAdmin` (`admin`), `EnsureUserIsPlatformAdmin` (`platform.admin`). |
| `app/Models/` | `Doctor`, `PlatformSubscription`, `User`, `MedicalCase`, `MedicalCaseFile`, `MedicalReport`, `ClinicalSnippet`, `DossierPurgeAudit`, `Plan`, `Subscription`, `SiteContent`, `Post`, `MedicalGuide`. |
| `app/Models/Concerns/` | `BelongsToDoctor` Eloquent trait (global `'doctor'` scope, auto-fill `doctor_id`, `doctor()`, `scopeForDoctor()`). |
| `app/Notifications/` | `CaseEligibilityUpdated` (`database`, `mail`). |
| `app/Policies/` | `MedicalCasePolicy` enforcing owner + tenant-scoped staff authorization. |
| `app/Services/` | `DoctorStorage`, `DoctorProvisioningService`, `VerifiedReportPdfService`, plus `Billing/` (`BillingManager`, `ChargilyBillingService`, `StripeBillingService`). |
| `app/View/Components/` | Reusable Blade view components (`SchemaJsonLd` -> `<x-schema-jsonld />`). |
| `bootstrap/` | `bootstrap/app.php` (middleware aliases, `IdentifyDoctor` prepend, `SetLocale` append, CSRF exemptions) and `bootstrap/providers.php`. |
| `config/` | `app.php`, `services.php`, `tenancy.php`, etc. |
| `database/` | SQLite file, 22 migrations, factories (`UserFactory`, `DoctorFactory`), seeders (`DatabaseSeeder`, `DoctorSeeder`, `PlanSeeder`, `SiteContentSeeder`, `MedicalGuideSeeder`, `DemoWorkspaceSeeder`). |
| `docs/` | `TENANCY.md` (multi-tenant architecture, subscriptions, manual onboarding recipe). |
| `lang/` | Trilingual JSON translation dictionaries: `fr.json`, `en.json`, `ar.json`. |
| `public/` | Public web root: `index.php`, `.htaccess`, `favicon-32x32.png`, `favicon.ico`, `fonts/majallab.ttf`, `images/baslimane_aissa.jpeg`, `storage` symlink, and compiled `build/`. (`robots.txt` and `llms.txt` are served dynamically by `SeoFilesController`.) |
| `resources/css/` | Tailwind CSS v4 entry stylesheet (`app.css`) with `--brand` runtime CSS variable. |
| `resources/views/` | Blade templates including `admin-platform/`, `errors/tenant-unavailable`, `pdf/second-opinion`, `reports/verify`, `doctor/workspace`, `guides/`, `articles/`, `admin/`, `assistant/`, `dashboard`, `home`, `layouts/app`. |
| `routes/` | `web.php`, `auth.php`, `console.php`. |
| `tests/Feature/` | 18 PHPUnit feature test suites (**84 tests, 929 assertions**): Breeze auth/profile, `ConsultationPlatformTest`, `PortalAndBillingTest`, `AdminCmsAndArticlesTest`, `GeoAndGuidesTest`, `DoctorWorkspaceTest`, `VerifiedReportPdfAndQrTest`, `MultiTenantAuditFixesTest`, `DoctorProvisioningAndMultiSpecialtyTest`, `AuditRemediationTest`, `TenantSettingsAndStaffTest`, and `Step1`–`Step6` multi-tenant suites. |

### 2.2 Architectural Patterns & Layer Communication
1. **Multi-Tenant Resolution & Isolation:**
   - `IdentifyDoctor` runs prepended on `web` before route-model binding, resolving subdomain -> `Doctor::where('slug', ...)` (fallback to `baslimane`) and binding `currentDoctor`.
   - Inactive/suspended/expired tenants receive HTTP `503` (`errors/tenant-unavailable.blade.php`), except on `/verify/*`, `/admin-platform*`, `/webhooks/*`, `/login`, `/staff/login`, `/logout`, `/robots.txt`, `/llms.txt`, and `/up`.
   - `BelongsToDoctor` scopes all 8 tenant tables to `currentDoctor()->id`. Always use `forDoctor($doctor)` or `withoutGlobalScope('doctor')` explicitly for cross-tenant CLI/webhook/verification queries.
   - Note: `clinical_snippets.doctor_user_id` and `medical_reports.doctor_user_id` reference **`users.id`**, while `doctor_id` always references **`doctors.id`**.
2. **Account-First Clinical Flow, Consent, Split-Screen Workspace & Verified PDF:**
   - Public pages show fees transparently with no upfront payment button (`triage_status = 'triage_approved'` unlocks checkout).
   - Both `privacy_consent` (Law No. 18-07) and `triage_disclaimer` remain unchecked by default and enforced (`accepted`) server-side, logging timestamps, `consent_version`, and `consent_ip`.
   - Split-screen workspace (`/doctor/dossiers/{dossier}/workspace`) supports inline private image/PDF review, AR/FR report output toggle, debounced auto-save, reusable snippets, and sign & lock (`mpdf` bilingual PDF + embedded Base64 SVG QR + anti-copy signature overlay).
   - `GET /verify/{token}` (`throttle:30,1`, `noindex, nofollow`) reads issuing specialist metadata strictly from `doctors` without exposing PHI or PDF links, even when the tenant subscription is suspended or expired.
3. **Zero-Commission Economic Model:**
   - Patient consultation fees credit 100% directly to the matched doctor via their encrypted gateway keys (`chargily_*`, `stripe_*`, `paypal_*`).
   - Fixed SaaS subscriptions (`platform_subscriptions`) and 1-click multi-specialty doctor onboarding/editing (`DoctorProvisioningService`, seeding all 7 `SiteContent::SECTION_KEYS` neutrally) are managed manually inside `/admin-platform` (`platform.admin` middleware, `users.is_platform_admin === true`).
   - Tenant self-service administration lives under `/admin/*` (`admin` middleware, strictly isolated to `currentDoctor()`): `/admin/content`, `/admin/posts`, `/admin/staff` (`StaffController` — blocks cross-tenant/platform-admin edits and self-delete/demotion), and `/admin/settings` (`SettingsController` — identity, branding, `locales_allowed`, SLA, `purge_days`, portrait/private signature via `DoctorStorage`, and blank-preserving encrypted gateway keys; forbids `slug`, `is_active`, `subscription_*`, `onboarded_at`, and `is_platform_admin`).
   - `SetLocale` and the header globe dropdown enforce `doctors.locales_allowed`; `SchemaJsonLd` emits `medicalSpecialty` from `doctors.specialtiesList()`; `PageController` uses `doctors.intakeTopics()` and displays per-plan `sla_hours` badges.
   - `User::hasActiveSubscription(?Doctor $doctor = null)` scopes active subscriptions to the target tenant via `whereHas('plan', fn ($q) => $q->forDoctor($doctorId))`, and `MedicalCaseController::submitDraft()` always enforces both Law 18-07 consents even when subscribed.
   - Non-default tenants never fall back to Dr. Baslimane's `<title>`, meta description, footer copyright, contact links, `robots.txt`, or `llms.txt`.

---

## 3. Naming Conventions

- **Directories:** lowercase (`resources/views/admin-platform/`, `docs/`), Laravel PSR-4 PascalCase under `app/`.
- **PHP Classes & Files:** `PascalCase` (`DoctorStorage.php`, `VerifiedReportPdfService.php`, `PlatformAdminController.php`).
- **PHP Methods & Variables:** `camelCase`; class constants `UPPER_SNAKE_CASE`.
- **Foreign Keys:** `doctor_id` strictly denotes tenant (`doctors.id`); `doctor_user_id` / `assigned_doctor_id` denote staff user (`users.id`).
- **Routes & Route Names:** lowercase kebab/dot-separated with locale suffix where localized (`home.fr`, `guides.show.ar`, `reports.verify`, `platform.admin.index`).
- **Translation Keys (`lang/*.json`):** lowercase `snake_case` grouped by prefix (`seo_*`, `nav_*`, `hero_*`, `workspace_*`, `verify_*`, `admin_settings_*`, `admin_staff_*`, etc.). Every key MUST exist across `fr.json`, `en.json`, and `ar.json` (**458 keys** each).
- **UI Iconography:** Monochrome inline SVG icons only. **No emojis** in clinical UI templates.
- **Formatting:** UTF-8, LF line endings, 4 spaces, enforced via `./vendor/bin/pint`.

---

## 4. Forbidden Actions

1. **Do NOT implement commissions, percentage splits, or per-dossier platform fees** on patient consultation payments.
2. **Do NOT replace core stack technologies** or install new Composer/npm packages without explicit approval.
3. **Do NOT trust client-submitted prices or process unverified webhooks.**
4. **Do NOT expose `.env` secrets or read `env()` outside `config/`.** Never expose encrypted `doctors.*` payment columns in JSON/Blade.
5. **Do NOT build storage paths without `doctor_id`** (always use `DoctorStorage`), and **never** store medical files or doctor signatures in `public/`.
6. **Do NOT block `/verify/{token}`** when a tenant subscription is suspended/expired, and **never** expose patient full name, clinical text, or PDF download links on `/verify/{token}`.
7. **Do NOT bypass consent validation**, triage payment gating, `MedicalCasePolicy` tenant checks, or `platform.admin` middleware on `/admin-platform`.
8. **Do NOT remove CSRF exemptions** for `/webhooks/{chargily,stripe,paypal}`.
9. **Do NOT use emojis** in clinical UI templates.
10. **Do NOT fabricate test results** or claim unverified checks passed.

---

## 5. Development Standards

- Validate all inputs strictly (`Rule::in(...)`, `Rule::exists(...)->where('doctor_id', ...)`, `Rule::unique(...)->where('doctor_id', ...)`, `accepted`).
- Scope every tenant cache key with `doctor_{id}` (e.g., `site_content.doctor_{id}.{$key}`).
- Maintain RTL (`dir="rtl"` for `ar`), dark/light mode (`dr_theme`), `>= 20px` desktop body font size, and monochrome SVG icons.
- Read [docs/TENANCY.md](docs/TENANCY.md) for tenancy rules and manual Doctor #2 onboarding.

---

## 6. Mandatory AI Workflow

1. Read `AGENTS.md` (and `docs/TENANCY.md` for tenant changes) before acting.
2. Inspect existing code before proposing or editing.
3. Outline the plan for schema, legal, tenancy, or payment changes.
4. Implement clean, minimal, well-scoped changes.
5. Run checks: `php -l`, `./vendor/bin/pint --test`, `php artisan migrate:fresh --seed --force` (if schema changed), `npm run build` (if CSS/JS/Blade changed), and `php artisan test`.
6. Report only directly observed edits and command/test outputs.
7. Flag any manual deployment steps (wildcard DNS, cron `schedule:run`, rotating seeded passwords, uploading `signature.png`, rebuilding deploy zip).
