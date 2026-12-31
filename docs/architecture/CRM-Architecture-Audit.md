# Pak Qurtuba Travels CRM: Architecture Audit and Decision Record

- **Date:** 28 December 2026
- **Scope:** the `pqt-crm` WordPress plugin, v0.5.0, as deployed on staging (the CRM is not on live yet), and the Hostinger hosting it runs on.
- **Status:** this is an audit only. Nothing was changed for it. Changes wait for the owner's approval.

> **Read this first.** I wrote this CRM, so I have tried hard not to defend it. Every finding below points to a file, a table, or a command output from the staging server. Where something has **not been measured** (performance, capacity), I say so. I do not guess numbers.

---

## 1. What exists today (the evidence)

### 1.1 Code

| Item | Fact |
|---|---|
| Form | One WordPress plugin, `wordpress-plugins/pqt-crm/`, about 5,000 lines (PHP, templates, CSS and JS). |
| Style | Procedural PHP with prefixed functions (`pqt_crm_*`). There are no classes or namespaces, except the WP-CLI command. |
| Files | `includes/`: accounts, roles, session, tokens, activity, team, self, settings, leads, lead-actions, router, cli. `templates/`: layout plus 16 views. `assets/`: one CSS file and one JS file. |
| Frontend | Server-rendered HTML at `/crm/...`, with its own layout (no theme, no page builder), plain JS and no build step. |
| Routing | Rewrite rules `/crm/{page}/`, then `template_redirect` in `includes/router.php`. There is **no REST API and no webhook endpoint yet.** |
| Background work | **None yet.** There is no `wp_schedule_event`, no queue and no worker. |
| Tests | Two end-to-end scripts run with `wp eval-file`: v0.4 (102 checks) and v0.5 (77 checks). Both pass on staging. **The scripts are not in the repository**, only their result logs on the server. |
| Docs | Header comments in each file, plus `summary.md`. No developer README or architecture document existed until this one. |

### 1.2 Database (MariaDB 12.3, WordPress table prefix)

There are 11 dedicated tables. No CRM data is stored in WordPress posts or users.

| Table | Purpose | Indexes |
|---|---|---|
| `pqt_crm_accounts` | CRM staff accounts. Separate from WP users. | unique username and email |
| `pqt_crm_sessions` | Server-side sessions | unique token_hash, account_id |
| `pqt_crm_tokens` | Setup, reset, email-change and transfer links (hashed) | — |
| `pqt_activity` | Audit log | user_id, subject_id, action, created_at |
| `pqt_crm_leads` | Leads | owner_id, stage, phone_norm, email, source, created_at, unique event_key |
| `pqt_crm_lead_events` | Lead history | lead_id |
| `pqt_crm_tasks` | Calls and follow-ups | (owner_id, status), lead_id |
| `pqt_crm_conversations` | One thread per lead and channel | lead_id, (channel, external_id) |
| `pqt_crm_messages` | Messages | conversation_id, unique external_id |
| `pqt_crm_discoveries` | Outbound found enquiries | unique url_hash, status |
| `pqt_crm_suppression` | Opt-outs (HMAC-hashed phone and email) | unique value_hash |

- **Schema changes:** made with WordPress `dbDelta()` when the plugin version changes (`pqt-crm.php`).
- Settings are WordPress options with `autoload = no`.
- Secrets are one option that holds libsodium `secretbox` ciphertext.

### 1.3 Hosting (measured on the server, 28 Dec 2026)

| Item | Fact |
|---|---|
| Plan | Hostinger shared web hosting (`hostinger_unlimited_v6`), one account for live and staging |
| PHP | 8.3.38, CLI `max_execution_time=0`, `memory_limit=2048M` |
| Disabled functions | `exec`, `shell_exec`, `system`, `passthru`, `popen`, **`proc_open`** (so `wp db export` fails; `mysqldump` works) |
| System cron | Available in hPanel. **Live:** `*/5 * * * * php .../wp-cron.php`. **Staging:** `DISABLE_WP_CRON = 1` and **no system cron**, so scheduled tasks on staging never run. |
| Long-running processes | Not supported on shared hosting. Background shell jobs are stopped after about 10 minutes, and there is no supervisor such as systemd. |
| Incoming HTTPS | Yes. Webhooks can reach WordPress over HTTPS. CRM pages bypass the LiteSpeed cache and the CDN (`DYNAMIC`). |
| Other active plugins | ACF Pro, Classic Editor, CF7, LiteSpeed Cache, SVG Support, Wordfence, WP Mail SMTP, Yoast |

