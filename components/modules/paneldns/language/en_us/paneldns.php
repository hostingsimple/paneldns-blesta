<?php
/**
 * PanelDNS Blesta module — English language strings.
 *
 * WHITE-LABEL-01: customers read `paneldns.tab_client_usage`, `paneldns.client_usage.*`,
 * `paneldns.dns.*`, `paneldns.service_fields.sub_client_email` and its client note. Those must
 * never name PanelDNS. Everything else is for staff.
 */

// Module
$lang['paneldns.name']         = 'PanelDNS';
$lang['paneldns.description']  = 'Sell DNS hosting accounts from your PanelDNS reseller account.';
$lang['paneldns.module_row']   = 'PanelDNS Server';
$lang['paneldns.module_rows']  = 'PanelDNS Servers';
$lang['paneldns.module_group'] = 'PanelDNS Server Group';

// Cron tasks
$lang['paneldns.cron.paneldns_drift_sync']               = 'PanelDNS Daily Status Check';
$lang['paneldns.cron.paneldns_drift_sync_description']   = 'Compares each DNS service with its PanelDNS sub-client, suspends whichever is behind, and logs anything staff should look at.';
$lang['paneldns.cron.paneldns_grace_expiry']             = 'PanelDNS Grace Period Expiry';
$lang['paneldns.cron.paneldns_grace_expiry_description'] = 'Deletes the PanelDNS sub-clients of cancelled services once their grace period has ended.';

// Server list
$lang['paneldns.manage.add_row']              = 'Add Server';
$lang['paneldns.manage.add_group']            = 'Add Server Group';
$lang['paneldns.manage.servers']              = 'Servers';
$lang['paneldns.manage.groups']               = 'Server Groups';
$lang['paneldns.manage.col_name']             = 'Name';
$lang['paneldns.manage.col_base_url']         = 'Base URL';
$lang['paneldns.manage.col_servers']          = 'Servers';
$lang['paneldns.manage.col_options']          = 'Options';
$lang['paneldns.manage.edit']                 = 'Edit';
$lang['paneldns.manage.delete']               = 'Delete';
$lang['paneldns.manage.confirm_delete_row']   = 'Are you sure you want to delete this server?';
$lang['paneldns.manage.confirm_delete_group'] = 'Are you sure you want to delete this server group?';
$lang['paneldns.manage.no_servers']           = 'There are no servers yet.';
$lang['paneldns.manage.no_groups']            = 'There are no server groups.';
// One server's page (SETUP-01)
$lang['paneldns.manage.server_link'] = 'Check and Accounts';
$lang['paneldns.manage.server_title'] = 'PanelDNS Server: %1$s';
$lang['paneldns.manage.server_ok'] = 'PanelDNS answered, and the API token has everything the module needs.';
$lang['paneldns.manage.accounts_heading'] = 'Sub-clients in PanelDNS';
$lang['paneldns.manage.accounts_empty'] = 'This PanelDNS account has no sub-clients.';
$lang['paneldns.manage.accounts_first'] = 'Only the first %1$s are listed.';
$lang['paneldns.manage.accounts_error'] = 'The sub-clients could not be loaded.';
$lang['paneldns.manage.accounts_no_service'] = 'None';
$lang['paneldns.manage.col_services'] = 'Blesta Services';
$lang['paneldns.manage.col_service'] = 'Service';
$lang['paneldns.manage.col_result'] = 'Details';
$lang['paneldns.manage.setup_heading'] = 'Services without a sub-client (%1$s)';
$lang['paneldns.manage.setup_none'] = 'Every active and suspended service on this server has its sub-client.';
$lang['paneldns.manage.setup_intro'] = 'Each of these services gets a new, empty sub-client with its package\'s limits, up to %1$s at a time. If a customer already has a sub-client in PanelDNS, link it on the service\'s PanelDNS tab first: nothing is matched by email address. The module sends no emails about this.';
$lang['paneldns.manage.setup_confirm'] = 'I have linked the sub-clients that already exist. Create new ones for the services above.';
$lang['paneldns.manage.setup_button'] = 'Create Sub-clients';
$lang['paneldns.manage.setup_error_confirm'] = 'Tick the confirmation box to create the sub-clients.';
$lang['paneldns.manage.setup_created'] = 'Sub-client %1$s was created.';
$lang['paneldns.manage.setup_no_package'] = 'The service\'s package could not be loaded.';
$lang['paneldns.manage.setup_not_stored'] = 'Sub-client %1$s was created but could not be saved on the service. Link it on the service\'s PanelDNS tab. See the module log.';
$lang['paneldns.manage.setup_not_suspended'] = 'The sub-client was created, but could not be suspended like its service. The daily status check tries again.';
$lang['paneldns.manage.setup_stopped'] = 'The rest were not tried, because the same problem would stop them too. Fix it, or wait a minute, and run this again.';
$lang['paneldns.manage.setup_stopped_max'] = '%1$s services were handled. Run this again for the next ones.';
$lang['paneldns.manage.setup_result_created'] = 'Created';
$lang['paneldns.manage.setup_result_review'] = 'Needs review';
$lang['paneldns.manage.setup_result_error'] = 'Not created';

// The subscription check
$lang['paneldns.licence.cancelled'] = 'PanelDNS subscription cancelled.';
$lang['paneldns.licence.cancelled_note'] = 'New provisioning is disabled. Existing customers keep working.';
$lang['paneldns.licence.past_due'] = 'PanelDNS subscription past due (grace expired).';
$lang['paneldns.licence.past_due_note'] = 'The 7-day grace period has expired. Provisioning is paused until payment is settled.';
$lang['paneldns.licence.free'] = 'No active PanelDNS subscription.';
$lang['paneldns.licence.free_note'] = 'The Blesta module requires an active PanelDNS subscription.';
$lang['paneldns.licence.unknown'] = 'Could not verify PanelDNS subscription.';
$lang['paneldns.licence.unknown_note'] = 'Check the PanelDNS hostname and API token on this module row.';
$lang['paneldns.licence.failed'] = 'PanelDNS licence check failed.';
$lang['paneldns.licence.expired'] = 'Subscription expired: %1$s';
$lang['paneldns.licence.reason_stale'] = 'Stale (using cached licence). %1$s';
$lang['paneldns.licence.reason_status'] = 'Subscription status: %1$s';
$lang['paneldns.licence.reason_not_unlocked'] = 'Subscription status: %1$s (module not unlocked)';
$lang['paneldns.licence.reason_grace'] = 'Subscription past due (grace: %1$s day(s) left)';
$lang['paneldns.licence.refused'] = 'PanelDNS refused the licence check (HTTP %1$s): %2$s';
$lang['paneldns.licence.refused_token'] = 'PanelDNS refused the licence check (HTTP %1$s). Check the API token.';
$lang['paneldns.licence.unreachable'] = 'Cannot reach PanelDNS to verify licence: %1$s';
$lang['paneldns.licence.unreachable_later'] = 'Cannot reach PanelDNS to verify licence. Please try again later.';

