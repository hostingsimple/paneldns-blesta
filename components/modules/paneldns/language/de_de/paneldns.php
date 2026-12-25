<?php
/**
 * PanelDNS Blesta module — German language strings.
 *
 * WHITE-LABEL-01: customers read `paneldns.tab_client_usage`, `paneldns.client_usage.*`,
 * `paneldns.dns.*`, `paneldns.service_fields.sub_client_email` and its client note. Those must
 * never name PanelDNS. Everything else is for staff.
 */

// Module
$lang['paneldns.name']         = 'PanelDNS';
$lang['paneldns.description']  = 'Verkaufen Sie DNS-Hosting-Konten aus Ihrem PanelDNS-Reseller-Konto.';
$lang['paneldns.module_row']   = 'PanelDNS-Server';
$lang['paneldns.module_rows']  = 'PanelDNS-Server';
$lang['paneldns.module_group'] = 'PanelDNS-Servergruppe';

// Cron tasks
$lang['paneldns.cron.paneldns_drift_sync']               = 'Tägliche PanelDNS-Statusprüfung';
$lang['paneldns.cron.paneldns_drift_sync_description']   = 'Vergleicht jeden DNS-Dienst mit seinem PanelDNS-Unterkunden, sperrt den, der zurückliegt, und protokolliert alles, was Mitarbeiter ansehen sollten.';
$lang['paneldns.cron.paneldns_grace_expiry']             = 'Ablauf der PanelDNS-Karenzzeit';
$lang['paneldns.cron.paneldns_grace_expiry_description'] = 'Löscht die PanelDNS-Unterkunden gekündigter Dienste, sobald deren Karenzzeit abgelaufen ist.';

// Server list
$lang['paneldns.manage.add_row']              = 'Server hinzufügen';
$lang['paneldns.manage.add_group']            = 'Servergruppe hinzufügen';
$lang['paneldns.manage.servers']              = 'Server';
$lang['paneldns.manage.groups']               = 'Servergruppen';
$lang['paneldns.manage.col_name']             = 'Name';
$lang['paneldns.manage.col_base_url']         = 'Basis-URL';
$lang['paneldns.manage.col_servers']          = 'Server';
$lang['paneldns.manage.col_options']          = 'Optionen';
$lang['paneldns.manage.edit']                 = 'Bearbeiten';
$lang['paneldns.manage.delete']               = 'Löschen';
$lang['paneldns.manage.confirm_delete_row']   = 'Möchten Sie diesen Server wirklich löschen?';
$lang['paneldns.manage.confirm_delete_group'] = 'Möchten Sie diese Servergruppe wirklich löschen?';
$lang['paneldns.manage.no_servers']           = 'Es gibt noch keine Server.';
$lang['paneldns.manage.no_groups']            = 'Es gibt keine Servergruppen.';
// One server's page (SETUP-01)
$lang['paneldns.manage.server_link'] = 'Prüfung und Konten';
$lang['paneldns.manage.server_title'] = 'PanelDNS-Server: %1$s';
$lang['paneldns.manage.server_ok'] = 'PanelDNS hat geantwortet, und das API-Token hat alles, was das Modul braucht.';
$lang['paneldns.manage.accounts_heading'] = 'Unterkunden in PanelDNS';
$lang['paneldns.manage.accounts_empty'] = 'Dieses PanelDNS-Konto hat keine Unterkunden.';
$lang['paneldns.manage.accounts_first'] = 'Nur die ersten %1$s werden aufgeführt.';
$lang['paneldns.manage.accounts_error'] = 'Die Unterkunden konnten nicht geladen werden.';
$lang['paneldns.manage.accounts_no_service'] = 'Keine';
$lang['paneldns.manage.col_services'] = 'Blesta-Dienste';
$lang['paneldns.manage.col_service'] = 'Dienst';
$lang['paneldns.manage.col_result'] = 'Einzelheiten';
$lang['paneldns.manage.setup_heading'] = 'Dienste ohne Unterkunden (%1$s)';
$lang['paneldns.manage.setup_none'] = 'Jeder aktive und gesperrte Dienst auf diesem Server hat seinen Unterkunden.';
$lang['paneldns.manage.setup_intro'] = 'Jeder dieser Dienste erhält einen neuen, leeren Unterkunden mit den Limits seines Pakets, bis zu %1$s auf einmal. Wenn ein Kunde in PanelDNS schon einen Unterkunden hat, verknüpfen Sie diesen zuerst auf dem PanelDNS-Reiter des Dienstes: Nichts wird anhand der E-Mail-Adresse zugeordnet. Das Modul verschickt dazu keine E-Mails.';
$lang['paneldns.manage.setup_confirm'] = 'Ich habe die bereits vorhandenen Unterkunden verknüpft. Neue für die oben genannten Dienste anlegen.';
$lang['paneldns.manage.setup_button'] = 'Unterkunden anlegen';
$lang['paneldns.manage.setup_error_confirm'] = 'Setzen Sie das Häkchen zur Bestätigung, um die Unterkunden anzulegen.';
$lang['paneldns.manage.setup_created'] = 'Unterkunde %1$s wurde angelegt.';
$lang['paneldns.manage.setup_no_package'] = 'Das Paket des Dienstes konnte nicht geladen werden.';
$lang['paneldns.manage.setup_not_stored'] = 'Unterkunde %1$s wurde angelegt, konnte aber nicht beim Dienst gespeichert werden. Verknüpfen Sie ihn auf dem PanelDNS-Reiter des Dienstes. Siehe Modulprotokoll.';
$lang['paneldns.manage.setup_not_suspended'] = 'Der Unterkunde wurde angelegt, konnte aber nicht wie sein Dienst gesperrt werden. Die tägliche Statusprüfung versucht es erneut.';
$lang['paneldns.manage.setup_stopped'] = 'Die übrigen wurden nicht versucht, weil dasselbe Problem auch sie aufhalten würde. Beheben Sie es, oder warten Sie eine Minute, und starten Sie den Vorgang erneut.';
$lang['paneldns.manage.setup_stopped_max'] = '%1$s Dienste wurden bearbeitet. Starten Sie den Vorgang für die nächsten erneut.';
$lang['paneldns.manage.setup_result_created'] = 'Angelegt';
$lang['paneldns.manage.setup_result_review'] = 'Zu prüfen';
$lang['paneldns.manage.setup_result_error'] = 'Nicht angelegt';

// The subscription check
$lang['paneldns.licence.cancelled'] = 'PanelDNS-Abonnement gekündigt.';
$lang['paneldns.licence.cancelled_note'] = 'Neue Konten können nicht angelegt werden. Für bestehende Kunden läuft alles weiter.';
$lang['paneldns.licence.past_due'] = 'PanelDNS-Abonnement überfällig (Karenzzeit abgelaufen).';
$lang['paneldns.licence.past_due_note'] = 'Die 7-tägige Karenzzeit ist abgelaufen. Neue Konten können erst nach Zahlungseingang wieder angelegt werden.';
$lang['paneldns.licence.free'] = 'Kein aktives PanelDNS-Abonnement.';
$lang['paneldns.licence.free_note'] = 'Das Blesta-Modul erfordert ein aktives PanelDNS-Abonnement.';
$lang['paneldns.licence.unknown'] = 'Das PanelDNS-Abonnement konnte nicht geprüft werden.';
$lang['paneldns.licence.unknown_note'] = 'Prüfen Sie den PanelDNS-Hostnamen und das API-Token bei diesem Server des Moduls.';
$lang['paneldns.licence.failed'] = 'Die PanelDNS-Lizenzprüfung ist fehlgeschlagen.';
$lang['paneldns.licence.expired'] = 'Abonnement abgelaufen: %1$s';
$lang['paneldns.licence.reason_stale'] = 'Nicht aktuell (gespeicherte Lizenz wird verwendet). %1$s';
$lang['paneldns.licence.reason_status'] = 'Abonnementstatus: %1$s';
$lang['paneldns.licence.reason_not_unlocked'] = 'Abonnementstatus: %1$s (Modul nicht freigeschaltet)';
$lang['paneldns.licence.reason_grace'] = 'Abonnement überfällig (Karenzzeit: noch %1$s Tag(e))';
$lang['paneldns.licence.refused'] = 'PanelDNS hat die Lizenzprüfung abgelehnt (HTTP %1$s): %2$s';
$lang['paneldns.licence.refused_token'] = 'PanelDNS hat die Lizenzprüfung abgelehnt (HTTP %1$s). Prüfen Sie das API-Token.';
$lang['paneldns.licence.unreachable'] = 'PanelDNS ist für die Lizenzprüfung nicht erreichbar: %1$s';
$lang['paneldns.licence.unreachable_later'] = 'PanelDNS ist für die Lizenzprüfung nicht erreichbar. Bitte versuchen Sie es später erneut.';

