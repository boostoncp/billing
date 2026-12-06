-- Booston Billing — High-Performance Indexed MySQL/MariaDB Schema
-- Engine: InnoDB | Charset: utf8mb4_unicode_ci

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `admin_roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `permissions` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admin_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `username` VARCHAR(64) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL DEFAULT '',
  `signature` TEXT NULL,
  `notes` TEXT NULL,
  `status` ENUM('active','disabled') NOT NULL DEFAULT 'active',
  `two_factor_secret` VARCHAR(255) NULL,
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_username` (`username`),
  UNIQUE KEY `uniq_admins_email` (`email`),
  KEY `idx_admins_status` (`status`),
  CONSTRAINT `fk_admins_role` FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `currencies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` CHAR(3) NOT NULL,
  `prefix` VARCHAR(16) NOT NULL DEFAULT '$',
  `suffix` VARCHAR(16) NOT NULL DEFAULT ' USD',
  `rate` DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_currencies_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `color` VARCHAR(16) NOT NULL DEFAULT '#1858a8',
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `separate_invoices` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL DEFAULT '',
  `company_name` VARCHAR(150) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL,
  `email_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verify_token` VARCHAR(128) NULL,
  `email_verified_at` DATETIME NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `two_factor_secret` VARCHAR(255) NULL,
  `address1` VARCHAR(255) NOT NULL DEFAULT '',
  `address2` VARCHAR(255) NOT NULL DEFAULT '',
  `city` VARCHAR(100) NOT NULL DEFAULT '',
  `state` VARCHAR(100) NOT NULL DEFAULT '',
  `postcode` VARCHAR(32) NOT NULL DEFAULT '',
  `country` CHAR(2) NOT NULL DEFAULT 'BD',
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `currency_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `group_id` INT UNSIGNED NULL,
  `credit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_exempt` TINYINT(1) NOT NULL DEFAULT 0,
  `disable_cc_processing` TINYINT(1) NOT NULL DEFAULT 0,
  `overdue_notices` TINYINT(1) NOT NULL DEFAULT 1,
  `late_fee_override` TINYINT(1) NOT NULL DEFAULT 0,
  `separate_invoices` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('Active','Inactive','Closed') NOT NULL DEFAULT 'Active',
  `notes` TEXT NULL,
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_clients_email` (`email`),
  KEY `idx_clients_status_created` (`status`, `created_at`),
  KEY `idx_clients_name` (`first_name`, `last_name`),
  KEY `idx_clients_company` (`company_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL,
  `phone` VARCHAR(40) NOT NULL DEFAULT '',
  `permissions` JSON NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contacts_client` (`client_id`),
  CONSTRAINT `fk_contacts_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `server_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `fill_type` ENUM('least_used','fill_until_full') NOT NULL DEFAULT 'least_used',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `servers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` INT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL,
  `hostname` VARCHAR(191) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `module` VARCHAR(64) NOT NULL DEFAULT 'boostoncp',
  `port` SMALLINT UNSIGNED NOT NULL DEFAULT 8443,
  `use_ssl` TINYINT(1) NOT NULL DEFAULT 1,
  `username` VARCHAR(128) NOT NULL DEFAULT '',
  `password_enc` TEXT NULL,
  `api_token_enc` TEXT NULL,
  `max_accounts` INT UNSIGNED NOT NULL DEFAULT 200,
  `active_accounts` INT UNSIGNED NOT NULL DEFAULT 0,
  `nameserver1` VARCHAR(191) NOT NULL DEFAULT '',
  `nameserver2` VARCHAR(191) NOT NULL DEFAULT '',
  `disabled` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_servers_module_disabled` (`module`, `disabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_groups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `headline` VARCHAR(255) NOT NULL DEFAULT '',
  `tagline` VARCHAR(255) NOT NULL DEFAULT '',
  `hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_groups_slug` (`slug`),
  KEY `idx_product_groups_sort` (`hidden`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` INT UNSIGNED NOT NULL,
  `type` ENUM('hostingaccount','reselleraccount','server','other') NOT NULL DEFAULT 'hostingaccount',
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `pay_type` ENUM('free','onetime','recurring') NOT NULL DEFAULT 'recurring',
  `server_module` VARCHAR(64) NOT NULL DEFAULT '',
  `server_group_id` INT UNSIGNED NULL,
  `module_config` JSON NULL,
  `auto_setup` ENUM('on_order','on_payment','on_accept','manual') NOT NULL DEFAULT 'on_payment',
  `stock_control` TINYINT(1) NOT NULL DEFAULT 0,
  `qty` INT NOT NULL DEFAULT 0,
  `hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_group_hidden` (`group_id`, `hidden`, `sort_order`),
  CONSTRAINT `fk_products_group` FOREIGN KEY (`group_id`) REFERENCES `product_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_pricing` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `currency_id` INT UNSIGNED NOT NULL,
  `setup_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `monthly` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  `quarterly` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  `semiannually` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  `annually` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  `biennially` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  `triennially` DECIMAL(12,2) NOT NULL DEFAULT -1.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pricing_prod_curr` (`product_id`, `currency_id`),
  CONSTRAINT `fk_pricing_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_num` VARCHAR(32) NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `invoice_id` INT UNSIGNED NULL,
  `payment_method` VARCHAR(64) NOT NULL DEFAULT '',
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `promo_code` VARCHAR(64) NOT NULL DEFAULT '',
  `status` ENUM('Pending','Active','Fraud','Cancelled') NOT NULL DEFAULT 'Pending',
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_orders_num` (`order_num`),
  KEY `idx_orders_status_created` (`status`, `created_at`),
  KEY `idx_orders_client` (`client_id`),
  CONSTRAINT `fk_orders_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hosting_services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `server_id` INT UNSIGNED NULL,
  `domain` VARCHAR(191) NOT NULL DEFAULT '',
  `username` VARCHAR(64) NOT NULL DEFAULT '',
  `password_enc` TEXT NULL,
  `billing_cycle` VARCHAR(32) NOT NULL DEFAULT 'Monthly',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `next_due_date` DATE NULL,
  `status` ENUM('Pending','Active','Suspended','Terminated','Cancelled','Fraud') NOT NULL DEFAULT 'Pending',
  `suspend_reason` VARCHAR(255) NOT NULL DEFAULT '',
  `dedicated_ip` VARCHAR(45) NOT NULL DEFAULT '',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_services_client_status` (`client_id`, `status`),
  KEY `idx_services_status_due` (`status`, `next_due_date`),
  KEY `idx_services_domain` (`domain`),
  CONSTRAINT `fk_services_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `domains` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `order_id` INT UNSIGNED NULL,
  `domain` VARCHAR(191) NOT NULL,
  `registrar` VARCHAR(64) NOT NULL DEFAULT '',
  `registration_period` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `recurring_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `registration_date` DATE NULL,
  `expiry_date` DATE NULL,
  `next_due_date` DATE NULL,
  `status` ENUM('Pending','Active','Expired','Transferred Away','Cancelled','Fraud') NOT NULL DEFAULT 'Pending',
  `ns1` VARCHAR(191) NOT NULL DEFAULT '',
  `ns2` VARCHAR(191) NOT NULL DEFAULT '',
  `ns3` VARCHAR(191) NOT NULL DEFAULT '',
  `ns4` VARCHAR(191) NOT NULL DEFAULT '',
  `registrar_lock` TINYINT(1) NOT NULL DEFAULT 1,
  `do_not_renew` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_domains_client_status` (`client_id`, `status`),
  KEY `idx_domains_domain` (`domain`),
  KEY `idx_domains_status_due` (`status`, `next_due_date`),
  CONSTRAINT `fk_domains_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_num` VARCHAR(32) NOT NULL DEFAULT '',
  `client_id` INT UNSIGNED NOT NULL,
  `date_created` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `date_paid` DATETIME NULL,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `credit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(64) NOT NULL DEFAULT '',
  `status` ENUM('Draft','Unpaid','Paid','Overdue','Cancelled','Refunded','Collections') NOT NULL DEFAULT 'Unpaid',
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_invoices_status_due` (`status`, `due_date`),
  KEY `idx_invoices_client_status` (`client_id`, `status`),
  KEY `idx_invoices_paid_at` (`date_paid`),
  CONSTRAINT `fk_invoices_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `rel_type` VARCHAR(32) NOT NULL DEFAULT '',
  `rel_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `description` TEXT NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `taxed` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_inv_items_invoice` (`invoice_id`),
  CONSTRAINT `fk_inv_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `invoice_id` INT UNSIGNED NULL,
  `gateway` VARCHAR(64) NOT NULL DEFAULT '',
  `trans_id` VARCHAR(128) NOT NULL DEFAULT '',
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `amount_in` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `fees` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `amount_out` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trans_date` (`date`),
  KEY `idx_trans_client` (`client_id`),
  KEY `idx_trans_invoice` (`invoice_id`),
  KEY `idx_trans_txid` (`trans_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gateway_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway` VARCHAR(64) NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `result` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gateway_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `promotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(64) NOT NULL,
  `type` ENUM('Percentage','Fixed Amount','Free Setup') NOT NULL DEFAULT 'Percentage',
  `value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `recurring` TINYINT(1) NOT NULL DEFAULT 0,
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `uses` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATE NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_promotions_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL DEFAULT '',
  `hidden` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tid` VARCHAR(16) NOT NULL,
  `department_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NULL,
  `admin_id` INT UNSIGNED NULL,
  `name` VARCHAR(120) NOT NULL DEFAULT '',
  `email` VARCHAR(191) NOT NULL DEFAULT '',
  `subject` VARCHAR(255) NOT NULL,
  `priority` ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  `status` ENUM('Open','Answered','Customer-Reply','On Hold','In Progress','Closed') NOT NULL DEFAULT 'Open',
  `last_reply_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tickets_tid` (`tid`),
  KEY `idx_tickets_status_reply` (`status`, `last_reply_at`),
  KEY `idx_tickets_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_replies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NULL,
  `admin_id` INT UNSIGNED NULL,
  `message` MEDIUMTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ticket_replies_ticket` (`ticket_id`),
  CONSTRAINT `fk_replies_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `predefined_replies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(100) NOT NULL DEFAULT 'General',
  `title` VARCHAR(150) NOT NULL,
  `reply` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `body` MEDIUMTEXT NOT NULL,
  `published` TINYINT(1) NOT NULL DEFAULT 1,
  `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_pub` (`published`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `network_issues` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `type` ENUM('Server','System','Other') NOT NULL DEFAULT 'Server',
  `priority` ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  `status` ENUM('Reported','Investigating','In Progress','Outage','Scheduled','Resolved') NOT NULL DEFAULT 'Investigating',
  `start_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `end_date` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_network_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `todos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('New','Pending','In Progress','Completed','Postponed') NOT NULL DEFAULT 'New',
  `due_date` DATE NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_todos_status_due` (`status`, `due_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(32) NOT NULL DEFAULT 'general',
  `name` VARCHAR(120) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` MEDIUMTEXT NOT NULL,
  `disabled` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_email_tpl_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NULL,
  `to_email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `status` ENUM('sent','failed') NOT NULL DEFAULT 'sent',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_logs_client` (`client_id`),
  KEY `idx_email_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NULL,
  `client_id` INT UNSIGNED NULL,
  `description` VARCHAR(500) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_created` (`created_at`),
  KEY `idx_activity_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(120) NOT NULL,
  `setting_value` MEDIUMTEXT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `module_configs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module_type` ENUM('gateway','server','registrar','addon') NOT NULL,
  `module_name` VARCHAR(64) NOT NULL,
  `setting_key` VARCHAR(120) NOT NULL,
  `setting_value` TEXT NULL,
  `is_encrypted` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_module_cfg` (`module_type`, `module_name`, `setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `billable_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `recur` VARCHAR(32) NOT NULL DEFAULT 'One Time',
  `invoice_action` ENUM('no_invoice','next_cron','invoiced') NOT NULL DEFAULT 'no_invoice',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_billable_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quotes` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cancellation_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `service_id` INT UNSIGNED NOT NULL,
  `type` ENUM('Immediate','End of Billing Period') NOT NULL DEFAULT 'End of Billing Period',
  `reason` TEXT NULL,
  `status` ENUM('Pending','Completed') NOT NULL DEFAULT 'Pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cancel_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `affiliates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` INT UNSIGNED NOT NULL,
  `visitors` INT UNSIGNED NOT NULL DEFAULT 0,
  `signups` INT UNSIGNED NOT NULL DEFAULT 0,
  `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `withdrawn` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_affiliates_client` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `knowledgebase_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `hidden` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `knowledgebase_articles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `article` MEDIUMTEXT NOT NULL,
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kb_cat` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `downloads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'General',
  `file_url` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `downloads_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tax_rules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `country` CHAR(2) NOT NULL DEFAULT '',
  `rate` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` INT UNSIGNED NOT NULL,
  `admin_id` INT UNSIGNED NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tnote_ticket` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_credentials` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `domain_pricing` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tld` VARCHAR(32) NOT NULL,
  `registrar` VARCHAR(64) NOT NULL DEFAULT 'resellerclub',
  `register_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
  `transfer_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
  `renew_price` DECIMAL(10,2) NOT NULL DEFAULT 12.99,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_domain_tld` (`tld`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `configurable_options` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_name` VARCHAR(120) NOT NULL,
  `option_name` VARCHAR(120) NOT NULL,
  `option_type` ENUM('dropdown','quantity','yesno') NOT NULL DEFAULT 'dropdown',
  `monthly_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_addons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `billing_cycle` VARCHAR(32) NOT NULL DEFAULT 'Monthly',
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `hidden` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `banned_ips` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `reason` VARCHAR(255) NOT NULL DEFAULT '',
  `expires_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_banned_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `banned_emails` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `domain_or_email` VARCHAR(191) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_banned_email` (`domain_or_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(191) NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pw_reset_email` (`email`),
  KEY `idx_pw_reset_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `email_templates` (`type`, `name`, `subject`, `message`) VALUES
('general', 'Client Signup Welcome Email', 'Welcome to {$company_name}!', '<p>Dear {$client_name},</p><p>Thank you for creating an account with <strong>{$company_name}</strong>.</p><p>You can manage your hosting services, domains, invoices, and support tickets anytime from your Client Area:</p><p><a href="{$system_url}/client">{$system_url}/client</a></p>'),
('general', 'Client Password Reset', 'Password Reset Request — {$company_name}', '<p>Dear {$client_name},</p><p>We received a request to reset your Client Area password. Click the secure link below to choose a new password (valid for 60 minutes):</p><p><a href="{$reset_url}">{$reset_url}</a></p><p>If you did not request a password reset, you can safely ignore this email.</p>'),
('invoice', 'Invoice Created', 'Invoice #{$invoice_num} Generated', '<p>Dear {$client_name},</p><p>A new invoice <strong>#{$invoice_num}</strong> has been generated for your account.</p><p><strong>Amount Due:</strong> {$total}<br><strong>Due Date:</strong> {$due_date}</p><p><a href="{$invoice_url}">View &amp; Pay Invoice</a></p>'),
('invoice', 'Invoice Payment Confirmation', 'Payment Received — Invoice #{$invoice_num}', '<p>Dear {$client_name},</p><p>We have received your payment of <strong>{$amount}</strong> for Invoice <strong>#{$invoice_num}</strong>.</p><p><strong>Gateway:</strong> {$gateway}<br><strong>Transaction ID:</strong> {$trans_id}</p><p>Thank you for your business!</p>'),
('product', 'Hosting Account Welcome Email', 'New Account Information — {$product_name}', '<p>Dear {$client_name},</p><p>Your hosting service <strong>{$product_name}</strong> has been provisioned and is now <strong>Active</strong>.</p><p><strong>Domain:</strong> {$domain}<br><strong>Username:</strong> {$username}<br><strong>Server:</strong> {$server_hostname}</p><p>Login to your Client Area for one-click panel SSO access.</p>'),
('support', 'Support Ticket Opened', '[Ticket #{$tid}] {$subject}', '<p>Dear {$client_name},</p><p>Your support ticket <strong>#{$tid}</strong> ({$subject}) has been opened. Our team will respond shortly.</p>'),
('support', 'Support Ticket Reply', '[Ticket #{$tid}] {$subject}', '<p>Dear {$client_name},</p><p>There is a new staff reply on ticket <strong>#{$tid}</strong>:</p><blockquote style="border-left:3px solid #1858a8;padding-left:12px;margin:12px 0;">{$message}</blockquote><p><a href="{$ticket_url}">View Ticket</a></p>');

SET FOREIGN_KEY_CHECKS = 1;