// Server form
$lang['paneldns.row.add_title']             = 'Add PanelDNS Server';
$lang['paneldns.row.edit_title']            = 'Edit PanelDNS Server';
$lang['paneldns.row.back']                  = 'Back to Servers';
$lang['paneldns.row.intro']                 = 'One server here is one PanelDNS reseller account.';
$lang['paneldns.row.save']                  = 'Save Server';
$lang['paneldns.row.name']                  = 'Server Name';
$lang['paneldns.row.name_note']             = 'A label for your own use.';
$lang['paneldns.row.base_url']              = 'Base URL';
$lang['paneldns.row.base_url_note']         = 'The address you sign in to PanelDNS at, starting with https://. For example https://app.paneldns.com.';
$lang['paneldns.row.api_token']             = 'API Token';
$lang['paneldns.row.api_token_note']        = 'In PanelDNS, go to Settings, then API Tokens. If PanelDNS offers a "Billing" preset, choose it and enter this Blesta server\'s IP address: the token then lasts up to 365 days. Any other token lasts up to 90 days. The token needs these scopes: %1$s.';
$lang['paneldns.row.api_token_keep']        = 'Leave blank to keep the current token.';
$lang['paneldns.row.nameservers_title']     = 'Nameservers (optional)';
$lang['paneldns.row.nameservers_note']      = 'Shown to customers and in the welcome email. Leave blank to use the nameservers PanelDNS reports.';
$lang['paneldns.row.ns1_hostname']          = 'Nameserver 1';
$lang['paneldns.row.ns2_hostname']          = 'Nameserver 2';
$lang['paneldns.row.ns3_hostname']          = 'Nameserver 3';
$lang['paneldns.row.ns4_hostname']          = 'Nameserver 4';
$lang['paneldns.row.soa_email']             = 'DNS Contact Email';
$lang['paneldns.row.soa_email_note']        = 'Only used as a tag in the welcome email.';

// What staff should know about a server's token (TOKEN-CHECK-01)
$lang['paneldns.server_notice.refused']           = 'PanelDNS refused this server\'s API token. It has expired, was revoked, or this Blesta server\'s IP address is not on its list. Create a new token in PanelDNS and enter it here.';
$lang['paneldns.server_notice.failed']            = 'PanelDNS could not be reached, or gave no usable answer, when this server\'s API token was checked.';
$lang['paneldns.server_notice.restricted']        = 'This server\'s API token is limited to some zones or records, so the module cannot work with it. Create a token without that limit.';
$lang['paneldns.server_notice.scopes']            = 'This server\'s API token is missing these scopes: %1$s. Create a new token with them.';
$lang['paneldns.server_notice.expires']           = 'This server\'s API token expires in %1$s days. Create a new one in PanelDNS and enter it here before then, or DNS services stop working.';
$lang['paneldns.server_notice.no_default_server'] = 'PanelDNS has no default DNS server set, so zones that customers create will not be live unless the package names a DNS server. Set a default DNS server in PanelDNS.';

// Package options
$lang['paneldns.package_fields.zone_limit']         = 'Zone Limit';
$lang['paneldns.package_fields.zone_limit_note']    = 'How many zones the customer can have. 0 uses the limit of your own PanelDNS plan.';
$lang['paneldns.package_fields.max_records']        = 'Record Limit per Zone';
$lang['paneldns.package_fields.max_records_note']   = 'How many records each zone can have. 0 uses the limit of your own PanelDNS plan.';
$lang['paneldns.package_fields.dns_server_id']      = 'DNS Server ID';
$lang['paneldns.package_fields.dns_server_id_note'] = 'Optional. The ID of the PanelDNS DNS server that customers\' new zones go on. Leave blank to use the default DNS server set in PanelDNS.';
$lang['paneldns.package_fields.ns1_hostname']       = 'Nameserver 1';
$lang['paneldns.package_fields.ns1_hostname_note']  = 'Optional. Nameservers entered here are shown to this package\'s customers instead of the server\'s.';
$lang['paneldns.package_fields.ns2_hostname']       = 'Nameserver 2';
$lang['paneldns.package_fields.ns2_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.ns3_hostname']       = 'Nameserver 3';
$lang['paneldns.package_fields.ns3_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.ns4_hostname']       = 'Nameserver 4';
$lang['paneldns.package_fields.ns4_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.soa_email']          = 'DNS Contact Email';
$lang['paneldns.package_fields.soa_email_note']     = 'Optional. Only used as a tag in the welcome email.';
$lang['paneldns.package_fields.grace_period']       = 'Grace Period (Days)';
$lang['paneldns.package_fields.grace_period_note']  = 'How long to keep a cancelled customer\'s DNS account, suspended, before it is deleted with all its zones. 0 deletes it at once. Up to 365.';
$lang['paneldns.package_fields.default_records'] = 'Default Records';
$lang['paneldns.package_fields.default_records_note'] = 'Optional. Added to every new zone, one to a line: name, type and value, such as "www CNAME @" or "@ A 192.0.2.10". The value of an MX or SRV record starts with its priority: "@ MX 10 mail.example.com". @ is the domain itself, and {domain} stands for its name. Up to %1$s.';
$lang['paneldns.package_fields.url_redirects'] = 'URL Redirects per Zone';
$lang['paneldns.package_fields.url_redirects_note'] = 'How many URL redirects customers can add to each zone. 0 turns the page off. Your PanelDNS plan must include URL redirects. Up to 100.';
$lang['paneldns.package_fields.dmarc_reports'] = 'DMARC Reports';
$lang['paneldns.package_fields.dmarc_reports_note'] = 'Shows customers what mail servers reported about each zone\'s mail. Your PanelDNS plan must include DMARC reports.';
$lang['paneldns.package_fields.query_totals'] = 'Query Totals';
$lang['paneldns.package_fields.query_totals_note'] = 'Shows customers how many queries each zone got in the last day, by answer and by type. It never shows who asked. Query logging must be on in PanelDNS.';
$lang['paneldns.package_fields.domain_zones'] = 'Zones for New Domains';
$lang['paneldns.package_fields.domain_zones_note'] = 'Adds a zone when the customer registers or transfers a domain here. Needs the PanelDNS Domains plugin that comes with this module.';
$lang['paneldns.limit_plan']                        = 'Your PanelDNS plan\'s limit';

