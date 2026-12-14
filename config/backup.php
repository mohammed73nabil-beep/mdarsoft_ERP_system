<?php

return [
    'disk' => env('BACKUP_DISK', 'local'),
    'directory' => env('BACKUP_DIRECTORY', 'backups'),
    'retention_count' => (int) env('BACKUP_RETENTION_COUNT', 14),
    'mysqldump_path' => env('DB_DUMP_BINARY_PATH'),
    'mysql_path' => env('DB_RESTORE_BINARY_PATH'),
    'max_attachments_bytes' => (int) env('BACKUP_MAX_ATTACHMENTS_BYTES', 50 * 1024 * 1024),
];
