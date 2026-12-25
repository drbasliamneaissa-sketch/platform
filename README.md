# Dr. Aissa Baslimane — Remote Orthopedic & PMR Second Opinion Platform

A multilingual (**French**, **Arabic RTL**, **English**), Account-First medical consultation platform, encrypted patient portal, clinical CMS, and GEO-ready Q&A knowledge base built with **Laravel 12**, **Blade**, **Tailwind CSS v4**, and **Vite 7** for **Dr. Aissa Baslimane** (Orthopedics, Spine & Physical Medicine & Rehabilitation — El Guerrara, Ghardaia, Algeria).

---

## Core Capabilities

- **Public Fee Transparency & Account-First Triage Flow:**
  - Landing pages (`/` FR, `/ar` AR RTL, `/en` EN) display consultation fees (`5,000 DZD` / `€75` / `$79`, `7,000 DZD` / `€120` / `$129`, `12,000 DZD` / `€230` / `$249`) alongside Dr. Baslimane's verified credentials and a clear notice: *No upfront payment required. Payment unlocks only after clinical triage confirms your dossier is complete and within specialty.*
  - Full-bleed vertical portrait doctor card (`md:col-span-5` / `md:col-span-7`) mirrored automatically between RTL and LTR.
  - Zero upfront checkout buttons or payment gateways on public pages; patients open their private dossier via `POST /{locale}/open-file`.
- **Encrypted Patient Medical Vault (`/dashboard`) & Law 18-07 Consent Logging:**
  - Non-emergency alert banner and **two unchecked-by-default required checkboxes** (`privacy_consent` — Law No. 18-07 & 7-day auto-deletion notice; `triage_disclaimer` — preliminary triage non-diagnosis & non-emergency declaration) enforced on both frontend (Alpine.js disabled submit gate) and backend (`accepted` validation).
  - Automatically logs `privacy_consent_at`, `triage_disclaimer_at`, `consent_version` (`v1.0`), and `consent_ip` on dossier creation/submission.
  - Private medical file storage (`storage/app/private/cases/{case_id}/` via `local` disk) for `.zip` DICOM archives, `.pdf`, `.jpg`, `.png` (max 100 MB) — never exposed under `public/`.
  - `0%–100%` File Readiness progress bar, dynamic joint-specific preparation guides, and conditional payment unlock shown **only** when `triage_status === 'triage_approved'`.
- **Automated 7-Day Expired File Deletion (`dossiers:purge-expired`):**
  - Scheduled daily in [routes/console.php](routes/console.php) (`Schedule::command('dossiers:purge-expired')->daily()`).
  - Permanently deletes private files from rejected (`triage_rejected`) or approved-but-unpaid (`triage_approved` + `payment_status = 'unpaid'`) dossiers older than 7 days past `triage_reviewed_at`.
  - Records an anonymized audit row in `dossier_purge_audits` while scrubbing file paths, `consent_ip`, and `clinical_summary` on `medical_cases`.
- **Staff Workspaces & Dedicated Staff Login (`/staff/login`):**
  - **Automatic role-aware routing** on both `/login` and `/staff/login` (`doctor`/`admin` -> `/doctor/cases`, `assistant` -> `/assistant/cases`, `patient` -> `/dashboard`; `/staff/login` rejects patient credentials).
  - **Medical Assistant (`/assistant/cases`):** Scoped intake queue to verify DICOM/PDF readability or request clearer/missing scans (`documents_requested`) without access to physician approval or diagnostic PDF reports.
  - **Doctor & Admin (`/doctor/cases`, `/admin/*`):** Triage queue (**Accept Case & Unlock Consultation** -> `triage_approved` / **Decline / Refer to ER** -> `triage_rejected`), PDF report uploads (`completed`), Law 18-07 consent timestamp view, plus 5-tab monochrome-SVG navigation (`Clinical Dossiers`, `Site Content Editor`, `Articles & Guides`, `Staff`, `Settings`).