// Service fields
$lang['paneldns.service_fields.sub_client_id']                = 'PanelDNS Sub-client ID';
$lang['paneldns.service_fields.sub_client_email']             = 'DNS Account Email';
$lang['paneldns.service_fields.sub_client_email_admin_note']  = 'Leave blank to use the client\'s email address. Each DNS account needs its own address, so enter a different one when the client already has a DNS service.';
$lang['paneldns.service_fields.sub_client_email_client_note'] = 'Leave blank to use your own email address. If you already have a DNS service with us, enter a different address for this one.';
$lang['paneldns.service_fields.grace_period_deadline']        = 'Deletion Date';

// Tabs
$lang['paneldns.tab_client_usage']  = 'DNS';
$lang['paneldns.tab_admin_actions'] = 'PanelDNS';

// ── Client area ──────────────────────────────────────────────────────────────

// Overview
$lang['paneldns.client_usage.title']           = 'DNS Account';
$lang['paneldns.client_usage.zones']           = 'Zones';
$lang['paneldns.client_usage.records']         = 'Records';
$lang['paneldns.client_usage.used_of']         = '%1$s of %2$s';
$lang['paneldns.client_usage.suspended']       = 'Your DNS account is suspended. Please contact support.';
$lang['paneldns.client_usage.attention']       = 'Zones that need attention';
$lang['paneldns.client_usage.portal_button']   = 'Open DNS control panel';
$lang['paneldns.client_usage.portal_note']     = 'Opens in a new window and signs you in.';
$lang['paneldns.client_usage.intro'] = 'Control where your website and email point. The DNS control panel has everything. For a small change, you can use Quick edit here.';
$lang['paneldns.client_usage.connect_heading'] = 'Connect Your Domain';
$lang['paneldns.client_usage.usage_heading'] = 'What You Use';
$lang['paneldns.client_usage.portal_instead'] = 'You can also make your change here, with Quick edit.';
$lang['paneldns.client_usage.portal_instead_zone'] = 'You can also change %1$s here, with Quick edit.';
$lang['paneldns.client_usage.portal_again'] = 'Try Again';
$lang['paneldns.client_usage.sso_unavailable'] = 'The DNS control panel could not be opened. Please try again, or contact support.';
$lang['paneldns.client_usage.sso_refused']     = 'The DNS control panel is not available for this account. Please contact support.';
$lang['paneldns.client_usage.not_provisioned'] = 'Your DNS account is not set up yet. Please contact support if this does not change soon.';
$lang['paneldns.client_usage.error']           = 'Your DNS account could not be loaded. Please try again, or contact support.';

// Navigation
$lang['paneldns.dns.nav_overview']    = 'Overview';
$lang['paneldns.dns.nav_zones']       = 'Quick edit';
$lang['paneldns.dns.nav_zone_create'] = 'Add Zone';
$lang['paneldns.dns.nav_zone_import'] = 'Import';

// Quick edit: a zone's pages, the nameserver steps and the record types
$lang['paneldns.dns.nameservers_link'] = 'Nameservers and DNSSEC';
$lang['paneldns.dns.more'] = 'More';
$lang['paneldns.dns.state_short_not_live'] = 'Not live yet: do not point your domain here';
$lang['paneldns.dns.state_short_suspended'] = 'This zone is suspended';
$lang['paneldns.dns.state_note_suspended'] = 'This zone is suspended, so its website and email may not work. Please contact support.';
$lang['paneldns.dns.state_short_other'] = 'This zone is still being set up';
$lang['paneldns.dns.state_note_other'] = 'This zone is still being set up. Please check again later, or contact support.';
$lang['paneldns.dns.ns_short'] = 'Nameservers for this domain';
$lang['paneldns.dns.ns_all_steps'] = 'See all steps';
$lang['paneldns.dns.ns_step_records'] = 'First add the records your website and email need. Without them, both stop working when you change the nameservers.';
$lang['paneldns.dns.ns_step_wait'] = 'Then wait. It can take up to two days before the change has reached everyone.';
$lang['paneldns.dns.expiry_soon'] = 'Check the expiry dates';
$lang['paneldns.dns.priority_note'] = 'The lowest number is tried first, for example 10.';
$lang['paneldns.dns.record_more_settings'] = 'More settings';
$lang['paneldns.dns.zone_delete_submit'] = 'Delete Zone';
$lang['paneldns.dns.zone_delete_copy'] = 'You can save a copy of its records first:';
$lang['paneldns.dns.record_delete_submit'] = 'Delete Record';
$lang['paneldns.dns.record_delete_ask'] = 'Delete this record? What uses it, such as your website or email, can stop working.';
$lang['paneldns.dns.redirect_delete_submit'] = 'Delete Redirect';
$lang['paneldns.dns.redirect_delete_ask'] = 'Delete this redirect? Visitors of this name are then no longer sent on.';
$lang['paneldns.dns.zone_import_warning'] = 'An import can replace the records the zone has now. If the file is wrong, its website and email can stop working. Save a copy of the current records first.';
$lang['paneldns.dns.zone_import_copy'] = 'Save a copy of %1$s';
$lang['paneldns.dns.zone_import_copies'] = 'Save a copy';
$lang['paneldns.dns.zone_import_confirm'] = 'I understand that the current records of this zone may be replaced.';
$lang['paneldns.dns.error_import_confirm'] = 'Tick the box to confirm that the current records may be replaced. Nothing was changed.';
$lang['paneldns.dns.dnssec_about'] = 'DNSSEC lets others check that your DNS answers are genuine. After you turn it on, you add its DS records where you registered your domain.';
$lang['paneldns.dns.type_a'] = 'Points a name to an IPv4 address, such as your website.';
$lang['paneldns.dns.type_aaaa'] = 'Points a name to an IPv6 address.';
$lang['paneldns.dns.type_cname'] = 'Makes a name follow another name, such as www to your website.';
$lang['paneldns.dns.type_mx'] = 'Says which server receives your email.';
$lang['paneldns.dns.type_txt'] = 'Holds text, such as a code that proves you own the domain, or email settings.';
$lang['paneldns.dns.type_ns'] = 'Hands part of the domain to other nameservers.';
$lang['paneldns.dns.type_srv'] = 'Tells apps where to find a service, such as chat or calls.';
$lang['paneldns.dns.type_caa'] = 'Says who may issue security certificates for the domain.';
$lang['paneldns.dns.type_ptr'] = 'Maps an address back to a name.';
$lang['paneldns.dns.type_tlsa'] = 'Ties a certificate to a service.';
$lang['paneldns.dns.type_sshfp'] = 'Publishes the fingerprint of an SSH server key.';
$lang['paneldns.dns.type_https'] = 'Tells browsers how to connect to a website.';
$lang['paneldns.dns.type_naptr'] = 'Rewrites names for phone and messaging services.';

