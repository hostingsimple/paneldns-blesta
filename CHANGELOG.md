# Changelog — PanelDNS Blesta Provisioning Module

All notable changes are documented here. Follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [3.4.1] — 2026-12-25

A change of words. No settings, no saved data and no view files with new code.

### Changed

- **The button is now called "Open DNS control panel" (BUTTON-NAME-01)**, and **Open in DNS control
  panel** next to a zone. They were "Open DNS Portal" and "Open in DNS Portal". PanelDNS's WHMCS and
  HostBill modules use the same words. The sentences about it changed too, in all languages. If your
  own help pages name the button, change them.

---

## [3.4.0] — 2026-12-25

A new look for the customer's DNS pages and the staff pages, and **the main button for customers now
opens your DNS portal**. The pages inside Blesta are still there, as **Quick edit**. No settings and no
saved data change.

### Upgrading from 3.3.x

- **More customers will now see the address of your DNS portal.** If you have not set up your own
  portal address, do it first: see "Your own portal address" in the README.
- Copy the files over the old ones and click **Upgrade** on the module.
- If you changed the module's view files, make your changes again in the new ones.

### Changed

- **The DNS portal comes first (PORTAL-FIRST-01).** **Open DNS Portal** is the main button of every
  customer page. On a zone's page it opens that zone. The pages inside Blesta come second, as **Quick
  edit** (was Zones). When the portal does not open, the message offers Quick edit. A suspended
  account has no portal button on its overview, because the portal does not let it in.
- **A new look (LOOK-01).** A band names the account or zone, says how it is doing and has the main button.
  One row of tabs leads to every page of a zone. States are a colour, a dot and a word. Records read
  as type, name and value, with the zone's own part of a name dimmed. The colours follow your Blesta
  theme, light or dark. The style reaches only the module's own pages, and nothing is loaded from
  another website.
- **On a phone** each line of a list is a block with its buttons below it, and nothing scrolls
  sideways except the row of tabs. The button to add a record is above the records, and its form
  opens when it is needed.
- **Nameservers and DNSSEC have a page of their own (NAMESERVERS-PAGE-01)**, a tab of the zone. DNSSEC was on
  the records page.
- **Staff pages.** The service's PanelDNS tab is one card: the sub-client, its state, its use and its
  zones, with **Open in PanelDNS** as the main button. The server pages and the comments on records
  have the same look, and fit a phone.
- Links in bookmarks and emails keep working. Who may do what has not changed.

### Fixed

- **An import says what it can do (IMPORT-ASK-01).** It can replace the records a zone has. The page says so,
  offers a copy of them first, and needs a tick, which is also checked on the server.
- **Deleting asks on a page of its own (DELETE-ASK-01).** It names the zone, record or redirect. The
  question needed JavaScript before, and without it the button deleted at once.
- **A full account is not offered another zone (LIMIT-01).** It is told how many zones it has used.
- **Nameservers come with the order of the steps:** first the records, then the nameservers, then the
  wait.
- **Every record type is explained** in one sentence.
- **A message about a field is next to that field (FIELD-ERROR-01)**, and is read out with it.
- **A zone that is suspended or still being set up says what that means**, not only a zone that is
  not live.
- **The name of the staff tab (ADMIN-TAB-01)** is given to Blesta as text, as its developer documentation asks.

---

## [3.3.0] — 2026-12-25

For Blesta 6 and PHP 8.2 or later. **Read "Upgrading" first: existing packages need their options
saved again and a welcome email.**

### Upgrading from 3.2.x

- Copy the files over the old ones and click **Upgrade** on the module. Servers, tokens and services are kept, and
  the two daily tasks are added.
- Open every PanelDNS package, set its limits and grace period, and save it: earlier versions did
  not store them. Then change existing services to that package again to send the limits.
- Paste the welcome email from the README into every existing package. The module no longer sends
  its own.
- A server's Base URL must start with `https://`.
- Set a default DNS server in PanelDNS, or a DNS Server ID on the package.

### Fixed

- **Every API call ended in a PHP error (MODULE-LOG-01).** The API client called Blesta's protected
  `Module::log()` from outside the module, so a server could not even be saved.
- **Package options were not stored (PACKAGE-SAVE-01).** `addPackage()` and `editPackage()` returned
  nothing, so every service got the default limits. They return the options now, and check them.
- **The daily tasks never ran (CRON-REG-01).** They were described but not registered. `install()`,
  `upgrade()`, `uninstall()` and `cron()` do that now, and the tasks read every service, not one page.
- **Cancelling with a grace period (CANCEL-SAFE-01, GRACE-SAFE-01).** The service is not cancelled if the sub-client
  could not be suspended. Restoring a service clears its deletion date. A sub-client is deleted
  only when its service, read again just before, is still cancelled and due, and no live service
  uses the same sub-client.
