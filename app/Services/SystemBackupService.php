<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

class SystemBackupService
{
    public const VALID_FILENAME_PATTERN = '/^backup_[\w\-]+\.zip$/';

    public function diskName(): string
    {
        return (string) config('backup.disk', 'local');
    }

    public function directory(): string
    {
        return trim((string) config('backup.directory', 'backups'), '/\\');
    }

    public function backupRootPath(): string
    {
        $disk = Storage::disk($this->diskName());
        $dir = $this->directory();

        if (! $disk->exists($dir)) {
            $disk->makeDirectory($dir);
        }

        return $disk->path($dir);
    }

    /**
     * Create a full system backup (.zip) containing database.sql, manifest.json,
     * and optional ZATCA XML / attachments within safe size limits.
     */
    public function createBackup(string $trigger = 'manual', ?string $createdBy = null): array
    {
        if (! in_array($trigger, ['manual', 'scheduled', 'pre_restore'], true)) {
            $trigger = 'manual';
        }

        $rootPath = $this->backupRootPath();
        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "backup_{$timestamp}_{$trigger}.zip";
        $zipPath = $rootPath . DIRECTORY_SEPARATOR . $filename;

        // Avoid rare same-second collision
        if (file_exists($zipPath)) {
            $filename = "backup_{$timestamp}_" . substr(uniqid(), -4) . "_{$trigger}.zip";
            $zipPath = $rootPath . DIRECTORY_SEPARATOR . $filename;
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'erp_backup_' . uniqid('', true);
        if (! @mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('تعذر إنشاء مجلد مؤقت للنسخ الاحتياطي.');
        }

        $sqlPath = $tempDir . DIRECTORY_SEPARATOR . 'database.sql';

        try {
            $tablesCount = $this->dumpDatabase($sqlPath);
            $sha256 = hash_file('sha256', $sqlPath);
            $dbName = (string) config('database.connections.' . config('database.default') . '.database');

            $manifest = [
                'filename' => $filename,
                'created_at' => now()->toIso8601String(),
                'database' => $dbName,
                'tables_count' => $tablesCount,
                'sql_size_bytes' => filesize($sqlPath) ?: 0,
                'trigger' => $trigger,
                'created_by' => $createdBy ?? (auth()->user()?->name ?? 'system'),
                'sha256' => $sha256,
                'app_env' => config('app.env'),
            ];

            $manifestPath = $tempDir . DIRECTORY_SEPARATOR . 'manifest.json';
            file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('تعذر إنشاء ملف الأرشيف المضغوط.');
            }

            $zip->addFile($sqlPath, 'database.sql');
            $zip->addFile($manifestPath, 'manifest.json');

            $this->addOptionalAttachments($zip);

            $zip->close();

            $manifest['file_size'] = filesize($zipPath) ?: 0;

            return $manifest;
        } finally {
            $this->deleteDirectory($tempDir);
        }
    }

    /**
     * List all available backups sorted newest first.
     */
    public function listBackups(): array
    {
        $rootPath = $this->backupRootPath();
        $files = glob($rootPath . DIRECTORY_SEPARATOR . 'backup_*.zip') ?: [];
        $items = [];

        foreach ($files as $filePath) {
            $filename = basename($filePath);
            if (! preg_match(self::VALID_FILENAME_PATTERN, $filename)) {
                continue;
            }

            $manifest = $this->readManifestFromZip($filePath);
            $items[] = [
                'filename' => $filename,
                'created_at' => $manifest['created_at'] ?? date('c', filemtime($filePath)),
                'trigger' => $manifest['trigger'] ?? $this->inferTriggerFromFilename($filename),
                'created_by' => $manifest['created_by'] ?? 'غير معروف',
                'file_size' => filesize($filePath) ?: 0,
                'tables_count' => $manifest['tables_count'] ?? null,
                'sha256' => $manifest['sha256'] ?? null,
                'has_manifest' => $manifest !== null,
                'modified_ts' => filemtime($filePath) ?: 0,
            ];
        }

        usort($items, fn (array $a, array $b) => $b['modified_ts'] <=> $a['modified_ts']);

        return $items;
    }