// Server form
$lang['paneldns.row.add_title']             = 'PanelDNS-Server hinzufügen';
$lang['paneldns.row.edit_title']            = 'PanelDNS-Server bearbeiten';
$lang['paneldns.row.back']                  = 'Zurück zu den Servern';
$lang['paneldns.row.intro']                 = 'Ein Server ist hier ein PanelDNS-Reseller-Konto.';
$lang['paneldns.row.save']                  = 'Server speichern';
$lang['paneldns.row.name']                  = 'Servername';
$lang['paneldns.row.name_note']             = 'Eine Bezeichnung für Ihren eigenen Gebrauch.';
$lang['paneldns.row.base_url']              = 'Basis-URL';
$lang['paneldns.row.base_url_note']         = 'Die Adresse, unter der Sie sich bei PanelDNS anmelden, beginnend mit https://. Zum Beispiel https://app.paneldns.com.';
$lang['paneldns.row.api_token']             = 'API-Token';
$lang['paneldns.row.api_token_note']        = 'Gehen Sie in PanelDNS zu Einstellungen und dann zu API-Tokens. Wenn PanelDNS eine Vorlage "Billing" anbietet, wählen Sie diese und geben Sie die IP-Adresse dieses Blesta-Servers ein: Das Token gilt dann bis zu 365 Tage. Jedes andere Token gilt bis zu 90 Tage. Das Token braucht diese Berechtigungen: %1$s.';
$lang['paneldns.row.api_token_keep']        = 'Leer lassen, um das aktuelle Token zu behalten.';
$lang['paneldns.row.nameservers_title']     = 'Nameserver (optional)';
$lang['paneldns.row.nameservers_note']      = 'Werden Kunden und in der Begrüßungs-E-Mail angezeigt. Leer lassen, um die Nameserver zu verwenden, die PanelDNS meldet.';
$lang['paneldns.row.ns1_hostname']          = 'Nameserver 1';
$lang['paneldns.row.ns2_hostname']          = 'Nameserver 2';
$lang['paneldns.row.ns3_hostname']          = 'Nameserver 3';
$lang['paneldns.row.ns4_hostname']          = 'Nameserver 4';
$lang['paneldns.row.soa_email']             = 'DNS-Kontakt-E-Mail';
$lang['paneldns.row.soa_email_note']        = 'Wird nur als Platzhalter in der Begrüßungs-E-Mail verwendet.';

// What staff should know about a server's token (TOKEN-CHECK-01)
$lang['paneldns.server_notice.refused']           = 'PanelDNS hat das API-Token dieses Servers abgelehnt. Es ist abgelaufen, wurde widerrufen, oder die IP-Adresse dieses Blesta-Servers steht nicht auf seiner Liste. Erstellen Sie in PanelDNS ein neues Token und geben Sie es hier ein.';
$lang['paneldns.server_notice.failed']            = 'PanelDNS war bei der Prüfung des API-Tokens dieses Servers nicht erreichbar oder gab keine brauchbare Antwort.';
$lang['paneldns.server_notice.restricted']        = 'Das API-Token dieses Servers ist auf bestimmte Zonen oder Einträge beschränkt, daher kann das Modul nicht damit arbeiten. Erstellen Sie ein Token ohne diese Beschränkung.';
$lang['paneldns.server_notice.scopes']            = 'Dem API-Token dieses Servers fehlen diese Berechtigungen: %1$s. Erstellen Sie ein neues Token, das sie hat.';
$lang['paneldns.server_notice.expires']           = 'Das API-Token dieses Servers läuft in %1$s Tagen ab. Erstellen Sie vorher in PanelDNS ein neues und geben Sie es hier ein, sonst funktionieren die DNS-Dienste nicht mehr.';
$lang['paneldns.server_notice.no_default_server'] = 'In PanelDNS ist kein Standard-DNS-Server festgelegt. Zonen, die Kunden anlegen, sind daher nicht online, es sei denn, das Paket nennt einen DNS-Server. Legen Sie in PanelDNS einen Standard-DNS-Server fest.';

// Package options
$lang['paneldns.package_fields.zone_limit']         = 'Zonenlimit';
$lang['paneldns.package_fields.zone_limit_note']    = 'Wie viele Zonen der Kunde haben kann. Bei 0 gilt das Limit Ihres eigenen PanelDNS-Tarifs.';
$lang['paneldns.package_fields.max_records']        = 'Eintragslimit pro Zone';
$lang['paneldns.package_fields.max_records_note']   = 'Wie viele Einträge jede Zone haben kann. Bei 0 gilt das Limit Ihres eigenen PanelDNS-Tarifs.';
$lang['paneldns.package_fields.dns_server_id']      = 'DNS-Server-ID';
$lang['paneldns.package_fields.dns_server_id_note'] = 'Optional. Die ID des DNS-Servers in PanelDNS, auf dem neue Zonen der Kunden angelegt werden. Leer lassen, um den in PanelDNS festgelegten Standard-DNS-Server zu verwenden.';
$lang['paneldns.package_fields.ns1_hostname']       = 'Nameserver 1';
$lang['paneldns.package_fields.ns1_hostname_note']  = 'Optional. Hier eingegebene Nameserver werden den Kunden dieses Pakets anstelle der des Servers angezeigt.';
$lang['paneldns.package_fields.ns2_hostname']       = 'Nameserver 2';
$lang['paneldns.package_fields.ns2_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.ns3_hostname']       = 'Nameserver 3';
$lang['paneldns.package_fields.ns3_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.ns4_hostname']       = 'Nameserver 4';
$lang['paneldns.package_fields.ns4_hostname_note']  = 'Optional.';
$lang['paneldns.package_fields.soa_email']          = 'DNS-Kontakt-E-Mail';
$lang['paneldns.package_fields.soa_email_note']     = 'Optional. Wird nur als Platzhalter in der Begrüßungs-E-Mail verwendet.';
$lang['paneldns.package_fields.grace_period']       = 'Karenzzeit (Tage)';
$lang['paneldns.package_fields.grace_period_note']  = 'Wie lange das DNS-Konto eines Kunden nach der Kündigung gesperrt aufbewahrt wird, bevor es mit allen Zonen gelöscht wird. Bei 0 wird es sofort gelöscht. Bis zu 365.';
$lang['paneldns.package_fields.default_records'] = 'Standardeinträge';
$lang['paneldns.package_fields.default_records_note'] = 'Optional. Werden jeder neuen Zone hinzugefügt, einer pro Zeile: Name, Typ und Wert, zum Beispiel "www CNAME @" oder "@ A 192.0.2.10". Der Wert eines MX- oder SRV-Eintrags beginnt mit seiner Priorität: "@ MX 10 mail.example.com". @ ist die Domain selbst, und {domain} steht für ihren Namen. Bis zu %1$s.';
$lang['paneldns.package_fields.url_redirects'] = 'URL-Weiterleitungen pro Zone';
$lang['paneldns.package_fields.url_redirects_note'] = 'Wie viele URL-Weiterleitungen Kunden jeder Zone hinzufügen können. 0 schaltet die Seite aus. Ihr PanelDNS-Tarif muss URL-Weiterleitungen enthalten. Bis zu 100.';
$lang['paneldns.package_fields.dmarc_reports'] = 'DMARC-Berichte';
$lang['paneldns.package_fields.dmarc_reports_note'] = 'Zeigt Kunden, was Mailserver über die E-Mails jeder Zone gemeldet haben. Ihr PanelDNS-Tarif muss DMARC-Berichte enthalten.';
$lang['paneldns.package_fields.query_totals'] = 'Abfragezahlen';
$lang['paneldns.package_fields.query_totals_note'] = 'Zeigt Kunden, wie viele Abfragen jede Zone am letzten Tag erhalten hat, nach Antwort und nach Typ. Es wird nie angezeigt, wer gefragt hat. Die Abfrageprotokollierung muss in PanelDNS eingeschaltet sein.';
$lang['paneldns.package_fields.domain_zones'] = 'Zonen für neue Domains';
$lang['paneldns.package_fields.domain_zones_note'] = 'Fügt eine Zone hinzu, wenn der Kunde hier eine Domain registriert oder umzieht. Benötigt das mit diesem Modul gelieferte Plugin PanelDNS Domains.';
$lang['paneldns.limit_plan']                        = 'Das Limit Ihres PanelDNS-Tarifs';

