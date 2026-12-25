# Architecture Multi-Tenant SaaS (`TENANCY.md`)

Ce document décrit le modèle multi-tenant logique (base partagée, clé `doctor_id`) permettant d'héberger plusieurs praticiens sur une même instance Laravel tout en préservant l'étanchéité clinique, réglementaire (Loi algérienne n° 18-07) et financière.

---

## 1. Modèle économique & Conformité déontologique

- **Abonnement SaaS fixe** (mensuel ou annuel) payé par chaque médecin pour l'usage de l'outil (`platform_subscriptions`).
- **ZÉRO commission ni partage d'honoraires** par dossier patient : chaque médecin configure ses propres clés API (Chargily, Stripe, PayPal) chiffrées au repos dans `doctors` et encaisse 100 % de ses honoraires directement.
- Le suivi et le renouvellement des abonnements SaaS sont gérés manuellement depuis `/admin-platform` dans cette phase.

---

## 2. Résolution du tenant & Global Scope

### Middleware `IdentifyDoctor`
- Déclaré en `prepend` sur le groupe `web` dans `bootstrap/app.php` (exécuté **avant** le route-model binding).
- Extrait le sous-domaine (`slug.draissabaslimane.com`, `slug.localhost`, `slug.exemple.com`) → `Doctor::where('slug', $slug)`.
- **Fallback sûr :** si aucun sous-domaine ne correspond (domaine principal `draissabaslimane.com`, IP, sous-domaine inconnu), résout le tenant par défaut (`baslimane`, `config('tenancy.default_slug')`).
- Enregistre l'instance dans le conteneur : `app()->instance('currentDoctor', $doctor)` accessible via le helper global `currentDoctor()`.

### Trait Eloquent `BelongsToDoctor`
- Ajoute un global scope `'doctor'` filtrant toutes les requêtes sur `doctor_id = currentDoctor()->id`.
- Remplit automatiquement `doctor_id` lors du `creating` si non renseigné.
- Expose la relation `doctor()` et le scope explicite `forDoctor($doctor)` (pour les tâches système / webhooks / `/admin-platform`).

| Tables **scopées** (`BelongsToDoctor`) | Tables **exclues** du global scope |
| :--- | :--- |
| `medical_cases`, `medical_reports`, `medical_case_files`, `clinical_snippets`, `posts`, `medical_guides`, `site_contents`, `plans` | `users` (staff liés via `users.doctor_id`), `subscriptions`, `dossier_purge_audits` (anonymisé), `platform_subscriptions`, `cache`, `jobs`, `notifications` |

> **Note sur le renommage :** sur `clinical_snippets` et `medical_reports`, l'ancienne colonne `doctor_id` (référençant `users.id`) a été renommée **`doctor_user_id`** afin que `doctor_id` désigne uniformément la clé étrangère du tenant (`doctors.id`).
> **Choix éditorial `medical_guides` :** scopés **par docteur** afin que chaque praticien porte la responsabilité E-E-A-T/GEO (nom, spécialité, `N° d'Ordre`) de ses propres guides.

---

## 3. Contenu CMS, Cache & Branding

- `SiteContent::getSection($key, $locale, $doctor)` requête par `doctor_id` et met en cache sous une clé préfixée : `site_content.doctor_{doctor_id}.{$key}`.
- La couleur principale du cabinet (`doctors.brand_color`) est injectée inline via `<html style="--brand: #003366;">` (variable CSS `--color-clinical-blue: var(--brand)` dans `resources/css/app.css`) — **aucun rebuild Vite requis**.
- `<x-schema-jsonld />`, le header, le footer, la page guide et le générateur PDF lisent toutes les métadonnées depuis `doctors` / `site_contents`.

---

## 4. Stockage privé par tenant (`DoctorStorage`)

Aucun chemin métier n'est construit sans `doctor_id` :
- Dossiers & rapports PDF signés (`local` disk) : `storage/app/private/doctors/{doctor_id}/cases/{case_id}/...`
- Signature / cachet du médecin (`local` disk) : `storage/app/private/doctors/{doctor_id}/signature.png`
- Images de couverture d'articles (`public` disk) : `storage/app/public/doctors/{doctor_id}/posts/...`
- Portrait public du médecin (`public` disk) : `storage/app/public/doctors/{doctor_id}/profile/...`

La commande idempotente `php artisan doctors:migrate-storage` migre les anciens fichiers vers cette arborescence.
`MedicalCasePolicy` vérifie systématiquement la correspondance tenant (`staffMatchesTenant()`) : un médecin ou assistant d'un autre cabinet reçoit `403`.
`dossiers:purge-expired` respecte le délai `doctors.purge_days` (défaut : `7` jours) propre à chaque tenant.

---

## 5. Paiements directs & Abonnements SaaS

- Clés chiffrées (`encrypted` cast) et masquées (`$hidden`) sur `doctors` : `chargily_*`, `stripe_*`, `paypal_*`.
- Les webhooks vérifient la signature cryptographique contre les clés de chaque docteur et créditent **exclusivement** un dossier appartenant au tenant correspondant.
- Le tenant par défaut (`baslimane`) conserve un fallback vers `config('services.*')` si ses colonnes DB sont nulles.
- `Doctor::hasActiveSubscription()` vérifie `is_active === true`, `subscription_status` dans `['trial', 'active']`, et `subscription_ends_at === null || subscription_ends_at->isFuture()`.

---

## 6. Suspension (HTTP 503), `/verify/{token}` et `/admin-platform`