    /**
     * Validate and resolve a backup file path safely (prevents Path Traversal).
     */
    public function resolveBackupPath(string $filename): ?string
    {
        if (basename($filename) !== $filename) {
            return null;
        }

        if (! preg_match(self::VALID_FILENAME_PATTERN, $filename)) {
            return null;
        }

        $rootReal = realpath($this->backupRootPath());
        if ($rootReal === false) {
            return null;
        }

        $targetReal = realpath($rootReal . DIRECTORY_SEPARATOR . $filename);
        if ($targetReal === false || ! is_file($targetReal)) {
            return null;
        }

        $rootPrefix = rtrim($rootReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (! str_starts_with($targetReal, $rootPrefix)) {
            return null;
        }

        return $targetReal;
    }

    /**
     * Safely restore a backup after verifying manifest.json, sha256, and taking a pre_restore backup.
     */
    public function restoreBackup(string $filename, ?string $performedBy = null): array
    {
        $zipPath = $this->resolveBackupPath($filename);
        if ($zipPath === null) {
            throw new RuntimeException('ملف النسخة الاحتياطية غير صالح أو غير موجود.');
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'erp_restore_' . uniqid('', true);
        if (! @mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            throw new RuntimeException('تعذر إنشاء مجلد مؤقت للاستعادة.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                throw new RuntimeException('تعذر فتح ملف النسخة الاحتياطية.');
            }

            $zip->extractTo($tempDir);
            $zip->close();

            $manifestPath = $tempDir . DIRECTORY_SEPARATOR . 'manifest.json';
            $sqlPath = $tempDir . DIRECTORY_SEPARATOR . 'database.sql';

            if (! is_file($manifestPath) || ! is_file($sqlPath)) {
                throw new RuntimeException('النسخة الاحتياطية تالفة: ملف manifest.json أو database.sql مفقود.');
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (! is_array($manifest) || empty($manifest['sha256'])) {
                throw new RuntimeException('ملف manifest.json غير صالح.');
            }

            $actualSha = hash_file('sha256', $sqlPath);
            if (! hash_equals((string) $manifest['sha256'], (string) $actualSha)) {
                throw new RuntimeException('فشل التحقق من سلامة النسخة (SHA-256 غير متطابق).');
            }

            // Take automatic pre-restore safety backup before modifying database
            $preRestore = $this->createBackup('pre_restore', $performedBy ?? 'system');

            $this->importDatabase($sqlPath);

            Artisan::call('cache:clear');
            Artisan::call('permission:cache-reset');

            return [
                'restored_from' => $filename,
                'pre_restore_backup' => $preRestore['filename'],
            ];
        } finally {
            $this->deleteDirectory($tempDir);
        }
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->resolveBackupPath($filename);
        if ($path === null) {
            return false;
        }

        return @unlink($path);
    }

    /**
     * Keep only the latest N backups configured in config('backup.retention_count').
     */
    public function pruneOldBackups(?int $retentionCount = null): int
    {
        $keep = $retentionCount ?? (int) config('backup.retention_count', 14);
        if ($keep < 1) {
            $keep = 1;
        }

        $backups = $this->listBackups();
        if (count($backups) <= $keep) {
            return 0;
        }

        $toDelete = array_slice($backups, $keep);
        $deleted = 0;

        foreach ($toDelete as $item) {
            if ($this->deleteBackup($item['filename'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    protected function dumpDatabase(string $outputSqlPath): int
    {
        $connectionName = config('database.default');
        $config = config("database.connections.{$connectionName}");
        $tablesCount = count(DB::select('SHOW TABLES'));

        $mysqldump = $this->findBinary(
            config('backup.mysqldump_path'),
            ['C:\\xampp\\mysql\\bin\\mysqldump.exe', 'mysqldump']
        );

        if ($mysqldump !== null && $this->canUseShellExec()) {
            $defaultsFile = $this->createMysqlDefaultsFile($config);
            try {
                $cmd = sprintf(
                    '%s --defaults-extra-file=%s --single-transaction --routines --triggers --hex-blob %s > %s 2>&1',
                    escapeshellarg($mysqldump),
                    escapeshellarg($defaultsFile),
                    escapeshellarg((string) ($config['database'] ?? '')),
                    escapeshellarg($outputSqlPath)
                );

                $output = [];
                $exitCode = 0;
                @exec($cmd, $output, $exitCode);

                if ($exitCode === 0 && is_file($outputSqlPath) && filesize($outputSqlPath) > 0) {
                    return $tablesCount;
                }

                $sanitized = $this->sanitizeError(implode("\n", $output), (string) ($config['password'] ?? ''));
                Log::warning('mysqldump failed, falling back to PDO export', ['error' => $sanitized]);
            } finally {
                @unlink($defaultsFile);
            }
        }

        return $this->exportViaPdo($outputSqlPath);
    }

    protected function exportViaPdo(string $outputSqlPath): int
    {
        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $handle = fopen($outputSqlPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('تعذر فتح ملف SQL للكتابة.');
        }

        try {
            fwrite($handle, "-- ERP Accounting SQL Backup (PDO)\n");
            fwrite($handle, '-- Generated at: ' . now()->toIso8601String() . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
            $tablesCount = count($tables);

            foreach ($tables as $row) {
                $table = $row[0];
                $quotedTable = '`' . str_replace('`', '``', $table) . '`';

                $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';

                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                fwrite($handle, $createSql . ";\n\n");

                $stmt = $pdo->query("SELECT * FROM {$quotedTable}");
                $batch = [];
                while ($dataRow = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $values = array_map(function ($val) use ($pdo) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        return $pdo->quote((string) $val);
                    }, array_values($dataRow));

                    $batch[] = '(' . implode(',', $values) . ')';

                    if (count($batch) >= 100) {
                        fwrite($handle, "INSERT INTO {$quotedTable} VALUES " . implode(',', $batch) . ";\n");
                        $batch = [];
                    }
                }

                if (! empty($batch)) {
                    fwrite($handle, "INSERT INTO {$quotedTable} VALUES " . implode(',', $batch) . ";\n");
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");

            return $tablesCount;
        } finally {
            fclose($handle);
        }
    }

    protected function importDatabase(string $sqlPath): void
    {
        $connectionName = config('database.default');
        $config = config("database.connections.{$connectionName}");

        $mysql = $this->findBinary(
            config('backup.mysql_path'),
            ['C:\\xampp\\mysql\\bin\\mysql.exe', 'mysql']
        );

        if ($mysql !== null && $this->canUseShellExec()) {
            $defaultsFile = $this->createMysqlDefaultsFile($config);
            try {
                $cmd = sprintf(
                    '%s --defaults-extra-file=%s %s < %s 2>&1',
                    escapeshellarg($mysql),
                    escapeshellarg($defaultsFile),
                    escapeshellarg((string) ($config['database'] ?? '')),
                    escapeshellarg($sqlPath)
                );

                $output = [];
                $exitCode = 0;
                @exec($cmd, $output, $exitCode);

                if ($exitCode === 0) {
                    return;
                }

                $sanitized = $this->sanitizeError(implode("\n", $output), (string) ($config['password'] ?? ''));
                Log::warning('mysql CLI restore failed, falling back to PDO import', ['error' => $sanitized]);
            } finally {
                @unlink($defaultsFile);
            }
        }

        $this->importViaPdo($sqlPath);
    }

    protected function importViaPdo(string $sqlPath): void
    {
        $pdo = DB::connection()->getPdo();
        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new RuntimeException('تعذر قراءة ملف database.sql.');
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            $pdo->exec($sql);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    protected function createMysqlDefaultsFile(array $config): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'mycnf_');
        if ($tmpFile === false) {
            throw new RuntimeException('تعذر إنشاء ملف إعدادات MySQL المؤقت.');
        }

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $user = (string) ($config['username'] ?? 'root');
        $pass = (string) ($config['password'] ?? '');

        $content = "[client]\n"
            . "host=\"{$host}\"\n"
            . "port=\"{$port}\"\n"
            . "user=\"{$user}\"\n"
            . "password=\"{$pass}\"\n";

        file_put_contents($tmpFile, $content);
        @chmod($tmpFile, 0600);

        return $tmpFile;
    }

    protected function findBinary(?string $configuredPath, array $candidates): ?string
    {
        if (! empty($configuredPath) && is_file($configuredPath)) {
            return $configuredPath;
        }

        foreach ($candidates as $candidate) {
            if (str_contains($candidate, DIRECTORY_SEPARATOR) || str_contains($candidate, '/')) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            } elseif ($this->canUseShellExec()) {
                $whichCmd = PHP_OS_FAMILY === 'Windows' ? 'where ' . escapeshellarg($candidate) : 'command -v ' . escapeshellarg($candidate);
                $out = [];
                $code = 0;
                @exec($whichCmd, $out, $code);
                if ($code === 0 && ! empty($out[0])) {
                    return trim($out[0]);
                }
            }
        }

        return null;
    }

    protected function canUseShellExec(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return ! in_array('exec', $disabled, true);
    }

    protected function sanitizeError(string $message, string $password): string
    {
        if ($password !== '') {
            return str_replace($password, '***', $message);
        }

        return $message;
    }

    protected function addOptionalAttachments(ZipArchive $zip): void
    {
        $maxBytes = (int) config('backup.max_attachments_bytes', 50 * 1024 * 1024);
        $totalBytes = 0;
        $backupDirReal = realpath($this->backupRootPath());

        $candidateDirs = [
            storage_path('app/private/zatca'),
            storage_path('app/public'),
        ];

        foreach ($candidateDirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $real = $file->getRealPath();
                if ($real === false) {
                    continue;
                }

                if ($backupDirReal !== false && str_starts_with($real, $backupDirReal)) {
                    continue;
                }

                $size = $file->getSize();
                if (($totalBytes + $size) > $maxBytes) {
                    return;
                }

                $relative = 'attachments/' . ltrim(str_replace(storage_path('app'), '', $real), '/\\');
                $zip->addFile($real, str_replace('\\', '/', $relative));
                $totalBytes += $size;
            }
        }
    }

    protected function readManifestFromZip(string $zipPath): ?array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return null;
        }

        try {
            $content = $zip->getFromName('manifest.json');
            if ($content === false) {
                return null;
            }

            $decoded = json_decode($content, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        } finally {
            $zip->close();
        }
    }

    protected function inferTriggerFromFilename(string $filename): string
    {
        if (str_contains($filename, '_pre_restore.zip')) {
            return 'pre_restore';
        }
        if (str_contains($filename, '_scheduled.zip')) {
            return 'scheduled';
        }

        return 'manual';
    }

    protected function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