// Service fields
$lang['paneldns.service_fields.sub_client_id']                = 'PanelDNS-Unterkunden-ID';
$lang['paneldns.service_fields.sub_client_email']             = 'E-Mail des DNS-Kontos';
$lang['paneldns.service_fields.sub_client_email_admin_note']  = 'Leer lassen, um die E-Mail-Adresse des Kunden zu verwenden. Jedes DNS-Konto braucht eine eigene Adresse. Geben Sie also eine andere ein, wenn der Kunde bereits einen DNS-Dienst hat.';
$lang['paneldns.service_fields.sub_client_email_client_note'] = 'Leer lassen, um Ihre eigene E-Mail-Adresse zu verwenden. Wenn Sie bereits einen DNS-Dienst bei uns haben, geben Sie für diesen eine andere Adresse ein.';
$lang['paneldns.service_fields.grace_period_deadline']        = 'Löschdatum';

// Tabs
$lang['paneldns.tab_client_usage']  = 'DNS';
$lang['paneldns.tab_admin_actions'] = 'PanelDNS';

// ── Client area ──────────────────────────────────────────────────────────────

// Overview
$lang['paneldns.client_usage.title']           = 'DNS-Konto';
$lang['paneldns.client_usage.zones']           = 'Zonen';
$lang['paneldns.client_usage.records']         = 'Einträge';
$lang['paneldns.client_usage.used_of']         = '%1$s von %2$s';
$lang['paneldns.client_usage.suspended']       = 'Ihr DNS-Konto ist gesperrt. Bitte wenden Sie sich an den Support.';
$lang['paneldns.client_usage.attention']       = 'Zonen, die Aufmerksamkeit brauchen';
$lang['paneldns.client_usage.portal_button']   = 'DNS-Portal öffnen';
$lang['paneldns.client_usage.portal_note']     = 'Öffnet sich in einem neuen Fenster und meldet Sie an.';
$lang['paneldns.client_usage.intro'] = 'Bestimmen Sie, wohin Ihre Website und Ihre E-Mail zeigen. Im DNS-Portal finden Sie alles. Für eine kleine Änderung können Sie hier „Schnell bearbeiten“ nutzen.';
$lang['paneldns.client_usage.connect_heading'] = 'Ihre Domain verbinden';
$lang['paneldns.client_usage.usage_heading'] = 'Ihre Nutzung';
$lang['paneldns.client_usage.portal_instead'] = 'Sie können Ihre Änderung auch hier vornehmen, mit „Schnell bearbeiten“.';
$lang['paneldns.client_usage.portal_instead_zone'] = 'Sie können %1$s auch hier ändern, mit „Schnell bearbeiten“.';
$lang['paneldns.client_usage.portal_again'] = 'Erneut versuchen';
$lang['paneldns.client_usage.sso_unavailable'] = 'Das DNS-Portal konnte nicht geöffnet werden. Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';
$lang['paneldns.client_usage.sso_refused']     = 'Das DNS-Portal ist für dieses Konto nicht verfügbar. Bitte wenden Sie sich an den Support.';
$lang['paneldns.client_usage.not_provisioned'] = 'Ihr DNS-Konto ist noch nicht eingerichtet. Bitte wenden Sie sich an den Support, wenn sich das nicht bald ändert.';
$lang['paneldns.client_usage.error']           = 'Ihr DNS-Konto konnte nicht geladen werden. Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';

// Navigation
$lang['paneldns.dns.nav_overview']    = 'Übersicht';
$lang['paneldns.dns.nav_zones']       = 'Schnell bearbeiten';
$lang['paneldns.dns.nav_zone_create'] = 'Zone hinzufügen';
$lang['paneldns.dns.nav_zone_import'] = 'Importieren';

// Quick edit: a zone's pages, the nameserver steps and the record types
$lang['paneldns.dns.nameservers_link'] = 'Nameserver und DNSSEC';
$lang['paneldns.dns.more'] = 'Mehr';
$lang['paneldns.dns.state_short_not_live'] = 'Noch nicht online: Domain noch nicht umstellen';
$lang['paneldns.dns.state_short_suspended'] = 'Diese Zone ist gesperrt';
$lang['paneldns.dns.state_note_suspended'] = 'Diese Zone ist gesperrt. Website und E-Mail funktionieren deshalb vielleicht nicht. Bitte wenden Sie sich an den Support.';
$lang['paneldns.dns.state_short_other'] = 'Diese Zone wird noch eingerichtet';
$lang['paneldns.dns.state_note_other'] = 'Diese Zone wird noch eingerichtet. Bitte sehen Sie später noch einmal nach oder wenden Sie sich an den Support.';
$lang['paneldns.dns.ns_short'] = 'Funktioniert, sobald Ihre Domain diese Nameserver nutzt';
$lang['paneldns.dns.ns_all_steps'] = 'Alle Schritte ansehen';
$lang['paneldns.dns.ns_step_records'] = 'Fügen Sie zuerst die Einträge hinzu, die Ihre Website und Ihre E-Mail brauchen. Ohne sie fallen beide aus, wenn Sie die Nameserver ändern.';
$lang['paneldns.dns.ns_step_wait'] = 'Warten Sie dann. Es kann bis zu zwei Tage dauern, bis die Änderung überall angekommen ist.';
$lang['paneldns.dns.expiry_soon'] = 'Ein Ablaufdatum braucht Ihre Aufmerksamkeit';
$lang['paneldns.dns.priority_note'] = 'Die niedrigste Zahl wird zuerst versucht, zum Beispiel 10.';
$lang['paneldns.dns.record_more_settings'] = 'Weitere Einstellungen';
$lang['paneldns.dns.zone_delete_submit'] = 'Zone löschen';
$lang['paneldns.dns.zone_delete_copy'] = 'Sie können vorher eine Kopie der Einträge speichern:';
$lang['paneldns.dns.record_delete_submit'] = 'Eintrag löschen';
$lang['paneldns.dns.record_delete_ask'] = 'Diesen Eintrag löschen? Was ihn nutzt, etwa Ihre Website oder E-Mail, kann ausfallen.';
$lang['paneldns.dns.redirect_delete_submit'] = 'Weiterleitung löschen';
$lang['paneldns.dns.redirect_delete_ask'] = 'Diese Weiterleitung löschen? Besucher dieses Namens werden dann nicht mehr weitergeleitet.';
$lang['paneldns.dns.zone_import_warning'] = 'Ein Import kann die jetzigen Einträge der Zone ersetzen. Ist die Datei falsch, können Website und E-Mail ausfallen. Speichern Sie zuerst eine Kopie der aktuellen Einträge.';
$lang['paneldns.dns.zone_import_copy'] = 'Kopie von %1$s speichern';
$lang['paneldns.dns.zone_import_copies'] = 'Kopie speichern';
$lang['paneldns.dns.zone_import_confirm'] = 'Mir ist klar, dass die jetzigen Einträge dieser Zone ersetzt werden können.';
$lang['paneldns.dns.error_import_confirm'] = 'Setzen Sie das Häkchen, um zu bestätigen, dass die jetzigen Einträge ersetzt werden dürfen. Es wurde nichts geändert.';
$lang['paneldns.dns.dnssec_about'] = 'Mit DNSSEC lässt sich prüfen, ob die Antworten Ihres DNS echt sind. Nach dem Einschalten fügen Sie die DS-Einträge dort hinzu, wo Sie Ihre Domain registriert haben.';
$lang['paneldns.dns.type_a'] = 'Leitet einen Namen auf eine IPv4-Adresse, etwa die Ihrer Website.';
$lang['paneldns.dns.type_aaaa'] = 'Leitet einen Namen auf eine IPv6-Adresse.';
$lang['paneldns.dns.type_cname'] = 'Lässt einen Namen einem anderen folgen, etwa www Ihrer Website.';
$lang['paneldns.dns.type_mx'] = 'Legt fest, welcher Server Ihre E-Mail empfängt.';
$lang['paneldns.dns.type_txt'] = 'Enthält Text, etwa einen Code, der beweist, dass die Domain Ihnen gehört, oder E-Mail-Einstellungen.';
$lang['paneldns.dns.type_ns'] = 'Übergibt einen Teil der Domain an andere Nameserver.';
$lang['paneldns.dns.type_srv'] = 'Sagt Apps, wo sie einen Dienst finden, etwa Chat oder Anrufe.';
$lang['paneldns.dns.type_caa'] = 'Legt fest, wer Sicherheitszertifikate für die Domain ausstellen darf.';
$lang['paneldns.dns.type_ptr'] = 'Ordnet einer Adresse einen Namen zu.';
$lang['paneldns.dns.type_tlsa'] = 'Bindet ein Zertifikat an einen Dienst.';
$lang['paneldns.dns.type_sshfp'] = 'Veröffentlicht den Fingerabdruck eines SSH-Serverschlüssels.';
$lang['paneldns.dns.type_https'] = 'Sagt Browsern, wie sie sich mit einer Website verbinden.';
$lang['paneldns.dns.type_naptr'] = 'Schreibt Namen für Telefon- und Nachrichtendienste um.';