- **New zones were on no DNS server (ZONE-SERVER-01, NOT-LIVE-01).** They go on the package's DNS server, or
  PanelDNS's default. A zone that is on none is shown as "not live yet", and staff are told.
- **Client-area forms use Blesta's form helper (TAB-URL-01, REDIRECT-01)**, which adds Blesta's form token,
  and post to the tab's own address. A successful action redirects, so reloading repeats nothing;
  a failed one keeps what was typed.
- **A page that could not be loaded looked like an empty account.** It says so now.
- **Customers no longer see the PanelDNS name or its error texts (WHITE-LABEL-01)**, in pages, messages
  or exported zone files. The details are in the module log.
- **The portal button (PORTAL-LINK-01)** makes its sign-in link when it is clicked, not with the
  page, and uses the address PanelDNS gives.
- **Changes that wait are not called done (APPROVAL-202-01, DNSSEC-PENDING-01):** a change that needs approval, and DNSSEC
  that is still being turned off. The question before turning DNSSEC off says to remove the DS
  records first.
- **Record editor (RECORD-LOCK-01, RECORD-PRIO-01).** Records of other types, and protected or read-only ones, are
  shown without buttons. A priority can be removed. The TTL range is 60 to 86,400. The question
  before deleting names the record.
- **Nameservers (ZONE-NS-01)** are the zone's own, then the package's, the server's and
  PanelDNS's.
- **A customer's second DNS service (SERVICE-FIELDS-01).** The order and service forms have a DNS
  account email. An address in use is explained to staff; an existing sub-client is never attached
  by email.
- **Limits and counts:** the record limit is per zone and says so, 0 reads as your plan's limit,
  and the admin tab gives the real number of zones. Its links open the reseller's own pages.
- Warnings PanelDNS returns with a new zone are shown.

### Added

- **Token checks (TOKEN-CHECK-01).** With a PanelDNS that offers it, saving a server checks the token's
  scopes, and staff are warned from 21 days before the token expires. The README covers renewal.
- **DNS Server ID** on the package.
- **Configurable options (OPTIONS-01).** `extra_zones` and `extra_records` add to the package's
  limits, on an order, an upgrade, a downgrade and a package change. Only values that Blesta has for
  the option count; what a customer types into a text option is ignored. A lower limit deletes
  nothing. `options.json` has both options, ready to import and price.
- **Default records (DEFAULT-RECORDS-01).** Up to 20 per package, added to every new zone and
  checked like a customer's own. If one is refused the zone stays, the customer is told that some
  are missing, and the module log says which.
- **Comments on records, for staff (RECORD-NOTE-01),** on the service's PanelDNS tab. Customers never
  see them in Blesta.
- **ALIAS records (ALIAS-01)**, which point the domain itself to another host name.
- **Expiry dates (EXPIRY-01)** of a zone's domain and certificates, where PanelDNS has them.
- **PanelDNS Domains, a second plugin in the ZIP (DOMAIN-ZONE-01).** It adds a zone when a customer
  with an active DNS service registers or transfers a domain. It does nothing until it is installed
  and turned on for a package.
- **URL redirects (REDIRECT-URL-01)** for customers, with a limit per package. Off by default.
- **Open in DNS Portal, next to each zone (PORTAL-ZONE-01).** It signs the customer in and opens that
  zone, after checking that the zone is theirs. It needs PanelDNS 3.245.0; an older one opens the
  zone list.
- **Check DS Records (DNSSEC-CHECK-01)** asks the registry whether its DS records match the zone.
- **A form per record type (RECORD-FORM-01)**, so SRV, CAA, TLSA, SSHFP, HTTPS and NAPTR records are
  filled in part by part, and **a record search (RECORD-SEARCH-01)**. Both work without JavaScript.
- **Spanish, French, German and Portuguese**, in the pages, the errors and the welcome email.
- **A page per server (SETUP-01)**: it checks the server, lists its sub-clients with their
  services, and creates the sub-clients of services that have none, up to 50 at a time. It never
  links by email.
- **DMARC reports (DMARC-01) and query totals (QUERY-TOTALS-01)** for customers. Off by default. The
  totals are numbers only: visitors' addresses and the names they asked for are never shown.
- **Labels and logo:** services are named by their account email, servers by their name.
- **Tests.** `tests/module-test.php` runs the module against stand-ins for Blesta and PanelDNS, and
  `tests/zip-test.php` builds and checks the release ZIP. They run on every pull request on PHP 8.2
  to 8.5, and before a release.

### Changed