- **Tenant Self-Service Settings & Team (`/admin/settings`, `/admin/staff`):**
  - Strictly scoped to `currentDoctor()` (`admin` middleware; never exposes `/admin-platform` fields like `slug`, `is_active`, `subscription_*`, or `is_platform_admin`).
  - Practice identity, `brand_color`, `locales_allowed`, `default_sla_hours`, `purge_days`, portrait (`public/doctors/{id}/profile/`), private signature PNG (`local/doctors/{id}/signature.png`), and blank-preserving encrypted gateway credentials (never pre-filled in HTML).
  - Team CRUD (`assistant`, `doctor`, `admin`) with forced `is_platform_admin = false`, `403` isolation against other tenants/platform admins, and self-delete/self-demotion guards.
- **Dynamic Site Content & Trilingual Blog CMS (`/admin/content`, `/admin/posts`):**
  - Cached `SiteContent::getSection($key, $locale)` backing Hero, Credentials, Specialties (`01–04`), 3-Step Workflow, dynamic FAQs, Emergency notice, and Consultation Tiers synced to `plans`.
  - Trilingual articles manager (`posts`) with `ar`/`fr`/`en` tabs, unique slugs, cover image upload (`storage/app/public/posts`), publish toggle, and XSS-safe Markdown rendering (`Str::markdown` stripping HTML tags).
- **GEO (Generative Engine Optimization) & Bilingual SEO:**
  - Public Q&A Medical Guides (`GET /{locale}/guides` & `/{locale}/guides/{slug}`) backed by `medical_guides` (`knee`, `spine`, `shoulder`, `metabolic_joint`) with a highlighted **Direct Answer Box**, author E-E-A-T bio card, `last_reviewed_at`, non-emergency reminder, and QR-verified specialist review CTA.
  - Reusable `<x-schema-jsonld />` Blade component emitting `Physician`, `MedicalClinic` (`El Guerrara, Ghardaia, DZ`), `FAQPage`, and `MedicalWebPage` JSON-LD schemas.
  - Reciprocal `hreflang` tags, canonical URLs, OpenGraph tags, XML sitemap (`/sitemap.xml`), and dynamic per-tenant `/robots.txt` (`OAI-SearchBot`, `PerplexityBot`, `Google-Extended`) & `/llms.txt` served by `SeoFilesController`.
  - Minimalist clinical UI using monochrome inline SVG icons and zero emojis.
- **Multi-Gateway Server-Enforced Payments:**
  - **Chargily Pay v2** (`DZD` — Edahabia / CIB), **Stripe** (`EUR` / `USD`), and **PayPal REST API v2** (`USD` / `EUR`), with cryptographic webhook verification before transitioning eligible dossiers to `paid`.

---

## Clinical Case State Machine

```text
draft ──(consents + complete dossier)──► pending_triage
  ▲                                        │        │
  └─(assistant requests docs)──────────────┘        │
    [documents_requested]                           │
                                                    │
         ┌──(doctor rejects / ER)───────────────────┴───────────────────(doctor approves)──┐
         ▼                                                                                ▼
  triage_rejected                                                                  triage_approved
  (status: declined_er)                                                     (status: eligible_for_payment)
         │                                                                                │
         │                                                      ┌──(unpaid > 7d)──────────┴──(verified payment)──┐
         └──(> 7d)──► dossiers:purge-expired                    ▼                                                ▼
                      (files deleted + anonymized audit)  dossiers:purge-expired                                paid ──► in_review ──► completed
```

---

## Key Routes Overview