// Zone states
$lang['paneldns.dns.state_active']    = 'Aktiv';
$lang['paneldns.dns.state_not_live']  = 'Noch nicht online';
$lang['paneldns.dns.state_suspended'] = 'Gesperrt';
$lang['paneldns.dns.state_other']     = 'Wird eingerichtet';

// Zone list
$lang['paneldns.dns.zones_heading']       = 'Ihre DNS-Zonen';
$lang['paneldns.dns.zones_col_name']      = 'Zone';
$lang['paneldns.dns.zones_col_status']    = 'Status';
$lang['paneldns.dns.zones_col_actions']   = 'Aktionen';
$lang['paneldns.dns.zones_count']         = 'Zonen: %1$s';
$lang['paneldns.dns.zones_count_of']      = 'Zonen: %1$s von %2$s';
$lang['paneldns.dns.zones_empty']         = 'Sie haben noch keine Zonen.';
$lang['paneldns.dns.zone_manage_button']  = 'Einträge';
$lang['paneldns.dns.zone_export_button']  = 'Exportieren';
$lang['paneldns.dns.zone_portal_button']  = 'Im DNS-Portal öffnen';
$lang['paneldns.dns.zone_import_button']  = 'Importieren';
$lang['paneldns.dns.zone_delete_button']  = 'Löschen';
$lang['paneldns.dns.zone_delete_confirm'] = 'Zone %1$s mit allen Einträgen löschen? Das kann nicht rückgängig gemacht werden.';

// Zone create form
$lang['paneldns.dns.zone_create_heading']    = 'Eine Zone hinzufügen';
$lang['paneldns.dns.zone_create_name_label'] = 'Domainname';
$lang['paneldns.dns.zone_create_name_note']  = 'Zum Beispiel example.com.';
$lang['paneldns.dns.zone_create_submit']     = 'Zone hinzufügen';
$lang['paneldns.dns.cancel']                 = 'Abbrechen';

// Zone import form
$lang['paneldns.dns.zone_import_heading']     = 'Eine Zonendatei importieren';
$lang['paneldns.dns.zone_import_zone_label']  = 'Zone';
$lang['paneldns.dns.zone_import_zone_choose'] = 'Zone auswählen';
$lang['paneldns.dns.zone_import_no_zones']    = 'Fügen Sie zuerst eine Zone hinzu und importieren Sie dann ihre Einträge.';
$lang['paneldns.dns.zone_import_bind_label']  = 'Text der Zonendatei';
$lang['paneldns.dns.zone_import_bind_note']   = 'Fügen Sie eine Zonendatei im BIND-Format ein, bis zu %1$s Zeichen.';
$lang['paneldns.dns.zone_import_submit']      = 'Einträge importieren';

// Records page
$lang['paneldns.dns.records_back_to_zones'] = 'Zurück zu den Zonen';
$lang['paneldns.dns.records_col_name']      = 'Name';
$lang['paneldns.dns.records_col_type']      = 'Typ';
$lang['paneldns.dns.records_col_content']   = 'Wert';
$lang['paneldns.dns.records_col_ttl']       = 'TTL';
$lang['paneldns.dns.records_col_priority']  = 'Priorität';
$lang['paneldns.dns.records_col_actions']   = 'Aktionen';
$lang['paneldns.dns.records_empty']         = 'Diese Zone hat keine Einträge.';
$lang['paneldns.dns.records_no_match'] = 'Kein Eintrag passt dazu.';
$lang['paneldns.dns.records_search_label'] = 'In Namen und Werten suchen';
$lang['paneldns.dns.records_search_all'] = 'Alle Typen';
$lang['paneldns.dns.records_search_button'] = 'Suchen';
$lang['paneldns.dns.records_search_clear'] = 'Alle anzeigen';
$lang['paneldns.dns.records_search_count'] = '%1$s von %2$s Einträgen';
$lang['paneldns.dns.record_add_heading']    = 'Einen Eintrag hinzufügen';
$lang['paneldns.dns.record_edit_heading']   = 'Eintrag bearbeiten';
$lang['paneldns.dns.record_add_submit']     = 'Eintrag hinzufügen';
$lang['paneldns.dns.record_edit_button']    = 'Bearbeiten';
$lang['paneldns.dns.record_delete_button']  = 'Löschen';
$lang['paneldns.dns.record_save_button']    = 'Eintrag speichern';
$lang['paneldns.dns.record_locked_soa']       = 'Dieser Eintrag wird für Sie verwaltet und kann nicht geändert werden.';
$lang['paneldns.dns.record_locked_protected'] = 'Dieser Eintrag ist geschützt. Bitte wenden Sie sich an den Support, um ihn zu ändern.';
$lang['paneldns.dns.record_locked_type']      = 'Einträge dieses Typs können hier nicht geändert werden. Bitte wenden Sie sich an den Support.';

// Record form
$lang['paneldns.dns.record_name_label']     = 'Name';
$lang['paneldns.dns.record_name_note']      = '@ ist die Domain selbst. Für www.example.com geben Sie www ein.';
$lang['paneldns.dns.record_type_label']     = 'Typ';
$lang['paneldns.dns.record_ttl_label']      = 'TTL (Sekunden)';
$lang['paneldns.dns.record_ttl_note']       = '%1$s bis %2$s. 3600 ist eine Stunde.';
$lang['paneldns.dns.record_type_choose'] = 'Wählen Sie den Typ des Eintrags:';
$lang['paneldns.dns.type_alias'] = 'Ein ALIAS-Eintrag leitet Ihre Domain selbst auf einen anderen Hostnamen, zum Beispiel einen, den Sie von einem Webhoster erhalten haben.';
$lang['paneldns.dns.field_optional'] = '(optional)';
$lang['paneldns.dns.field_ipv4'] = 'IPv4-Adresse';
$lang['paneldns.dns.field_ipv6'] = 'IPv6-Adresse';
$lang['paneldns.dns.field_target'] = 'Zeigt auf';
$lang['paneldns.dns.field_mail_server'] = 'Mailserver';
$lang['paneldns.dns.field_text'] = 'Text';
$lang['paneldns.dns.field_nameserver'] = 'Nameserver';
$lang['paneldns.dns.field_value'] = 'Wert';
$lang['paneldns.dns.field_priority'] = 'Priorität';
$lang['paneldns.dns.field_weight'] = 'Gewichtung';
$lang['paneldns.dns.field_port'] = 'Port';
$lang['paneldns.dns.field_caa_flags'] = 'Flags';
$lang['paneldns.dns.field_caa_tag'] = 'Tag';
$lang['paneldns.dns.field_caa_value'] = 'Zertifizierungsstelle oder Adresse';
$lang['paneldns.dns.field_tlsa_usage'] = 'Verwendung';
$lang['paneldns.dns.field_tlsa_selector'] = 'Selektor';
$lang['paneldns.dns.field_tlsa_matching'] = 'Abgleichstyp';
$lang['paneldns.dns.field_tlsa_data'] = 'Zertifikatsdaten (hexadezimal)';
$lang['paneldns.dns.field_sshfp_algorithm'] = 'Schlüsseltyp';
$lang['paneldns.dns.field_sshfp_digest'] = 'Fingerabdrucktyp';
$lang['paneldns.dns.field_sshfp_data'] = 'Fingerabdruck (hexadezimal)';
$lang['paneldns.dns.field_https_params'] = 'Parameter';
$lang['paneldns.dns.field_naptr_order'] = 'Reihenfolge';
$lang['paneldns.dns.field_naptr_preference'] = 'Präferenz';
$lang['paneldns.dns.field_naptr_flags'] = 'Flags';
$lang['paneldns.dns.field_naptr_service'] = 'Dienst';
$lang['paneldns.dns.field_naptr_regexp'] = 'Regulärer Ausdruck';
$lang['paneldns.dns.field_naptr_replacement'] = 'Ersetzung';

