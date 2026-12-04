# Booston Billing

Modern, ultra-fast, **MIT Open-Source** WHMCS alternative built on **Pure PHP 8.2+**, **MySQL/MariaDB**, and **Redis** (with graceful APCu/File Cache fallback), featuring native **BoostonCP** provisioning and a clean **Light & Dark Mode** UI.

## Key Features
- **Zero-Hassle 2-Minute Web Installer (`/install`):** Upload and run on cPanel Shared Hosting or VPS—no SSH, Composer, or Node.js required.
- **1:1 WHMCS-Parity Admin Panel:** Exact WHMCS navigation, 14-tab Client Profile, 6-tab Invoice Manager, Rich Markdown Ticket Editor, Contextual Sidebars, Reports CSV Export, and 38-item System Settings architecture.
- **Client Portal & Storefront Cart:** Self-service client dashboard, live domain availability checker, promo codes, cancellation requests, support tickets, and knowledgebase.
- **Multi-Panel Provisioning (`modules/servers/`):** Native **BoostonCP**, **cPanel/WHM**, **DirectAdmin**, and **Virtualizor** (`CreateAccount`, `SuspendAccount`, `UnsuspendAccount`, `TerminateAccount`, `TestConnection`).
- **Payment Gateways (`modules/gateways/`):** **bKash**, **SSLCommerz**, **Stripe**, **Nagad**, and **Bank Transfer** with AES-256-GCM encrypted API credential storage.
- **Automation & Security:** Daily cron billing (`cron.php`), pure PHP TOTP **2FA**, Banned IPs/Emails, CSRF/XSS/PDO prepared statements, and External REST API (`/api/v1`).
- **1-Click WHMCS Migrator:** Import clients, product groups, products, services, and invoices directly from an existing WHMCS database.

## Quick Installation
1. Upload the repository contents to your web root.
2. Visit `https://yourdomain.com/install/` and follow the 4-step wizard.
3. Configure your 5-minute automation cron:
   ```cron
   */5 * * * * php /path/to/booston-billing/cron.php >/dev/null 2>&1
   ```

## External REST API (`/api/v1`)
Generate API credentials in `System Settings -> API Credentials`, then POST to `/api/v1` with headers `X-API-Identifier` and `X-API-Secret`. Supported actions: `GetClients`, `AddClient`, `GetInvoices`, `AddInvoicePayment`, `ModuleCreate`, `GetSystemStats`.

## License & Documentation
- [LICENSE](LICENSE) (MIT)
- [ARCHITECTURE.md](ARCHITECTURE.md)
- [PROJECT_RULES.md](PROJECT_RULES.md)
- [CONTRIBUTING.md](CONTRIBUTING.md)