// Zone states
$lang['paneldns.dns.state_active']    = 'Active';
$lang['paneldns.dns.state_not_live']  = 'Not live yet';
$lang['paneldns.dns.state_suspended'] = 'Suspended';
$lang['paneldns.dns.state_other']     = 'Being set up';

// Zone list
$lang['paneldns.dns.zones_heading']       = 'Your DNS Zones';
$lang['paneldns.dns.zones_col_name']      = 'Zone';
$lang['paneldns.dns.zones_col_status']    = 'Status';
$lang['paneldns.dns.zones_col_actions']   = 'Actions';
$lang['paneldns.dns.zones_count']         = 'Zones: %1$s';
$lang['paneldns.dns.zones_count_of']      = 'Zones: %1$s of %2$s';
$lang['paneldns.dns.zones_empty']         = 'You have no zones yet.';
$lang['paneldns.dns.zone_manage_button']  = 'Records';
$lang['paneldns.dns.zone_export_button']  = 'Export';
$lang['paneldns.dns.zone_portal_button']  = 'Open in DNS control panel';
$lang['paneldns.dns.zone_import_button']  = 'Import';
$lang['paneldns.dns.zone_delete_button']  = 'Delete';
$lang['paneldns.dns.zone_delete_confirm'] = 'Delete the zone %1$s and all its records? This cannot be undone.';

// Zone create form
$lang['paneldns.dns.zone_create_heading']    = 'Add a Zone';
$lang['paneldns.dns.zone_create_name_label'] = 'Domain name';
$lang['paneldns.dns.zone_create_name_note']  = 'For example example.com.';
$lang['paneldns.dns.zone_create_submit']     = 'Add Zone';
$lang['paneldns.dns.cancel']                 = 'Cancel';

// Zone import form
$lang['paneldns.dns.zone_import_heading']     = 'Import a Zone File';
$lang['paneldns.dns.zone_import_zone_label']  = 'Zone';
$lang['paneldns.dns.zone_import_zone_choose'] = 'Choose a zone';
$lang['paneldns.dns.zone_import_no_zones']    = 'Add a zone first, then import its records.';
$lang['paneldns.dns.zone_import_bind_label']  = 'Zone file text';
$lang['paneldns.dns.zone_import_bind_note']   = 'Paste a zone file in BIND format, up to %1$s characters.';
$lang['paneldns.dns.zone_import_submit']      = 'Import Records';

// Records page
$lang['paneldns.dns.records_back_to_zones'] = 'Back to Zones';
$lang['paneldns.dns.records_col_name']      = 'Name';
$lang['paneldns.dns.records_col_type']      = 'Type';
$lang['paneldns.dns.records_col_content']   = 'Value';
$lang['paneldns.dns.records_col_ttl']       = 'TTL';
$lang['paneldns.dns.records_col_priority']  = 'Priority';
$lang['paneldns.dns.records_col_actions']   = 'Actions';
$lang['paneldns.dns.records_empty']         = 'This zone has no records.';
$lang['paneldns.dns.records_no_match'] = 'No records match.';
$lang['paneldns.dns.records_search_label'] = 'Find in names and values';
$lang['paneldns.dns.records_search_all'] = 'All types';
$lang['paneldns.dns.records_search_button'] = 'Find';
$lang['paneldns.dns.records_search_clear'] = 'Show All';
$lang['paneldns.dns.records_search_count'] = '%1$s of %2$s records';
$lang['paneldns.dns.record_add_heading']    = 'Add a Record';
$lang['paneldns.dns.record_edit_heading']   = 'Edit Record';
$lang['paneldns.dns.record_add_submit']     = 'Add Record';
$lang['paneldns.dns.record_edit_button']    = 'Edit';
$lang['paneldns.dns.record_delete_button']  = 'Delete';
$lang['paneldns.dns.record_save_button']    = 'Save Record';
$lang['paneldns.dns.record_locked_soa']       = 'This record is managed for you and cannot be changed.';
$lang['paneldns.dns.record_locked_protected'] = 'This record is protected. Please contact support to change it.';
$lang['paneldns.dns.record_locked_type']      = 'Records of this type cannot be changed here. Please contact support.';

// Record form
$lang['paneldns.dns.record_name_label']     = 'Name';
$lang['paneldns.dns.record_name_note']      = '@ is the domain itself. For www.example.com, enter www.';
$lang['paneldns.dns.record_type_label']     = 'Type';
$lang['paneldns.dns.record_ttl_label']      = 'TTL (seconds)';
$lang['paneldns.dns.record_ttl_note']       = '%1$s to %2$s. 3600 is one hour.';
$lang['paneldns.dns.record_type_choose'] = 'Choose the type of the record:';
$lang['paneldns.dns.type_alias'] = 'An ALIAS record points your domain itself to another host name, such as one a web host gave you.';
$lang['paneldns.dns.field_optional'] = '(optional)';
$lang['paneldns.dns.field_ipv4'] = 'IPv4 address';
$lang['paneldns.dns.field_ipv6'] = 'IPv6 address';
$lang['paneldns.dns.field_target'] = 'Points to';
$lang['paneldns.dns.field_mail_server'] = 'Mail server';
$lang['paneldns.dns.field_text'] = 'Text';
$lang['paneldns.dns.field_nameserver'] = 'Nameserver';
$lang['paneldns.dns.field_value'] = 'Value';
$lang['paneldns.dns.field_priority'] = 'Priority';
$lang['paneldns.dns.field_weight'] = 'Weight';
$lang['paneldns.dns.field_port'] = 'Port';
$lang['paneldns.dns.field_caa_flags'] = 'Flags';
$lang['paneldns.dns.field_caa_tag'] = 'Tag';
$lang['paneldns.dns.field_caa_value'] = 'Certificate authority or address';
$lang['paneldns.dns.field_tlsa_usage'] = 'Usage';
$lang['paneldns.dns.field_tlsa_selector'] = 'Selector';
$lang['paneldns.dns.field_tlsa_matching'] = 'Matching type';
$lang['paneldns.dns.field_tlsa_data'] = 'Certificate data (hexadecimal)';
$lang['paneldns.dns.field_sshfp_algorithm'] = 'Key type';
$lang['paneldns.dns.field_sshfp_digest'] = 'Fingerprint type';
$lang['paneldns.dns.field_sshfp_data'] = 'Fingerprint (hexadecimal)';
$lang['paneldns.dns.field_https_params'] = 'Parameters';
$lang['paneldns.dns.field_naptr_order'] = 'Order';
$lang['paneldns.dns.field_naptr_preference'] = 'Preference';
$lang['paneldns.dns.field_naptr_flags'] = 'Flags';
$lang['paneldns.dns.field_naptr_service'] = 'Service';
$lang['paneldns.dns.field_naptr_regexp'] = 'Regular expression';
$lang['paneldns.dns.field_naptr_replacement'] = 'Replacement';