// Nameservers
$lang['paneldns.dns.ns_card_intro']   = 'Tragen Sie dort, wo Sie Ihre Domain registriert haben, diese Nameserver ein:';
$lang['paneldns.dns.ns_card_none']    = 'Die Nameserver sind noch nicht bekannt. Bitte sehen Sie später noch einmal nach oder wenden Sie sich an den Support.';
$lang['paneldns.dns.state_note_not_live']   = 'Diese Zone ist gespeichert, aber noch nicht online. Bitte wenden Sie sich an den Support und richten Sie Ihre Domain erst hierher, wenn sie online ist.';

// DNSSEC
$lang['paneldns.dns.dnssec_heading']         = 'DNSSEC';
$lang['paneldns.dns.dnssec_status_enabled']  = 'Ein';
$lang['paneldns.dns.dnssec_status_disabled'] = 'Aus';
$lang['paneldns.dns.dnssec_status_pending']  = 'Wird ausgeschaltet';
$lang['paneldns.dns.dnssec_pending_note']    = 'Die Zone bleibt signiert, bis ihre DS-Einträge verschwunden sind. Entfernen Sie diese dort, wo Sie Ihre Domain registriert haben, falls noch nicht geschehen.';
$lang['paneldns.dns.dnssec_ds_intro']        = 'Fügen Sie diese DS-Einträge dort hinzu, wo Sie Ihre Domain registriert haben:';
$lang['paneldns.dns.dnssec_ds_none']         = 'Die DS-Einträge sind noch nicht bereit. Bitte sehen Sie später noch einmal nach.';
$lang['paneldns.dns.dnssec_enable_button']   = 'DNSSEC einschalten';
$lang['paneldns.dns.dnssec_disable_button']  = 'DNSSEC ausschalten';
$lang['paneldns.dns.dnssec_disable_confirm'] = 'Haben Sie die DS-Einträge dort entfernt, wo Sie Ihre Domain registriert haben, und einen Tag gewartet? Wenn sie beim Ausschalten von DNSSEC noch da sind, funktioniert Ihre Domain nicht mehr. DNSSEC jetzt ausschalten?';
$lang['paneldns.dns.dnssec_unavailable']     = 'DNSSEC ist für diese Zone nicht verfügbar.';
$lang['paneldns.dns.dnssec_check_button'] = 'DS-Einträge prüfen';
$lang['paneldns.dns.dnssec_check_matches'] = 'Die DS-Einträge bei der Registry stimmen mit dieser Zone überein. Mehr ist nicht nötig.';
$lang['paneldns.dns.dnssec_check_mismatch'] = 'Die DS-Einträge bei der Registry stimmen nicht mit dieser Zone überein. Ersetzen Sie sie dort, wo Sie Ihre Domain registriert haben, durch die unten stehenden, sonst kann die Domain ausfallen.';
$lang['paneldns.dns.dnssec_check_no_ds'] = 'Die Registry hat noch keine DS-Einträge für diese Domain. Fügen Sie die unten stehenden dort hinzu, wo Sie Ihre Domain registriert haben. Es kann einen Tag dauern, bis sie erscheinen.';
$lang['paneldns.dns.dnssec_check_still_there'] = 'Die DS-Einträge sind noch bei der Registry. Entfernen Sie sie dort, wo Sie Ihre Domain registriert haben.';
$lang['paneldns.dns.dnssec_check_gone'] = 'Die DS-Einträge sind verschwunden. DNSSEC wird bald ausgeschaltet.';
$lang['paneldns.dns.dnssec_check_unknown'] = 'Die Registry konnte nicht geprüft werden. Bitte versuchen Sie es später erneut.';

// Expiry dates
$lang['paneldns.dns.expiry_heading'] = 'Ablaufdaten';
$lang['paneldns.dns.expiry_registration'] = 'Domain %1$s:';
$lang['paneldns.dns.expiry_certificate'] = 'Zertifikat von %1$s:';
$lang['paneldns.dns.expiry_status_date'] = 'läuft am %1$s ab (verbleibende Tage: %2$s)';
$lang['paneldns.dns.expiry_status_expired'] = 'am %1$s abgelaufen';
$lang['paneldns.dns.expiry_status_mismatch'] = 'das Zertifikat gilt für einen anderen Namen';
$lang['paneldns.dns.expiry_status_pending'] = 'noch nicht geprüft';
$lang['paneldns.dns.expiry_status_unknown'] = 'das Datum ist nicht bekannt';

// URL redirects
$lang['paneldns.dns.redirects_link'] = 'URL-Weiterleitungen';
$lang['paneldns.dns.redirects_intro'] = 'Leiten Sie Besucher eines Namens in dieser Zone auf eine andere Webadresse weiter. Die DNS-Einträge dieses Namens werden für Sie gesetzt und ersetzen seine bisherigen A-, AAAA- oder CNAME-Einträge.';
$lang['paneldns.dns.redirects_count'] = 'Weiterleitungen: %1$s von %2$s';
$lang['paneldns.dns.redirects_unavailable'] = 'URL-Weiterleitungen sind für diese Zone nicht verfügbar.';
$lang['paneldns.dns.redirects_col_from'] = 'Von';
$lang['paneldns.dns.redirects_col_to'] = 'Nach';
$lang['paneldns.dns.redirect_off'] = '(aus)';
$lang['paneldns.dns.redirect_parked'] = 'Dieser Name hat eine Parkseite. Bitte wenden Sie sich an den Support, um sie zu ändern.';
$lang['paneldns.dns.redirect_add_heading'] = 'Eine Weiterleitung hinzufügen';
$lang['paneldns.dns.redirect_edit_heading'] = 'Weiterleitung bearbeiten';
$lang['paneldns.dns.redirect_editing'] = 'Besucher von %1$s gelangen zu:';
$lang['paneldns.dns.redirect_host_label'] = 'Name';
$lang['paneldns.dns.redirect_target_label'] = 'Besucher weiterleiten zu';
$lang['paneldns.dns.redirect_target_note'] = 'Eine vollständige Webadresse, zum Beispiel https://www.example.com/shop.';
$lang['paneldns.dns.redirect_code_label'] = 'Art';
$lang['paneldns.dns.redirect_code_301'] = 'Dauerhaft (301)';
$lang['paneldns.dns.redirect_code_302'] = 'Vorübergehend (302)';
$lang['paneldns.dns.redirect_code_307'] = 'Vorübergehend, Formulare funktionieren weiter (307)';
$lang['paneldns.dns.redirect_code_308'] = 'Dauerhaft, Formulare funktionieren weiter (308)';
$lang['paneldns.dns.redirect_keep_path'] = 'Den vom Besucher angefragten Pfad anhängen';
$lang['paneldns.dns.redirect_keep_query'] = 'Den Teil nach dem Fragezeichen anhängen';
$lang['paneldns.dns.redirect_enabled'] = 'Weiterleitung ist eingeschaltet';
$lang['paneldns.dns.redirect_add_button'] = 'Weiterleitung hinzufügen';
$lang['paneldns.dns.redirect_save_button'] = 'Weiterleitung speichern';

// DMARC reports
$lang['paneldns.dns.dmarc_link'] = 'DMARC-Berichte';
$lang['paneldns.dns.dmarc_intro'] = 'Was empfangende Mailserver über E-Mails gemeldet haben, die in den letzten 30 Tagen von dieser Domain gesendet wurden.';
$lang['paneldns.dns.dmarc_unavailable'] = 'DMARC-Berichte sind für diese Zone nicht verfügbar.';
$lang['paneldns.dns.dmarc_empty'] = 'Für die letzten 30 Tage gibt es keine Berichte.';
$lang['paneldns.dns.dmarc_reports'] = 'Berichte';
$lang['paneldns.dns.dmarc_messages'] = 'Nachrichten';
$lang['paneldns.dns.dmarc_pass'] = 'Bestanden';
$lang['paneldns.dns.dmarc_fail'] = 'Nicht bestanden';
$lang['paneldns.dns.dmarc_quarantine'] = 'In den Spam verschoben';
$lang['paneldns.dns.dmarc_reject'] = 'Abgewiesen';
$lang['paneldns.dns.dmarc_sources'] = 'Server mit den meisten Nachrichten';
$lang['paneldns.dns.dmarc_sources_note'] = 'Ein Server, den Sie nicht kennen und dessen Nachrichten oft nicht bestehen, sendet möglicherweise E-Mails in Ihrem Namen.';
$lang['paneldns.dns.dmarc_col_server'] = 'Server';

