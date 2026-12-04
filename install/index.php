<?php
declare(strict_types=1);

define('BOOSTON_INSTALLING', true);

require_once dirname(__DIR__) . '/app/Core/Helpers.php';
require_once dirname(__DIR__) . '/app/Core/Auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('BOOSTONINSTALL');
    session_start();
}

$lockFile   = base_path('storage/install.lock');
$configFile = base_path('config/config.php');

if (is_file($lockFile) && is_file($configFile)) {
    http_response_code(403);
    echo '<!doctype html><html><body style="font-family:system-ui,sans-serif;padding:40px;text-align:center;">'
        . '<h2>Booston Billing is already installed.</h2>'
        . '<p>Remove <code>storage/install.lock</code> only if you intentionally need to re-run the installer.</p>'
        . '<p><a href="' . e(app_url('admin')) . '">Go to Admin Area</a></p>'
        . '</body></html>';
    exit;
}

$step = (int) ($_GET['step'] ?? $_POST['step'] ?? 1);
$step = max(1, min(4, $step));
$error = '';

$checks = [
    'php_version' => [
        'label' => 'PHP Version >= 8.2.0',
        'ok'    => version_compare(PHP_VERSION, '8.2.0', '>='),
        'val'   => PHP_VERSION,
    ],
    'pdo_mysql' => [
        'label' => 'PDO MySQL Extension',
        'ok'    => extension_loaded('pdo_mysql'),
        'val'   => extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing',
    ],
    'openssl' => [
        'label' => 'OpenSSL Extension',
        'ok'    => extension_loaded('openssl'),
        'val'   => extension_loaded('openssl') ? 'Loaded' : 'Missing',
    ],
    'mbstring' => [
        'label' => 'Mbstring Extension',
        'ok'    => extension_loaded('mbstring'),
        'val'   => extension_loaded('mbstring') ? 'Loaded' : 'Missing',
    ],
    'curl' => [
        'label' => 'cURL Extension',
        'ok'    => extension_loaded('curl'),
        'val'   => extension_loaded('curl') ? 'Loaded' : 'Missing',
    ],
    'json' => [
        'label' => 'JSON Extension',
        'ok'    => extension_loaded('json'),
        'val'   => extension_loaded('json') ? 'Loaded' : 'Missing',
    ],
    'redis' => [
        'label' => 'Redis Extension (Optional — falls back to File/APCu)',
        'ok'    => true,
        'val'   => extension_loaded('redis') ? 'Loaded (Fast Cache Ready)' : 'Not loaded (File Cache fallback)',
    ],
    'writable_config' => [
        'label' => 'Writable config/ directory',
        'ok'    => is_dir(base_path('config')) || @mkdir(base_path('config'), 0755, true),
        'val'   => is_writable(base_path('config')) ? 'Writable' : 'Check permissions',
    ],
    'writable_storage' => [
        'label' => 'Writable storage/ directory',
        'ok'    => (is_dir(base_path('storage')) || @mkdir(base_path('storage'), 0755, true)) && is_writable(base_path('storage')),
        'val'   => is_writable(base_path('storage')) ? 'Writable' : 'Check permissions',
    ],
];