| Scope | Method & URI | Purpose |
| :--- | :--- | :--- |
| Public Landing | `GET /`, `GET /en`, `GET /ar` (`GET /fr` -> `/`) | Localized landing pages, fee transparency & SEO entry points |
| Medical Q&A Guides | `GET /{locale}/guides`, `GET /{locale}/guides/{slug}` | Bilingual GEO Q&A knowledge base (`/guides` & `/faq-medicale` -> `/fr/guides`) |
| Medical Articles | `GET /{locale}/articles`, `GET /{locale}/articles/{slug}` | Trilingual articles & patient guides with category filter |
| Patient Onboarding | `POST /open-file`, `POST /en/open-file`, `POST /ar/open-file` | Create patient account + initial `draft` case |
| Patient Portal | `GET /dashboard` | Medical vault, Law 18-07 consent gate, readiness bar, triage-gated payment |
| Dossier Actions | `POST /dashboard/drafts`, `PATCH /dashboard/cases/{case}`, `DELETE /dashboard/drafts/{case}` | Private uploads (consent required), edits, draft removal |
| Triage & Payment | `POST /dashboard/cases/{case}/triage`, `POST /dashboard/cases/{case}/checkout` | Submit dossier with consents / pay when `triage_approved` |
| Eligibility Fallback | `GET /pricing`, `GET /plans` (`auth`, `verified`) | Redirects unless user holds an approved unpaid case or active plan |
| Private Downloads | `GET /cases/{case}/download/{type}` (`dicom` \| `report`) | Streams private files only to owner, assistant, or doctor |
| Staff Login Portal | `GET /staff/login`, `POST /staff/login` | Dedicated login for `doctor`, `admin`, and `assistant` (rejects patients) |
| Assistant Workspace | `GET /assistant/cases`, `POST /assistant/cases/{case}/intake` | Scoped intake verification & document requests (`assistant`, `doctor`, `admin`) |
| Doctor Workspace | `GET /doctor/cases`, `GET /doctor/cases/{case}` | Triage queue, active reviews, consent timestamps, completed dossiers |
| Doctor Actions | `POST /doctor/cases/{case}/triage`, `PATCH /doctor/cases/{case}` | Approve/reject triage (`doctor`, `admin`) and upload PDF reports |
| Split-Screen Workspace | `GET /doctor/dossiers/{dossier}/workspace`, `PATCH /doctor/reports/{report}/draft`, `POST /doctor/reports/{report}/sign` | Inline imaging viewer, 5-section AR/FR report builder, auto-save, snippets, QR PDF sign & lock |
| QR Verification | `GET /verify/{token}` (`throttle:30,1`, `noindex`) | Public non-PHI authenticity verification from `doctors` (works even if suspended/expired) |
| Platform SaaS Admin | `GET /admin-platform`, `GET/POST /admin-platform/doctors/create`, `GET/PUT /admin-platform/doctors/{doctor}/edit`, `PATCH /admin-platform/doctors/{doctor}/*`, `POST /admin-platform/doctors/{doctor}/subscriptions` | 1-click multi-specialty doctor onboarding/editing, branding, encrypted payment keys, tenant toggles & manual fixed SaaS subscriptions (`platform.admin`, zero commission) |
| Admin CMS & Articles | `GET/PUT /admin/content`, `GET/POST/PUT/DELETE /admin/posts*` | Dynamic landing content editor & trilingual articles (`admin` middleware) |
| Tenant Settings & Staff | `GET/PUT /admin/settings`, `GET/POST/PUT/DELETE /admin/staff*` | Self-service practice settings, media, encrypted keys & tenant team (`admin` middleware) |
| Webhooks & SEO | `POST /webhooks/{chargily,stripe,paypal}`, `GET /sitemap.xml`, `GET /robots.txt`, `GET /llms.txt` | CSRF-exempt provider callbacks, XML hreflang sitemap & dynamic tenant crawler files |

---

## Technology Stack

- **Backend:** PHP `^8.2`, Laravel Framework `^12.0`, Laravel Breeze, Eloquent ORM, SQLite (default locally) / MySQL (shared hosting)
- **PDF & QR:** `mpdf/mpdf` (`v8.3.2`, Arabic RTL shaping via `dejavusans`), `simplesoftwareio/simple-qrcode` (`4.2.0`)
- **Frontend:** Blade SSR templates, Tailwind CSS `^4.3.5` (`@tailwindcss/vite`, `@tailwindcss/forms`, runtime `--brand` CSS variable), Alpine.js `^3.4.2`, Vite `^7.0.7`
- **Quality & Testing:** PHPUnit `^11.5.50` (**84 tests, 929 assertions**), Laravel Pint `^1.24`

---

## Project Structure