// Nameservers
$lang['paneldns.dns.ns_card_intro']   = 'Where you registered your domain, set its nameservers to:';
$lang['paneldns.dns.ns_card_none']    = 'The nameservers are not known yet. Please check again later, or contact support.';
$lang['paneldns.dns.state_note_not_live']   = 'This zone is saved, but it is not live yet. Please contact support, and do not point your domain here until it is.';

// DNSSEC
$lang['paneldns.dns.dnssec_heading']         = 'DNSSEC';
$lang['paneldns.dns.dnssec_status_enabled']  = 'On';
$lang['paneldns.dns.dnssec_status_disabled'] = 'Off';
$lang['paneldns.dns.dnssec_status_pending']  = 'Turning off';
$lang['paneldns.dns.dnssec_pending_note']    = 'The zone stays signed until its DS records are gone. Remove them where you registered your domain if you have not done so yet.';
$lang['paneldns.dns.dnssec_ds_intro']        = 'Add these DS records where you registered your domain:';
$lang['paneldns.dns.dnssec_ds_none']         = 'The DS records are not ready yet. Please check again later.';
$lang['paneldns.dns.dnssec_enable_button']   = 'Turn On DNSSEC';
$lang['paneldns.dns.dnssec_disable_button']  = 'Turn Off DNSSEC';
$lang['paneldns.dns.dnssec_disable_confirm'] = 'Have you removed the DS records where you registered your domain, and waited a day? If they are still there when DNSSEC goes off, your domain stops working. Turn DNSSEC off now?';
$lang['paneldns.dns.dnssec_unavailable']     = 'DNSSEC is not available for this zone.';
$lang['paneldns.dns.dnssec_check_button'] = 'Check DS Records';
$lang['paneldns.dns.dnssec_check_matches'] = 'The DS records at the registry match this zone. Nothing more is needed.';
$lang['paneldns.dns.dnssec_check_mismatch'] = 'The DS records at the registry do not match this zone. Replace them with the ones below where you registered your domain, or the domain can stop working.';
$lang['paneldns.dns.dnssec_check_no_ds'] = 'The registry has no DS records for this domain yet. Add the ones below where you registered your domain. It can take a day before they show.';
$lang['paneldns.dns.dnssec_check_still_there'] = 'The DS records are still at the registry. Remove them where you registered your domain.';
$lang['paneldns.dns.dnssec_check_gone'] = 'The DS records are gone. DNSSEC will be turned off soon.';
$lang['paneldns.dns.dnssec_check_unknown'] = 'The registry could not be checked. Please try again later.';

// Expiry dates
$lang['paneldns.dns.expiry_heading'] = 'Expiry Dates';
$lang['paneldns.dns.expiry_registration'] = 'Domain %1$s:';
$lang['paneldns.dns.expiry_certificate'] = 'Certificate of %1$s:';
$lang['paneldns.dns.expiry_status_date'] = 'expires on %1$s (days left: %2$s)';
$lang['paneldns.dns.expiry_status_expired'] = 'expired on %1$s';
$lang['paneldns.dns.expiry_status_mismatch'] = 'the certificate is for another name';
$lang['paneldns.dns.expiry_status_pending'] = 'not checked yet';
$lang['paneldns.dns.expiry_status_unknown'] = 'the date is not known';

// URL redirects
$lang['paneldns.dns.redirects_link'] = 'URL Redirects';
$lang['paneldns.dns.redirects_intro'] = 'Send visitors of a name in this zone to another web address. The DNS records of that name are set for you, and replace any A, AAAA or CNAME records it has.';
$lang['paneldns.dns.redirects_count'] = 'Redirects: %1$s of %2$s';
$lang['paneldns.dns.redirects_unavailable'] = 'URL redirects are not available for this zone.';
$lang['paneldns.dns.redirects_col_from'] = 'From';
$lang['paneldns.dns.redirects_col_to'] = 'To';
$lang['paneldns.dns.redirect_off'] = '(off)';
$lang['paneldns.dns.redirect_parked'] = 'This name has a parking page. Please contact support to change it.';
$lang['paneldns.dns.redirect_add_heading'] = 'Add a Redirect';
$lang['paneldns.dns.redirect_edit_heading'] = 'Edit Redirect';
$lang['paneldns.dns.redirect_editing'] = 'Visitors of %1$s go to:';
$lang['paneldns.dns.redirect_host_label'] = 'Name';
$lang['paneldns.dns.redirect_target_label'] = 'Send visitors to';
$lang['paneldns.dns.redirect_target_note'] = 'A full web address, such as https://www.example.com/shop.';
$lang['paneldns.dns.redirect_code_label'] = 'Kind';
$lang['paneldns.dns.redirect_code_301'] = 'Permanent (301)';
$lang['paneldns.dns.redirect_code_302'] = 'Temporary (302)';
$lang['paneldns.dns.redirect_code_307'] = 'Temporary, keeps forms working (307)';
$lang['paneldns.dns.redirect_code_308'] = 'Permanent, keeps forms working (308)';
$lang['paneldns.dns.redirect_keep_path'] = 'Add the path the visitor asked for';
$lang['paneldns.dns.redirect_keep_query'] = 'Add the part after the question mark';
$lang['paneldns.dns.redirect_enabled'] = 'Redirect is on';
$lang['paneldns.dns.redirect_add_button'] = 'Add Redirect';
$lang['paneldns.dns.redirect_save_button'] = 'Save Redirect';

