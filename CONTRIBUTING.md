# Contributing to Booston Billing

Thank you for helping improve **Booston Billing**!

## Guidelines
1. Follow `PROJECT_RULES.md`: Pure PHP 8.2+ (`declare(strict_types=1)`), PDO prepared statements only, CSRF protection on all state-changing forms, and `e()` escaping on HTML output.
2. Keep Server (`modules/servers/`), Payment Gateway (`modules/gateways/`), and Registrar (`modules/registrars/`) integrations self-contained using the standard module function contracts.
3. Verify both Light Mode and Dark Mode UI across Desktop, Tablet, and Mobile before opening a Pull Request.