// Query totals
$lang['paneldns.dns.queries_link'] = 'Abfragen';
$lang['paneldns.dns.queries_intro'] = 'Wie oft diese Zone in den letzten %1$s Stunden abgefragt wurde.';
$lang['paneldns.dns.queries_unavailable'] = 'Abfragezahlen sind für diese Zone nicht verfügbar.';
$lang['paneldns.dns.queries_queries'] = 'Abfragen';
$lang['paneldns.dns.queries_nxdomain'] = 'Namen, die es nicht gibt';
$lang['paneldns.dns.queries_servfail'] = 'Serverfehler';
$lang['paneldns.dns.queries_refused'] = 'Abgelehnt';
$lang['paneldns.dns.queries_types'] = 'Nach Eintragstyp';

// Results
$lang['paneldns.dns.flash_zone_created']          = 'Zone %1$s hinzugefügt.';
$lang['paneldns.dns.flash_zone_created_not_live'] = 'Zone %1$s ist gespeichert, aber noch nicht online. Bitte wenden Sie sich an den Support, damit die Einrichtung abgeschlossen werden kann.';
$lang['paneldns.dns.flash_zone_created_partly']   = 'Zone %1$s hinzugefügt, aber einige ihrer Standardeinträge fehlen. Bitte prüfen Sie die Einträge unten.';
$lang['paneldns.dns.flash_zone_deleted']          = 'Zone gelöscht.';
$lang['paneldns.dns.flash_zone_deleted_pending']  = 'Zone gelöscht. Es kann bis zu einem Tag dauern, bis sie nicht mehr antwortet.';
$lang['paneldns.dns.flash_zone_imported']         = 'Zonendatei importiert.';
$lang['paneldns.dns.flash_record_added']          = 'Eintrag hinzugefügt.';
$lang['paneldns.dns.flash_record_updated']        = 'Eintrag gespeichert.';
$lang['paneldns.dns.flash_record_deleted']        = 'Eintrag gelöscht.';
$lang['paneldns.dns.flash_pending_approval']      = 'Ihre Änderung wurde zur Freigabe gesendet. Sie ist noch nicht online.';
$lang['paneldns.dns.flash_dnssec_enabled']        = 'DNSSEC ist eingeschaltet. Fügen Sie die unten stehenden DS-Einträge dort hinzu, wo Sie Ihre Domain registriert haben.';
$lang['paneldns.dns.flash_dnssec_disabled']       = 'DNSSEC ist ausgeschaltet.';
$lang['paneldns.dns.flash_dnssec_disable_pending'] = 'DNSSEC wird ausgeschaltet. Die Zone bleibt signiert, bis ihre DS-Einträge verschwunden sind, damit nichts ausfällt.';
$lang['paneldns.dns.flash_redirect_added'] = 'Weiterleitung hinzugefügt.';
$lang['paneldns.dns.flash_redirect_updated'] = 'Weiterleitung gespeichert.';
$lang['paneldns.dns.flash_redirect_deleted'] = 'Weiterleitung gelöscht.';
$lang['paneldns.dns.flash_redirect_records'] = 'Die Weiterleitung ist gespeichert, aber ihre DNS-Einträge konnten nicht alle geändert werden. Bitte prüfen Sie die Einträge dieser Zone oder wenden Sie sich an den Support.';

// Failures: each is followed by a reason, or by one of the four after them
$lang['paneldns.dns.flash_error_zone_create_failed']    = 'Die Zone wurde nicht hinzugefügt.';
$lang['paneldns.dns.flash_error_zone_delete_failed']    = 'Die Zone wurde nicht gelöscht.';
$lang['paneldns.dns.flash_error_import_failed']         = 'Die Zonendatei wurde nicht importiert.';
$lang['paneldns.dns.flash_error_record_add_failed']     = 'Der Eintrag wurde nicht hinzugefügt.';
$lang['paneldns.dns.flash_error_record_update_failed']  = 'Der Eintrag wurde nicht gespeichert.';
$lang['paneldns.dns.flash_error_record_delete_failed']  = 'Der Eintrag wurde nicht gelöscht.';
$lang['paneldns.dns.flash_error_dnssec_enable_failed']  = 'DNSSEC wurde nicht eingeschaltet.';
$lang['paneldns.dns.flash_error_dnssec_disable_failed'] = 'DNSSEC wurde nicht ausgeschaltet.';
$lang['paneldns.dns.flash_error_dnssec_check_failed'] = 'Die Registry wurde nicht geprüft.';
$lang['paneldns.dns.flash_error_redirect_add_failed'] = 'Die Weiterleitung wurde nicht hinzugefügt.';
$lang['paneldns.dns.flash_error_redirect_update_failed'] = 'Die Weiterleitung wurde nicht gespeichert.';
$lang['paneldns.dns.flash_error_redirect_delete_failed'] = 'Die Weiterleitung wurde nicht gelöscht.';
$lang['paneldns.dns.error_support']    = 'Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';
$lang['paneldns.dns.error_limit']      = 'Ein Limit Ihres DNS-Kontos ist erreicht. Bitte wenden Sie sich an den Support.';
$lang['paneldns.dns.error_rate_limit'] = 'Zu viele Anfragen. Bitte warten Sie eine Minute und versuchen Sie es erneut.';
$lang['paneldns.dns.error_csrf']       = 'Diese Seite ist abgelaufen, daher wurde nichts geändert. Bitte gehen Sie zurück, laden Sie die Seite neu und versuchen Sie es erneut.';

$lang['paneldns.dns.flash_error_zone_not_found']   = 'Diese Zone konnte nicht gefunden oder geladen werden. Bitte versuchen Sie es erneut.';
$lang['paneldns.dns.flash_error_record_not_found'] = 'Dieser Eintrag konnte nicht gefunden oder geladen werden. Bitte versuchen Sie es erneut.';
$lang['paneldns.dns.flash_error_export_failed']    = 'Die Zone konnte nicht exportiert werden. Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';
$lang['paneldns.dns.flash_error_load_zones']       = 'Ihre Zonen konnten nicht geladen werden. Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';
$lang['paneldns.dns.flash_error_load_records']     = 'Die Einträge konnten nicht geladen werden. Bitte versuchen Sie es erneut oder wenden Sie sich an den Support.';