---

## 2. Answers to the 48 questions

### Architecture and dependencies

1. **Why a WordPress plugin?**
   - The owner decided on 24 Dec 2026: no MERN, no n8n and no VPS, no new costs, and it must run on the existing hosting.
   - The package data, forms and mail setup already live in WordPress, so the plugin can use them directly.
   - This was a cost and time decision, not a claim that a plugin is the best design for every future need.

2. **Too tightly coupled?**
   - *Moderately.* The data model is already independent: own tables, own accounts and sessions, no WP users or posts.
   - The coupling is in the runtime. The CRM relies on WordPress for:
     - bootstrap and routing (`add_rewrite_rule`, `template_redirect`);
     - helpers (`wp_salt`, `esc_*`, `sanitize_*`, `$wpdb`, transients, options, `wp_mail`, `media_handle_upload`).

3. **What genuinely needs WordPress?**
   - Reading the package and price data, which is stored as ACF fields.
   - Capturing the website's CF7 forms.
   - Everything else uses WordPress only for convenience.

4. **What could run independently?**
   - Lead and pipeline logic, conversations, the outbound engine, assignment and reporting are plain SQL plus business rules.
   - They could move to another PHP or Node service against the same schema.

5. **If WordPress goes down?** The CRM goes down too, because it runs inside the same PHP application.

6. **Can a CRM fatal error affect the public site?**
   - **Yes, today.** `pqt-crm.php` loads every include file on *every* request, public pages included.
   - The header comment says "the public website never loads any of this code". **That claim is wrong.** It only registers functions and hooks, so normal runtime cost is tiny, but a PHP parse or fatal error in the plugin would break the whole site.
   - Runtime errors inside CRM pages do not affect public pages.
   - See finding **C1**.

7. **Can WP, theme or plugin updates break the CRM?**
   - Theme updates: no. The CRM has its own layout.
   - WordPress core or other plugins: yes, in principle. All active plugins load on `/crm/` requests, for example Wordfence, ACF and Yoast.
   - Risk is low but real. Updates must be tested on staging first, which is already the workflow.

8. **Can it move to an independent app later?**
   - Yes, at reasonable cost. The tables are self-contained and authentication is already independent.
   - The view templates are plain PHP and HTML.
   - The parts to rewrite are routing, sessions and helpers that call WordPress functions.

### Background automation

9. **How will inbound and outbound run in the background?**
   - **Not built yet.** The plan in §5 uses a database job table.
   - A system cron runs a CLI worker every minute.
   - Webhooks only store the event, then the worker processes it.

10. **Will it depend on website visits or WP-Cron?**
    - It must **not**. Live already has a real system cron, but it runs every 5 minutes and calls `wp-cron.php`.
    - The plan is a dedicated 1-minute cron for the CRM worker, independent of visitors.
    - Staging needs a cron added too (finding **H2**).

11. **Can automation run with nobody logged in?** Yes, once the system cron worker exists. It never needs a browser.

12. **How will webhooks be processed?**
    1. The endpoint checks the signature (Meta `X-Hub-Signature-256` HMAC; Google lead form key).
    2. It writes the raw event to an inbox table, keyed by the provider's event ID.
    3. It answers `200` in milliseconds.
    4. The worker processes the event. Optionally, it is also processed right after the response is sent (`litespeed_finish_request` / `fastcgi_finish_request`), so replies are near real-time.
    - None of this exists yet.

13. **How will scheduled follow-ups run?**
    - Due rows in `pqt_crm_tasks` (and later a follow-up job type) will be picked up by the worker.
    - Each one is re-checked against opt-out, the emergency stop, the messaging window and the limits right before sending.

14. **Thousands of messages?**
    - Messages are processed in batches per cron run, with locks.
    - The ceiling is the provider rate limits and AI latency, not MySQL. **Not load-tested.**

15. **Long AI requests vs website speed?**
    - AI calls must run only in the worker (CLI), never inside a visitor's page request.
    - On shared hosting they still share CPU with the site. CLI work does not consume web PHP workers, but it does use the same account's CPU limits.

