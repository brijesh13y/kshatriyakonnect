<<<<<<< HEAD
# Kshatriya Connect — Laravel 12 Website

A responsive Laravel 12 community website and initial member/admin portal.

## Technology
- Laravel 12 (`laravel/framework: ^12.0`)
- PHP 8.2+
- MySQL or MariaDB
- Blade templates, HTML, responsive CSS and vanilla JavaScript
- Laravel session authentication and role gate middleware

## Included in this starter
- Public homepage with hero, service shortcuts, community counts, opportunities, events and stakeholder CTA
- About, services, matrimony information and contact/grievance pages
- Member registration, login/logout, profile editing and directory visibility preferences
- Community onboarding with super-admin review, public approved-community cards/details, member join requests and community-scoped leadership roles
- Community-owned public profiles on the shared Kshatriya Connect domain, with community-scoped about details, history, leadership, organization hierarchy and image galleries
- Community dashboard cards for managing each profile section, member approvals and community content
- Accessible account dropdown with dashboard, profile, community-management and sign-out shortcuts
- Versioned leadership-role certificates with community logos, private PDF storage and QR/SHA-256 verification
- Member dashboard
- Admin dashboard, member approval/status management and admin assignment
- Admin content CRUD for businesses, professionals, jobs, scholarships, government schemes, events, gallery, news and education
- Public module directories, keyword/location filtering, pagination and detail pages
- Basic versioned read-only API at `/api/v1/{module}`
- Database migrations and demo seed data
- Country, state and district master data with dependent registration/profile selectors
- Consent records, audit log and grievance table foundations

## Important scope notes
This is a working website starter/MVP foundation, **not the complete multi-platform product**. The documents describe additional modules requiring dedicated implementation and approval, including adult matrimony profiles/interests/messaging, OTP integrations, family details, professional credential review, job applications, event registration/check-in, private media storage, payments/donations/receipts/refunds, notifications, role/permission matrix, regional scoping, full grievance workflow, data-rights workflows, mobile apps, and comprehensive API coverage. Those are not represented as complete here.

Matrimony data capture is intentionally not enabled in this starter. The page explains adult-only eligibility and privacy requirements. Do not collect matrimonial or identity evidence until consent wording, governance, retention, access controls and legal review are approved.

The supplied design documents recommend Next.js/NestJS/PostgreSQL/Flutter. This package adapts the web/backend layer to the Laravel request, using a modular-monolith approach. Flutter apps can later consume the versioned API.

## Requirements
- PHP 8.2 or newer with extensions required by Laravel 12, including GD for community certificate PDFs
- Composer 2
- MySQL 8+ or MariaDB
- Web server configured to serve the `public/` directory only

## Installation
1. Extract the ZIP.
2. In the project directory run:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Create a database named `kshatriya_connect`, then set DB credentials in `.env`.
4. Run migrations and demo seeder:

   ```bash
   php artisan migrate --seed
   ```

The seeder loads country names from `database/data/countries.json` and the current India state/district list from `database/data/india-states-districts.json`; no PHP Intl extension is needed. Countries without a maintained state/district master use manual state and district fields. Dataset attribution and licensing are recorded in `database/data/LOCATION-DATA-LICENSE.txt` and `database/data/COUNTRY-DATA-LICENSE.txt`. Existing profile location names are retained; matching master records are linked when the seeder runs.

5. Start the application:

   ```bash
   php artisan serve
   ```

6. Open `http://127.0.0.1:8000`.

## Demo administrator
The seeder creates:
- Email: `admin@kshatriyaconnect.local`
- Password: `ChangeMe#2026`

**Immediately change this password and remove/disable the demo admin account before any public deployment.** The demo account is not a production credential.

## Production checklist
- Set `APP_ENV=production`, `APP_DEBUG=false`, strong `APP_KEY`, HTTPS and secure cookies.
- Use a dedicated DB user with least privilege and encrypted backups.
- Configure mail, OTP provider, queue, cache, object storage and monitoring.
- Replace placeholder Privacy Policy / Terms links with approved legal documents.
- Add MFA for administrators, granular RBAC, regional scopes, object-level authorization and security audit events.
- Add throttling and bot protection to public forms and authentication.
- Configure private object storage, signed downloads, malware scanning and upload validation before enabling media/resume/evidence uploads.
- Implement append-only consent history and data access/correction/withdrawal/erasure workflows.
- Conduct penetration testing, accessibility review, performance testing, backup restore test and UAT.
- Point Apache/Nginx document root to this project's `public/` directory; never expose the project root.

## Admin
After login with an account whose `is_admin` field is true:
- `/admin` — dashboard
- `/admin/members` — member approval/status
- `/admin/content` — content management
- `/admin/communities` — approve or reject community submissions

At `/register`, applicants first select an approved community (or continue without one) before completing member registration. The selected community is attached to the new member record with the default `Member` role and a pending membership status. Anyone can submit an organization through `/communities/apply` without creating an account; the application remains private until a super admin verifies it, approves it, and assigns an active platform account as community administrator. Community administrators can approve membership requests and assign active roles only within their own community.

Each approved community has a public profile at `/communities/{community}` on the shared Kshatriya Connect domain; no separate community subdomain is required. The profile uses a consistent structure for community details, history, leadership, organization hierarchy, gallery images and other published content. Community administrators see dashboard cards for editing the about details and managing each section, including adding parent/child organization units and image uploads. They can also manage member approvals and their community's business listings, news, events, opportunities and custom pages. Published content is isolated by community, and administrators cannot access another community's content.

Existing path-based community experiences at `/{community-tenant-slug}` remain available as compatibility URLs. They are ordinary paths on the same host, not subdomains, and do not require wildcard DNS or separate hosting.

