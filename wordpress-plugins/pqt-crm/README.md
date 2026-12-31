# Pak Qurtuba CRM (WordPress plugin `pqt-crm`)

The staff CRM at `/crm/`. It has its own sign-in, separate from WordPress users.
It covers leads, the pipeline, handover with a comment, tasks, inbox, outbound discovery and automation settings.
Design decisions are in `docs/architecture/CRM-Architecture-Audit.md`.

## Layout

| Path | What |
|---|---|
| `pqt-crm.php` | Bootstrap. Public website pages do **not** load the CRM modules: only `/crm/…`, `/wp-json/pqt-crm/v1/…`, WP-CLI, cron and the worker load them. |
| `includes/accounts, roles, session, tokens, mfa, self, team, activity` | Sign-in (Argon2id, server sessions, two-step codes) and the team. |
| `includes/leads, lead-actions` | Leads, contacts, duplicates, consent and opt-out, assignment, tasks, conversations, discovery. |
| `includes/queue.php` | Job queue in the database with atomic claim, lease, back-off, dead letter and periodic purge/health. Also the integration log. |
| `includes/channels.php` | Channel layer: WhatsApp Cloud API, Messenger, Instagram, email. Sending is always queued and checked twice. |
| `includes/webhooks.php` | Signed endpoints `/wp-json/pqt-crm/v1/hook/meta` and `/hook/google`. Each event is stored once, answered fast and processed by the worker. |
| `includes/settings.php` | Automation settings and encrypted connection keys. |
| `bin/worker.php` | Worker for the system cron. Web access to it is blocked. |
| `tests/` | Regression tests (staging only). Web access is blocked. |

## Server setup (per site)

1. **Secret key.** Add it to `wp-config.php`. It is generated on the server and never shown:
   `wp config set PQT_CRM_SECRET_KEY "$(php -r 'echo base64_encode(random_bytes(32));')" --type=constant`
   Back up `wp-config.php` with the database. Keys saved in the CRM cannot be read without it.
   To rotate it, set the new key and enter the connection keys again in Automation settings. Values saved under the old WordPress-salt key are still read.
2. **Worker cron.** Runs every minute:
   `/usr/bin/php /home/<user>/domains/<site>/public_html[/staging]/wp-content/plugins/pqt-crm/bin/worker.php`
   The run time is visible under Automation settings › Security.

## Commands

- `wp pqt-crm worker [--seconds=50]` runs the queue by hand.
- `wp pqt-crm mfa-reset --email=<email> --yes` switches off two-step sign-in for a person who lost their phone.
- `wp pqt-crm recover-owner …` and `setup-owner …`: see `includes/cli.php`.

## Tests (staging only, they refuse to run elsewhere)

```
wp eval-file wp-content/plugins/pqt-crm/tests/test-v04.php   # accounts, roles, sessions
wp eval-file wp-content/plugins/pqt-crm/tests/test-v05.php   # leads foundation
wp eval-file wp-content/plugins/pqt-crm/tests/test-v06.php   # queue, worker, webhooks, sending, MFA
```

Each test suite makes temporary `@example.test` rows and removes them at the end. No real message is ever sent.

## Safety defaults

Every sending switch starts **off** and test mode starts **on**.

The emergency stop blocks all messages, including messages sent by staff.

Messages are never sent to a customer who has opted out.

A message whose delivery is unclear is marked *not confirmed*. It is never resent automatically, for example after a timeout or a worker crash.

## Moving the worker to another server later

Today the worker needs:

- WordPress loaded (`wp-load.php`);
- `$wpdb`;
- options and transients;
- `wp_remote_*`;
- `wp_mail`;
- the hooks `apply_filters('pqt_crm_job_*')`.

To move it, replace these with a small adapter (PDO, an HTTP client, SMTP). The job, channel and webhook logic does not change.