- Si `! $doctor->hasActiveSubscription()`, `IdentifyDoctor` renvoie une vue propre **HTTP 503** (`errors/tenant-unavailable.blade.php`) sur l'espace public et l'espace admin du tenant suspendu/expiré, **sans affecter les autres tenants**.
- **Routes exemptées :**
  - `GET /verify/{token}` (contourne également le global scope et lit `full_name`, `specialty`, `order_number`, localisation directement depuis `doctors` pour garantir la vérifiabilité permanente des rapports déjà émis).
  - `/admin-platform*`, `/webhooks/*`, `/login`, `/staff/login`, `/logout`, `/robots.txt`, `/llms.txt`, `/up`.
- `/admin-platform` est protégé par le middleware `platform.admin` (`users.is_platform_admin === true`), indépendant du rôle `admin` d'un cabinet.
- L'administration self-service de chaque cabinet est isolée sous `/admin/*` (middleware `admin` scopé à `currentDoctor()`) :
  - `/admin/content` & `/admin/posts` (CMS & articles trilingues)
  - `/admin/settings` (`Admin\SettingsController`) : identité, coordonnées, `brand_color`, `locales_allowed`, `default_sla_hours`, `purge_days`, portrait public (`public/doctors/{id}/profile/`), signature privée (`local/doctors/{id}/signature.png`) et clés de paiement chiffrées (jamais pré-remplies en HTML, conservées si laissées vides). Les champs plateforme (`slug`, `is_active`, `subscription_*`, `onboarded_at`, `is_platform_admin`) sont strictement refusés/ignorés.
  - `/admin/staff` (`Admin\StaffController`) : CRUD des comptes `assistant`, `doctor` et `admin` strictement limité à `currentDoctor()->id` (`is_platform_admin` forcé à `false`, `403` sur tout utilisateur d'un autre tenant ou admin plateforme, auto-suppression et auto-rétrogradation interdites).

---

## 7. Ajouter ou modifier un Docteur (1 clic depuis `/admin-platform`)

Utiliser directement **http://127.0.0.1:8001/admin-platform** → **Add Doctor** (`/admin-platform/doctors/create`) ou **Edit Doctor** (`/admin-platform/doctors/{doctor}/edit`).

`DoctorProvisioningService` exécute une transaction atomique qui crée automatiquement :
1. La fiche `doctors` (`slug`, identifiants, `N° d'Ordre`, une ou plusieurs `specialties` JSON, `intake_topics` JSON optionnels, clinique, `brand_color`, `locales_allowed`, `purge_days`, `default_sla_hours`, clés de paiement chiffrées optionnelles).
2. Le portrait public (`public/doctors/{id}/profile/`) et la signature privée (`storage/app/private/doctors/{id}/signature.png`).
3. Le compte utilisateur principal (`role = 'doctor'`, `doctor_id = $doctor->id`) et un compte assistant optionnel.
4. **3 tarifs de départ** (`plans`) avec les prix de base DZD/EUR/USD et `sla_hours` configurables.
5. **7 sections CMS neutres** (toutes les `SiteContent::SECTION_KEYS` : `hero`, `doctor_profile`, `specialties`, `clinical_steps`, `faqs`, `emergency_notice`, `consultation_tiers`) sans aucune fuite de texte/contact d'un autre médecin.
6. Un abonnement SaaS fixe initial optionnel dans `platform_subscriptions` (**zéro commission**).

*(L'édition préserve automatiquement les clés de paiement chiffrées existantes lorsque les champs sont laissés vides. Pour un provisionnement en CLI/Tinker, la même méthode `DoctorProvisioningService::provision()` peut être appelée directement.)*

---

## 8. État d'audit & manques restants

- **Corrigé & vérifié (84 tests / 929 assertions) :**
  - Provisionnement 1-clic multi-spécialités & édition depuis `/admin-platform` (`DoctorProvisioningService`, 7/7 `SiteContent::SECTION_KEYS` neutres, `specialties` JSON, `intake_topics` JSON, `default_sla_hours`, `plans.sla_hours`).
  - Self-service cabinet (`/admin/settings` & `/admin/staff`) strictement isolé par tenant (`TenantSettingsAndStaffTest`).
  - Remédiation audit (`AuditRemediationTest`) : `User::hasActiveSubscription(?Doctor $doctor = null)` scopé par tenant, consentements Loi 18-07 toujours requis même avec abonnement actif, webhook PayPal multi-tenant (`401` si `custom_id` absent/invalide + validation `plan_id` par tenant, tests `Http::fake()`), `robots.txt` & `llms.txt` dynamiques (`SeoFilesController`), vérification inconditionnelle `DoctorStorage::isPathOwnedByDoctor()` sur `download()`/`streamFile()`, refus de connexion `/staff/login` cross-tenant, et `lang/*.json` neutralisés (458 clés alignées).
  - `SchemaJsonLd` dynamique (`medicalSpecialty` depuis `doctors.specialtiesList()`), `SetLocale` & sélecteur de langue respectant `doctors.locales_allowed`, `<title>`/`meta description`/footer/WhatsApp strictement isolés par tenant.
  - Résolution `currentDoctor()?->id` sur création de dossiers/onboarding/CMS/snippets, isolation tenant dans `EnsureUserIsAdmin` & `EnsureUserHasRole`, `DoctorStorage::putPostCover()` sur `Admin\PostController::update()`, unicité `slug_*` scopée par `doctor_id`, nettoyage complet du répertoire dans `deleteDraft()`, et `SitemapController` basé sur `url('/')`.
- **Éléments encore optionnels / à venir :**
  - Interface d'administration dédiée pour `medical_guides` (actuellement seedés ou édités en base).
  - Migration future de `simplesoftwareio/simple-qrcode` (marqué abandonné) vers `defectivecode/qrcode` + contraintes de versions strictes dans `composer.json`.