16. **Failures or a server restart?**
    - Jobs stay in the database. A job that is "running" past its lease time is picked up again.
    - Sending is idempotent per job ID, so a crash cannot double-send.
    - To be built.

### Queue and API reliability

17. **Is there a proper job queue?** **No.** This is the main gap before any automation (finding **C2**).

18. **Retries?** To be built: exponential backoff (1m, 5m, 30m, 2h, 12h), then dead-letter.

19. **Rate limits?** To be built: a per-channel token bucket in the database, and honoring `Retry-After` and Meta/WhatsApp error codes.

20. **Duplicate webhooks?**
    - **Partly built.** `pqt_crm_leads.event_key` and `pqt_crm_messages.external_id` are UNIQUE, so the same event cannot create two leads or two stored messages.
    - Tested: 77/77 suite.
    - Outgoing dedupe (one reply per inbound event) needs the job table's unique `dedupe_key`.

21. **Simultaneous conversations?**
    - Each conversation is processed under a per-conversation lock (MySQL `GET_LOCK`), already used for ownership transfer.
    - Different conversations run in parallel batches.

22. **Monitoring failures?**
    - **Not built.** The Security tab has the placeholder "Errors and delivery failures".
    - An integration log table and health checks are needed (finding **H4**).

23. **Dead-letter or recovery?** Not built. The plan: a job status `dead`, shown in Settings › Security, with a "Retry" button.

24. **API downtime without losing enquiries?**
    - Inbound: the webhook stores the raw event *before* any processing, and providers also retry on non-200.
    - Outbound: the job stays queued and retries.

### Database

25. **Dedicated tables?** Yes, 11 of them (see §1.2).

26. **Normalized?**
    - Mostly. There are a few deliberate denormalizations:
      - `consent_channels` is a comma list;
      - passengers are three columns;
      - contact details live on the lead, with no separate `contacts` table.
    - The last one is the main design debt: one person with several enquiries = several leads linked only by phone or email (finding **M2**).
    - There are no foreign key constraints, which is the usual WordPress style. Integrity is enforced in code.

27. **Indexed?** Yes, for the current filters (§1.2). Free-text search uses `LIKE '%…%'`, which cannot use an index; acceptable up to tens of thousands of rows. **Not measured.**

28. **Large volumes?**
    - The schema is fine for hundreds of thousands of rows on MariaDB.
    - The weak points are the UI: lists are capped at 200 with **no pagination** (finding **M3**), and the inbox uses correlated sub-queries.

29. **Duplicate contacts?**
    - Normalized phone (`03xx` → `923xx`) or email match on open leads from the last 120 days. The new enquiry is added to the existing lead.
    - **Race condition:** two different events for the same new person arriving at the same instant can both create a lead (finding **M1**).

30. **Migrations and versions?**
    - `dbDelta()` runs on a version change. That handles new tables and columns, but not renames or data migrations.
    - There is no migration history table. This is acceptable now; it needs a numbered migrations list before the schema changes in non-additive ways (finding **M4**).

31. **Backup, recovery, retention?**
    - Manual `mysqldump` plus a plugin tarball before each deploy, stored in `~/backups`. Hostinger also keeps its own backups.
    - There is no scheduled CRM-specific backup and no restore drill.
    - Activity-log retention is a setting, but **nothing purges yet** (finding **M5**).
    - There is no lead data-retention policy.

### Security

32. **Independent authentication?**
    - Yes:
      - own accounts table and Argon2id hashes;
      - own `__Host-` session cookie (HttpOnly, Secure, SameSite=Lax);
      - server-side sessions with idle and absolute expiry.
    - A WP login gives no CRM access, and the reverse is also true. Tested in v0.4.

33. **Backend permission checks?**
    - Yes. Every page has a capability in `pqt_crm_pages()`, and every action re-checks record-level rights (`pqt_crm_can_view_lead`, `pqt_crm_can_assign_lead`, `pqt_crm_can_manage`).
    - Tested against changed IDs and forged POSTs.

34. **Customer records and conversations?**
    - Team Members can open only leads they own; other people's leads show with contact details masked.
    - Operators can open only unassigned leads.
    - Pages are `no-store`, `noindex`, `X-Frame-Options: DENY` and never cached.
    - The data is not encrypted at rest. It relies on database access control (shared-hosting MySQL user).