// DMARC reports
$lang['paneldns.dns.dmarc_link'] = 'DMARC Reports';
$lang['paneldns.dns.dmarc_intro'] = 'What receiving mail servers reported about mail sent from this domain in the last 30 days.';
$lang['paneldns.dns.dmarc_unavailable'] = 'DMARC reports are not available for this zone.';
$lang['paneldns.dns.dmarc_empty'] = 'There are no reports for the last 30 days.';
$lang['paneldns.dns.dmarc_reports'] = 'Reports';
$lang['paneldns.dns.dmarc_messages'] = 'Messages';
$lang['paneldns.dns.dmarc_pass'] = 'Passed';
$lang['paneldns.dns.dmarc_fail'] = 'Failed';
$lang['paneldns.dns.dmarc_quarantine'] = 'Put in spam';
$lang['paneldns.dns.dmarc_reject'] = 'Rejected';
$lang['paneldns.dns.dmarc_sources'] = 'Servers That Sent the Most';
$lang['paneldns.dns.dmarc_sources_note'] = 'A server you do not know, with many messages that did not pass, may be sending mail in your name.';
$lang['paneldns.dns.dmarc_col_server'] = 'Server';

// Query totals
$lang['paneldns.dns.queries_link'] = 'Queries';
$lang['paneldns.dns.queries_intro'] = 'How often this zone was asked for in the last %1$s hours.';
$lang['paneldns.dns.queries_unavailable'] = 'Query totals are not available for this zone.';
$lang['paneldns.dns.queries_queries'] = 'Queries';
$lang['paneldns.dns.queries_nxdomain'] = 'Names that do not exist';
$lang['paneldns.dns.queries_servfail'] = 'Server errors';
$lang['paneldns.dns.queries_refused'] = 'Refused';
$lang['paneldns.dns.queries_types'] = 'By Record Type';

// Results
$lang['paneldns.dns.flash_zone_created']          = 'Zone %1$s added.';
$lang['paneldns.dns.flash_zone_created_not_live'] = 'Zone %1$s is saved, but it is not live yet. Please contact support so they can finish setting it up.';
$lang['paneldns.dns.flash_zone_created_partly']   = 'Zone %1$s added, but some of its standard records are missing. Please check the records below.';
$lang['paneldns.dns.flash_zone_deleted']          = 'Zone deleted.';
$lang['paneldns.dns.flash_zone_deleted_pending']  = 'Zone deleted. It can take up to a day before it stops answering.';
$lang['paneldns.dns.flash_zone_imported']         = 'Zone file imported.';
$lang['paneldns.dns.flash_record_added']          = 'Record added.';
$lang['paneldns.dns.flash_record_updated']        = 'Record saved.';
$lang['paneldns.dns.flash_record_deleted']        = 'Record deleted.';
$lang['paneldns.dns.flash_pending_approval']      = 'Your change was sent for approval. It is not live yet.';
$lang['paneldns.dns.flash_dnssec_enabled']        = 'DNSSEC is on. Add the DS records below where you registered your domain.';
$lang['paneldns.dns.flash_dnssec_disabled']       = 'DNSSEC is off.';
$lang['paneldns.dns.flash_dnssec_disable_pending'] = 'DNSSEC is being turned off. The zone stays signed until its DS records are gone, so nothing breaks.';
$lang['paneldns.dns.flash_redirect_added'] = 'Redirect added.';
$lang['paneldns.dns.flash_redirect_updated'] = 'Redirect saved.';
$lang['paneldns.dns.flash_redirect_deleted'] = 'Redirect deleted.';
$lang['paneldns.dns.flash_redirect_records'] = 'The redirect is saved, but its DNS records could not all be changed. Please check the records of this zone, or contact support.';

// Failures: each is followed by a reason, or by one of the four after them
$lang['paneldns.dns.flash_error_zone_create_failed']    = 'The zone was not added.';
$lang['paneldns.dns.flash_error_zone_delete_failed']    = 'The zone was not deleted.';
$lang['paneldns.dns.flash_error_import_failed']         = 'The zone file was not imported.';
$lang['paneldns.dns.flash_error_record_add_failed']     = 'The record was not added.';
$lang['paneldns.dns.flash_error_record_update_failed']  = 'The record was not saved.';
$lang['paneldns.dns.flash_error_record_delete_failed']  = 'The record was not deleted.';
$lang['paneldns.dns.flash_error_dnssec_enable_failed']  = 'DNSSEC was not turned on.';
$lang['paneldns.dns.flash_error_dnssec_disable_failed'] = 'DNSSEC was not turned off.';
$lang['paneldns.dns.flash_error_dnssec_check_failed'] = 'The registry was not checked.';
$lang['paneldns.dns.flash_error_redirect_add_failed'] = 'The redirect was not added.';
$lang['paneldns.dns.flash_error_redirect_update_failed'] = 'The redirect was not saved.';
$lang['paneldns.dns.flash_error_redirect_delete_failed'] = 'The redirect was not deleted.';
$lang['paneldns.dns.error_support']    = 'Please try again, or contact support.';
$lang['paneldns.dns.error_limit']      = 'A limit of your DNS account was reached. Please contact support.';
$lang['paneldns.dns.error_rate_limit'] = 'Too many requests. Please wait a minute and try again.';
$lang['paneldns.dns.error_csrf']       = 'This page has expired, so nothing was changed. Please go back, reload the page and try again.';

$lang['paneldns.dns.flash_error_zone_not_found']   = 'That zone could not be found or loaded. Please try again.';
$lang['paneldns.dns.flash_error_record_not_found'] = 'That record could not be found or loaded. Please try again.';
$lang['paneldns.dns.flash_error_export_failed']    = 'The zone could not be exported. Please try again, or contact support.';
$lang['paneldns.dns.flash_error_load_zones']       = 'Your zones could not be loaded. Please try again, or contact support.';
$lang['paneldns.dns.flash_error_load_records']     = 'The records could not be loaded. Please try again, or contact support.';

