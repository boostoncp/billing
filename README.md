# Booston Billing

Modern, lightweight, **MIT Open-Source** WHMCS alternative built on **Pure PHP 8.2+** with **MySQL/MariaDB** and **Redis** caching (graceful File/APCu fallback).

## Quick Install (Shared Hosting & VPS)
1. Upload files to your web root (no SSH, Composer, or Node.js required).
2. Open `https://yourdomain.com/install/` in your browser.
3. Enter MySQL/MariaDB credentials (and optional Redis) and create your Admin account.
4. Set up the automation cron (every 5 minutes):
   ```cron
   */5 * * * * php /path/to/booston-billing/cron.php >/dev/null 2>&1
   ```

## Documentation
- [ARCHITECTURE.md](ARCHITECTURE.md)
- [PROJECT_RULES.md](PROJECT_RULES.md)
