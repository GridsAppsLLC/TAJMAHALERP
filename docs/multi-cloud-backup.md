# Taj Mahal multi-cloud backups (Laravel 8 / Spatie 6)

Opt-in with BACKUP_MULTI_CLOUD_ENABLED=true. When enabled, the multi-cloud scheduler takes precedence over ERP_BACKUP_ENABLED; when disabled, the older ERP scheduler is opt-in. Native backup:run writes locally only; use backup:multi-cloud to replicate. Use separate bucket-scoped credentials; do not put keys or the archive password in Git. Use a strong unique password and store it securely off-server; changing it will not re-encrypt existing archives.

Production verification:
1. Confirm PHP ZipArchive supports AES-256, and installed Spatie 6 supports --filename and --only-to-disk. Check outbound HTTPS to the Frankfurt S3 and Amsterdam Spaces endpoints.
2. Configure the new BACKUP_* variables from .env.example, retaining existing AWS_* settings. Set BACKUP_NOTIFY_EMAIL to the monitored address and verify mail delivery.
3. Run php artisan config:cache, php artisan backup:multi-cloud --only-db, php artisan backup:multi-cloud --sync-only, php artisan backup:list.
4. Confirm the same encrypted db-*.zip is present locally and in both buckets under BACKUP_NAME. Download from each provider and test decryption and restore into an isolated database (never overwrite production). Test full backup separately using php artisan backup:multi-cloud.
5. Run php artisan schedule:list and ensure exactly one Laravel schedule:run cron entry runs each minute under the application user. Review storage/logs/multi-cloud-backup.log. The scheduler uses one shared local lock, so overlapping runs are skipped and retried by later scheduled runs. During long-running replication, database backup intervals may slip.
6. No automated cleanup is enabled in the new schedule. Review available disk space and separately approve retention policies for database and full archives before enabling deletion. Existing archives and legacy public dumps are not migrated or removed. ERP_BACKUP_LOCAL_DATABASE_DAYS and ERP_BACKUP_LOCAL_FULL_DAYS apply only to the legacy ERP command. Inspect access to storage/app/public/backup and secure legacy SQL dumps separately.

The new command validates ZIP encryption, uploads independently per provider, retries missing or different-size archives and checks uploaded object size. Object size is not cryptographic integrity verification; restore tests remain mandatory. AWS requires bucket list, object read/write and multipart permissions (including ACL permission if required by IAM); Spaces needs bucket-scoped read/write. Enable private access and versioning in provider consoles. The existing mail configuration is not changed.

Rollback: set BACKUP_MULTI_CLOUD_ENABLED=false and rebuild the config cache to return to the legacy opt-in ERP scheduler; no backups are deleted. Do not use native backup:run concurrently with the new command.