35. **API keys?**
    - Encrypted with libsodium `secretbox`; the key is derived from the WordPress salts in `wp-config.php`. Write-only in the UI, and Supervisor-only.
    - Limits:
      - anyone with file access to `wp-config.php` and DB access can decrypt;
      - **changing the WP salts makes saved keys unreadable** (they must be re-entered).
    - See finding **H3**.

36. **Webhook authentication?** Not built. Planned: Meta HMAC-SHA256 with the app secret, WhatsApp the same, and Google lead forms with the shared `google_key`. A request without a valid signature is rejected before it is stored.

37. **Can a WordPress Administrator read CRM data?**
    - Through the CRM screens: no, because a WP login gives no CRM session.
    - **But** a WP Administrator can install plugins, edit plugin files or use a database plugin, so they *can* reach the data. That is inherent to sharing one installation (finding **H1**).
    - The mitigation is organizational: very few WP admins, with 2FA (Wordfence 2FA is available).

38. **Limitations of sharing an installation?**
    - The same DB user and the same PHP process.
    - Any vulnerable plugin on the public site is a path to CRM data.
    - A plugin fatal error affects both.
    - Resource limits are shared.

39. **SQLi, CSRF, XSS, privilege escalation?**
    - SQLi: all queries use `$wpdb->prepare`, or integer-cast `IN (...)` lists.
    - CSRF: a per-session HMAC token per action (`pqt_crm_csrf_ok`), plus signed form tokens before login.
    - XSS: output escaped with `esc_html`/`esc_attr`/`esc_url`; user text stored with `sanitize_*`.
    - Privilege escalation: role rank checks (`pqt_crm_assignable_roles`); only the Supervisor creates Admins.
    - **No external penetration test has been done.**

40. **Passwords and sessions?**
    - Argon2id hashes; tokens stored as SHA-256.
    - Sessions are revoked on a password change; login is rate-limited (5 per user+IP, 20 per IP, 15-minute lock).
    - Errors are generic; no password is ever displayed or emailed.
    - There is no MFA for CRM accounts yet (finding **H5**).

### Scalability and maintenance

41. **Scaling as usage grows?**
    - Vertically only (a bigger plan, then a VPS). The web UI, worker and database are one box.
    - Splitting the worker out is the first independent scaling step.

42. **Can parts scale independently?** Not today. After the §5 plan, the worker can move to a VPS while the UI stays, with the same database or a remote DB connection.

43. **Will heavy CRM use slow the website?**
    - Page cache: public pages come from the LiteSpeed cache and the CDN, so CRM load rarely touches them.
    - Uncached public requests (forms, search) and the CRM do share CPU and PHP workers. **Not measured.**

44. **Can a new developer understand it?** Fairly. The file per concern layout and header comments help. Procedural PHP is approachable. A developer README is missing (finding **L2**).

45. **Modular and reusable?**
    - The domain logic is reasonably separated (data layer `leads.php`, actions `lead-actions.php`, views).
    - The views contain some query and permission logic.
    - There is no service or interface layer for channels yet. One is needed before adding four channels (finding **H6**).

46. **Tests, logging, docs?**
    - Tests exist but are **outside the repo** (finding **H7**).
    - Logging: an audit log exists; an integration and error log does not.
    - Docs: this document.

47. **Can current hosting handle the workloads?**
    - For the dashboard, webhooks and a 1-minute cron worker at small-business volume: yes, *probably*.
    - Not for continuous long-running workers, sub-minute polling or heavy AI concurrency. **Not load-tested.**

48. **When is a VPS or workers needed?** Move when any of these happens:
    - Worker batches regularly take longer than the cron interval.
    - Customers need replies faster than about 60 seconds and the after-response processing is not enough.
    - Hosting CPU or entry-process limits are hit, as shown in the hPanel resource usage.
    - Outbound discovery needs headless browsing or many parallel searches.
    - The company wants n8n.

---

## 3. Options compared

