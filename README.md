# PanelDNS — Blesta Provisioning Module

[![Latest Release](https://img.shields.io/github/v/release/hostingsimple/paneldns-blesta)](https://github.com/hostingsimple/paneldns-blesta/releases/latest) [![Release](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/release.yml/badge.svg)](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/release.yml) [![CI](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/ci.yml/badge.svg)](https://github.com/hostingsimple/paneldns-blesta/actions/workflows/ci.yml) [![License](https://img.shields.io/github/license/hostingsimple/paneldns-blesta)](LICENSE) ![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white) ![Blesta](https://img.shields.io/badge/Blesta-6.x-0077B5)

Sell DNS hosting as a Blesta product. The module connects to your PanelDNS reseller account
with an API token (`/api/v1`). Each Blesta service is one PanelDNS sub-client: the module
creates, suspends, unsuspends and deletes it, changes its limits, and gives the customer a
zone and record manager in Blesta's client area.

**Blesta version:** 6.x (Blesta stopped supporting 5.13 on 25 November 2026)  
**PHP version:** 8.2 or later. The tests run on 8.2, 8.3, 8.4 and 8.5; Blesta itself supports 8.2 to 8.4  
**PanelDNS:** 3.104.1 or later (see [Account linking](#account-linking)). Some features need a newer PanelDNS and are left out or fall back on an older one; they are marked below  
**Status:** checked against Blesta's published documentation, developer kit and own modules, and tested against stand-ins for Blesta and PanelDNS, but **not yet on a live Blesta install**. Try it on a test install before you sell it.

---

## Features

| Feature | What it does |
|---|---|
| Create | Makes a new sub-client with the package's limits. It never attaches an existing one (see [Account linking](#account-linking)) |
| Suspend and unsuspend | Changes the sub-client's status. While suspended, its zones cannot be changed |
| Cancel | Deletes the sub-client and its zones, or keeps it suspended for a grace period first |
| Restore a cancelled service | Makes the sub-client active again and drops its deletion date |
| Change package | Sends the new zone and record limits |
| Configurable options | Sell extra zones and records on top of a package (see [Configurable options](#configurable-options)) |
| Default records | Records every new zone of a package starts with |
| Second service | A DNS account email on the order and service forms, because PanelDNS allows each address once per reseller |
| Welcome email | Blesta's own package welcome email, with tags for the nameservers and account email |
| Consent | The terms version is recorded when the sub-client is created |
| DNS control panel first | The main button of the customer's pages signs them in to your DNS control panel. On a zone's page it opens that zone. **Set up [your own portal address](#your-own-portal-address) first** |
| Quick edit | The same customer can make a small change without leaving Blesta: zones (create, delete, import, export), records (14 types, with a form and an explanation for each, and a search), DNSSEC with a check at the registry, expiry dates and nameservers |
| Extra pages, off by default | URL redirects, DMARC reports and query totals, turned on per package |
| Zones for new domains | An optional plugin adds a zone when a customer registers a domain (see [PanelDNS Domains plugin](#paneldns-domains-plugin)) |
| Languages | English, Spanish, French, German and Portuguese |
| Your brand only | Nothing the customer sees names PanelDNS |
| Admin tab | One card with the account, its use and its zones, zones that are not live, comments on records, links into PanelDNS, and linking an existing sub-client by ID |
| Server page | Checks the server, lists its sub-clients, and sets up services that have none |
| Token warnings | Staff see when the API token is about to expire, lacks a scope or is refused |
| Daily status check | Suspends whichever of Blesta and PanelDNS is behind, and logs what staff should look at |
| Daily grace period task | Deletes the sub-clients of cancelled services when their time is up |

---

## Installation

1. **Download** the latest `paneldns-blesta-vX.X.X.zip` from the [Releases](https://github.com/hostingsimple/paneldns-blesta/releases) page.

2. **Copy the files.** Extract the ZIP and copy its `components` and `plugins` folders into the folder
   Blesta is installed in, so that `components/modules/paneldns` exists there. Then click **Install**
   next to PanelDNS in Blesta Admin:  
   `Settings → Company → Modules → Available`

3. **Set a default DNS server in PanelDNS.** Zones your customers create go on it. Without one,
   and without a DNS server ID on the package, a new zone is saved but not live: the customer is
   told so, and the service's PanelDNS tab shows it to staff. An older PanelDNS has no default
   DNS server; enter the ID on the package there.

4. **Set up your own portal address in PanelDNS, before customers use the module.** The main button
   of their pages opens your DNS control panel, and their browser then shows its address. See
   [Your own portal address](#your-own-portal-address).

5. **Add a server** in Blesta Admin:  
   `Settings → Company → Modules → Installed → PanelDNS → Manage → Add Server`

   | Field | Value |
   |---|---|
   | Server Name | A label for your own use |
   | Base URL | The address you sign in to PanelDNS at, starting with `https://` |
   | API Token | See [API token](#api-token) |
   | Nameserver 1 to 4 | Optional. Shown to customers whose zone has no nameservers of its own. Blank uses the ones PanelDNS reports |
   | DNS Contact Email | Optional. Only a tag for the welcome email |

   Saving checks that the address answers, the token is accepted and it has every scope the
   module needs. An older PanelDNS can only say whether the token is accepted.

6. **Create a package** in Blesta Admin:  
   `Packages → Create Package`, with **PanelDNS** as the module.

   | Option | Meaning |
   |---|---|
   | Zone Limit | Zones the customer can have. `0` = your own PanelDNS plan's limit |
   | Record Limit per Zone | Records each zone can have. `0` = your own PanelDNS plan's limit |
   | DNS Server ID | Optional. The PanelDNS DNS server for this package's new zones, instead of the default |
   | Nameserver 1 to 4 | Optional. Shown to this package's customers instead of the server's |
   | DNS Contact Email | Optional. Only a tag for the welcome email |
   | Grace Period (Days) | Days a cancelled customer's sub-client is kept, suspended, before it is deleted. `0` = delete at once. Up to 365 |
   | Default Records | Optional. Up to 20, added to every new zone. See [Default records](#default-records) |
   | URL Redirects per Zone | Redirects customers can add to each zone. `0` = no redirects page. Up to 100. Needs URL redirects in your PanelDNS plan |
   | DMARC Reports | Shows customers the DMARC reports of each zone. Needs DMARC reports in your PanelDNS plan |
   | Query Totals | Shows customers how many queries each zone got in the last day. Needs query logging in PanelDNS |
   | Zones for New Domains | See [PanelDNS Domains plugin](#paneldns-domains-plugin) |

7. **Check the welcome email** on the package. Blesta fills in the text below on a new package;
   see [Welcome email](#welcome-email).

8. **Attach an existing sub-client (optional).** To bind a sub-client that already exists in
   PanelDNS, for example when migrating, add the service **without** "use module", open the
   service's **PanelDNS** tab, enter the sub-client's PanelDNS ID, tick the confirmation and
   click **Link Sub-client**. See [Account linking](#account-linking).

9. **Set up services that have no sub-client (optional).** On the module's server list, click
   **Check and Accounts**. The page lists the server's active and suspended services without a
   sub-client. **Create Sub-clients** makes a new, empty one for each, up to 50 at a time, and
   sends no emails. First link the ones that already exist: an email address PanelDNS already has
   is left for you to look at.

### Your own portal address

**Most customers will see this address**, because **Open DNS control panel** is the main button of their
DNS pages. With your own address, for example `https://dns.yourbrand.com`, they see only your brand.

1. In PanelDNS, go to **Settings → Branding**, enter the address in **Portal domain** and add the two
   DNS records it shows ([White-labelling](https://devdocs.paneldns.com/portal/white-labelling)).
   Your PanelDNS plan must include custom portal domains.
2. Wait until PanelDNS shows it as **Active**. Before that the address does not work.
3. In Blesta, log in as a customer, open a DNS service and click **Open DNS control panel**. Are you signed
   in, and does the browser show your address?

A recent PanelDNS puts your active portal address in the sign-in link by itself. If step 3 still shows
another address, your PanelDNS is older: enter your portal address as the server's **Base URL**.

Without your own address everything works, but customers see the address of PanelDNS.

### Upgrading from 3.3.x

Copy the new files over the old ones, then click **Upgrade** on the module. No setting, package or
service changes. The main button of the customer's pages is a different one now, so first set up
[your own portal address](#your-own-portal-address). If you changed the module's view files, make your
changes again in the new ones.

### Upgrading from 3.2.x

Copy the new files over the old ones, then click **Upgrade** on the module. Servers, their tokens and existing
services are kept, and the two daily tasks are added.

Then check:

- **Every package.** Earlier versions did not save the package options. Open each PanelDNS
  package, set its limits and grace period, and save it. Then change existing services to that
  package again, or set their limits in PanelDNS.
- **The welcome email.** The module no longer sends one itself. Paste the text below into each
  existing package.
- **The server's Base URL.** It must start with `https://`.

---

## Configurable options

Sell more zones or records on top of a package with Blesta's configurable options. Import
`components/modules/paneldns/options.json` under **Packages → Configurable Options**, set your
prices, and add the group to your packages. Its prices are zero until you change them.

| Option name | Adds to |
|---|---|
| `extra_zones` | Zone Limit |
| `extra_records` | Record Limit per Zone |

- The names must be exactly these. The type can be quantity, drop-down, radio or checkbox, with
  whole numbers as values. Text options are ignored, because customers can type anything in them.
- An option adds nothing when the package's limit is `0`, which means your own PanelDNS plan's limit.
- The limits change when the options are ordered or edited, and when the service changes package.
  The new package needs the same options, or the extras end.
- A lower limit deletes nothing. The customer cannot add more until they are below it.

## Default records

One record to a line: name, type and value.

```text
@    A      192.0.2.10
www  CNAME  @
@    MX     10 mail.{domain}
@    TXT    v=spf1 mx -all
```

`@` is the domain itself, and `{domain}` stands for its name. The value of an MX or SRV record starts
with its priority. The records are checked when you save the package. If PanelDNS refuses one for a
zone, the zone stays, the customer is told that some are missing, and the module log says which.

## PanelDNS Domains plugin

The ZIP has a second, optional plugin in `plugins/paneldns_domains`. When a customer registers or
transfers a domain in Blesta, it adds a zone for that domain to the customer's DNS service, with the
package's default records.

To use it, install **PanelDNS Domains** under `Settings → Company → Plugins → Available`, then tick **Zones for New Domains**
on each PanelDNS package that should have it.

- It acts when Blesta makes a domain service active, and only if the same client already has an
  active DNS service on such a package. With more than one, the oldest gets the zone.
- A domain that became active before the DNS service gets no zone. The customer can add it.
- It never changes or deletes a zone, and never changes the domain's nameservers.
- If the zone cannot be added, for example at the zone limit, the domain's order goes on and the
  module log says why.

## Languages

English (`en_us`), Spanish (`es_es`), French (`fr_fr`), German (`de_de`) and Portuguese (`pt_br`;
`pt_pt` uses the same texts). Blesta picks the language. The module log is always in English, and
answers from PanelDNS that staff see are shown as they come. The welcome email of a new package is
filled in in all of them.

---

## API token

1. Log in to PanelDNS as an owner or admin and go to **Settings → API Tokens → Create Token**.
2. If there is a **Billing** preset, choose it and enter your Blesta server's IP address. Such a
   token can last up to 365 days. Any other token lasts up to 90 days.
3. Without the preset, tick these scopes: `sub_clients:read`, `sub_clients:write`, `zones:read`,
   `zones:write`, `records:read` and `records:write`. Do not limit the token to certain zones.
4. Copy the token (it is shown once). It looks like `123|pdns_…`; paste all of it.

**A token stops working on its expiry date, and so do new orders, suspensions and the DNS
manager.** On a PanelDNS that reports it, the module warns staff from 21 days before, on the
server list, on each service's PanelDNS tab and in the module log. Create a new token, then
paste it into the server's **API Token** field. Leaving that field blank keeps the current one.

---

## Welcome email

Blesta sends the package's welcome email when a service is activated. Paste this into packages
that were made before version 3.3.0, and change it as you like:

```text
Your DNS service is ready.

To manage your zones and records, log in to our client area, open this service and choose the DNS tab.

Your nameservers: {service.nameservers}

After you add a zone, its page in the DNS tab shows the nameservers to set where you registered your domain.

Your DNS account email: {service.sub_client_email}
```

Do not put a PanelDNS sign-in link in it: such a link works once and only for a minute. The
customer's DNS tab has a button that makes a new one.

| Tag | Value |
|---|---|
| `{service.nameservers}` | The package's nameservers, else the server's, else the ones PanelDNS reports |
| `{service.sub_client_email}` | The DNS account's email |
| `{package.zone_limit}`, `{package.max_records}` | The package's limits |
| `{package.ns1_hostname}` to `{package.ns4_hostname}`, `{package.soa_email}` | As entered on the package |
| `{module.ns1_hostname}` to `{module.ns4_hostname}`, `{module.soa_email}` | As entered on the server |

---

## Daily tasks

Installing or upgrading the module adds two tasks to Blesta's cron, which must be running. Their
times can be changed under Blesta's automation settings.

| Task | Time | What it does |
|---|---|---|
| PanelDNS Daily Status Check | 08:00 | Compares each service with its sub-client |
| PanelDNS Grace Period Expiry | 09:00 | Deletes the sub-clients of cancelled services when their grace period has ended |

**The status check** covers every service that is not cancelled.

- Blesta decides. A service that is suspended in Blesta has its sub-client suspended again; a
  sub-client that is suspended in PanelDNS has its service suspended in Blesta. Nothing is ever
  unsuspended, and any other difference is only logged.
- A sub-client that PanelDNS does not have never cancels a service. The service gets a warning on
  its PanelDNS tab. When most of a server's sub-clients are missing (3 or more), or PanelDNS
  refuses the token, the token is probably wrong: no service is changed and the module log says so.
- "Too many requests" (429) stops the run; the next one carries on.

**The grace period task** deletes a sub-client, with its zones, only when the service, read again
just before, is still cancelled, its deletion date has come and belongs to this cancellation, and
no live service uses the same sub-client. Otherwise the sub-client is kept and the module log says
why.

---

## API endpoints used

All under `/api/v1`, with the server's token:

| Method | Endpoint | Used for |
|---|---|---|
| GET | `/token` | Scopes, days left and default DNS server (newer PanelDNS) |
| GET | `/licence-status` | The subscription check before a new service; the token check on an older PanelDNS |
| GET | `/legal-version` | The terms version recorded with a new sub-client |
| GET | `/org/nameservers` | Nameservers for the welcome email and client area |
| GET, POST | `/sub-clients` | Daily status check; new service |
| GET, PATCH, DELETE | `/sub-clients/{id}` | Linking; suspend, unsuspend, change package, restore; cancel |
| GET | `/sub-clients/{id}/summary` | Usage and limits |
| POST | `/sub-clients/{id}/sso-token` | The customer's **Open DNS control panel** button, and **Open in DNS control panel** on each zone's page and next to it in the list (PanelDNS 3.245.0 or later opens that zone, an older one the zone list) |
| GET, POST | `/zones` | Zone lists; new zone |
| GET, DELETE | `/zones/{id}` | Ownership check; delete |
| GET | `/zones/{id}/expiry` | Expiry dates (newer PanelDNS) |
| GET | `/zones/{id}/query-logs/summary` | Query totals, when the package shows them (newer PanelDNS) |
| GET | `/zones/{id}/export` | Export |
| POST | `/zones/{id}/import` | Import |
| GET, POST | `/zones/{id}/dnssec` | DNSSEC status; on and off |
| POST | `/zones/{id}/dnssec/parent-check` | **Check DS Records** |
| GET, POST | `/zones/{id}/records` | Record list; new record |
| GET, PATCH, DELETE | `/zones/{id}/records/{id}` | Check, change and delete a record; staff comments |
| GET, POST | `/url-redirects` | Redirects of one zone; new redirect |
| GET, PATCH, DELETE | `/url-redirects/{id}` | Check, change and delete a redirect |
| GET | `/dmarc-reports/summary` | DMARC reports of one zone, when the package shows them |

---

## Files

```
components/modules/paneldns/
├── paneldns.php                  The module
├── config.json                   Version, labels, icon, logo and email tags
├── config/paneldns.php           The default welcome email
├── options.json                  Configurable options to import
├── apis/
│   ├── PanelDnsApi.php           The API client
│   └── PanelDnsLicenceCheck.php  The subscription check
├── language/*/paneldns.php       Every text, one folder per language
└── views/default/
    ├── manage_module.pdt         Staff: server list
    ├── manage_row.pdt            Staff: add and edit a server
    ├── manage_server.pdt         Staff: one server's check and accounts
    ├── tab_admin_actions.pdt     Staff: the service's PanelDNS tab
    ├── admin_record_notes.pdt    Staff: comments on records
    ├── tab_client_usage.pdt      Customer: overview
    ├── zones.pdt, records.pdt, nameservers.pdt, zone_create.pdt, zone_import.pdt
    ├── delete.pdt                Customer: asks before a zone, record or redirect is deleted
    ├── portal_failed.pdt         Customer: the way on when the DNS control panel does not open
    ├── redirects.pdt, dmarc.pdt, queries.pdt
    ├── client_header.pdt, client_nameservers.pdt   Parts of the customer pages
    ├── helpers.pdt               Short names the pages share
    ├── css/dns.css, js/dns.js    The look, printed with each page. The pages work without the script
    ├── service_info.pdt          Both: service details
    └── images/                   Logo, for light and dark

plugins/paneldns_domains/         The optional plugin: zones for new domains
```

## Tests

No Composer, Blesta or network is needed:

```bash
php tests/module-test.php       # the module, against stand-ins for Blesta and PanelDNS
php tests/user-agent-test.php   # the version
php tests/zip-test.php          # builds the release ZIP and checks it (needs bash and zip)
```

They run on every pull request and before every release.

---

## Security notes

- **API token:** stored encrypted by Blesta, never shown again in the server form, and never sent
  to an address it was not entered for.
- **Connections:** `https://` only, and the certificate is always checked. Before anything is
  sent, the host name is resolved and refused if it points to a private or reserved address; the
  request then goes to exactly the address that was checked. Redirects are not followed.
- **Module log:** each request and its result, without the token, sign-in links, email addresses
  or zone file text.
- **Forms:** Blesta's own form token, plus one per service that changes after each successful
  action. Successful actions redirect, so reloading a page repeats nothing.
- **Ownership:** every zone and record action first reads the zone from PanelDNS and checks that
  it belongs to this service's sub-client.
- **Records:** 14 types can be changed: A, AAAA, CNAME, MX, TXT, NS, SRV, CAA, PTR, TLSA, SSHFP,
  HTTPS, NAPTR and ALIAS. Other types, SOA, and records PanelDNS marks as protected or read-only are
  shown but cannot be changed.
- **Redirects and reports:** asked for by zone, and an answer that is not about that zone is not
  shown. A redirect is refused when another of your zones holds its name more exactly.
- **Comments on records** are shown to staff only. PanelDNS shows them to a customer who signs in to
  the DNS control panel, so do not write anything private in them.
- **Query totals** are numbers by answer and by record type. The module never asks for the log itself.
- **Kept answers:** the overview, expiry dates, reports and totals stay in the customer's session for
  up to five minutes, by server and account. So a change made in PanelDNS can take that long to show.
- **Limits:** 60 requests a minute per sub-client; zone and record names up to 253 characters;
  record values up to 4,096; TTL 60 to 86,400; zone files up to 51,200 characters.
- **Errors:** customers see a plain message; the answer from PanelDNS is in the module log.

### Account linking

Blesta does not verify a client's email address, and the values in an order are the
customer's own input. The module therefore treats both as attacker-controlled when it
decides which PanelDNS account a service belongs to:

- A service is bound only to the sub-client whose **PanelDNS-issued ID** is stored on that
  service. That ID is written in two places only: when PanelDNS creates a **new**
  sub-client during provisioning, and by the admin-only **Link sub-client** action.
- Provisioning never links by email and never reuses an ID supplied in the order. If the
  client's email is already used by a sub-client in your reseller account, provisioning
  fails with a clear error. It is never retried with an altered email. For a customer's
  second DNS service, enter a different **DNS Account Email** on the order or the service.
- **Link sub-client** (PanelDNS admin tab, unlinked services only) takes a numeric
  PanelDNS sub-client ID, never an email. It requires an explicit confirmation and checks
  that the sub-client exists in your reseller account. It refuses an ID already stored on
  another Blesta service of the same PanelDNS. If that check cannot run, it refuses rather
  than guessing. The admin is responsible for confirming the sub-client belongs to the
  customer.
- SSO links are minted only for the stored sub-client ID. No client-supplied identity
  (such as a `user_email`) is ever sent to the SSO endpoint. The button next to a zone also
  sends that zone's ID, after checking with PanelDNS that the zone belongs to the stored
  sub-client. If PanelDNS refuses SSO
  because the target is a platform administrator (403 `sso_refused_platform_admin`), the
  client area says the DNS control panel is not available for this account.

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
