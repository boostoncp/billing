# Booston Billing — Project Rules & Engineering Standards

## 1. Core Architectural Rules
1. **Zero Heavy Frameworks:** Pure PHP 8.2+ only. Do not introduce Laravel, Symfony, or Node.js runtime dependencies.
2. **Shared Hosting First:** Everything must run out-of-the-box on standard cPanel/DirectAdmin/BoostonCP PHP 8.2+ hosting via simple ZIP upload + `/install` wizard.
3. **WHMCS 1:1 Parity (Clean-Room):** Match WHMCS Admin menus, workflows, and option structures 1:1 using 100% original code, fresh database schema, and modern UI—never copy proprietary WHMCS source code or templates.
4. **Modular Plugin Contracts:** All Server (`modules/servers/`), Payment Gateway (`modules/gateways/`), Registrar (`modules/registrars/`), and Addon (`modules/addons/`) integrations must follow standardized PHP interface contracts and hook points.

---

## 2. Security Rules (Non-Negotiable)
1. **SQL Injection Prevention:** 100% PDO prepared statements with bound parameters. Raw interpolated SQL is strictly forbidden.
2. **CSRF Protection:** Every state-changing POST/PUT/DELETE form and action must validate a session-bound CSRF token.
3. **XSS Prevention:** Escape all dynamic HTML output via a central `e()` helper (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
4. **Password & Secret Storage:**
   - Hash admin/client passwords with `password_hash(..., PASSWORD_ARGON2ID)` (fallback `PASSWORD_BCRYPT`).
   - Encrypt sensitive API keys, server passwords, and gateway secrets at rest using AES-256-GCM with `APP_KEY` from `config/config.php`.
5. **Financial Integrity:** All invoice payments, credit adjustments, and order activations must run inside `PDO::beginTransaction()` / `commit()` / `rollBack()`.
6. **Installer Lock:** Once installed, `/install` must lock itself (`storage/install.lock`) and refuse further execution.

---

## 3. UI/UX & Visual Quality Rules
1. **Brand Color System:**
   - Primary Accent: **Royal Sapphire Blue (`#1858a8`)**
   - 60-30-10 color balance (clean neutral surfaces, crisp borders, purposeful `#1858a8` accents).
2. **Dual-Mode Cohesion (Light & Dark Mode):**
   - Both Light Mode and Dark Mode must have high text contrast, zero washed-out text, and zero background clashes.
3. **Clean Professional Typography & Layout:**
   - Use clean weights (`400`, `500`, `600`)—avoid heavy/bloated `800` headings or "AI-generated" gradients/glows.
   - Use flat micro-borders and consistent spacing from the Tabler/Bootstrap 5 design system.
4. **100% Responsive:** Every Admin and Client page must work cleanly across **Desktop (`1920x1080`)**, **Tablet (`768px`)**, and **Mobile (`375px`)** without horizontal overflow or broken tables.

---

## 4. Code Quality & Workflow Rules
1. **Read Before Edit:** Always read existing files completely before modifying; apply surgical updates only—never wipe or blindly overwrite existing files.
2. **No Duplicated Logic:** Extract shared helpers for pagination, validation, formatting, and audit logging.
3. **Permission & Scope:** Confirm each phase/feature scope before implementation and keep changes strictly within the approved scope.
4. **Verification:** Verify PHP syntax (`php -l`), database queries, and visual rendering across Desktop/Tablet/Mobile after UI/feature changes.