- **The welcome email is Blesta's own (WELCOME-01).** Edit it on the package. The module gives new
  packages a neutral text and tags for the nameservers and account email. The old email, its
  "Send Welcome Email" option and the resend button are gone.
- **"Auto Create Zone" and "Auto Delete Zone" are gone.** They did nothing.
- **Connections (API-GUARD-01).** `https://` only, the certificate is always checked, and the
  address is checked before anything is sent. The stored token is not sent to a changed address.
- **Module log (LOG-SAFE-01).** Requests and results without tokens, sign-in links, email addresses or
  zone file text.
- **Fewer requests (CACHE-01).** The overview, expiry dates, reports and totals are kept in the
  customer's session for up to five minutes. Any change made in the client area clears them.
- Every page was rebuilt with Blesta's form helpers and Bootstrap markup, with a label on every
  field, and fits a 360-pixel screen.
- The README's installation steps copy the files into Blesta's folders, the way Blesta documents.
- Requires PHP 8.2 or later. Blesta 5 is no longer supported by Blesta.

### Tested

- `tests/module-test.php`: 116 tests pass on PHP 8.5.6. Undoing the fixes and checks one at a time
  (127 separate edits) made a test fail every time.
- `tests/user-agent-test.php`: 7 of 7. `tests/zip-test.php`: 5 of 5.
- The pages were looked at in Chrome at 360 pixels, and most at 1,100, with Bootstrap 4 and 5.
- The translations were not checked by native speakers.

**Still not run on a live Blesta install.**

---

## [3.2.4] — 2026-12-15

### Fixed

- **The User-Agent's version was typed in by hand (UA-VERSION-01).** Every API call sent
  `User-Agent: paneldns-blesta/3.2.3`, a literal in `PanelDnsApi.php` that each release had
  to remember to bump. PanelDNS 3.178.2+ records which integration an org uses from this
  header. `PanelDnsApi::userAgent()` now reads the version from `config.json`, the file Blesta
  reads the module's version from, so it cannot go stale. It sends `paneldns-blesta/3.2.4`.
  The `paneldns-blesta/` prefix PanelDNS matches is unchanged.
- The `@version` tag in `paneldns.php`'s header, a second copy of the version, is gone.
  `config.json` is the only place to bump.

### Tested

New `tests/user-agent-test.php`, committed. It is standalone: no Composer and no Blesta, and
it runs with `php tests/user-agent-test.php`. The release ZIP leaves it out. It checks 7
things:
- `config.json` declares a version
- `userAgent()` is `paneldns-blesta/<that version>`
- the headers `request()` sends carry it
- PanelDNS's `#^paneldns-blesta/#i` pattern matches it
- `PanelDnsApi.php` has no literal version
- `request()` takes its headers from `requestHeaders()`
- the top CHANGELOG entry equals `config.json`

All 7 pass. `php -l` passes on the changed files. **Still not run on a live Blesta install.**

---

## [3.2.3] — 2026-11-30

### Fixed

- **No client-area form ever did anything (FORM-FIELD-01).** Every client-area form posts
  `pdns_action`, but `tabClientUsage()` read `paneldns_action`, so zone create, delete and
  import, record add, edit and delete, and the DNSSEC toggle all just re-rendered the page.
  This has been so in every released version, which means 3.2.2's import, quota and
  delete-warning fixes could not be reached from the client area either. The reader now uses
  `pdns_action`. Zone create also read `name` where its form posts `zone_name`, so even a
  dispatched create was refused as an empty name. 3.2.2's stub test called the handlers
  directly and missed both; the new walk test below drives the real request path.
- **Drift sync lifted suspensions (DRIFT-TRUTH-01).** A service Blesta had suspended whose
  sub-client was active in PanelDNS was set active in Blesta, so a suspension for non-payment
  or abuse ended the night after anyone re-activated the sub-client in PanelDNS. As the WHMCS
  modules: Blesta is the source of truth and drift sync only tightens. That case now suspends
  the sub-client again in PanelDNS; an active service whose sub-client is suspended is still
  suspended in Blesta; any other difference (pending, in review) is logged "drift reported,
  not applied". Canceled services are not looked up any more.
- **The overview always said "Provisioning is pending" (OVERVIEW-VARS-01).** The view shows the
  **Manage DNS Zones** button only when `$sub_client_id` is set, and nothing set it. The
  zone-health widget (`$zone_health`) and the zone list header (`$zones_used`, `$zone_limit`)
  were never set either. The overview now passes the sub-client id and up to five non-active
  zones from the first page of `GET /api/v1/zones`; the zone list passes the count it listed
  and `limits.zones` from the sub-client summary.
