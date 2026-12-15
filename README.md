# PanelDNS — Blesta Provisioning Module

[![Latest Release](https://img.shields.io/github/v/release/hostingsimple/paneldns-blesta)](https://github.com/hostingsimple/paneldns-blesta/releases/latest) [![Release](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/release.yml/badge.svg)](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/release.yml) [![License](https://img.shields.io/github/license/hostingsimple/paneldns-blesta)](LICENSE) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white) ![Blesta](https://img.shields.io/badge/Blesta-5.x-0077B5)

Sell DNS sub-client accounts as Blesta products. The module connects to your
PanelDNS reseller account via the `/api/v1` REST API using a reseller Bearer token
and drives the full service lifecycle: provision, suspend, unsuspend, terminate,
upgrade/downgrade, and includes a **fully embedded DNS zone and record manager** in
the client area — giving clients the same experience as the WHMCS and HostBill integrations.

**Blesta version:** 5.x  
**PHP version:** 8.0–8.2  
**PanelDNS:** 3.104.1 or later recommended (see [Account linking](#account-linking)); checked against the 3.152.0 API. The nameserver cards use `effective` from `GET /api/v1/org/nameservers`, which 3.152.0 added; an older server's configured nameservers are shown instead  
**Status:** 3.2.1 is the first version that loads on Blesta. Earlier versions failed at class load (see the CHANGELOG). 3.2.2 fixes zone import, consent stamping, the quota pre-flight, paging and client-area messages; 3.2.3 makes the client-area forms work at all (they never reached their handlers before) and stops drift sync cancelling services on a 404 or lifting suspensions; 3.2.4 sends the module's real version in the API User-Agent. It has been checked against Blesta's module template, a stock module and a stubbed test, but **not yet on a live Blesta install**, so smoke-test it before selling it.

---

## Features

| Feature | Description |
|---|---|
| Provision | Creates a sub-client — `POST /api/v1/sub-clients` |
| Suspend | Suspends the sub-client — `PATCH /api/v1/sub-clients/{id}` `{status: "suspended"}` |
| Unsuspend | Reactivates — `PATCH /api/v1/sub-clients/{id}` `{status: "active"}` |
| Terminate | Deletes the sub-client — `DELETE /api/v1/sub-clients/{id}`. PanelDNS 3.106.1+ deletes the sub-client's zones with it; Panel Sync zones are not deleted from DNS but go back to the org |
| Change package | Updates zone/record limits — `PATCH /api/v1/sub-clients/{id}` |
| Grace period | Optional termination grace period; final DELETE fires on expiry via cron |
| Welcome email | SSOlogin link + nameservers sent to client on first provision; resendable from admin |
| GDPR consent | Consent recorded at sub-client creation (`terms_acknowledged` + `terms_version` from `GET /api/v1/legal-version`) |
| No account reuse | Provisioning always creates a **new** sub-client; it never attaches an existing one by email or by an ID in the order input |
| Admin link existing | Admin-only, per-service action to attach an existing sub-client by its PanelDNS ID (see [Account linking](#account-linking)) |
| Drift sync | Daily cron task reconciles Blesta service status with upstream, only ever tightening it (Blesta is the source of truth); a 404 flags the service for review, never cancels it |
| Grace expiry | Daily cron task finalises deletions after grace period ends |
| **Zone list** | Client sees all their DNS zones (every page, up to 5,000); create, delete, export. A delete PanelDNS reports with a `warning` (the DNS server refused) shows that warning |
| **Zone create** | Form with full name validation (253-char, strict regex, no `..`) |
| **Zone import** | Import BIND zone text into an existing zone (51,200-character cap, PanelDNS's limit). Depending on the zone's DNS server, records missing from the file may be replaced |
| **Zone export** | Download BIND zone file directly |
| **Record manager** | Full record CRUD — inline edit, delete, add; 13 record types |
| **DNSSEC** | Enable/disable per zone; DS records shown |
| **Nameservers card** | Overview and per-zone NS instructions for registrar setup |
| **Zone health** | Overview tab flags non-active zones |
| **CSRF protection** | Per-service token, rotated on every successful mutation |
| **Rate limiting** | 60 req/min per sub-client via session sliding window |
| **Ownership checks** | Every zone/record action verifies `sub_client_id` matches — no ID guessing |
| Admin zone list | Admin tab shows the first page of zones (50) with status badges, and the total when there are more |
| Admin re-sync | Admin button to refresh sub-client details |
| Admin resend welcome | Resend the SSO welcome email from admin tab |

---

## Installation

1. **Download** the latest `paneldns-blesta-vX.X.X.zip` from the [Releases](https://github.com/hostingsimple/paneldns-blesta/releases) page.

2. **Upload** in Blesta Admin:  
   `Settings → Modules → Available Modules → Upload Module`  
   Select the ZIP and click **Install**.

3. **Add a server** in Blesta Admin:  
   `Settings → Modules → Installed Modules → PanelDNS → Add Server`

   | Field | Value |
   |---|---|
   | Server Name | Friendly label, e.g. "PanelDNS Production" |
   | Base URL | Root URL of your PanelDNS install, e.g. `https://app.paneldns.com` |
   | API Token | From PanelDNS → Settings → API Tokens (see below) |
   | NS1–NS4Hostname | Nameservers shown to clients in the client area (e.g. `ns1.example.com`) |
   | SOA Email | Email shown in welcome emails as the SOA contact |

   The token is validated against `/api/v1/licence-status` on save.

4. **Create a product** in Blesta Admin:  
   `Packages → Create Package` → choose **PanelDNS** as the module.  
   In the **Module Options** section configure:

   | Field | Description |
   |---|---|
   | Zone Limit | Maximum DNS zones. `0` = inherit reseller org limit |
   | Record Limit | Maximum DNS records. `0` = inherit reseller org limit |
   | Send Welcome Email | Send SSO login link to client on first provision |
   | Auto Create Zone | Automatically create a DNS zone when a domain is ordered (requires hook wiring) |
   | Auto Delete Zone | Automatically delete the zone when a domain expires |
   | Grace Period (days) | Days between termination and final deletion (0 = immediate) |

5. **Order a service** — Blesta calls `addService()` which creates a new sub-client
   using the Blesta client's name and email. If a sub-client with that email already
   exists in your reseller account, provisioning stops with an error; the module does
   not take over the existing sub-client.

6. **Attach an existing sub-client (optional)** — to bind a sub-client that already
   exists in PanelDNS to a Blesta service (for example when migrating), add the service
   **without** "use module", open the service's **PanelDNS** admin tab, enter the
   sub-client's PanelDNS ID, tick the confirmation and click **Link sub-client**. See
   [Account linking](#account-linking).

---

## Credential Setup

### Getting an API Token

1. Log in to your PanelDNS reseller dashboard.
2. Go to **Settings → API Tokens → Create Token**.
3. Enable the **`sub_clients:read`**, **`sub_clients:write`**, **`zones:read`**, **`zones:write`**,
   **`records:read`** and **`records:write`** scopes. Provisioning needs the sub-client scopes;
   the client-area zone and record manager needs the zone and record scopes.
4. Copy the token (shown only once). It looks like `123|pdns_…`: the token id, a `|`, then
   the secret. Paste all of it.
5. Paste it into the Blesta Server form's **API Token** field.

The token is encrypted at rest by Blesta's module field storage.

---

## Cron Tasks

The module registers two cron tasks. Blesta's cron must be running:

```bash
# Add to your server crontab
*/5 * * * * php /path/to/blesta/index.php cron > /dev/null 2>&1
```

| Task | Schedule | Description |
|---|---|---|
| `paneldns_drift_sync` | Daily 08:00 | Reconciles Blesta service status with upstream sub-client status |
| `paneldns_grace_expiry` | Daily 09:00 | Finalises deletions for services past their grace period deadline |

The drift sync:
- Fetches upstream sub-client status for every active/suspended PanelDNS service.
- Blesta is the source of truth: drift sync only tightens. It stamps the Blesta service
  `suspended` if the sub-client is suspended upstream; if Blesta has the service suspended
  and the sub-client is active, it suspends the sub-client again in PanelDNS. It never sets a
  service active, and any other difference is logged, not applied. Canceled services are
  skipped.
- Never cancels a service because PanelDNS answered 404. The 404 is logged and the service is
  flagged for review (a warning on its PanelDNS admin tab); cancel it yourself if the
  sub-client was deleted on purpose. When most of a server's lookups are 404s (3 or more), or
  PanelDNS refuses the token (401/403), the token probably belongs to another organisation:
  that server's services are left alone for the run and the module log says so.
- Stops for the run on a 429 (rate limit); the next run carries on.
- Processes up to 100 services per run.

The grace expiry:
- Scans all terminated services with a non-empty `grace_period_deadline` field.
- For each where the deadline date is today or in the past: calls `DELETE /api/v1/sub-clients/{id}`.
- Clears the deadline field after successful deletion.

---

## API Endpoints Used

All under `/api/v1` (Bearer token auth):

| Method | Endpoint | Used by |
|---|---|---|
| GET | `/api/v1/licence-status` | Credential validation on server save |
| GET | `/api/v1/legal-version` | Terms version sent as `terms_version` (with `terms_acknowledged`) at creation |
| POST | `/api/v1/sub-clients` | `addService` |
| GET | `/api/v1/sub-clients/{id}` | Drift sync; admin "Link sub-client" verification |
| PATCH | `/api/v1/sub-clients/{id}` | `suspendService`, `unsuspendService`, `changeServicePackage` |
| DELETE | `/api/v1/sub-clients/{id}` | `cancelService` (and grace expiry cron) |
| GET | `/api/v1/sub-clients/{id}/summary` | Client tab + admin tab |
| POST | `/api/v1/sub-clients/{id}/sso-token` | SSO "Open Full Portal" button + welcome email |
| GET | `/api/v1/org/nameservers` | Nameservers shown in client area, service notes and welcome email (`effective`, else `nameservers`) |
| GET | `/api/v1/zones` | Zone list in client area (all pages; fixed 50 per page) and admin tab |
| POST | `/api/v1/zones` | Zone create |
| DELETE | `/api/v1/zones/{id}` | Zone delete |
| GET | `/api/v1/zones/{id}/records` | Record list (all pages, 500 per page) |
| POST | `/api/v1/zones/{id}/records` | Record create |
| PATCH  | `/api/v1/zones/{id}/records/{rid}` | Record update |
| DELETE | `/api/v1/zones/{id}/records/{rid}` | Record delete |
| GET | `/api/v1/zones/{id}/export` | Zone export (BIND) |
| POST | `/api/v1/zones/{id}/import` | Zone import (BIND), body `{zone_file}` |
| GET | `/api/v1/zones/{id}/dnssec` | DNSSEC status |
| POST | `/api/v1/zones/{id}/dnssec` | DNSSEC toggle |

---

## File Structure

```
components/modules/paneldns/
├── paneldns.php              # Main module class (extends Module)
├── config.json               # Module metadata
├── apis/
│   └── PanelDnsApi.php        # cURL wrapper for /api/v1
├── language/
│    └── en_us/
       └── paneldns.php        # English language strings
└── views/
  #└── default/
        ├── manage_module.pdt       # Server list
        ├── manage_add_row.pdt    # Add server form (includes NS1–NS4 + SOA fields)
        ├── manage_edit_row.pdt    # Edit server form
        ├── tab_client_usage.pdt   # Client area — overview + usage tiles + NS card
        ├── zones.pdt            # Client area — zone list
        ├── records.pdt           # Client area — zone records + DNSSEC card
        ├── zone_create.pdt        # Client area — create zone form
        ├── zone_import.pdt        # Client area — import BIND zone form
        ├── tab_admin_actions.pdt  # Admin area — sub-client detail + zone list + buttons
        └── service_info.pdt       # Compact service summary panel
```

---

## Security Notes

- The API token is stored encrypted by Blesta (`'encrypted' == 1` field flag).
- All HTTP requests use `CURLOPT_IPRESOLVE_V4` - IPv4 only, preventing IPv6 SSRF rebinding attacks.
- A private-IP check is applied to the resolved primary IP after every cURL response.
- The API token is redacted to `[REDACTED]`y before being passed to any log call.
- SSO login URLs are validated to start with `https://` before use (prevents `javascript:` / `data:` injection).
- TLS verification is respected from Blesta's global `Blesta.curl_verify_ssl` configuration option.
- HTTP (non-TLS) base URLs log a warning to the module log.
- **CSRF**: every client-area mutation is protected by a per-service session token, rotated after each successful change.
- **Rate limiting**: 60 requests/minute per sub-client (session-based sliding window). Clients exceeding this see a generic error; no API calls are made.
- **Ownership enforcement**: zone and record actions resolve the zone's `sub_client_id` from the API and compare it to the authenticated sub-client before any mutation — a client cannot act on another client's zones by guessing an ID.
- **Record type allowlist**: only A, AAAA, CNAME, MX, TXT= NS, SRV, CAA, PTR, TLSA, SSHFP, HTTPS, NAPTR are accepted server-side, regardless of what the client POSTs.
- **Input caps**: zone names ≤ 253 chars, record names ≤ 253 chars, record content ≤ 4096 chars, BIND import ≤ 51,200 characters.

### Account linking

Blesta does not verify a client's email address, and the values in an order are the
customer's own input. The module therefore treats both as attacker-controlled when it
decides which PanelDNS account a service belongs to:

- A service is bound only to the sub-client whose **PanelDNS-issued ID** is stored on that
  service. That ID is written in two places only: when PanelDNS creates a **new**
  sub-client during provisioning, and by the admin-only **Link sub-client** action.
- Provisioning never links by email and never reuses an ID supplied in the order. If the
  client's email is already used by a sub-client in your reseller account, provisioning
  fails with a clear error. It is never retried with an altered email.
- **Link sub-client** (PanelDNS admin tab, unlinked services only) takes a numeric
  PanelDNS sub-client ID, never an email. It requires an explicit confirmation and checks
  that the sub-client exists in your reseller account. It refuses an ID already stored on
  another Blesta service on the same server. If that check cannot run, it refuses rather
  than guessing. The admin is responsible for confirming the sub-client belongs to the
  customer.
- SSO links are minted only for the stored sub-client ID. No client-supplied identity
  (such as a `user_email`) is ever sent to the SSO endpoint. If PanelDNS refuses SSO
  because the target is a platform administrator (403 `sso_refused_platform_admin`), the
  client area shows "Single sign-on is not available for this account".

**Upgrade PanelDNS to 3.104.1 or later.** This module uses only the reseller
`/api/v1/sub-clients` API. That API rejects a duplicate email within your organisation
(422) rather than reusing the account, so the module works against older PanelDNS.
However, PanelDNS before 3.104.1 still attached an existing account to a new org by email
on the Platform API (`POST /platform/v1/orgs`), which other billing integrations use. An
operator running an older PanelDNS is exposed through those paths regardless of this
module. PanelDNS 3.104.1 returns 409 `owner_email_exists` / `user_email_exists` there, and
this module maps those reasons to the same clear admin error if it ever receives them.

---

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

---

## Support

Open an issue at [github.com/hostingsimple/paneldns-blesta](https://github.com/hostingsimple/paneldns-blesta)
or contact support via [paneldns.com](https://paneldns.com).