| Criteria | A. All in WP plugin | B. Hybrid: plugin plus separate worker | C. Independent CRM app |
|---|---|---|---|
| Initial cost | Lowest | Low to medium | Highest (rebuild about 5,000 lines plus everything new) |
| Time | Shortest | Short, and B can start as A | Longest |
| Keeps existing work | 100% | ~100% | ~20% (schema and views as reference) |
| WordPress integration (packages, forms) | Native | Native | Through an API layer to build |
| Security isolation | Weak (shared install) | Better if the worker uses a scoped DB user | Best |
| Availability | Same as the website | Worker can survive a website outage | Independent |
| Background processing | Cron worker on shared hosting, minute-level | Real long-running workers | Real workers |
| API reliability | Good with a DB queue | Better (persistent workers, faster retries) | Same as B |
| Scalability | Vertical only | Worker scales separately | Fully separate |
| Maintenance | One codebase | Two runtimes | New codebase, plus WP bridge |
| Infra cost | Current plan | Current plan, plus a VPS later | VPS or cloud from day one |
| Extensibility | Medium | Good | Best |
| Migration complexity | None | Low (same DB) | High |
| Fit for an internal one-company CRM | Good | Very good | Over-engineered for today |
| Fit for future SaaS | Poor | Poor to medium | Good |

**On the tools:**
- **n8n.** Useful for visual glue between APIs. It needs its own server and adds a second place for business rules and secrets. It is not required: every integration here is a handful of HTTPS calls that are easier to test and secure in code.
- **Laravel or Node workers.** Justified only when the worker moves to a VPS. Even then, a PHP CLI worker that reuses the plugin's functions avoids writing the logic twice.
- **MERN.** No requirement here needs MongoDB or React. The data is relational.

---

## 4. Load assessment (not tested; what to test)

| Scenario | Expected bottleneck | Notes |
|---|---|---|
| 10 staff, hundreds of leads a month | None expected | Well within shared hosting |
| 25 staff, thousands a month | List pages without pagination; `LIKE` search | Add pagination (M3) |
| 50 staff, tens of thousands a month | Search, reporting aggregates, worker batch time | Fulltext index, summary tables, possibly a VPS worker |
| Hundreds of live chats | AI latency, around 2–10 s each (provider-dependent, not measured here), done serially in a 1-minute cron | Process after the response, plus parallel batches; or a VPS worker |
| Thousands of outgoing messages | Provider rate limits and messaging costs, not MySQL | Token bucket, scheduling |

**Load testing needed before go-live of automation:**
1. Use k6 (or similar) on staging for: CRM page latency at 25 to 50 concurrent sessions; webhook endpoint throughput with signed fake events; worker batch duration with 1,000 queued jobs and a mock AI endpoint.
2. Watch the hPanel CPU, memory and entry-process graphs during the test.

---

## 5. Hosting verdict

| Need | Current shared hosting |
|---|---|
| Reliable system cron | ✅ (hPanel cron; live already uses one) |
| Background processes | ⚠️ Cron-driven only; no daemons |
| Incoming webhooks | ✅ |
| Long-running workers | ❌ |
| Queue processing | ✅ with a DB queue and a cron worker, at minute granularity |
| Scheduled automation | ✅ |
| Secret storage | ⚠️ Encrypted with salts from `wp-config.php` on the same server |
| DB performance | Probably fine at this scale; **unmeasured** |
| Resource monitoring | hPanel graphs only |

**Verdict:**
- Stay on the current hosting for building and early operation.
- A VPS is **not** needed yet. It becomes needed under the §2 Q48 triggers.

---

## 6. Code-quality findings