- **The confirm() handlers used `addslashes(htmlspecialchars(…))` (JS-ESC-01).** HTML escaping
  inside a JavaScript string, which the browser undoes before the script runs; the record
  type in the record-delete confirm comes from the API. Zone delete, record delete and the
  DNSSEC toggle now use `Paneldns::jsString()` (`json_encode` with the `JSON_HEX_*` flags),
  HTML-escaped for the attribute, as paneldns-hostbill 2.5.2.
- The client area's rate-limit notice was passed through `h()` and printed its own HTML tags.
- **A 404 cancelled the Blesta service (DRIFT-404-01).** Drift sync set a service `canceled`
  whenever `GET /api/v1/sub-clients/{id}` answered 404, so a wrong API token on a server
  (another organisation's) cancelled every service on that server in one run. As the WHMCS
  modules do since paneldns-whmcs 1.1.4 / paneldns-reseller-whmcs 1.9.6, a 404 now changes
  nothing: it is logged and the service gets a `drift_not_found` field, shown as a warning on
  its PanelDNS admin tab and cleared when a later run finds the sub-client. When 404s are most
  of a server's answers (3 or more), or the server answers 401/403, that server's services are
  left alone for the run and one module-log line names it. A 429 stops the run.
- **The client overview's re-consent banner and the zone list's Records column read fields the
  API never returns.** `requires_consent` is not in the sub-client summary (licence-status has
  one, but it is about the reseller's own user), and `record_count` is not in ZoneApiResource,
  so the column always said 0. Both are removed.
- **The admin tab sent `per_page=20` (ADMIN-PAGE-01).** `/api/v1/zones` ignores it and pages at
  a fixed 50. The tab asks for the first page without it and says "Zones (N)", or "first 50 of
  TOTAL" from `meta.total`.
- **The nameserver session cache was keyed by sub-client id only (CACHE-KEY-01).** Ids repeat
  across PanelDNS servers, so one server's nameservers could be shown for a service on another.
  The key now includes `PanelDnsApi::identityHash()` (base URL + token).

### Removed

- `PLAN.md`, the original build plan for a `/platform/v1` module this never became.

### Tested

The standalone stub script from 3.2.2, extended (not committed): **88 passed** (the 28 from
3.2.2, kept passing, plus 60 new). The drift sync runs through a new `Paneldns::$apiFactory`
test seam: one 404 among five, all 404s (stops after 3, nothing flagged), 401 on one server
with a second still checked, 429 stopping the run, the flag cleared and not re-written, and
the DRIFT-TRUTH-01 cases (never set active, re-suspend upstream, report a pending service,
skip canceled). A walk test renders every client-area page from the real `.pdt` files, reads
each form's fields out of the HTML, posts them through `tabClientUsage()`, and checks that
all seven actions reach their handler and call the API (and that the old field name and a
wrong CSRF token dispatch nothing). The confirms are parsed back out of the rendered HTML
with a zone name and record type holding `'`, `"`, `</script>` and `&`. `php -l` on every
changed file. **Still not run on a live Blesta install.**

## [3.2.2] — 2026-11-30

### Fixed — API parity with PanelDNS 3.152.0

Each checked against the PanelDNS 3.152.0 Reseller API source.

- **Zone import never worked (IMPORT-API-01).** `POST /api/v1/zones/{id}/import` requires
  `zone_file`; the module sent `bind`, so every import failed validation. The module also
  allowed 512 KB where PanelDNS accepts 51,200 characters, and read `data.imported`, which
  the endpoint does not return (`data` is null). It now sends `zone_file`, refuses a longer
  file before sending (counted in characters, with `maxlength` on the textarea), and says
  "Zone file imported.". The form no longer promises an additive import: some DNS servers
  replace records that are not in the file.
- **Consent was never recorded (CONSENT-API-01).** PanelDNS records consent only when the
  create carries both `terms_acknowledged` and `terms_version`. The module sent
  `consent_version`, which is ignored. Sub-clients created by earlier versions have no
  consent record.
- **The zone-quota pre-flight never fired (QUOTA-KEYS-01).** It read `zones_used`,
  `usage.active_zones`, `zone_limit` and `plan.zones`; the summary returns `usage.zones`
  and `limits.zones`. A limit of 0 (inherit the org plan) still skips the pre-flight, and
  PanelDNS enforces the plan limit itself.
- **Only the first 50 zones were listed (PAGE-01).** The zone list and import picker sent
  `per_page=100`, which `/zones` ignores (fixed 50 per page), and read one page. The records
  page read one page of 200. All three now read every page (`PanelDnsApi::getAllPages()`,
  bounded at 100 pages), records at 500 per page.
- **Nameservers could be unverified white-label names (NS-EFFECTIVE-01).** The service
  notes, welcome email and nameserver cards read `nameservers` from
  `GET /api/v1/org/nameservers`, the configured white-label names whether verified or not.
  They now read `effective` (verified white-label, else the server group's, else the
  platform defaults) and fall back to `nameservers` on servers older than 3.152.0. Package
  and server NS overrides still take precedence in the welcome email.
- **No client-area message was ever shown (FLASH-VIEW-01).** Every view reads
  `$flash_messages`; the module set `flash`, so success and error messages (a refused
  import, a quota refusal, a failed create) never appeared. Also found in this pass, not in
  the original list.
- **A refused zone delete said "Zone deleted." (DELETE-WARN-01).** A 200 with a `warning`
  (deleted in PanelDNS, the DNS server refused, the nightly purge retries) now shows the
  warning.
- The import view's zone preselect (`selected_zone_id`) was never set; it is now.

### Changed

- The server form, language string and README ask for the scopes the module uses:
  `sub_clients:read/write`, `zones:read/write`, `records:read/write`. The token format is
  `<id>|pdns_…`, not `dnsm_…`.
- Terminate: PanelDNS 3.106.1+ deletes the sub-client's zones with it (Panel Sync zones go
  back to the org); the README says so. The module's call is unchanged.

### Tested

A standalone script with Blesta stubbed and the HTTP layer replaced by a `PanelDnsApi`
subclass (not committed): **28 passed**. It covers paging (3 pages, exactly one page, no
`meta`, the page bound, an error mid-way), `effective` versus `nameservers`, the consent
fields, the import field, cap and ownership check, the quota keys, the zone-delete warning
and that flash messages reach the view. `php -l` on every changed file. **Still not run on a
live Blesta install.**

## [3.2.1] — 2026-11-18

### Fixed — the module could not load on Blesta

3.2.0 was never released on its own: it carried the security fix below but still could not
load, and 3.2.1 is the first release with both. Six defects, each checked against Blesta's own
module template (`blesta/plugin-extension_generator`, `lib/templates/module/module.php.tpl`)
and a stock module (`blesta/module-cyberpanel`):

- **BLESTA-LOAD-03, a fatal at class load.** `getModuleRows()` was redeclared `private` over
  the `Module` base class method of the same name. Stock modules call
  `$this->getModuleRows()` without defining it. PHP refuses the class:
  `Access level to Paneldns::getModuleRows() must be public (as in class Module)`. The
  helper is now `allModuleRows()`, and it calls the inherited method.
- **BLESTA-LOAD-01.** Every view was built with `$this->makeView()`, which neither the
  module nor `Module` defines, so every admin screen and client tab fataled. A
  `moduleView()` helper does what the template does: `new View($name, 'default')`,
  `setDefaultView('components/modules/paneldns/')`, then `Loader::loadHelpers($this,
  ['Form', 'Html'])`.
- **BLESTA-LOAD-02.** Four client views were requested under names with no file
  (`tab_client_zones`, `tab_client_records`, `tab_client_zone_create`,
  `tab_client_zone_import`). They now use `zones`, `records`, `zone_create` and
  `zone_import`.
- **BLESTA-LOAD-04.** The `Input` component was never loaded, so the first
  `$this->Input->setRules()` or `setErrors()` (adding a server, validating an order) fataled
  on null. The constructor now calls `Loader::loadComponents($this, ['Input'])`, as the
  template and stock modules do.
- **BLESTA-LOAD-05.** `validateService()` returned the error array, so a valid order
  returned `[]` (falsy) and was refused. It now returns `$this->Input->validates($vars)`,
  as the template does. Errors stay on `$this->Input`.
- **BLESTA-LOAD-06.** `getClientServiceInfo()` and `getAdminServiceInfo()` returned
  arrays, but Blesta renders the return value as HTML. They now render
  `service_info.pdt` (which was unused) and pass values unescaped, because the view
  escapes them. Pre-escaping them would have escaped them twice.

### Tested

A load test with Blesta stubbed after the template (not committed). The stub `Module`
declares `getModuleRows()` public, and the stub `View` fails when a view file is missing.
Results: **20 passed** on 3.2.1. On 3.2.0 PHP stops at class load with the access-level
fatal above. **Not yet run on a live Blesta install.** The first live install should go
through: add a server, add a package, order and provision, open the client tab, and SSO.

### Known

- The module uses implicitly nullable parameters (`array $vars = null`), which PHP 8.4
  reports as deprecated. Blesta's own template does the same. They're notices, not errors.

## [3.2.0] — 2026-11-18

### Security — a service could be bound to another customer's PanelDNS sub-client

PanelDNS found a critical account-takeover class in its WHMCS module. Billing systems do not
verify client emails, and that module linked new services to existing PanelDNS accounts by
email. This module never did that. It uses only the reseller sub-client API, and that API
rejects a duplicate email instead of reusing the account. An audit found the same class
through a different input: an **ID taken from `$vars`**.

Blesta documents `$vars` as user-supplied, and on a client order it carries the order form's
input. Blesta also forces `use_module=false` for pending and in-review orders, so customers
reach the no-provision branch.

- **`addService()` no-provision path stored `$vars['sub_client_id']` as the service's link**
  (SEC-LINK-01). An order that named another customer's sub-client ID bound the new service
  to it, and the client tab and SSO then opened that customer's zones. Sub-client IDs are
  sequential, so they are easy to guess. The branch now always stores an empty ID.
- **`addService()` "idempotent create" (IDEMPOTENT-01) reused `$vars['sub_client_id']`.**
  When the order input carried a numeric ID, provisioning PATCHed *that* sub-client to
  `active` and stored its ID. It neither created a sub-client nor checked ownership.
  **Removed:** `addService()` now always creates a new sub-client. Reactivating a
  sub-client is `unsuspendService()`'s job.
- **New: explicit admin "Link sub-client" action** (SEC-LINK-03). This replaces "add the
  service without the module and type an ID" for attaching an existing sub-client. It
  appears on the PanelDNS admin tab of an unlinked service only. It takes the numeric
  PanelDNS ID, never an email, and requires a confirmation tick. It verifies that the
  sub-client exists in the reseller account and refuses an ID already stored on another
  service on the same server. It fails closed when that check cannot run. It stores
  PanelDNS's own email for the sub-client.
- **Create failures are reported, never worked around** (SEC-LINK-02). A duplicate email
  in the reseller org (422) now gives a clear admin error that names the email. So do the
  PanelDNS 3.104.1 Platform API reasons `owner_email_exists` / `user_email_exists` (409),
  which are mapped defensively. Provisioning stops. The module never retries with a
  modified email and never looks the existing account up to link it.
- **SSO** (SEC-SSO-02/03). Tokens are minted only for the stored sub-client ID, with no
  request body. A 403 `sso_refused_platform_admin` from PanelDNS 3.104.1 now shows "Single
  sign-on is not available for this account" in the client area and is logged.
- `PanelDnsApi` responses now carry `reason` and `errors`, and surface the validation
  `message` for 422s.

**Operators: upgrade PanelDNS to 3.104.1 or later as well.** This module does not depend on
it, but PanelDNS before 3.104.1 still attaches an existing account to a new org by email on
the Platform API (`/platform/v1/orgs`), which other billing integrations use.

### Fixed — on the linking path

- **`addService()` signature did not match `Module::addService()`** (BLESTA-SIG-01). The
  parameters were declared `($package, $service, $vars, ...)` instead of
  `($package, $vars, $parent_package, $parent_service, $status)`, so every argument
  arrived one position late. The IDEMPOTENT-01 bug was dormant behind this mismatch and
  would have gone live once the signature was corrected.
- **Stored service fields were never found** (BLESTA-FIELDS-01). Blesta passes
  `$service->fields` as a list of `{key, value}` objects, but the reader indexed it by key.
  `getServiceField()` now handles Blesta's shape. The drift-sync and grace-expiry cron
  tasks use it too.
- The sub-client email and name now come from the Blesta client record (`client_id`).
  Previously they came from a `$vars['client']` array that Blesta does not pass.

### Known issues (fixed in 3.2.1)

The module still has defects unrelated to this fix that likely stop it from running on a
live Blesta install (all fixed in 3.2.1, along with two more found there):

- `makeView()` is called for every view but is not defined in this module. Blesta's own
  modules build views with `new View(...)`.
- `getModuleRows()` is redeclared `private`. PHP rejects that at class load if the base
  `Module` declares it `protected` or `public`.
- Four client views are rendered under names that do not match their files:
  `tab_client_zones`, `tab_client_records`, `tab_client_zone_create` and
  `tab_client_zone_import`, against `zones.pdt`, `records.pdt`, `zone_create.pdt` and
  `zone_import.pdt`.

These need a separate repair and a live Blesta test.

---

## [3.1.1] — 2026-08-27

### Fixed

- **`components/modules/paneldns/config.json` still declared `3.0.0`.** Blesta reads the
  module version from `config.json`, not from the class docblock, so v3.1.0 installed and
  reported itself as 3.0.0 — and Blesta would not have offered the upgrade. The v3.1.0 tag
  and release remain published but are superseded by this one; install v3.1.1.

  Both version identifiers are now bumped together. The docblock alone is not the version.

---

## [3.1.0] — 2026-08-27

### Fixed — the module did not load at all on PHP 8

- **`components/modules/paneldns/paneldns.php` failed to parse on every PHP 8 release.**

  ```
  PHP Fatal error: Unparenthesized `a ? b : c ?: d` is not supported
  ```

  Nested ternaries without explicit parentheses were deprecated in PHP 7.4 and became a
  **compile-time** error in PHP 8.0. Because it is a parse error, execution never had to
  reach the line: the file never loaded and every Blesta hook into this module fatalled.
  Blesta 5 requires PHP 8, so the module was non-functional on every supported platform.
  Behaviour is unchanged — the intended precedence was already company → "First Last" →
  email, which the parentheses now state explicitly.

### Added — licence gating

- **`PanelDnsLicenceCheck`** — verifies the install is paired with an active PanelDNS
  subscription. This module previously enforced nothing: its API client defined
  `getLicenceStatus()` and nothing in the repo called it.
  - `active` / `trialing` → unlocked; `past_due` → 7-day grace; `free` / `cancelled` → locked
  - 24h cache; a cached verdict is trusted for at most 2 days when the server is unreachable
  - Gates **provisioning only** (`addService()`). Suspend, unsuspend, cancel and all read
    paths stay open, so a lapsed subscription never strands existing customers.
  - Requires PanelDNS **v3.91.8+**, which is the first release to emit the `blesta` slug in
    `modules_unlocked`. Against an older server the slug is absent and provisioning locks
    even on a healthy subscription (LICENCE-SLUG-01).
- Grace is measured from `first_past_due_at` — when the lapse was first observed — matching
  the WHMCS, reseller-WHMCS and HostBill modules. Simulated day 0→365: locks on day 7.

### Fixed

- **`curl_close()` removed** (PHP8-CURL-01). Deprecated in PHP 8.5, emitting a notice on
  every API call.
- `@version` docblock corrected from a stale `2.1.0` to match the release line.

---

## [3.0.0] — 2026-06-25

Full feature parity with the PanelDNS WHMCS reseller module. Every client-facing and
admin-facing feature now exists identically across WHMCS, Blesta, and HostBill.

### Added — embedded DNS manager

A full DNS zone and record manager is now embedded in the Blesta client area tab:

- **Zone list** — paginated list of all zones; create / delete / export (BIND) / navigate to records
- **Zone create** — validated zone name form (253-char limit, no `..`, strict regex)
- **Zone import** — import BIND zone text into an existing zone (additive; 512 KB cap)
- **Zone export** — direct `text/plain` BIND file download (streamed, no page reload)
- **Record list** — tabular view of all records per zone; inline edit form; delete; add record
- **Record validation** — 13-type allowlist (A AAAA CNAME MX TXT NS SRV CAA PTR TLSA SSHFP HTTPS NAPTR); name ≤ 253 chars; content ≤ 4096 chars; TTL ≥ 60
- **DNSSEC card** — enable / disable per zone; DS records shown when active
- **Nameservers card** — per-zone and overview cards showing nameservers to configure at registrar
- **Zone health widget** — overview tab surfaces up to 5 non-active zones for quick remediation
- **Ownership enforcement** — every zone / record action verifies the zone's `sub_client_id` matches the authenticated sub-client; no ID-guessing attacks possible
- **CSRF protection** — per-session per-service token, rotated after every successful mutation
- **Rate limiting** — 60 req/min per sub-client (session-based sliding window)

### Added — provisioning enhancements

- **Nameserver fields on server row** — `ns1_hostname`–`ns4_hostname` + `soa_email` stored on the server record; surfaced in the overview card and welcome email
- **Extended package options** — `send_welcome_email` (checkbox), `ns1`–`ns4` hostname overrides, `soa_email`, `auto_create_zone`, `auto_delete_zone`, `grace_period` (0–365 days)
- **Welcome email on provision** — sends SSO login link + nameservers to the sub-client on first creation; resendable from admin tab
- **Grace period in terminate** — if `grace_period > 0`, `cancelService()` suspends upstream and stores the deadline date; actual DELETE fires when the grace cron processes it
- **Idempotent `addService()`** — if `sub_client_id` is already set on the service, PATCHes `status:active` instead of creating a duplicate
- **GDPR consent stamp** — fetches current legal version from `GET /api/v1/legal-version` and includes `consent_version` in the create payload
- **Grace period deadline service field** — visible in admin; stamped on termination with grace, cleared on final delete

### Added — cron tasks

- **`paneldns_grace_expiry`** (new, daily 09:00) — scans terminated services with a stored grace deadline; for each where `deadline <= today`, calls `DELETE /api/v1/sub-clients/{id}` and clears the field
- **`paneldns_drift_sync`** (existing, daily 08:00) — unchanged

### Added — admin tab improvements

- Zone list (first 20 zones) with status badges and "View in PanelDNS" links
- "Resend Welcome Email" action button
- "Re-sync Status" action button
- Grace period deadline shown in service detail

[3.0.0]: https://github.com/hostingsimple/paneldns-blesta/releases/tag/v3.0.0

## [2.0.0] — 2026-06-25

Complete rewrite targeting the **reseller-tier `/api/v1` API** instead of the platform `/platform/v1` API.
The module now creates **sub-client accounts** under a reseller organisation, matching the behaviour
of the PanelDNS WHMCS module.

### Changed

- **API tier** — migrated from `/platform/v1` (platform key, reseller orgs) to `/api/v1` (reseller Bearer token, sub-clients).
- **Server credential** — `platform_key` field replaced with `api_token` (Bearer token in `dnsm_*` format, generated at Settings → API Tokens in the reseller dashboard). Scopes required: `sub_clients:read` + `sub_clients:write`.
- **Package fields** — `plan_slug` dropdown replaced with `zone_limit` (integer) + `max_records` (integer) fields. `0` means inherit the reseller org-level limit.
- **Service stored fields** — `org_id`, `org_slug`, `reseller_email`, `sso_url` replaced with `sub_client_id` + `sub_client_email`.

### Updated lifecycle methods

- `addService()` — `POST /api/v1/sub-clients` (name + email from Blesta client record; zone_limit + max_records from package meta).
- `suspendService()` — `PATCH /api/v1/sub-clients/{id}` `{status: "suspended"}`.
- `unsuspendService()` — `PATCH /api/v1/sub-clients/{id}` `{status: "active"}`.
- `cancelService()` — `DELETE /api/v1/sub-clients/{id}`; 404 treated as success (idempotent).
- `changeServicePackage()` — `PATCH /api/v1/sub-clients/{id}` with new `zone_limit` + `max_records`.

### Updated tabs and views

- **Client tab** — "DNS Usage" now shows sub-client zone and record usage from `GET /api/v1/sub-clients/{id}/summary`. SSO "Manage DNS" button via `POST /api/v1/sub-clients/{id}/sso-token`.
- **Admin tab** — shows sub-client ID, name, email, status, zones used/limit, records used/limit. "View in PanelDNS Admin" links to `/admin/sub-clients/{id}`.
- `manage_add_row.pdt` / `manage_edit_row.pdt` — replaced `platform_key` input with `api_token` (password, placeholder `dnsm_...`).

### Updated `PanelDnsApi`

- Constructor accepts `string $apiToken` (was `string $platformKey`).
- Auth header changed from `X-Platform-Key` to `Authorization: Bearer {token}`.
- All `/platform/v1/orgs/*` methods removed.
- New methods: `getLicenceStatus()`, `createSubClient()`, `getSubClient()`, `patchSubClient()`, `deleteSubClient()`, `getSubClientSummary()`, `mintSsoToken()`.
- Log redaction updated — redacts `api_token` field (was `platform_key`).
- User-Agent bumped to `paneldns-blesta/2.0.0`.

### Cron drift sync

- Now calls `getSubClient()` instead of `getOrg()` to check upstream status.
- Detects 404 (sub-client deleted upstream) and cancels the Blesta service.

---

## [1.0.0] — 2026-06-25

### Added

- **Module scaffold** — `paneldns.php` extending Blesta's `Module` base class; `config.json` metadata; English language file.
- **Server row management** — Add / Edit / list PanelDNS servers (base URL + encrypted platform API key). Credentials validated against `/platform/v1/licence-status` on save.
- **Package fields** — Dropdown of available PanelDNS plans fetched from `/platform/v1/plans`; falls back to free-text input if no server row is configured.
- **Service lifecycle** — full org lifecycle via `/platform/v1/orgs/*`.
- **Client area tab** — "DNS Usage" showing org zones / sub-clients usage vs plan limits.
- **Admin area tab** — "PanelDNS" with org details and re-sync button.
- **Cron task** — `paneldnsDriftSync` for daily status reconciliation.
- **`PanelDnsApi` HTTP client** — cURL-only, IPv4-only SSRF guard, private-IP response check, TLS verify.
- **GitHub Actions release workflow** — push a `v*.*.*` tag → build ZIP → attach to GitHub Release.
- **README** — install guide, credential setup, package configuration.

[2.0.0]: https://github.com/hostingsimple/paneldns-blesta/releases/tag/v2.0.0
[1.0.0]: https://github.com/hostingsimple/paneldns-blesta/releases/tag/v1.0.0
