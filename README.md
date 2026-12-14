# Hupuna Live Chat (WordPress plugin)

Adds the Hupuna Care chat widget to a WordPress site. The widget, the AI bot and the inbox live in Hupuna Care; this plugin only connects the site and prints one async `<script>` tag.

Slug `hupuna-live-chat` · prefix `hplc_` / `HPLC_` · namespace `Hupuna\LiveChat` · PHP 7.4+ · WordPress 6.0+.

## Layout

| Path | What |
|---|---|
| `hupuna-live-chat.php` | Header, constants, requires, activation hooks, WP-CLI command |
| `includes/class-options.php` | Settings whitelist (`hplc_settings`, autoload) + connection record (`hplc_connection`, not autoloaded) |
| `includes/class-crypto.php` | Site secret encrypted with sodium secretbox, key derived from `AUTH_KEY` + `SECURE_AUTH_SALT` |
| `includes/class-api-client.php` | Calls to Care (`/connect`, `/config`, `/heartbeat`), HMAC signature, error messages |
| `includes/class-connection.php` | Connect by code / paste key / disconnect / check |
| `includes/class-display-rules.php` | Pure "show the chat here?" logic + URL patterns |
| `includes/class-context.php` | Page + WooCommerce product context (filter `hplc_context`) |
| `includes/class-embed.php` | `wp_enqueue_script` (async) + `data-*` attributes + inline `HupunaChat.q` |
| `includes/class-compat.php` | WP Rocket / LiteSpeed / Autoptimize / SiteGround exclusions |
| `includes/class-heartbeat.php` | Twice-daily signed heartbeat, only after connecting by code |
| `includes/class-admin.php`, `admin/views/settings-page.php` | Settings → Hupuna Live Chat (admin-post + nonce + `manage_options`) |
| `includes/class-shortcode.php`, `class-site-health.php`, `class-privacy.php`, `class-cli.php` | Extras |
| `uninstall.php` | Removes options, transients and cron on every site |

## Develop

```bash
composer install
vendor/bin/phpunit          # unit tests (Brain Monkey, no WordPress needed)
vendor/bin/phpcs            # WordPress Coding Standards + PHPCompatibilityWP 7.4+
bash bin/check-version.sh   # header / HPLC_VERSION / Stable tag must match
```

Local Care over http: add `define( 'HPLC_ALLOW_LOCAL_API', true );` to `wp-config.php` (only `localhost` / `127.0.0.1`).

The HMAC test vector in `tests/fixtures/heartbeat-vector-body.json` is also checked by Care (`src/lib/web-chat/plugin-signature-vector.test.ts`); change both together.

## Release

1. Bump the version in the plugin header, `HPLC_VERSION` and `readme.txt` (`Stable tag`) + changelog.
2. Merge to `main`, push tag `x.y.z` → `.github/workflows/deploy.yml` deploys to WordPress.org with `10up/action-wordpress-plugin-deploy` and attaches the zip to a GitHub Release.
3. Readme / banner changes only: `.github/workflows/assets.yml`.

Secrets in the `wordpress-org` environment: `SVN_USERNAME`, `SVN_PASSWORD`. First run: set variable `WPORG_DRY_RUN=true`.