| ID | Priority | Finding | Where | Fix |
|---|---|---|---|---|
| C1 | **Critical** | All CRM code loads on every public request, and the header comment wrongly says it does not. A fatal error in the plugin takes the public site down. | `pqt-crm.php` (requires all `includes/*`) | Load the CRM modules only on `/crm/`, REST, cron and CLI requests; correct the comment; keep a tiny always-loaded bootstrap. |
| C2 | **Critical (before automation)** | No job queue, retries, locking or dead-letter. Automation cannot be built safely without them. | — | Add `pqt_crm_jobs` (type, payload, dedupe_key UNIQUE, status, attempts, run_after, locked_until, last_error) and a CLI worker run by system cron. |
| H1 | High | Shared install: a WP Administrator or a vulnerable public plugin can reach CRM data. | Hosting/WP | Minimal WP admins with 2FA; keep plugins updated; consider a scoped DB user for a future VPS worker. |
| H2 | High | Staging has `DISABLE_WP_CRON=1` and no system cron, so no scheduled work runs there. | staging `wp-config.php` / hPanel cron | Add a staging cron (`* * * * *`) when the worker exists. |
| H3 | High | Secrets key derived from the WP salts: rotating salts silently breaks saved keys; anyone who can read `wp-config.php` and the DB can decrypt. | `includes/settings.php` `pqt_crm_secret_key()` | Use a dedicated `PQT_CRM_SECRET_KEY` constant in `wp-config.php` (fall back to the salts); on a decrypt failure, show "Key unreadable, re-enter". |
| H4 | High | No integration or error log, and no health checks. | Settings › Security placeholder | `pqt_crm_integration_log` table (no payload secrets), failure counters, an email alert on repeated failures. |
| H5 | High | No MFA for CRM accounts (Supervisor and Admins have full customer data). | `includes/session.php` | TOTP for the Supervisor and Admins. |
| H6 | High | No channel abstraction yet; four channels would be written four ways. | — | A small `channel` interface: `send()`, `verify_webhook()`, `parse_event()`, `window_open()`, all with test-mode simulation. |
| H7 | High | Regression tests are outside the repository. | scratchpad only | Move them to `wordpress-plugins/pqt-crm/tests/` (staging-only guard), and document how to run them. |
| M1 | Medium | Duplicate-lead race when two events for the same new person arrive at the same moment. | `pqt_crm_capture_lead()` | `GET_LOCK('pqt_lead_'.phone_norm)` around find-or-create. |
| M2 | Medium | No contacts or customers table: one person = many leads linked only by phone or email; Phase 3 customer portal will need one. | `pqt_crm_leads` | Add `pqt_crm_contacts` and `contact_id` on leads (additive migration) before Phase 3. |
| M3 | Medium | Lists capped at 200 with no pagination; the inbox uses correlated sub-queries. | `pqt_crm_lead_list()`, `pqt_crm_inbox()` | Paginate; store `last_body`/`last_sender` on conversations. |
| M4 | Medium | No migration history; `dbDelta` only adds. | `pqt-crm.php` | A numbered migrations array plus a `pqt_crm_db_version` option. |
| M5 | Medium | Log retention is configurable but never enforced; no lead retention policy. | `settings.php` security tab | Purge job in the worker; agree a retention policy with the owner. |
| M6 | Medium | Views contain query and permission logic, which makes them harder to test. | `templates/views/*.php` | Move data loading into functions that return arrays; views only print. |
| L1 | Low | `pqt_crm_add_message()` uses check-then-insert: a concurrent duplicate hits the UNIQUE key and returns 0 silently. | `includes/leads.php` | Use `INSERT IGNORE` and re-select. |
| L2 | Low | No developer README (setup, deploy, tests, CLI). | — | Add `wordpress-plugins/pqt-crm/README.md`. |
| L3 | Low | N+1 account look-ups in the lead page and lists. | `lead.php`, `leads.php` | Load names once per page (the list already does). |

**Not claimed:**
- That the CRM is production-ready for automation. It is not, until C2, H4 and H6 exist.
- That it has passed a security audit. Only my own tests have been run.

---

## 7. Recommendation

- **Keep the WordPress plugin** for the CRM UI, auth, roles, leads, conversations, reporting and settings. It works, it is tested, and it is cheap to run. A rebuild (Option C) is **not justified** by any current requirement.
- **Add an automation layer inside the same plugin, run as a separate process.** This is "Option B-lite":
  - a DB job queue;
  - a PHP CLI worker started by system cron every minute;
  - signed webhook endpoints that only store events.
  - The worker code is written so it can later run on a VPS against the same database without changes. That move happens only under the Q48 triggers.
- **n8n is not necessary.**
- **A VPS is not necessary now.**
- The existing architecture **is suitable** for the complete system at this company's scale, **once C1, C2, H3, H4 and H6 are done**.

