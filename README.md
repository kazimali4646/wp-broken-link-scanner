# WP Broken Link Scanner

Finds dead links in your posts and pages without slowing the site down. It checks a few posts at a time in the background with WP-Cron.

## Features

- Scans published posts and pages, 5 posts per batch
- Tries `HEAD` first and falls back to `GET` for servers that reject `HEAD`
- Checks each URL only once per batch
- Treats `429 Too Many Requests` as alive, not broken
- Results table under **Tools → Broken Links**, with links to edit each post
- CSV export
- Automatic weekly rescan
- Removes its data on uninstall

## Install

1. Copy to `wp-content/plugins/wp-broken-link-scanner`
2. Activate the plugin
3. Go to **Tools → Broken Links** and click **Scan now**

On low-traffic sites WP-Cron only runs when someone visits. For reliable scans, set a real cron job that hits `wp-cron.php`.

## Filters

```php
// Also scan products
add_filter( 'wpbls_post_types', fn( $types ) => array_merge( $types, array( 'product' ) ) );
```

## Requirements

- Requires: WordPress 5.8+, PHP 7.4+
- Tested up to: WordPress 6.0

## License

GPL-2.0-or-later