$allChecksOk = true;
foreach ($checks as $item) {
    if (!$item['ok']) {
        $allChecksOk = false;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 2) {
        $dbHost = trim((string) ($_POST['db_host'] ?? '127.0.0.1'));
        $dbPort = (int) ($_POST['db_port'] ?? 3306);
        $dbName = trim((string) ($_POST['db_name'] ?? ''));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');

        $redisEnabled = isset($_POST['redis_enabled']);
        $redisHost    = trim((string) ($_POST['redis_host'] ?? '127.0.0.1'));
        $redisPort    = (int) ($_POST['redis_port'] ?? 6379);
        $redisPass    = (string) ($_POST['redis_pass'] ?? '');

        if ($dbName === '' || $dbUser === '') {
            $error = 'Database name and username are required.';
        } else {
            try {
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
                $pdo = new PDO($dsn, $dbUser, $dbPass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                $schemaPath = __DIR__ . '/schema.sql';
                $sql = file_get_contents($schemaPath);
                if ($sql === false) {
                    throw new RuntimeException('Unable to read install/schema.sql.');
                }

                // Execute schema statements cleanly
                $statements = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql) ?: []));
                foreach ($statements as $stmt) {
                    if ($stmt !== '' && !str_starts_with($stmt, '--')) {
                        $pdo->exec($stmt);
                    }
                }

                $_SESSION['install_db'] = [
                    'host'     => $dbHost,
                    'port'     => $dbPort,
                    'database' => $dbName,
                    'username' => $dbUser,
                    'password' => $dbPass,
                    'charset'  => 'utf8mb4',
                ];
                $_SESSION['install_redis'] = [
                    'enabled'  => $redisEnabled,
                    'host'     => $redisHost,
                    'port'     => $redisPort,
                    'password' => $redisPass,
                    'db'       => 0,
                ];

                header('Location: ?step=3');
                exit;
            } catch (Throwable $ex) {
                $error = 'Connection / Schema Import failed: ' . $ex->getMessage();
            }
        }
    } elseif ($step === 3) {
        $companyName = trim((string) ($_POST['company_name'] ?? 'Booston Hosting'));
        $appUrl      = rtrim(trim((string) ($_POST['app_url'] ?? app_url())), '/');
        $firstName   = trim((string) ($_POST['first_name'] ?? 'Admin'));
        $lastName    = trim((string) ($_POST['last_name'] ?? 'User'));
        $username    = trim((string) ($_POST['username'] ?? 'admin'));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $password    = (string) ($_POST['password'] ?? '');

        $dbCfg    = $_SESSION['install_db'] ?? null;
        $redisCfg = $_SESSION['install_redis'] ?? ['enabled' => false, 'host' => '127.0.0.1', 'port' => 6379, 'password' => '', 'db' => 0];

        if (!is_array($dbCfg)) {
            header('Location: ?step=2');
            exit;
        }
        if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $error = 'Valid username, email, and password (minimum 8 characters) are required.';
        } else {
            try {
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbCfg['host'], $dbCfg['port'], $dbCfg['database']);
                $pdo = new PDO($dsn, $dbCfg['username'], $dbCfg['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                $pdo->beginTransaction();

                $pdo->exec("INSERT IGNORE INTO admin_roles (id, name, permissions) VALUES (1, 'Full Administrator', '{\"all\":true}')");

                $stmt = $pdo->prepare(
                    'INSERT INTO admins (role_id, username, email, password_hash, first_name, last_name, status)
                     VALUES (1, :u, :e, :p, :fn, :ln, "active")'
                );
                $stmt->execute([
                    'u'  => $username,
                    'e'  => $email,
                    'p'  => \App\Core\Auth::hashPassword($password),
                    'fn' => $firstName,
                    'ln' => $lastName,
                ]);

                $pdo->exec("INSERT IGNORE INTO currencies (id, code, prefix, suffix, rate, is_default) VALUES (1, 'USD', '$', ' USD', 1.000000, 1)");
                $pdo->exec("INSERT IGNORE INTO ticket_departments (id, name, email, hidden, sort_order) VALUES (1, 'General Support', '', 0, 1)");

                $defaultSettings = [
                    'company_name'    => $companyName,
                    'system_url'      => $appUrl,
                    'system_email'    => $email,
                    'default_theme'   => 'light',
                    'version'         => '1.0.0',
                    'cron_last_run'   => '',
                ];
                $setStmt = $pdo->prepare(
                    'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                );
                foreach ($defaultSettings as $k => $v) {
                    $setStmt->execute(['k' => $k, 'v' => $v]);
                }

                $pdo->commit();

                $appKey = bin2hex(random_bytes(32));
                $configExport = [
                    'app' => [
                        'name' => 'Booston Billing',
                        'url'  => $appUrl,
                        'key'  => $appKey,
                    ],
                    'db'    => $dbCfg,
                    'redis' => $redisCfg,
                ];

                $phpContent = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($configExport, true) . ";\n";
                if (!is_dir(base_path('config'))) {
                    @mkdir(base_path('config'), 0755, true);
                }
                if (!is_dir(base_path('storage/cache'))) {
                    @mkdir(base_path('storage/cache'), 0755, true);
                }
                if (!is_dir(base_path('storage/logs'))) {
                    @mkdir(base_path('storage/logs'), 0755, true);
                }

                file_put_contents($configFile, $phpContent, LOCK_EX);
                file_put_contents($lockFile, 'Installed at ' . date('c') . "\n", LOCK_EX);

                unset($_SESSION['install_db'], $_SESSION['install_redis']);
                header('Location: ?step=4');
                exit;
            } catch (Throwable $ex) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Setup failed: ' . $ex->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install — Booston Billing</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(app_url('public/assets/img/brand/icon.svg')) ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css">
  <style>
    :root { --tblr-primary: #1858a8; --tblr-primary-rgb: 24, 88, 168; }
    body { background: #f1f5f9; font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
    .brand-bar { background: #0f2c59; color: #fff; }
    .card { border: 1px solid #e2e8f0; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
  <div class="brand-bar py-3 mb-4">
    <div class="container-tight d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <img src="<?= e(app_url('public/assets/img/brand/logo-white.svg')) ?>" alt="BoostonBilling" height="30" style="width:auto;display:block;">
        <span class="opacity-75 small">Setup Wizard</span>
      </div>
      <span class="badge bg-white text-primary">Step <?= (int) $step ?> of 4</span>
    </div>
  </div>

  <div class="container-tight flex-fill pb-5">
    <?php if ($error !== ''): ?>
      <div class="alert alert-danger mb-3"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card">
      <div class="card-body p-4">
        <?php if ($step === 1): ?>
          <h3 class="card-title mb-3">1. System Requirements Check</h3>
          <div class="list-group list-group-flush mb-4">
            <?php foreach ($checks as $c): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                <span><?= e($c['label']) ?></span>
                <span class="badge <?= $c['ok'] ? 'bg-success-lt text-success' : 'bg-danger-lt text-danger' ?>"><?= e($c['val']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex justify-content-end">
            <?php if ($allChecksOk): ?>
              <a href="?step=2" class="btn btn-primary">Continue to Database Setup &rarr;</a>
            <?php else: ?>
              <button class="btn btn-secondary" disabled>Fix requirements to continue</button>
            <?php endif; ?>
          </div>

        <?php elseif ($step === 2): ?>
          <h3 class="card-title mb-3">2. Database &amp; Cache Configuration</h3>
          <form method="post" action="?step=2">
            <input type="hidden" name="step" value="2">
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label">MySQL Host</label>
                <input type="text" name="db_host" class="form-control" value="<?= e($_POST['db_host'] ?? '127.0.0.1') ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Port</label>
                <input type="number" name="db_port" class="form-control" value="<?= e((string) ($_POST['db_port'] ?? '3306')) ?>" required>
              </div>
              <div class="col-md-12">
                <label class="form-label">Database Name</label>
                <input type="text" name="db_name" class="form-control" value="<?= e($_POST['db_name'] ?? '') ?>" placeholder="booston_billing" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Database Username</label>
                <input type="text" name="db_user" class="form-control" value="<?= e($_POST['db_user'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Database Password</label>
                <input type="password" name="db_pass" class="form-control">
              </div>
            </div>

            <hr class="my-4">
            <h4 class="mb-3">Redis Cache (Optional — Recommended for High Traffic)</h4>
            <label class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="redis_enabled" value="1">
              <span class="form-check-label">Enable Redis Caching</span>
            </label>
            <div class="row g-3 mb-4">
              <div class="col-md-5">
                <label class="form-label">Redis Host</label>
                <input type="text" name="redis_host" class="form-control" value="127.0.0.1">
              </div>
              <div class="col-md-3">
                <label class="form-label">Port</label>
                <input type="number" name="redis_port" class="form-control" value="6379">
              </div>
              <div class="col-md-4">
                <label class="form-label">Password (if any)</label>
                <input type="password" name="redis_pass" class="form-control">
              </div>
            </div>

            <div class="d-flex justify-content-between">
              <a href="?step=1" class="btn btn-outline-secondary">&larr; Back</a>
              <button type="submit" class="btn btn-primary">Connect &amp; Import Schema &rarr;</button>
            </div>
          </form>

        <?php elseif ($step === 3): ?>
          <h3 class="card-title mb-3">3. Company &amp; Administrator Setup</h3>
          <form method="post" action="?step=3">
            <input type="hidden" name="step" value="3">
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label">Company Name</label>
                <input type="text" name="company_name" class="form-control" value="<?= e($_POST['company_name'] ?? 'Booston Hosting') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">System URL</label>
                <input type="url" name="app_url" class="form-control" value="<?= e($_POST['app_url'] ?? app_url()) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" value="<?= e($_POST['first_name'] ?? 'Admin') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" value="<?= e($_POST['last_name'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Admin Username</label>
                <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? 'admin') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Admin Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required>
              </div>
              <div class="col-md-12">
                <label class="form-label">Admin Password (min 8 chars)</label>
                <input type="password" name="password" class="form-control" minlength="8" required>
              </div>
            </div>
            <div class="d-flex justify-content-end">
              <button type="submit" class="btn btn-primary">Complete Installation &rarr;</button>
            </div>
          </form>

        <?php else: ?>
          <div class="text-center py-4">
            <h2 class="text-success mb-2">Installation Complete!</h2>
            <p class="text-secondary mb-4">Booston Billing is configured and the installer is now locked.</p>
            <a href="<?= e(app_url('admin')) ?>" class="btn btn-primary px-4">Open Admin Area</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