Super admins use `/admin/content` to manage platform-wide content or select an approved community to create, publish, and update content on its behalf. Existing records without a community remain platform-wide. The content model scopes records by `community_id`; public queries exclude unpublished items and content belonging to communities that are not approved.

Registration is enabled through the existing approved-community choice at `/register`: choosing a community creates a pending membership request, not an administrator account. Community applications still require super-admin approval and assignment of a community administrator. This version treats each community as its own vendor/storefront; separate vendor accounts, seller self-service, payments, and commission workflows are not included.

Super admins manage role definitions at `/admin/community-roles`. Custom roles are shared role titles across communities; assignments remain community-specific. The protected `Community Admin` role grants membership-management access and cannot be assigned by community admins. Custom roles do not grant administrative permissions.

Approving an active role above `Member` automatically issues a versioned PDF certificate with the community logo and a QR verification URL. Members can download current certificates from their dashboard; old certificates are revoked when the role or community status changes. PDF files are stored on Laravel's private `local` disk, and the public verification page checks the recorded SHA-256 hash. This is workflow approval and file-integrity verification, not a public-key digital signature. Enable PHP GD (`extension=gd` in `php.ini`, then restart Apache for XAMPP) before running Composer or issuing certificates with community logos.

Member registration and profile editing load countries, states, and districts from throttled read-only `/api/v1/locations` endpoints. The server verifies each selected state belongs to the submitted country and each district belongs to that state; it also saves the human-readable location names for existing directory functionality.

Run `php artisan storage:link` so uploaded community logos and member profile photographs can be served from the public storage disk. The web-server account must also be able to write to `storage/app/public` and `storage/app/private`; registration reports a field-level upload error when either disk rejects a file, and the underlying storage failure is recorded in the application log.

## Community URLs
The canonical public community profile uses `/communities/{community}` on the main domain. There is no requirement to create a subdomain for each community. For compatibility, approved communities also retain readable path-based experiences such as `/kshatriya-mahasabha` and `/kshatriya-mahasabha/register`; these are paths on the same host. The application generates a normalized path slug from the community name; duplicate names receive a numeric suffix.

Set `APP_URL` to the application's base URL, including its subdirectory when served from one, for example `http://localhost/kshatriya-connect-laravel/public`, then run `php artisan config:clear` after changing `.env`. No wildcard DNS, host aliases, or cross-subdomain session-cookie settings are needed. Production still requires HTTPS and a web server configured to route requests through Laravel's `public/index.php`. Only approved community slugs resolve as community paths; pending, rejected, and unknown slugs return 404.

## Language, branding and accessibility
The public website, member portal and community-management pages support English and Hindi. Use the language control in the top bar; the choice is stored in the session. Signed-in users with an approved community membership can select their current community there. Its approved community logo is used in the public header; users with one membership are selected automatically, including while their request is pending.

The top bar also provides text-size and high-contrast controls. These preferences are kept in the browser, and the interface respects the operating system's reduced-motion preference. The public layout includes keyboard skip navigation and visible focus indicators.

The static site emblem is served as a resized WebP, external font downloads are avoided, the homepage aggregates content counts, and lookup indexes support community membership and published content queries. Run `php artisan migrate` after deployment to add the new indexes. Keep `public/storage` linked to `storage/app/public` with `php artisan storage:link` so uploaded community logos remain visible.

## API
Read-only JSON list endpoints:
- `GET /api/v1/businesses`
- `GET /api/v1/professionals`
- `GET /api/v1/jobs`
- `GET /api/v1/scholarships`
- `GET /api/v1/schemes`
- `GET /api/v1/events`
- `GET /api/v1/gallery`
- `GET /api/v1/news`
- `GET /api/v1/education`
- Append `?community=<approved-community-slug>` to a content endpoint to return only that community’s published entries.
- `GET /api/v1/locations/countries`
- `GET /api/v1/locations/countries/{country}/states`
- `GET /api/v1/locations/states/{state}/districts`

Production API authentication, authorization, filtering contracts and OpenAPI documentation must be completed before third-party/mobile use.

## Design decisions carried forward from source documents
- Matrimony is segregated from the general member directory and restricted to adults (18+).
- Personal contact information is not public by default.
- Verification must state what was checked; it is not a guarantee of safety, competence or character.
- Government scheme entries have an official source URL and last-reviewed date fields.
- Professional listings are discovery/enquiry channels, not delivery of legal or financial advice.
- Community administrators publish content for their own approved community; super admins can manage content globally or publish on behalf of an approved community.

## Local setup (Laravel 12 / PHP 8.2+)

Requirements: PHP 8.2 or newer, Composer 2, MySQL/MariaDB, and Node.js with npm.

1. Run `composer install`.
2. Copy `.env.example` to `.env` (Windows CMD: `copy .env.example .env`).
3. Set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
4. Run `php artisan key:generate`.
5. Create the database in phpMyAdmin, then run `php artisan migrate --seed`.
6. Run `php artisan serve` and open `http://127.0.0.1:8000`.

To make the footer social icons clickable, add your official profile URLs to `.env` using `SOCIAL_FACEBOOK_URL`, `SOCIAL_INSTAGRAM_URL`, `SOCIAL_YOUTUBE_URL`, and `SOCIAL_LINKEDIN_URL`. Unconfigured profiles remain visibly marked as coming soon.

This package is a starter implementation. Configure production credentials, mail, storage, security, and any unfinished workflows before deployment.
=======
# kshatriyakonnect
>>>>>>> f3ede0c976d063420afbe7598afb47a4932918a1