```text
app/
├── Console/Commands/PurgeExpiredDossiersCommand.php  # Daily retention purge (dossiers:purge-expired)
├── Console/Commands/MigrateDoctorStorageCommand.php  # Idempotent storage migration (doctors:migrate-storage)
├── Contracts/BillingService.php
├── helpers.php                                       # Global currentDoctor() tenant helper
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                          # SiteContentController, PostController, SettingsController, StaffController
│   │   ├── Auth/                           # AuthenticatedSessionController (+ /staff/login)
│   │   ├── PageController.php              # Localized landing pages & fee transparency
│   │   ├── PatientOnboardingController.php # Account-first POST /{locale}/open-file
│   │   ├── DashboardController.php         # Patient medical vault, readiness & triage lock
│   │   ├── MedicalCaseController.php       # Draft edits, consent validation, triage submit, downloads
│   │   ├── AssistantCaseController.php     # Scoped assistant intake & doc requests
│   │   ├── DoctorCaseController.php        # Triage queue, approval/rejection, PDF reports
│   │   ├── DoctorWorkspaceController.php   # Split-screen viewer, draft auto-save, sign & lock
│   │   ├── ClinicalSnippetController.php   # Reusable AR/FR clinical snippets CRUD
│   │   ├── ReportVerificationController.php# Public QR /verify/{token} (non-PHI)
│   │   ├── PlatformAdminController.php     # /admin-platform SaaS tenant & subscription manager
│   │   ├── ArticleController.php           # Trilingual medical articles
│   │   ├── MedicalGuideController.php      # Bilingual GEO Q&A guides
│   │   ├── PaymentController.php           # Triage-gated checkout & per-tenant webhooks
│   │   ├── PricingController.php           # Eligibility-gated fees fallback
│   │   ├── SeoFilesController.php          # Dynamic tenant /robots.txt & /llms.txt
│   │   └── SitemapController.php           # XML sitemap (home, articles, guides)
│   └── Middleware/                         # IdentifyDoctor, SetLocale, EnsureUserHasRole, EnsureUserIsAdmin, EnsureUserIsPlatformAdmin
├── Models/                                 # Doctor, PlatformSubscription, User, MedicalCase, MedicalCaseFile, MedicalReport, ClinicalSnippet, DossierPurgeAudit, Plan, Subscription, SiteContent, Post, MedicalGuide
│   └── Concerns/BelongsToDoctor.php        # Shared-DB global scope & doctor_id auto-fill
├── Notifications/CaseEligibilityUpdated.php
├── Policies/MedicalCasePolicy.php          # Owner + tenant-scoped staff authorization
├── Services/
│   ├── DoctorStorage.php                   # doctors/{doctor_id}/ private & public path guard
│   ├── DoctorProvisioningService.php       # Atomic 1-click multi-specialty doctor onboarding & defaults
│   ├── VerifiedReportPdfService.php        # mPDF RTL/LTR + embedded QR SVG + signature overlay
│   └── Billing/                            # BillingManager, ChargilyBillingService, StripeBillingService
└── View/Components/SchemaJsonLd.php        # Reusable <x-schema-jsonld /> structured data component
database/
├── migrations/                             # 22 migrations (incl. multi-specialty/SLA, doctors, platform_subscriptions, consent, guides, workspace, QR)
└── seeders/                                # DatabaseSeeder, DoctorSeeder, PlanSeeder, SiteContentSeeder, MedicalGuideSeeder, DemoWorkspaceSeeder
lang/                                       # fr.json, en.json, ar.json
resources/views/                            # layouts/app, home, dashboard, pricing, articles/, guides/, admin/, assistant/, doctor/, partials/, components/
routes/                                     # web.php, auth.php, console.php (daily purge schedule)
tests/Feature/                              # 18 suites incl. AuditRemediationTest, TenantSettingsAndStaffTest, Step1-6 multi-tenant & Breeze suites
```

---

## Local Setup & Installation

### Option A: Automated Setup Script
```bash
composer run setup
php artisan migrate:fresh --seed
php artisan storage:link
```

### Option B: Step-by-Step Setup
1. **Install dependencies & configure `.env`:**
   ```bash
   composer install
   npm install
   cp .env.example .env   # On Windows PowerShell: copy .env.example .env
   php artisan key:generate
   ```

2. **Initialize SQLite database, seed plans/guides/accounts & link public storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

3. **Build frontend assets:**
   ```bash
   npm run build
   ```

4. **Start local development services (server, queue listener, logs, Vite):**
   ```bash
   composer run dev
   ```

### Seeded Development Accounts
`DatabaseSeeder` creates four idempotent accounts (**always rotate passwords before staging/production deployment**):
- **Doctor (`role: doctor`):** `dr.baslimane.aissa@gmail.com` / `ChangeMeDoctor2026!` -> `/doctor/cases`
- **Admin (`role: admin`):** `admin@draissabaslimane.com` / `ChangeMeAdmin2026!` -> `/doctor/cases`
- **Assistant (`role: assistant`):** `assistant@draissabaslimane.com` / `AssistantIntake2026!` -> `/assistant/cases`
- **Demo Patient (`role: patient`):** `patient@draissabaslimane.com` / `PatientDemo2026!` -> `/dashboard`