// Form checks
$lang['paneldns.dns.error_zone_name_required']     = 'Enter a domain name.';
$lang['paneldns.dns.error_zone_name_invalid']      = 'That is not a valid domain name.';
$lang['paneldns.dns.error_zone_id_required']       = 'Choose one of your zones.';
$lang['paneldns.dns.error_bind_text_required']     = 'Paste the text of a zone file.';
$lang['paneldns.dns.error_bind_text_too_large']    = 'The zone file is too long. It can be up to %1$s characters.';
$lang['paneldns.dns.error_record_type_invalid']    = 'Choose a record type from the list.';
$lang['paneldns.dns.error_record_name_invalid']    = 'The record name is not valid. It can be up to 253 characters.';
$lang['paneldns.dns.error_record_content_invalid'] = 'Enter the record\'s value on one line, up to 4096 characters.';
$lang['paneldns.dns.error_record_ttl']             = 'The TTL must be a whole number from %1$s to %2$s.';
$lang['paneldns.dns.error_record_priority']        = 'The priority must be a whole number from 0 to 65535. An MX record needs one.';
$lang['paneldns.dns.error_record_ipv4'] = 'Enter an IPv4 address, such as 192.0.2.10.';
$lang['paneldns.dns.error_record_ipv6'] = 'Enter an IPv6 address, such as 2001:db8::10.';
$lang['paneldns.dns.error_record_host'] = 'Enter a host name, such as www.example.com, and not an IP address.';
$lang['paneldns.dns.error_record_parts'] = 'A part of the record is missing or not valid. Please check each field.';
$lang['paneldns.dns.error_alias'] = 'A name can have one ALIAS record, with no A, AAAA or CNAME record beside it, and only while DNSSEC is off. If that is so, please contact support.';
$lang['paneldns.dns.error_redirect_host'] = 'Enter a name in this zone. It can only have letters, digits and hyphens.';
$lang['paneldns.dns.error_redirect_target'] = 'Enter a full web address that starts with https:// or http://, up to %1$s characters.';
$lang['paneldns.dns.error_redirect_loop'] = 'The redirect would lead back to the same name.';
$lang['paneldns.dns.error_redirect_code'] = 'Choose a kind from the list.';
$lang['paneldns.dns.error_redirect_limit'] = 'You have used all the redirects of this zone (%1$s). Please contact support for more.';
$lang['paneldns.dns.error_redirect_not_here'] = 'A redirect for that name cannot be added to this zone. Please contact support.';
$lang['paneldns.dns.error_redirect_not_found'] = 'That redirect could not be found or loaded. Please try again.';
$lang['paneldns.dns.error_quota_exceeded']         = 'You have used all your zones (%1$s of %2$s). Please contact support for more.';

// ── Admin service tab ────────────────────────────────────────────────────────

$lang['paneldns.admin_actions.not_provisioned']   = 'This service has no PanelDNS sub-client yet. Activate the service to create one, or link an existing one below.';
$lang['paneldns.admin_actions.title']             = 'PanelDNS Sub-client';
$lang['paneldns.admin_actions.field_id']          = 'Sub-client ID';
$lang['paneldns.admin_actions.field_name']        = 'Name';
$lang['paneldns.admin_actions.field_email']       = 'Email';
$lang['paneldns.admin_actions.field_status']      = 'Status';
$lang['paneldns.admin_actions.field_zones']       = 'Zones';
$lang['paneldns.admin_actions.field_records']     = 'Records in all zones';
$lang['paneldns.admin_actions.field_max_records'] = 'Record limit per zone';
$lang['paneldns.admin_actions.used_of']           = '%1$s of %2$s';
$lang['paneldns.admin_actions.zones_heading']     = 'Zones (%1$s)';
$lang['paneldns.admin_actions.zones_first']       = 'Zones (first %1$s of %2$s)';
$lang['paneldns.admin_actions.zones_empty']       = 'This sub-client has no zones.';
$lang['paneldns.admin_actions.view_in_paneldns']  = 'Open in PanelDNS';
$lang['paneldns.admin_actions.error']             = 'The sub-client could not be loaded.';
$lang['paneldns.admin_actions.zones_error']       = 'The zones could not be loaded.';
$lang['paneldns.admin_actions.not_live']          = 'Zones on no DNS server, so not live: %1$s. In PanelDNS, set a default DNS server, then move these zones to a DNS server.';
$lang['paneldns.admin_actions.not_found']         = 'The daily status check could not find this sub-client in PanelDNS on %1$s. The service was not changed. If the sub-client was deleted on purpose, cancel the service; otherwise check its sub-client ID.';
$lang['paneldns.admin_actions.deadline']          = 'This sub-client is due to be deleted, with all its zones, on %1$s. Restore the service to stop that.';
$lang['paneldns.admin_actions.no_welcome']        = 'This package has no welcome email, so its customers are not told how to use their DNS service. Add one on the package; the module\'s README has text to paste.';
// Comments on records (RECORD-NOTE-01)
$lang['paneldns.admin_actions.notes_link'] = 'Comments';
$lang['paneldns.admin_actions.notes_back'] = 'Back to the sub-client';
$lang['paneldns.admin_actions.notes_heading'] = 'Record comments of %1$s';
$lang['paneldns.admin_actions.notes_intro'] = 'Comments are not shown to customers in Blesta, but a customer who signs in to the DNS control panel can read them there. Do not write anything private.';
$lang['paneldns.admin_actions.notes_col'] = 'Comment';
$lang['paneldns.admin_actions.notes_label'] = 'Comment on %1$s %2$s';
$lang['paneldns.admin_actions.notes_save'] = 'Save Comment';
$lang['paneldns.admin_actions.notes_saved'] = 'Comment saved.';
$lang['paneldns.admin_actions.notes_unavailable'] = 'This PanelDNS has no comments on records yet.';
$lang['paneldns.admin_actions.notes_no_zone'] = 'That zone is not one of this service\'s, or could not be loaded.';
$lang['paneldns.admin_actions.notes_no_record'] = 'That record could not be loaded, or cannot have a comment.';
$lang['paneldns.admin_actions.notes_too_long'] = 'The comment must be plain text of up to %1$s characters.';
$lang['paneldns.admin_actions.notes_load_error'] = 'The records could not be loaded.';
$lang['paneldns.admin_actions.notes_save_error'] = 'The comment was not saved.';

