<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Settings;

/**
 * Automated and manual SQL database backup service (.sql & .sql.gz) with retention pruning.
 */
final class DatabaseBackupService
{
    public static function backupDir(): string
    {
        $dir = base_path('storage/backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Order allow,deny\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n");
        }
        $indexPhp = $dir . DIRECTORY_SEPARATOR . 'index.php';
        if (!is_file($indexPhp)) {
            @file_put_contents($indexPhp, "<?php http_response_code(403); exit;\n");
        }
        return $dir;
    }

    /**
     * Streams a full MySQL dump of the active database to the supplied chunk writer.
     */
    public static function streamSqlDump(callable $writeChunk): string
    {
        @set_time_limit(0);
        $pdo = Database::pdo();
        $dbName = (string) ($pdo->query('SELECT DATABASE()')->fetchColumn() ?: 'booston_billing');

        $writeChunk("-- Booston Billing SQL Backup\n");
        $writeChunk("-- Database: `{$dbName}`\n");
        $writeChunk('-- Generated: ' . gmdate('Y-m-d H:i:s') . " UTC\n\n");
        $writeChunk("SET NAMES utf8mb4;\n");
        $writeChunk("SET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($tables as $tbl) {
            $safeTbl = '`' . str_replace('`', '``', (string) $tbl) . '`';
            $createRow = $pdo->query("SHOW CREATE TABLE {$safeTbl}")->fetch(\PDO::FETCH_NUM);
            if (!$createRow || empty($createRow[1])) {
                continue;
            }
            $writeChunk("-- Table structure for {$safeTbl}\n");
            $writeChunk("DROP TABLE IF EXISTS {$safeTbl};\n");
            $writeChunk($createRow[1] . ";\n\n");

            $stmt = $pdo->query("SELECT * FROM {$safeTbl}", \PDO::FETCH_ASSOC);
            $batch = [];
            $colList = '';
            while ($row = $stmt->fetch()) {
                if ($colList === '') {
                    $cols = array_map(static fn($c) => '`' . str_replace('`', '``', (string) $c) . '`', array_keys($row));
                    $colList = implode(', ', $cols);
                }
                $vals = [];
                foreach ($row as $v) {
                    $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v);
                }
                $batch[] = '(' . implode(', ', $vals) . ')';
                if (count($batch) >= 100) {
                    $writeChunk("INSERT INTO {$safeTbl} ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if (!empty($batch)) {
                $writeChunk("INSERT INTO {$safeTbl} ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            $writeChunk("\n");
        }
        $writeChunk("SET FOREIGN_KEY_CHECKS = 1;\n");

        return $dbName;
    }

    /**
     * Generates a compressed (.sql.gz) snapshot in storage/backups and prunes older snapshots past $keepCount.
     */
    public static function createCompressedBackup(int $keepCount = 7): array
    {
        $dir = self::backupDir();
        if (!is_dir($dir) || !is_writable($dir)) {
            return ['ok' => false, 'message' => 'Backup directory storage/backups is not writable.'];
        }

        $pdo = Database::pdo();
        $dbName = (string) ($pdo->query('SELECT DATABASE()')->fetchColumn() ?: 'booston_billing');
        $safeBase = preg_replace('/[^a-z0-9_-]/i', '_', $dbName) ?: 'booston_billing';
        $useGz = function_exists('gzopen');
        $ext = $useGz ? '.sql.gz' : '.sql';
        $filename = $safeBase . '_' . date('Y-m-d_His') . $ext;
        $tmpPath = $dir . DIRECTORY_SEPARATOR . $filename . '.tmp';
        $finalPath = $dir . DIRECTORY_SEPARATOR . $filename;

        if ($useGz) {
            $fh = @gzopen($tmpPath, 'wb9');
            if ($fh === false) {
                return ['ok' => false, 'message' => 'Failed to create compressed backup file.'];
            }
            self::streamSqlDump(static function (string $chunk) use ($fh): void {
                gzwrite($fh, $chunk);
            });
            gzclose($fh);
        } else {
            $fh = @fopen($tmpPath, 'wb');
            if ($fh === false) {
                return ['ok' => false, 'message' => 'Failed to open backup file for writing.'];
            }
            self::streamSqlDump(static function (string $chunk) use ($fh): void {
                fwrite($fh, $chunk);
            });
            fclose($fh);
        }

        if (!@rename($tmpPath, $finalPath)) {
            @unlink($tmpPath);
            return ['ok' => false, 'message' => 'Failed to finalize backup archive.'];
        }

        $pruned = self::pruneBackups(max(1, $keepCount));
        return [
            'ok'       => true,
            'filename' => $filename,
            'size'     => (int) (@filesize($finalPath) ?: 0),
            'pruned'   => $pruned,
        ];
    }

    public static function runScheduledIfDue(): string
    {
        if (Settings::get('cron_auto_db_backup', '1') !== '1') {
            return '';
        }
        $today = date('Y-m-d');
        if (Settings::get('cron_auto_db_backup_last_date', '') === $today) {
            return '';
        }
        $keep = max(1, min(90, (int) Settings::get('cron_auto_db_backup_keep', '7')));
        $res = self::createCompressedBackup($keep);
        if (empty($res['ok'])) {
            return '';
        }
        Settings::set('cron_auto_db_backup_last_date', $today);
        Settings::set('cron_auto_db_backup_last_file', (string) $res['filename']);
        try {
            Database::execute(
                'INSERT INTO activity_logs (client_id, description, ip_address, created_at) VALUES (NULL, :d, "cron", NOW())',
                ['d' => "Automated daily SQL backup saved: {$res['filename']} ({$res['pruned']} expired removed)"]
            );
        } catch (\Throwable) {
        }
        return (string) $res['filename'];
    }

    public static function listBackups(): array
    {
        $dir = self::backupDir();
        $entries = @scandir($dir);
        if (!is_array($entries)) {
            return [];
        }
        $list = [];
        foreach ($entries as $entry) {
            if (!preg_match('/^[a-zA-Z0-9_.-]+\.sql(\.gz)?$/', $entry)) {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($full)) {
                continue;
            }
            $size = (int) (@filesize($full) ?: 0);
            $mtime = (int) (@filemtime($full) ?: 0);
            $list[] = [
                'filename'       => $entry,
                'size'           => $size,
                'formatted_size' => $size >= 1048576
                    ? number_format($size / 1048576, 2) . ' MB'
                    : number_format(max(1, (int) round($size / 1024))) . ' KB',
                'mtime'          => $mtime,
                'created_at'     => $mtime > 0 ? date('Y-m-d H:i:s', $mtime) : '',
            ];
        }
        usort($list, static fn(array $a, array $b): int => ($b['mtime'] <=> $a['mtime']) ?: strcmp($b['filename'], $a['filename']));
        return $list;
    }

    public static function pruneBackups(int $keepCount): int
    {
        $list = self::listBackups();
        if (count($list) <= $keepCount) {
            return 0;
        }
        $pruned = 0;
        foreach (array_slice($list, $keepCount) as $old) {
            if (self::deleteBackup((string) $old['filename'])) {
                $pruned++;
            }
        }
        return $pruned;
    }

    public static function resolveBackupPath(string $filename): ?string
    {
        $base = basename(trim($filename));
        if ($base === '' || $base !== trim($filename) || !preg_match('/^[a-zA-Z0-9_.-]+\.sql(\.gz)?$/', $base)) {
            return null;
        }
        $dirReal = realpath(self::backupDir());
        $fileReal = realpath(self::backupDir() . DIRECTORY_SEPARATOR . $base);
        if ($dirReal === false || $fileReal === false || !is_file($fileReal)) {
            return null;
        }
        if (!str_starts_with($fileReal, $dirReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $fileReal;
    }

    public static function deleteBackup(string $filename): bool
    {
        $path = self::resolveBackupPath($filename);
        return $path !== null && @unlink($path);
    }
}