// Form checks
$lang['paneldns.dns.error_zone_name_required']     = 'Geben Sie einen Domainnamen ein.';
$lang['paneldns.dns.error_zone_name_invalid']      = 'Das ist kein gültiger Domainname.';
$lang['paneldns.dns.error_zone_id_required']       = 'Wählen Sie eine Ihrer Zonen aus.';
$lang['paneldns.dns.error_bind_text_required']     = 'Fügen Sie den Text einer Zonendatei ein.';
$lang['paneldns.dns.error_bind_text_too_large']    = 'Die Zonendatei ist zu lang. Sie darf bis zu %1$s Zeichen haben.';
$lang['paneldns.dns.error_record_type_invalid']    = 'Wählen Sie einen Eintragstyp aus der Liste.';
$lang['paneldns.dns.error_record_name_invalid']    = 'Der Name des Eintrags ist ungültig. Er darf bis zu 253 Zeichen haben.';
$lang['paneldns.dns.error_record_content_invalid'] = 'Geben Sie den Wert des Eintrags in einer Zeile ein, bis zu 4096 Zeichen.';
$lang['paneldns.dns.error_record_ttl']             = 'Die TTL muss eine ganze Zahl von %1$s bis %2$s sein.';
$lang['paneldns.dns.error_record_priority']        = 'Die Priorität muss eine ganze Zahl von 0 bis 65535 sein. Ein MX-Eintrag braucht eine.';
$lang['paneldns.dns.error_record_ipv4'] = 'Geben Sie eine IPv4-Adresse ein, zum Beispiel 192.0.2.10.';
$lang['paneldns.dns.error_record_ipv6'] = 'Geben Sie eine IPv6-Adresse ein, zum Beispiel 2001:db8::10.';
$lang['paneldns.dns.error_record_host'] = 'Geben Sie einen Hostnamen ein, zum Beispiel www.example.com, und keine IP-Adresse.';
$lang['paneldns.dns.error_record_parts'] = 'Ein Teil des Eintrags fehlt oder ist ungültig. Bitte prüfen Sie jedes Feld.';
$lang['paneldns.dns.error_alias'] = 'Ein Name kann einen ALIAS-Eintrag haben, ohne A-, AAAA- oder CNAME-Eintrag daneben und nur, solange DNSSEC ausgeschaltet ist. Wenn das bereits so ist, wenden Sie sich bitte an den Support.';
$lang['paneldns.dns.error_redirect_host'] = 'Geben Sie einen Namen in dieser Zone ein. Er darf nur Buchstaben, Ziffern und Bindestriche enthalten.';
$lang['paneldns.dns.error_redirect_target'] = 'Geben Sie eine vollständige Webadresse ein, die mit https:// oder http:// beginnt, bis zu %1$s Zeichen.';
$lang['paneldns.dns.error_redirect_loop'] = 'Die Weiterleitung würde zum selben Namen zurückführen.';
$lang['paneldns.dns.error_redirect_code'] = 'Wählen Sie eine Art aus der Liste.';
$lang['paneldns.dns.error_redirect_limit'] = 'Sie haben alle Weiterleitungen dieser Zone verbraucht (%1$s). Bitte wenden Sie sich für weitere an den Support.';
$lang['paneldns.dns.error_redirect_not_here'] = 'Für diesen Namen kann dieser Zone keine Weiterleitung hinzugefügt werden. Bitte wenden Sie sich an den Support.';
$lang['paneldns.dns.error_redirect_not_found'] = 'Diese Weiterleitung konnte nicht gefunden oder geladen werden. Bitte versuchen Sie es erneut.';
$lang['paneldns.dns.error_quota_exceeded']         = 'Sie haben alle Ihre Zonen verbraucht (%1$s von %2$s). Bitte wenden Sie sich für weitere an den Support.';

// ── Admin service tab ────────────────────────────────────────────────────────

$lang['paneldns.admin_actions.not_provisioned']   = 'Dieser Dienst hat noch keinen PanelDNS-Unterkunden. Aktivieren Sie den Dienst, um einen anzulegen, oder verknüpfen Sie unten einen vorhandenen.';
$lang['paneldns.admin_actions.title']             = 'PanelDNS-Unterkunde';
$lang['paneldns.admin_actions.field_id']          = 'Unterkunden-ID';
$lang['paneldns.admin_actions.field_name']        = 'Name';
$lang['paneldns.admin_actions.field_email']       = 'E-Mail';
$lang['paneldns.admin_actions.field_status']      = 'Status';
$lang['paneldns.admin_actions.field_zones']       = 'Zonen';
$lang['paneldns.admin_actions.field_records']     = 'Einträge in allen Zonen';
$lang['paneldns.admin_actions.field_max_records'] = 'Eintragslimit pro Zone';
$lang['paneldns.admin_actions.used_of']           = '%1$s von %2$s';
$lang['paneldns.admin_actions.zones_heading']     = 'Zonen (%1$s)';
$lang['paneldns.admin_actions.zones_first']       = 'Zonen (die ersten %1$s von %2$s)';
$lang['paneldns.admin_actions.zones_empty']       = 'Dieser Unterkunde hat keine Zonen.';
$lang['paneldns.admin_actions.view_in_paneldns']  = 'In PanelDNS öffnen';
$lang['paneldns.admin_actions.error']             = 'Der Unterkunde konnte nicht geladen werden.';
$lang['paneldns.admin_actions.zones_error']       = 'Die Zonen konnten nicht geladen werden.';
$lang['paneldns.admin_actions.not_live']          = 'Zonen, die auf keinem DNS-Server liegen und daher nicht online sind: %1$s. Legen Sie in PanelDNS einen Standard-DNS-Server fest und verschieben Sie diese Zonen dann auf einen DNS-Server.';
$lang['paneldns.admin_actions.not_found']         = 'Die tägliche Statusprüfung konnte diesen Unterkunden am %1$s nicht in PanelDNS finden. Der Dienst wurde nicht geändert. Wenn der Unterkunde absichtlich gelöscht wurde, kündigen Sie den Dienst; prüfen Sie sonst seine Unterkunden-ID.';
$lang['paneldns.admin_actions.deadline']          = 'Dieser Unterkunde wird am %1$s mit allen seinen Zonen gelöscht. Stellen Sie den Dienst wieder her, um das zu verhindern.';
$lang['paneldns.admin_actions.no_welcome']        = 'Dieses Paket hat keine Begrüßungs-E-Mail, daher erfahren seine Kunden nicht, wie sie ihren DNS-Dienst verwenden. Fügen Sie dem Paket eine hinzu; die README des Moduls enthält einen Text zum Einfügen.';
// Comments on records (RECORD-NOTE-01)
$lang['paneldns.admin_actions.notes_link'] = 'Kommentare';
$lang['paneldns.admin_actions.notes_back'] = 'Zurück zum Unterkunden';
$lang['paneldns.admin_actions.notes_heading'] = 'Kommentare zu den Einträgen von %1$s';
$lang['paneldns.admin_actions.notes_intro'] = 'Kommentare werden Kunden in Blesta nicht angezeigt, aber ein Kunde, der sich beim DNS-Portal anmeldet, kann sie dort lesen. Schreiben Sie nichts Vertrauliches.';
$lang['paneldns.admin_actions.notes_col'] = 'Kommentar';
$lang['paneldns.admin_actions.notes_label'] = 'Kommentar zu %1$s %2$s';
$lang['paneldns.admin_actions.notes_save'] = 'Kommentar speichern';
$lang['paneldns.admin_actions.notes_saved'] = 'Kommentar gespeichert.';
$lang['paneldns.admin_actions.notes_unavailable'] = 'Dieses PanelDNS hat noch keine Kommentare zu Einträgen.';
$lang['paneldns.admin_actions.notes_no_zone'] = 'Diese Zone gehört nicht zu diesem Dienst oder konnte nicht geladen werden.';
$lang['paneldns.admin_actions.notes_no_record'] = 'Dieser Eintrag konnte nicht geladen werden oder kann keinen Kommentar haben.';
$lang['paneldns.admin_actions.notes_too_long'] = 'Der Kommentar muss reiner Text mit bis zu %1$s Zeichen sein.';
$lang['paneldns.admin_actions.notes_load_error'] = 'Die Einträge konnten nicht geladen werden.';
$lang['paneldns.admin_actions.notes_save_error'] = 'Der Kommentar wurde nicht gespeichert.';

// Link an existing sub-client (SEC-LINK-03) — admin tab, unlinked services only
$lang['paneldns.admin_actions.link_heading']         = 'Einen vorhandenen PanelDNS-Unterkunden verknüpfen';
$lang['paneldns.admin_actions.link_intro']           = 'Ordnen Sie diesem Dienst einen Unterkunden zu, der in Ihrem PanelDNS-Konto bereits vorhanden ist, anhand seiner ID (der Zahl am Ende der Adresse des Unterkunden in PanelDNS). Der Kunde kann dann dessen Zonen verwalten und sich dort anmelden. Vergewissern Sie sich also zuerst, dass er ihm gehört. Das Modul verknüpft nie anhand der E-Mail-Adresse.';
$lang['paneldns.admin_actions.link_field_id']        = 'PanelDNS-Unterkunden-ID';
$lang['paneldns.admin_actions.link_confirm']         = 'Ich habe bestätigt, dass dieser Unterkunde zum Kunden dieses Dienstes gehört.';
$lang['paneldns.admin_actions.link_button']          = 'Unterkunden verknüpfen';
$lang['paneldns.admin_actions.link_success']         = 'Der Unterkunde ist mit diesem Dienst verknüpft.';
$lang['paneldns.admin_actions.link_error_id']        = 'Geben Sie die numerische PanelDNS-Unterkunden-ID ein.';
$lang['paneldns.admin_actions.link_error_confirm']   = 'Setzen Sie das Häkchen zur Bestätigung, um diesen Unterkunden zu verknüpfen.';
$lang['paneldns.admin_actions.link_error_not_found'] = 'In diesem PanelDNS-Konto gibt es keinen Unterkunden mit dieser ID.';
$lang['paneldns.admin_actions.link_error_in_use']    = 'Dieser Unterkunde ist bereits mit dem Blesta-Dienst %1$s verknüpft. Ein Unterkunde kann nicht mit zwei Diensten verknüpft sein.';
$lang['paneldns.admin_actions.link_error_lookup']    = 'Der Unterkunde konnte nicht geprüft werden und wurde daher nicht verknüpft. Sehen Sie im Modulprotokoll nach und versuchen Sie es erneut.';
$lang['paneldns.admin_actions.link_error_store']     = 'Der Unterkunde wurde geprüft, konnte aber nicht bei diesem Dienst gespeichert werden. Siehe Modulprotokoll.';