// Link an existing sub-client (SEC-LINK-03) — admin tab, unlinked services only
$lang['paneldns.admin_actions.link_heading']         = 'Link an existing PanelDNS sub-client';
$lang['paneldns.admin_actions.link_intro']           = 'Attach a sub-client that already exists in your PanelDNS account to this service, by its ID (the number at the end of the sub-client\'s address in PanelDNS). The customer will be able to manage its zones and sign in to it, so first make sure it is theirs. The module never links by email address.';
$lang['paneldns.admin_actions.link_field_id']        = 'PanelDNS sub-client ID';
$lang['paneldns.admin_actions.link_confirm']         = 'I have confirmed this sub-client belongs to this service\'s customer.';
$lang['paneldns.admin_actions.link_button']          = 'Link Sub-client';
$lang['paneldns.admin_actions.link_success']         = 'Sub-client linked to this service.';
$lang['paneldns.admin_actions.link_error_id']        = 'Enter the numeric PanelDNS sub-client ID.';
$lang['paneldns.admin_actions.link_error_confirm']   = 'Tick the confirmation box to link this sub-client.';
$lang['paneldns.admin_actions.link_error_not_found'] = 'No sub-client with that ID exists in this PanelDNS account.';
$lang['paneldns.admin_actions.link_error_in_use']    = 'That sub-client is already linked to Blesta service %1$s. One sub-client cannot be linked to two services.';
$lang['paneldns.admin_actions.link_error_lookup']    = 'The sub-client could not be checked, so it was not linked. See the module log and try again.';
$lang['paneldns.admin_actions.link_error_store']     = 'The sub-client was checked but could not be saved on this service. See the module log.';

$lang['paneldns.uncancel.recreated'] = 'The old PanelDNS sub-client had already been deleted, so a new, empty one was created. Its zones have to be added again.';

// ── Errors for staff ─────────────────────────────────────────────────────────

// The reason that follows one of the errors below
$lang['paneldns.staff_error.unreachable'] = 'PanelDNS could not be reached. Check the server\'s Base URL and see the module log.';
$lang['paneldns.staff_error.token']       = 'PanelDNS refused the API token (HTTP 401). Enter a new one on the server.';
$lang['paneldns.staff_error.forbidden']   = 'PanelDNS refused the request (HTTP 403): %1$s. Check the API token\'s scopes and your PanelDNS plan.';
$lang['paneldns.staff_error.answer']      = 'PanelDNS answered HTTP %1$s: %2$s';

$lang['paneldns.!error.name.empty']                = 'Enter a name for this server.';
$lang['paneldns.!error.base_url.format']           = 'The Base URL must be an https:// address, such as https://app.paneldns.com.';
$lang['paneldns.!error.base_url.not_found']        = 'The host name in the Base URL could not be found.';
$lang['paneldns.!error.base_url.not_public']       = 'The host name in the Base URL points to a private or reserved address. It must be a public one.';
$lang['paneldns.!error.base_url.no_answer']        = 'There was no usable answer from PanelDNS at that Base URL. Check the address, and that this server can make HTTPS connections.';
$lang['paneldns.!error.api_token.empty']           = 'Enter the API token.';
$lang['paneldns.!error.api_token.address_changed'] = 'Enter the API token again: the Base URL has changed, and the stored token is only for the old address.';
$lang['paneldns.!error.api_token.refused']         = 'PanelDNS refused this API token. It may be mistyped, expired or revoked, or this Blesta server\'s IP address may not be on its list.';
$lang['paneldns.!error.api_token.restricted']      = 'This API token is limited to some zones or records. The module needs one without that limit.';
$lang['paneldns.!error.api_token.scopes']          = 'This API token is missing these scopes: %1$s. Create a token with them in PanelDNS.';
$lang['paneldns.!error.nameserver.format']         = 'Nameserver %1$s must be a host name such as ns1.example.com, or blank.';
$lang['paneldns.!error.soa_email.format']          = 'The DNS contact email must be a valid email address, or blank.';
$lang['paneldns.!error.zone_limit.format']         = 'The zone limit must be a whole number from 0 to %1$s.';
$lang['paneldns.!error.max_records.format']        = 'The record limit must be a whole number from 0 to %1$s.';
$lang['paneldns.!error.dns_server_id.format']      = 'The DNS server ID must be a whole number, or blank.';
$lang['paneldns.!error.grace_period.format']       = 'The grace period must be a whole number of days from 0 to 365.';
$lang['paneldns.!error.url_redirects.format'] = 'The number of URL redirects must be a whole number from 0 to 100.';
$lang['paneldns.!error.default_records.too_many'] = 'A package can have up to %1$s default records.';
$lang['paneldns.!error.default_records.line'] = 'Default records, line %1$s: %2$s';
$lang['paneldns.!error.sub_client_email.format']   = 'The DNS account email is not a valid email address.';
$lang['paneldns.!error.cron.add']                  = 'The scheduled task "%1$s" could not be added.';
$lang['paneldns.!error.module_row.missing']        = 'This service has no PanelDNS server. Add one under the module\'s settings.';
$lang['paneldns.!error.service.not_linked']        = 'This service has no PanelDNS sub-client. Link one on the service\'s PanelDNS tab, or repeat this without the module.';
$lang['paneldns.!error.suspend']                   = 'The sub-client was not suspended.';
$lang['paneldns.!error.unsuspend']                 = 'The sub-client was not unsuspended.';
$lang['paneldns.!error.uncancel']                  = 'The sub-client was not restored.';
$lang['paneldns.!error.change_package']            = 'The sub-client\'s limits were not changed.';
$lang['paneldns.!error.cancel.delete']             = 'The sub-client was not deleted.';
$lang['paneldns.!error.cancel.suspend']            = 'The sub-client could not be suspended for its grace period, so the service was not cancelled.';
$lang['paneldns.!error.cancel.lookup']             = 'The module could not check whether another service uses this sub-client, so nothing was deleted. See the module log and try again.';

// Sub-client create failures (SEC-LINK-02). Provisioning stops; nothing is retried.
$lang['paneldns.!error.create.failed']                  = 'The PanelDNS sub-client was not created.';
$lang['paneldns.!error.create.no_id']                   = 'PanelDNS gave no ID for the new sub-client. Check in PanelDNS whether it was created, then link it on the service\'s PanelDNS tab.';
$lang['paneldns.!error.create.account_email_exists']    = 'A PanelDNS account already uses %1$s. An existing account is never attached to a service automatically. Edit the service and enter a different DNS account email. If you have confirmed the account belongs to this customer, link it on the service\'s PanelDNS tab instead.';
$lang['paneldns.!error.create.sub_client_email_exists'] = 'A sub-client in your PanelDNS account already uses %1$s, for example because this customer has another DNS service. An existing sub-client is never attached to a service automatically. Edit the service and enter a different DNS account email. If you have confirmed that sub-client belongs to this customer and no other service uses it, link it on the service\'s PanelDNS tab instead.';