```
                 Visitors                                   Staff (browser)
                    │                                            │
        ┌───────────▼───────────┐                   ┌────────────▼────────────┐
        │ Public WordPress site │                   │  CRM UI  /crm/*          │
        │ (theme, CF7, chatbot) │──lead capture────▶│  (plugin, own sessions)  │
        └───────────┬───────────┘                   └────────────┬────────────┘
                    │                                            │
   Meta / WhatsApp / Google ──signed webhooks──▶ /wp-json/pqt-crm/v1/hook/*  (verify → store → 200)
                    │                                            │
                    ▼                                            ▼
        ┌──────────────────────────── MariaDB (same server) ───────────────────────────┐
        │ accounts · sessions · leads · events · tasks · conversations · messages      │
        │ discoveries · suppression · webhook_events · jobs · integration_log · activity│
        └──────────────────────────────────────▲───────────────────────────────────────┘
                                               │ claim / lease / retry
                              ┌────────────────┴────────────────┐
                              │ Worker (PHP CLI, system cron 1m) │──▶ AI API (when approved)
                              │ jobs: process event, reply,      │──▶ WhatsApp / Messenger / IG / Email
                              │ follow-up, discovery search,     │──▶ Search API (outbound)
                              │ assignment, purge, health check  │
                              └──────────────────────────────────┘
                     Logging: activity (who did what) · integration_log (API calls, errors) · Settings › Security
```

What each part does:

| Part | Responsibility |
|---|---|
| Public site | Content, forms and chat. It hands enquiries to the CRM capture function. It stays up even if automation fails. |
| CRM UI | Staff work and settings. Permission checks on every request. |
| Webhook endpoints | Authenticate, store the raw event once (unique provider ID), reply fast. They contain no business logic. |
| Database | Single source of truth, queue included. |
| Worker | All slow or external work: AI, sending, retries, follow-ups, discovery, purge. |
| External APIs | Used only through the channel interface, with test-mode simulation. |

---

## 8. Improvement plan (keeps all existing work)

| Order | Work | Effort (estimate) | Cost |
|---|---|---|---|
| 1 | **C1** load the CRM only where needed; **H7** tests into the repo; **L2** README | ~0.5 day | none |
| 2 | **C2** job queue plus CLI worker plus staging cron; **H4** integration log; **M1** lock | 2–3 days | none |
| 3 | **H6** channel interface with test-mode simulation; webhook endpoints with signature checks | 2–3 days | none |
| 4 | **H3** dedicated secret key; **H5** MFA for the Supervisor and Admins | 1–2 days | none |
| 5 | Website forms and chatbot → capture (Phase 2 inbound) | 1–2 days | none |
| 6 | **M2** contacts table, **M3** pagination, **M4** migrations, **M5** retention | 2 days | none |
| Later | Real channels and AI after approvals; load test; VPS worker only if triggers hit | — | provider usage; VPS only if needed |

**Stays unchanged:** auth, roles, team, activity, lead data model, views.

**Refactor:** loading (C1), view data loading (M6).

**Add:** queue, worker, webhooks, channel layer, logs.

**Replace:** nothing.

**Risks and rollback:**
- Every step goes to staging first, with a DB dump and a plugin tarball before deploy (current practice).
- Schema changes are additive only, so rolling back means restoring the previous plugin folder.

---

## 9. Architecture decision record

- **Decision:** keep the CRM as a WordPress plugin with independent data and authentication. Add a database-backed job queue and a cron-driven PHP CLI worker, plus signed webhook endpoints. Keep the worker portable to a VPS.
- **Context:**
  - one company, about 5 to 50 staff;
  - owner requirement of no new fixed costs;
  - existing package data in WordPress;
  - Hostinger shared hosting with system cron but no daemons.
- **Alternatives considered:**
  - A: plugin with WP-Cron only. Rejected: visitor-dependent and no queue.
  - B with n8n. Rejected for now: extra server and a split place for logic and secrets.
  - C: a Laravel, Nest or MERN rebuild. Rejected for now: high cost, little benefit at this scale; revisit for SaaS.
- **Trade-offs accepted:**
  - shared-install security boundary (H1);
  - minute-level automation latency, reduced by processing after the response;
  - vertical scaling until the worker moves.
- **Security boundaries:**
  - CRM sessions are separate from WP sessions.
  - Permissions are checked server-side per record.
  - Secrets are encrypted and write-only, Supervisor-only.
  - Webhooks are signature-verified.
  - Opt-outs are hashed and absolute.
  - Automation is never attributed to an employee.
- **Scaling path:**
  1. pagination and indexes;
  2. the worker on a VPS against the same DB;
  3. a read replica or managed DB;
  4. an independent app only if SaaS becomes a goal.
- **Technology rationale:**
  - PHP and MariaDB are already present and paid for.
  - The data is relational.
  - Every integration is HTTPS and JSON, which PHP handles without extra runtimes.
