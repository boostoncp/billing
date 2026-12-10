<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ensures Phase 2-4 extension tables exist on already-installed databases (cached daily in Redis/File).
 */
final class SchemaSync
{
    public static function ensure(): void
    {
        $done = Cache::get('system:schema_sync:v19', false);
        if ($done === true) {
            return;
        }

        $pdo = Database::pdo();

        $queries = [
            "CREATE TABLE IF NOT EXISTS `billable_items` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `client_id` INT UNSIGNED NOT NULL,
              `description` VARCHAR(255) NOT NULL,
              `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `recur` VARCHAR(32) NOT NULL DEFAULT 'One Time',
              `invoice_action` ENUM('no_invoice','next_cron','invoiced') NOT NULL DEFAULT 'no_invoice',
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_billable_client` (`client_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `payment_disputes` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `client_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `invoice_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `gateway` VARCHAR(64) NOT NULL DEFAULT '',
              `transaction_id` VARCHAR(128) NOT NULL DEFAULT '',
              `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `reason` VARCHAR(255) NOT NULL DEFAULT '',
              `status` ENUM('Open','Under Review','Won','Lost','Closed') NOT NULL DEFAULT 'Open',
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `resolved_at` DATETIME NULL,
              PRIMARY KEY (`id`),
              KEY `idx_dispute_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `quotes` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `client_id` INT UNSIGNED NULL,
              `subject` VARCHAR(200) NOT NULL,
              `stage` ENUM('Draft','Delivered','On Hold','Accepted','Lost','Dead') NOT NULL DEFAULT 'Draft',
              `valid_until` DATE NULL,
              `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
              `proposal` TEXT NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_quotes_client` (`client_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `cancellation_requests` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `client_id` INT UNSIGNED NOT NULL,
              `service_id` INT UNSIGNED NOT NULL,
              `type` ENUM('Immediate','End of Billing Period') NOT NULL DEFAULT 'End of Billing Period',
              `reason` TEXT NULL,
              `status` ENUM('Pending','Completed') NOT NULL DEFAULT 'Pending',
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_cancel_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `affiliates` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `client_id` INT UNSIGNED NOT NULL,
              `visitors` INT UNSIGNED NOT NULL DEFAULT 0,
              `signups` INT UNSIGNED NOT NULL DEFAULT 0,
              `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `withdrawn` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_affiliates_client` (`client_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `knowledgebase_categories` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(120) NOT NULL,
              `description` VARCHAR(255) NOT NULL DEFAULT '',
              `hidden` TINYINT(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `knowledgebase_articles` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `category_id` INT UNSIGNED NOT NULL,
              `title` VARCHAR(200) NOT NULL,
              `article` MEDIUMTEXT NOT NULL,
              `views` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_kb_cat` (`category_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `downloads` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `title` VARCHAR(160) NOT NULL,
              `category` VARCHAR(80) NOT NULL DEFAULT 'General',
              `file_url` VARCHAR(255) NOT NULL,
              `description` TEXT NULL,
              `downloads_count` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `tax_rules` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(100) NOT NULL,
              `country` CHAR(2) NOT NULL DEFAULT '',
              `rate` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
              `level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ticket_notes` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `ticket_id` INT UNSIGNED NOT NULL,
              `admin_id` INT UNSIGNED NOT NULL,
              `message` TEXT NOT NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_tnote_ticket` (`ticket_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `api_credentials` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `admin_id` INT UNSIGNED NOT NULL,
              `description` VARCHAR(150) NOT NULL,
              `identifier` VARCHAR(64) NOT NULL,
              `secret_hash` VARCHAR(255) NOT NULL,
              `active` TINYINT(1) NOT NULL DEFAULT 1,
              `last_used_at` DATETIME NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_api_ident` (`identifier`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `domain_pricing` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `tld` VARCHAR(32) NOT NULL,
              `registrar` VARCHAR(64) NOT NULL DEFAULT 'resellerclub',
              `register_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
              `transfer_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
              `renew_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
              `sort_order` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_domain_tld` (`tld`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `configurable_options` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `group_name` VARCHAR(120) NOT NULL,
              `option_name` VARCHAR(120) NOT NULL,
              `option_type` ENUM('dropdown','quantity','yesno') NOT NULL DEFAULT 'dropdown',
              `monthly_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `product_addons` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(150) NOT NULL,
              `description` TEXT NULL,
              `billing_cycle` VARCHAR(32) NOT NULL DEFAULT 'Monthly',
              `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `hidden` TINYINT(1) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `banned_ips` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `ip_address` VARCHAR(45) NOT NULL,
              `reason` VARCHAR(255) NOT NULL DEFAULT '',
              `expires_at` DATETIME NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_banned_ip` (`ip_address`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `banned_emails` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `domain_or_email` VARCHAR(191) NOT NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_banned_email` (`domain_or_email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `password_resets` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `email` VARCHAR(191) NOT NULL,
              `token_hash` CHAR(64) NOT NULL,
              `expires_at` DATETIME NOT NULL,
              `used` TINYINT(1) NOT NULL DEFAULT 0,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_pw_reset_email` (`email`),
              KEY `idx_pw_reset_token` (`token_hash`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `configurable_option_groups` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(120) NOT NULL,
              `description` VARCHAR(255) NOT NULL DEFAULT '',
              `assigned_products` TEXT NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `product_custom_fields` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `product_id` INT UNSIGNED NOT NULL,
              `field_name` VARCHAR(120) NOT NULL,
              `field_type` ENUM('text','dropdown','tickbox','textarea','password') NOT NULL DEFAULT 'text',
              `description` VARCHAR(255) NOT NULL DEFAULT '',
              `field_options` TEXT NULL,
              `reg_expr` VARCHAR(255) NOT NULL DEFAULT '',
              `admin_only` TINYINT(1) NOT NULL DEFAULT 0,
              `required` TINYINT(1) NOT NULL DEFAULT 0,
              `show_order` TINYINT(1) NOT NULL DEFAULT 1,
              `show_invoice` TINYINT(1) NOT NULL DEFAULT 0,
              `sort_order` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_pcf_prod` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ticket_spam_filters` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `type` ENUM('sender','subject','phrase') NOT NULL DEFAULT 'sender',
              `content` VARCHAR(255) NOT NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_tsf_type` (`type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `custom_client_fields` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `field_name` VARCHAR(120) NOT NULL,
              `field_type` ENUM('text','dropdown','tickbox','textarea','password') NOT NULL DEFAULT 'text',
              `description` VARCHAR(255) NOT NULL DEFAULT '',
              `field_options` TEXT NULL,
              `reg_expr` VARCHAR(255) NOT NULL DEFAULT '',
              `admin_only` TINYINT(1) NOT NULL DEFAULT 0,
              `required` TINYINT(1) NOT NULL DEFAULT 0,
              `show_order` TINYINT(1) NOT NULL DEFAULT 1,
              `show_invoice` TINYINT(1) NOT NULL DEFAULT 0,
              `sort_order` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ticket_escalation_rules` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(120) NOT NULL,
              `department_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `match_status` VARCHAR(40) NOT NULL DEFAULT '',
              `match_priority` VARCHAR(20) NOT NULL DEFAULT '',
              `elapsed_minutes` INT UNSIGNED NOT NULL DEFAULT 60,
              `new_priority` VARCHAR(20) NOT NULL DEFAULT '',
              `new_department_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `new_status` VARCHAR(40) NOT NULL DEFAULT '',
              `notify_admins` TINYINT(1) NOT NULL DEFAULT 1,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `migration_id_maps` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `source_table` VARCHAR(64) NOT NULL,
              `source_id` INT UNSIGNED NOT NULL,
              `target_table` VARCHAR(64) NOT NULL,
              `target_id` INT UNSIGNED NOT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uniq_mig_src` (`source_table`, `source_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `custom_field_values` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `field_id` INT UNSIGNED NOT NULL,
              `rel_id` INT UNSIGNED NOT NULL,
              `value` TEXT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_cfv_rel` (`field_id`, `rel_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `hosting_config_options` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `service_id` INT UNSIGNED NOT NULL,
              `config_id` INT UNSIGNED NOT NULL,
              `option_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `qty` INT NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `idx_hco_svc` (`service_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `hosting_addons` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `service_id` INT UNSIGNED NOT NULL,
              `addon_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `name` VARCHAR(160) NOT NULL DEFAULT '',
              `billing_cycle` VARCHAR(32) NOT NULL DEFAULT 'Monthly',
              `recurring` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `next_due_date` DATE NULL,
              `status` VARCHAR(32) NOT NULL DEFAULT 'Active',
              PRIMARY KEY (`id`),
              KEY `idx_ha_svc` (`service_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `affiliate_referrals` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `affiliate_id` INT UNSIGNED NOT NULL,
              `client_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `service_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `invoice_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `commission` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `status` ENUM('Pending','Completed','Reversed') NOT NULL DEFAULT 'Pending',
              `clear_date` DATE NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_aff_ref_aff` (`affiliate_id`),
              KEY `idx_aff_ref_inv` (`invoice_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `affiliate_withdrawals` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `affiliate_id` INT UNSIGNED NOT NULL,
              `client_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `payment_details` VARCHAR(255) NOT NULL DEFAULT '',
              `status` ENUM('Pending','Paid','Rejected') NOT NULL DEFAULT 'Pending',
              `admin_note` VARCHAR(255) NOT NULL DEFAULT '',
              `processed_at` DATETIME NULL,
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_aff_wd_aff` (`affiliate_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `upgrade_orders` (
              `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `invoice_id` INT UNSIGNED NOT NULL,
              `service_id` INT UNSIGNED NOT NULL,
              `client_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `upgrade_type` ENUM('package','configoptions') NOT NULL DEFAULT 'package',
              `old_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `new_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
              `old_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `new_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `new_config_json` LONGTEXT NULL,
              `status` ENUM('Pending','Completed') NOT NULL DEFAULT 'Pending',
              `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_upg_inv` (`invoice_id`),
              KEY `idx_upg_svc` (`service_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($queries as $sql) {
            $pdo->exec($sql);
        }

        self::addColumnIfMissing($pdo, 'domains', 'ns1', "VARCHAR(191) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'domains', 'ns2', "VARCHAR(191) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'domains', 'ns3', "VARCHAR(191) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'domains', 'ns4', "VARCHAR(191) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'domains', 'registrar_lock', 'TINYINT(1) NOT NULL DEFAULT 1');
        self::addColumnIfMissing($pdo, 'domains', 'dns_management', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'domains', 'email_forwarding', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'domains', 'id_protection', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'clients', 'two_factor_secret', 'VARCHAR(255) NULL');
        self::addColumnIfMissing($pdo, 'clients', 'disable_cc_processing', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'clients', 'overdue_notices', 'TINYINT(1) NOT NULL DEFAULT 1');
        self::addColumnIfMissing($pdo, 'clients', 'late_fee_override', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'clients', 'separate_invoices', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'email_templates', 'from_name', "VARCHAR(120) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'email_templates', 'from_email', "VARCHAR(191) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'email_templates', 'copy_to', "VARCHAR(255) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'email_templates', 'plain_text', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'group_id', 'INT UNSIGNED NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'sort_order', 'INT NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'hidden', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'sub_options', 'LONGTEXT NULL');
        self::addColumnIfMissing($pdo, 'promotions', 'recur_for', 'INT UNSIGNED NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'applies_to', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'promotions', 'requires', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'promotions', 'existing_qualify', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'cycles', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'promotions', 'start_date', 'DATE NULL');
        self::addColumnIfMissing($pdo, 'promotions', 'lifetime', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'apply_once', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'new_signups', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'once_per_client', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'existing_client', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'upgrades', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'promotions', 'notes', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'description', "VARCHAR(255) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'ticket_departments', 'clients_only', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'pipe_replies_only', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'no_autoresponder', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'feedback_request', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'assigned_admins', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'mail_config', 'TEXT NULL');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'custom_fields', 'LONGTEXT NULL');
        self::addColumnIfMissing($pdo, 'ticket_departments', 'sort_order', 'INT NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'hosting_services', 'first_payment_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0.00');
        self::addColumnIfMissing($pdo, 'hosting_services', 'payment_method', "VARCHAR(64) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'hosting_services', 'promo_code', "VARCHAR(64) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'hosting_services', 'override_autosuspend', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'hosting_services', 'override_suspend_until', 'DATE NULL');
        self::addColumnIfMissing($pdo, 'hosting_services', 'auto_terminate_end', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'hosting_services', 'subscription_id', "VARCHAR(128) NOT NULL DEFAULT ''");
        self::addColumnIfMissing($pdo, 'domain_pricing', 'price_locked', 'TINYINT(1) NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'domain_pricing', 'last_cost', 'DECIMAL(10,2) NULL');
        self::addColumnIfMissing($pdo, 'domain_pricing', 'last_synced_at', 'DATETIME NULL');
        self::addColumnIfMissing($pdo, 'clients', 'email_verified', 'TINYINT(1) NOT NULL DEFAULT 1');
        self::addColumnIfMissing($pdo, 'clients', 'email_verify_token', 'VARCHAR(128) NULL');
        self::addColumnIfMissing($pdo, 'clients', 'email_verified_at', 'DATETIME NULL');
        self::addColumnIfMissing($pdo, 'clients', 'referred_by', 'INT UNSIGNED NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'qty_minimum', 'INT NOT NULL DEFAULT 0');
        self::addColumnIfMissing($pdo, 'configurable_options', 'qty_maximum', 'INT NOT NULL DEFAULT 0');
        try {
            $colType = (string) $pdo->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configurable_options' AND COLUMN_NAME = 'option_type'")->fetchColumn();
            if ($colType !== '' && !str_contains(strtolower($colType), 'radio')) {
                $pdo->exec("ALTER TABLE `configurable_options` MODIFY COLUMN `option_type` ENUM('dropdown','radio','quantity','yesno') NOT NULL DEFAULT 'dropdown'");
            }
        } catch (\Throwable) {
        }

        $tplStmt = $pdo->prepare('INSERT IGNORE INTO `email_templates` (`type`, `name`, `subject`, `message`) VALUES (:t, :n, :s, :m)');
        foreach (\App\Services\MailerService::defaultTemplates() as $tplName => $tpl) {
            $tplStmt->execute([
                't' => $tpl['type'],
                'n' => $tplName,
                's' => $tpl['subject'],
                'm' => $tpl['message'],
            ]);
        }

        Cache::set('system:schema_sync:v19', true, 86400);
    }

    private static function addColumnIfMissing(\PDO $pdo, string $table, string $col, string $def): void
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
        );
        $stmt->execute(['t' => $table, 'c' => $col]);
        if ((int) $stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}");
        }
    }
}