---

## Environment Configuration

Review [.env.example](.env.example) and [config/services.php](config/services.php):

| Group | Variables | Notes |
| :--- | :--- | :--- |
| Application | `APP_NAME`, `APP_URL`, `APP_LOCALE` | Defaults to `fr`; set `SESSION_SECURE_COOKIE=true` on HTTPS |
| Database & Disk | `DB_CONNECTION`, `FILESYSTEM_DISK=local` | Private medical files live under `storage/app/private`; post covers under `storage/app/public/posts` |
| Queue & Scheduler | `QUEUE_CONNECTION` | Use `sync` on shared hosts without workers, plus cron `* * * * * php artisan schedule:run` for daily `dossiers:purge-expired` |
| Clinic & GEO | `MEDICAL_DESK_EMAIL`, `MEDICAL_WHATSAPP_URL`, `MEDICAL_DESK_PHONE`, `CLINIC_ADDRESS_LOCALITY`, `CLINIC_ADDRESS_REGION`, `CLINIC_ADDRESS_COUNTRY`, `CLINIC_FACEBOOK_URL`, `CLINIC_GBP_URL`, `CLINIC_DIRECTORY_URL` | Used in footer, contact links, and `<x-schema-jsonld />` |
| Chargily Pay v2 | `CHARGILY_MODE`, `CHARGILY_BASE_URL`, `CHARGILY_PUBLIC_KEY`, `CHARGILY_SECRET_KEY` | DZD checkouts & HMAC webhooks |
| Stripe | `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | EUR/USD card checkouts & signed webhooks |
| PayPal REST v2 | `PAYPAL_MODE`, `PAYPAL_BASE_URL`, `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID` | USD/EUR orders & webhook signature verification |

---

## Shared Hosting (cPanel) Deployment Notes

- Keep Laravel core **outside `public_html`** (e.g., `/home/<user>/draissabaslimane-platform/`) and place only `public/` assets inside `/home/<user>/public_html/` (calling `$app->usePublicPath(__DIR__);` in `public_html/index.php`).
- Set PHP `>= 8.2` with `upload_max_filesize = 128M` and `post_max_size = 135M` for DICOM `.zip` archives.
- Add the Laravel scheduler cron job so the daily 7-day file purge runs automatically:
  ```bash
  * * * * * /usr/local/bin/php /home/<user>/draissabaslimane-platform/artisan schedule:run >/dev/null 2>&1
  ```
- Register live payment webhook URLs: `/webhooks/chargily`, `/webhooks/stripe`, and `/webhooks/paypal`.

---

## Testing & Verification

```bash
php artisan test            # Full PHPUnit test suite (uses Http::fake() & Storage::fake())
php artisan schedule:list   # Verify daily dossiers:purge-expired registration
./vendor/bin/pint --test    # Code style check
npm run build               # Compile production Vite CSS/JS bundle
```

---

## Security & AI Conventions

- **Private Medical Storage Only:** Patient imaging and signed PDF reports are saved exclusively to `storage/app/private/doctors/{doctor_id}/cases/{case_id}/` via `DoctorStorage` (signature PNG at `doctors/{doctor_id}/signature.png`) and streamed via `MedicalCasePolicy`—never written to `public/`.
- **Authoritative Server Pricing & Consent Enforcement:** Checkout endpoints resolve prices strictly from `plans`; patient uploads and triage submissions require both `privacy_consent` and `triage_disclaimer` (`accepted`).
- **Webhook Verification:** Provider webhooks are CSRF-exempt in [bootstrap/app.php](bootstrap/app.php) and require valid cryptographic signature verification before updating `MedicalCase` or `Subscription` records.
- **Developer & AI Rules:** Read [AGENTS.md](AGENTS.md) before modifying routes, schemas, translations, billing logic, or SEO components.
- **Multi-Tenant Architecture:** Read [docs/TENANCY.md](docs/TENANCY.md) for the shared-database logical tenancy model (`doctor_id`), fixed SaaS subscription workflow (`/admin-platform`, zero commission), per-tenant storage (`DoctorStorage`), and how to onboard a new doctor manually.