$lang['paneldns.uncancel.recreated'] = 'Der alte PanelDNS-Unterkunde war bereits gelöscht, daher wurde ein neuer, leerer angelegt. Seine Zonen müssen erneut hinzugefügt werden.';

// ── Errors for staff ─────────────────────────────────────────────────────────

// The reason that follows one of the errors below
$lang['paneldns.staff_error.unreachable'] = 'PanelDNS war nicht erreichbar. Prüfen Sie die Basis-URL des Servers und sehen Sie im Modulprotokoll nach.';
$lang['paneldns.staff_error.token']       = 'PanelDNS hat das API-Token abgelehnt (HTTP 401). Geben Sie beim Server ein neues ein.';
$lang['paneldns.staff_error.forbidden']   = 'PanelDNS hat die Anfrage abgelehnt (HTTP 403): %1$s. Prüfen Sie die Berechtigungen des API-Tokens und Ihren PanelDNS-Tarif.';
$lang['paneldns.staff_error.answer']      = 'PanelDNS antwortete mit HTTP %1$s: %2$s';

$lang['paneldns.!error.name.empty']                = 'Geben Sie einen Namen für diesen Server ein.';
$lang['paneldns.!error.base_url.format']           = 'Die Basis-URL muss eine https://-Adresse sein, zum Beispiel https://app.paneldns.com.';
$lang['paneldns.!error.base_url.not_found']        = 'Der Hostname in der Basis-URL wurde nicht gefunden.';
$lang['paneldns.!error.base_url.not_public']       = 'Der Hostname in der Basis-URL zeigt auf eine private oder reservierte Adresse. Sie muss öffentlich sein.';
$lang['paneldns.!error.base_url.no_answer']        = 'Unter dieser Basis-URL kam keine brauchbare Antwort von PanelDNS. Prüfen Sie die Adresse und ob dieser Server HTTPS-Verbindungen aufbauen kann.';
$lang['paneldns.!error.api_token.empty']           = 'Geben Sie das API-Token ein.';
$lang['paneldns.!error.api_token.address_changed'] = 'Geben Sie das API-Token erneut ein: Die Basis-URL wurde geändert, und das gespeicherte Token gilt nur für die alte Adresse.';
$lang['paneldns.!error.api_token.refused']         = 'PanelDNS hat dieses API-Token abgelehnt. Es kann falsch eingegeben, abgelaufen oder widerrufen sein, oder die IP-Adresse dieses Blesta-Servers steht nicht auf seiner Liste.';
$lang['paneldns.!error.api_token.restricted']      = 'Dieses API-Token ist auf bestimmte Zonen oder Einträge beschränkt. Das Modul braucht eines ohne diese Beschränkung.';
$lang['paneldns.!error.api_token.scopes']          = 'Diesem API-Token fehlen diese Berechtigungen: %1$s. Erstellen Sie in PanelDNS ein Token, das sie hat.';
$lang['paneldns.!error.nameserver.format']         = 'Nameserver %1$s muss ein Hostname wie ns1.example.com oder leer sein.';
$lang['paneldns.!error.soa_email.format']          = 'Die DNS-Kontakt-E-Mail muss eine gültige E-Mail-Adresse oder leer sein.';
$lang['paneldns.!error.zone_limit.format']         = 'Das Zonenlimit muss eine ganze Zahl von 0 bis %1$s sein.';
$lang['paneldns.!error.max_records.format']        = 'Das Eintragslimit muss eine ganze Zahl von 0 bis %1$s sein.';
$lang['paneldns.!error.dns_server_id.format']      = 'Die DNS-Server-ID muss eine ganze Zahl oder leer sein.';
$lang['paneldns.!error.grace_period.format']       = 'Die Karenzzeit muss eine ganze Zahl von 0 bis 365 Tagen sein.';
$lang['paneldns.!error.url_redirects.format'] = 'Die Zahl der URL-Weiterleitungen muss eine ganze Zahl von 0 bis 100 sein.';
$lang['paneldns.!error.default_records.too_many'] = 'Ein Paket kann bis zu %1$s Standardeinträge haben.';
$lang['paneldns.!error.default_records.line'] = 'Standardeinträge, Zeile %1$s: %2$s';
$lang['paneldns.!error.sub_client_email.format']   = 'Die E-Mail des DNS-Kontos ist keine gültige E-Mail-Adresse.';
$lang['paneldns.!error.cron.add']                  = 'Die geplante Aufgabe "%1$s" konnte nicht hinzugefügt werden.';
$lang['paneldns.!error.module_row.missing']        = 'Dieser Dienst hat keinen PanelDNS-Server. Fügen Sie in den Einstellungen des Moduls einen hinzu.';
$lang['paneldns.!error.service.not_linked']        = 'Dieser Dienst hat keinen PanelDNS-Unterkunden. Verknüpfen Sie einen auf dem PanelDNS-Reiter des Dienstes, oder wiederholen Sie den Vorgang ohne das Modul.';
$lang['paneldns.!error.suspend']                   = 'Der Unterkunde wurde nicht gesperrt.';
$lang['paneldns.!error.unsuspend']                 = 'Der Unterkunde wurde nicht entsperrt.';
$lang['paneldns.!error.uncancel']                  = 'Der Unterkunde wurde nicht wiederhergestellt.';
$lang['paneldns.!error.change_package']            = 'Die Limits des Unterkunden wurden nicht geändert.';
$lang['paneldns.!error.cancel.delete']             = 'Der Unterkunde wurde nicht gelöscht.';
$lang['paneldns.!error.cancel.suspend']            = 'Der Unterkunde konnte für seine Karenzzeit nicht gesperrt werden, daher wurde der Dienst nicht gekündigt.';
$lang['paneldns.!error.cancel.lookup']             = 'Das Modul konnte nicht prüfen, ob ein anderer Dienst diesen Unterkunden verwendet, daher wurde nichts gelöscht. Sehen Sie im Modulprotokoll nach und versuchen Sie es erneut.';

// Sub-client create failures (SEC-LINK-02). Provisioning stops; nothing is retried.
$lang['paneldns.!error.create.failed']                  = 'Der PanelDNS-Unterkunde wurde nicht angelegt.';
$lang['paneldns.!error.create.no_id']                   = 'PanelDNS gab keine ID für den neuen Unterkunden zurück. Prüfen Sie in PanelDNS, ob er angelegt wurde, und verknüpfen Sie ihn dann auf dem PanelDNS-Reiter des Dienstes.';
$lang['paneldns.!error.create.account_email_exists']    = 'Ein PanelDNS-Konto verwendet %1$s bereits. Ein vorhandenes Konto wird einem Dienst nie automatisch zugeordnet. Bearbeiten Sie den Dienst und geben Sie eine andere E-Mail für das DNS-Konto ein. Wenn Sie bestätigt haben, dass das Konto diesem Kunden gehört, verknüpfen Sie es stattdessen auf dem PanelDNS-Reiter des Dienstes.';
$lang['paneldns.!error.create.sub_client_email_exists'] = 'Ein Unterkunde in Ihrem PanelDNS-Konto verwendet %1$s bereits, zum Beispiel weil dieser Kunde einen weiteren DNS-Dienst hat. Ein vorhandener Unterkunde wird einem Dienst nie automatisch zugeordnet. Bearbeiten Sie den Dienst und geben Sie eine andere E-Mail für das DNS-Konto ein. Wenn Sie bestätigt haben, dass dieser Unterkunde diesem Kunden gehört und kein anderer Dienst ihn verwendet, verknüpfen Sie ihn stattdessen auf dem PanelDNS-Reiter des Dienstes.';
