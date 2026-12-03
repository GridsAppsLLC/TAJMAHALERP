# Production backup and seeding runbook

## Existing versus new databases

Do not use migrate:fresh, db:wipe, truncate or delete to resolve duplicate permissions. Migrations can insert permissions before seeders. The permission catalog seeder preserves existing IDs, names and soft-deletes and inserts only missing names. On an existing database with users and roles, DatabaseSeeder does not overwrite settings, create default accounts or grant roles. A partially initialized user/role setup requires review. Fresh installations require ERP_BOOTSTRAP_ADMIN_PASSWORD (minimum 16 characters) before seeding; the initial login remains support@admin.com. Remove the temporary bootstrap password after use. Review and explicitly assign any new permissions to existing roles.

## Backup configuration

Rotate exposed keys and set new credentials through Forge Environment only. Never commit credentials. Set AWS_BUCKET, AWS_DEFAULT_REGION, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, a unique BACKUP_ARCHIVE_PASSWORD of at least 24 characters, and ERP_BACKUP_ENABLED=true. Keep the archive password in an independent secure vault; loss means encrypted backups cannot be restored. ERP_BACKUP_NAME and ERP_BACKUP_S3_PREFIX default to tajmahalstock-production. Use a unique prefix per environment.

Private S3 IAM: allow s3:ListBucket with a prefix condition limited to the ERP prefix, and s3:PutObject, s3:GetObject, s3:AbortMultipartUpload on its objects only. Do not grant DeleteObject. Enable Block Public Access, versioning and SSE-S3. Configure lifecycle rules on the two prefixes, e.g. database/ expiration 7 days, full/ expiration 90 days, abort incomplete multipart uploads after 1 day. Versioned buckets also need noncurrent version retention; do not apply rules to unrelated data. Configure Object Lock separately if needed.

The scheduler runs one job each hour at :15 (Asia/Jerusalem application timezone); at 02:15 it includes files and DB, otherwise database only. A separate check runs every 15 minutes; it flags database age over 90 minutes or full age over 26 hours. Backups use a shared local flock, an encrypted ZIP, a gzip MySQL dump, private local storage, S3 upload and head verification of size, SHA-256 metadata and SSE-S3. Local retention: 2 days database and 7 days full, only archives with verified-upload markers are removed. Failed uploads retain the local file for investigation; no remote delete. Remote checks use object age, not a restore test. Alerts are logged and optionally emailed (ERP_BACKUP_ALERT_EMAIL with working SMTP). No automatic S3 lifecycle configuration is performed by the app.

Full backup includes project files and .env/Passport keys if present, excluding vendor, node_modules, .git, runtime cache/logs, backup directories and non-followed symlinks. Review separately mounted/shared uploads; this is not a VM/system config backup. Back up system configuration separately. MySQL tables should use InnoDB for single-transaction consistency.

## Server activation

Run as forge with PHP 8.3. Verify mysqldump path, PHP zip AES support and effective configuration. Move historical files from storage/app/public/backup into storage/app/private/database-backups without overwriting, restrict permissions and deny the old URL in Nginx if any legacy copies remain. The admin backup endpoints now use the private directory. The manual export creates an unencrypted SQL file protected by OS permissions; only authorized users may download it. The PHP-FPM pool and scheduler should run as forge.

Run php8.3 artisan config:clear, php8.3 artisan erp:backup, php8.3 artisan erp:backup --full, php8.3 artisan erp:backup --check, php8.3 artisan schedule:list. Install exactly one cron entry (via Forge Scheduler or crontab) for cd /home/forge/tajmahalstock.com && /usr/bin/php8.3 artisan schedule:run every minute. Keep cron enabled after reboot. Inspect S3 and scheduler logs. Do not schedule raw backup:run or backup:clean; use erp:backup instead.

Restore test: download a full and database-only archive to isolated storage, verify SHA-256 against S3 metadata, decrypt with the separately stored password, validate gzip and import into a disposable MySQL database, restore uploads and test login/read-only business flows. Never restore into the live database as a test. Schedule a regular isolated restore exercise separately.
