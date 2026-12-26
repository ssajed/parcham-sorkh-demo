# Demo automatic request expiry

After deploying the private app to `native_app_demo`:

1. Run `database/migrations/20261226_helper_no_show_penalties.sql` once against the demo database.
2. Add a DirectAdmin cron job to run every minute:

```cron
* * * * * /usr/local/bin/php /home/parchameso/native_app_demo/bin/expire-accompaniments.php >/dev/null 2>&1
```

If the hosting provider uses a versioned PHP CLI binary, replace `/usr/local/bin/php` with the PHP 8.3 CLI path shown by DirectAdmin.

The job expires unanswered open movements at 23:59:59 Asia/Tehran and cancels an accepted agreement when pickup has not been confirmed within 30 minutes after its departure time. The first no-show records one negative strike and notifies the helper; a second no-show suspends the helper account and records a suspension notification.

The helper and seeker request panels also run the expiry service when opened, and the helper's `start` action checks the cutoff before allowing pickup confirmation. The cron job is still required for time-based processing when nobody visits the site.
