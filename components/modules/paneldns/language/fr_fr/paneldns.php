<?php
/**
 * PanelDNS Blesta module — French language strings.
 *
 * WHITE-LABEL-01: customers read `paneldns.tab_client_usage`, `paneldns.client_usage.*`,
 * `paneldns.dns.*`, `paneldns.service_fields.sub_client_email` and its client note. Those must
 * never name PanelDNS. Everything else is for staff.
 */

// Module
$lang['paneldns.name']         = 'PanelDNS';
$lang['paneldns.description']  = 'Vendez des comptes d\'hébergement DNS depuis votre compte revendeur PanelDNS.';
$lang['paneldns.module_row']   = 'Serveur PanelDNS';
$lang['paneldns.module_rows']  = 'Serveurs PanelDNS';
$lang['paneldns.module_group'] = 'Groupe de serveurs PanelDNS';

// Cron tasks
$lang['paneldns.cron.paneldns_drift_sync']               = 'Vérification quotidienne de l\'état PanelDNS';
$lang['paneldns.cron.paneldns_drift_sync_description']   = 'Compare chaque service DNS à son sous-client PanelDNS, suspend celui des deux qui est en retard et consigne tout ce que le personnel doit examiner.';
$lang['paneldns.cron.paneldns_grace_expiry']             = 'Fin du délai de grâce PanelDNS';
$lang['paneldns.cron.paneldns_grace_expiry_description'] = 'Supprime les sous-clients PanelDNS des services annulés une fois leur délai de grâce écoulé.';

// Server list
$lang['paneldns.manage.add_row']              = 'Ajouter un serveur';
$lang['paneldns.manage.add_group']            = 'Ajouter un groupe de serveurs';
$lang['paneldns.manage.servers']              = 'Serveurs';
$lang['paneldns.manage.groups']               = 'Groupes de serveurs';
$lang['paneldns.manage.col_name']             = 'Nom';
$lang['paneldns.manage.col_base_url']         = 'URL de base';
$lang['paneldns.manage.col_servers']          = 'Serveurs';
$lang['paneldns.manage.col_options']          = 'Options';
$lang['paneldns.manage.edit']                 = 'Modifier';
$lang['paneldns.manage.delete']               = 'Supprimer';
$lang['paneldns.manage.confirm_delete_row']   = 'Voulez-vous vraiment supprimer ce serveur ?';
$lang['paneldns.manage.confirm_delete_group'] = 'Voulez-vous vraiment supprimer ce groupe de serveurs ?';
$lang['paneldns.manage.no_servers']           = 'Il n\'y a pas encore de serveur.';
$lang['paneldns.manage.no_groups']            = 'Il n\'y a pas de groupe de serveurs.';
// One server's page (SETUP-01)
$lang['paneldns.manage.server_link'] = 'Vérification et comptes';
$lang['paneldns.manage.server_title'] = 'Serveur PanelDNS : %1$s';
$lang['paneldns.manage.server_ok'] = 'PanelDNS a répondu et le jeton d\'API a tout ce dont le module a besoin.';
$lang['paneldns.manage.accounts_heading'] = 'Sous-clients dans PanelDNS';
$lang['paneldns.manage.accounts_empty'] = 'Ce compte PanelDNS n\'a aucun sous-client.';
$lang['paneldns.manage.accounts_first'] = 'Seuls les %1$s premiers sont affichés.';
$lang['paneldns.manage.accounts_error'] = 'Les sous-clients n\'ont pas pu être chargés.';
$lang['paneldns.manage.accounts_no_service'] = 'Aucun';
$lang['paneldns.manage.col_services'] = 'Services Blesta';
$lang['paneldns.manage.col_service'] = 'Service';
$lang['paneldns.manage.col_result'] = 'Détails';
$lang['paneldns.manage.setup_heading'] = 'Services sans sous-client (%1$s)';
$lang['paneldns.manage.setup_none'] = 'Chaque service actif ou suspendu de ce serveur a son sous-client.';
$lang['paneldns.manage.setup_intro'] = 'Chacun de ces services reçoit un nouveau sous-client vide avec les limites de son offre, jusqu\'à %1$s à la fois. Si un client a déjà un sous-client dans PanelDNS, associez-le d\'abord dans l\'onglet PanelDNS du service : rien n\'est rapproché par adresse e-mail. Le module n\'envoie aucun e-mail à ce sujet.';
$lang['paneldns.manage.setup_confirm'] = 'J\'ai associé les sous-clients qui existent déjà. Créer les nouveaux pour les services ci-dessus.';
$lang['paneldns.manage.setup_button'] = 'Créer les sous-clients';
$lang['paneldns.manage.setup_error_confirm'] = 'Cochez la case de confirmation pour créer les sous-clients.';
$lang['paneldns.manage.setup_created'] = 'Le sous-client %1$s a été créé.';
$lang['paneldns.manage.setup_no_package'] = 'L\'offre du service n\'a pas pu être chargée.';
$lang['paneldns.manage.setup_not_stored'] = 'Le sous-client %1$s a été créé mais n\'a pas pu être enregistré sur le service. Associez-le dans l\'onglet PanelDNS du service. Consultez le journal du module.';
$lang['paneldns.manage.setup_not_suspended'] = 'Le sous-client a été créé, mais n\'a pas pu être suspendu comme son service. La vérification quotidienne de l\'état réessaiera.';
$lang['paneldns.manage.setup_stopped'] = 'Les autres n\'ont pas été tentés, car le même problème les arrêterait aussi. Corrigez-le, ou attendez une minute, puis relancez l\'opération.';
$lang['paneldns.manage.setup_stopped_max'] = '%1$s services ont été traités. Relancez l\'opération pour les suivants.';
$lang['paneldns.manage.setup_result_created'] = 'Créé';
$lang['paneldns.manage.setup_result_review'] = 'À examiner';
$lang['paneldns.manage.setup_result_error'] = 'Non créé';

// The subscription check
$lang['paneldns.licence.cancelled'] = 'Abonnement PanelDNS annulé.';
$lang['paneldns.licence.cancelled_note'] = 'La création de nouveaux comptes est désactivée. Les clients existants continuent de fonctionner.';
$lang['paneldns.licence.past_due'] = 'Abonnement PanelDNS en retard de paiement (délai de grâce dépassé).';
$lang['paneldns.licence.past_due_note'] = 'Le délai de grâce de 7 jours est écoulé. La création de comptes est suspendue jusqu\'au règlement.';
$lang['paneldns.licence.free'] = 'Aucun abonnement PanelDNS actif.';
$lang['paneldns.licence.free_note'] = 'Le module Blesta nécessite un abonnement PanelDNS actif.';
$lang['paneldns.licence.unknown'] = 'Impossible de vérifier l\'abonnement PanelDNS.';
$lang['paneldns.licence.unknown_note'] = 'Vérifiez le nom d\'hôte et le jeton d\'API PanelDNS sur ce serveur du module.';
$lang['paneldns.licence.failed'] = 'La vérification de la licence PanelDNS a échoué.';
$lang['paneldns.licence.expired'] = 'Abonnement expiré : %1$s';
$lang['paneldns.licence.reason_stale'] = 'Non actualisé (licence en mémoire utilisée). %1$s';
$lang['paneldns.licence.reason_status'] = 'État de l\'abonnement : %1$s';
$lang['paneldns.licence.reason_not_unlocked'] = 'État de l\'abonnement : %1$s (module non déverrouillé)';
$lang['paneldns.licence.reason_grace'] = 'Abonnement en retard de paiement (délai de grâce : %1$s jour(s) restant(s))';
$lang['paneldns.licence.refused'] = 'PanelDNS a refusé la vérification de la licence (HTTP %1$s) : %2$s';
$lang['paneldns.licence.refused_token'] = 'PanelDNS a refusé la vérification de la licence (HTTP %1$s). Vérifiez le jeton d\'API.';
$lang['paneldns.licence.unreachable'] = 'Impossible de joindre PanelDNS pour vérifier la licence : %1$s';
$lang['paneldns.licence.unreachable_later'] = 'Impossible de joindre PanelDNS pour vérifier la licence. Réessayez plus tard.';

// Server form
$lang['paneldns.row.add_title']             = 'Ajouter un serveur PanelDNS';
$lang['paneldns.row.edit_title']            = 'Modifier le serveur PanelDNS';
$lang['paneldns.row.back']                  = 'Retour aux serveurs';
$lang['paneldns.row.intro']                 = 'Un serveur correspond ici à un compte revendeur PanelDNS.';
$lang['paneldns.row.save']                  = 'Enregistrer le serveur';
$lang['paneldns.row.name']                  = 'Nom du serveur';
$lang['paneldns.row.name_note']             = 'Un libellé pour votre propre usage.';
$lang['paneldns.row.base_url']              = 'URL de base';
$lang['paneldns.row.base_url_note']         = 'L\'adresse à laquelle vous vous connectez à PanelDNS, commençant par https://. Par exemple https://app.paneldns.com.';
$lang['paneldns.row.api_token']             = 'Jeton d\'API';
$lang['paneldns.row.api_token_note']        = 'Dans PanelDNS, allez dans Paramètres, puis Jetons d\'API. Si PanelDNS propose un préréglage "Billing", choisissez-le et saisissez l\'adresse IP de ce serveur Blesta : le jeton dure alors jusqu\'à 365 jours. Tout autre jeton dure jusqu\'à 90 jours. Le jeton a besoin de ces autorisations : %1$s.';
$lang['paneldns.row.api_token_keep']        = 'Laissez vide pour garder le jeton actuel.';
$lang['paneldns.row.nameservers_title']     = 'Serveurs de noms (facultatif)';
$lang['paneldns.row.nameservers_note']      = 'Affichés aux clients et dans l\'e-mail de bienvenue. Laissez vide pour utiliser les serveurs de noms indiqués par PanelDNS.';
$lang['paneldns.row.ns1_hostname']          = 'Serveur de noms 1';
$lang['paneldns.row.ns2_hostname']          = 'Serveur de noms 2';
$lang['paneldns.row.ns3_hostname']          = 'Serveur de noms 3';
$lang['paneldns.row.ns4_hostname']          = 'Serveur de noms 4';
$lang['paneldns.row.soa_email']             = 'E-mail de contact DNS';
$lang['paneldns.row.soa_email_note']        = 'Utilisé uniquement comme balise dans l\'e-mail de bienvenue.';

// What staff should know about a server's token (TOKEN-CHECK-01)
$lang['paneldns.server_notice.refused']           = 'PanelDNS a refusé le jeton d\'API de ce serveur. Il a expiré, a été révoqué, ou l\'adresse IP de ce serveur Blesta n\'est pas dans sa liste. Créez un nouveau jeton dans PanelDNS et saisissez-le ici.';
$lang['paneldns.server_notice.failed']            = 'PanelDNS n\'a pas pu être joint, ou n\'a pas donné de réponse exploitable, lors de la vérification du jeton d\'API de ce serveur.';
$lang['paneldns.server_notice.restricted']        = 'Le jeton d\'API de ce serveur est limité à certaines zones ou à certains enregistrements : le module ne peut pas l\'utiliser. Créez un jeton sans cette limite.';
$lang['paneldns.server_notice.scopes']            = 'Il manque ces autorisations au jeton d\'API de ce serveur : %1$s. Créez un nouveau jeton qui les a.';
$lang['paneldns.server_notice.expires']           = 'Le jeton d\'API de ce serveur expire dans %1$s jours. Créez-en un nouveau dans PanelDNS et saisissez-le ici avant cette date, sinon les services DNS cesseront de fonctionner.';
$lang['paneldns.server_notice.no_default_server'] = 'Aucun serveur DNS par défaut n\'est défini dans PanelDNS : les zones créées par les clients ne seront pas en ligne, sauf si l\'offre désigne un serveur DNS. Définissez un serveur DNS par défaut dans PanelDNS.';

// Package options
$lang['paneldns.package_fields.zone_limit']         = 'Limite de zones';
$lang['paneldns.package_fields.zone_limit_note']    = 'Nombre de zones que le client peut avoir. 0 applique la limite de votre propre offre PanelDNS.';
$lang['paneldns.package_fields.max_records']        = 'Limite d\'enregistrements par zone';
$lang['paneldns.package_fields.max_records_note']   = 'Nombre d\'enregistrements que chaque zone peut avoir. 0 applique la limite de votre propre offre PanelDNS.';
$lang['paneldns.package_fields.dns_server_id']      = 'ID du serveur DNS';
$lang['paneldns.package_fields.dns_server_id_note'] = 'Facultatif. L\'ID du serveur DNS de PanelDNS qui reçoit les nouvelles zones des clients. Laissez vide pour utiliser le serveur DNS par défaut défini dans PanelDNS.';
$lang['paneldns.package_fields.ns1_hostname']       = 'Serveur de noms 1';
$lang['paneldns.package_fields.ns1_hostname_note']  = 'Facultatif. Les serveurs de noms saisis ici sont affichés aux clients de cette offre à la place de ceux du serveur.';
$lang['paneldns.package_fields.ns2_hostname']       = 'Serveur de noms 2';
$lang['paneldns.package_fields.ns2_hostname_note']  = 'Facultatif.';
$lang['paneldns.package_fields.ns3_hostname']       = 'Serveur de noms 3';
$lang['paneldns.package_fields.ns3_hostname_note']  = 'Facultatif.';
$lang['paneldns.package_fields.ns4_hostname']       = 'Serveur de noms 4';
$lang['paneldns.package_fields.ns4_hostname_note']  = 'Facultatif.';
$lang['paneldns.package_fields.soa_email']          = 'E-mail de contact DNS';
$lang['paneldns.package_fields.soa_email_note']     = 'Facultatif. Utilisé uniquement comme balise dans l\'e-mail de bienvenue.';
$lang['paneldns.package_fields.grace_period']       = 'Délai de grâce (jours)';
$lang['paneldns.package_fields.grace_period_note']  = 'Durée pendant laquelle le compte DNS d\'un client qui a annulé est conservé, suspendu, avant d\'être supprimé avec toutes ses zones. 0 le supprime immédiatement. Jusqu\'à 365.';
$lang['paneldns.package_fields.default_records'] = 'Enregistrements par défaut';
$lang['paneldns.package_fields.default_records_note'] = 'Facultatif. Ajoutés à chaque nouvelle zone, un par ligne : nom, type et valeur, par exemple "www CNAME @" ou "@ A 192.0.2.10". La valeur d\'un enregistrement MX ou SRV commence par sa priorité : "@ MX 10 mail.example.com". @ est le domaine lui-même et {domain} représente son nom. Jusqu\'à %1$s.';
$lang['paneldns.package_fields.url_redirects'] = 'Redirections d\'URL par zone';
$lang['paneldns.package_fields.url_redirects_note'] = 'Nombre de redirections d\'URL que les clients peuvent ajouter à chaque zone. 0 désactive la page. Votre offre PanelDNS doit inclure les redirections d\'URL. Jusqu\'à 100.';
$lang['paneldns.package_fields.dmarc_reports'] = 'Rapports DMARC';
$lang['paneldns.package_fields.dmarc_reports_note'] = 'Montre aux clients ce que les serveurs de messagerie ont signalé sur le courrier de chaque zone. Votre offre PanelDNS doit inclure les rapports DMARC.';
$lang['paneldns.package_fields.query_totals'] = 'Totaux des requêtes';
$lang['paneldns.package_fields.query_totals_note'] = 'Montre aux clients combien de requêtes chaque zone a reçues au cours du dernier jour, par réponse et par type. N\'indique jamais qui les a envoyées. La journalisation des requêtes doit être activée dans PanelDNS.';
$lang['paneldns.package_fields.domain_zones'] = 'Zones pour les nouveaux domaines';
$lang['paneldns.package_fields.domain_zones_note'] = 'Ajoute une zone quand le client enregistre ou transfère un domaine ici. Nécessite l\'extension PanelDNS Domains fournie avec ce module.';
$lang['paneldns.limit_plan']                        = 'La limite de votre offre PanelDNS';

// Service fields
$lang['paneldns.service_fields.sub_client_id']                = 'ID du sous-client PanelDNS';
$lang['paneldns.service_fields.sub_client_email']             = 'E-mail du compte DNS';
$lang['paneldns.service_fields.sub_client_email_admin_note']  = 'Laissez vide pour utiliser l\'adresse e-mail du client. Chaque compte DNS a besoin de sa propre adresse : saisissez-en une autre si le client a déjà un service DNS.';
$lang['paneldns.service_fields.sub_client_email_client_note'] = 'Laissez vide pour utiliser votre propre adresse e-mail. Si vous avez déjà un service DNS chez nous, saisissez une autre adresse pour celui-ci.';
$lang['paneldns.service_fields.grace_period_deadline']        = 'Date de suppression';

// Tabs
$lang['paneldns.tab_client_usage']  = 'DNS';
$lang['paneldns.tab_admin_actions'] = 'PanelDNS';

// ── Client area ──────────────────────────────────────────────────────────────

// Overview
$lang['paneldns.client_usage.title']           = 'Compte DNS';
$lang['paneldns.client_usage.zones']           = 'Zones';
$lang['paneldns.client_usage.records']         = 'Enregistrements';
$lang['paneldns.client_usage.used_of']         = '%1$s sur %2$s';
$lang['paneldns.client_usage.suspended']       = 'Votre compte DNS est suspendu. Veuillez contacter l\'assistance.';
$lang['paneldns.client_usage.attention']       = 'Zones à surveiller';
$lang['paneldns.client_usage.portal_button']   = 'Ouvrir le panneau de contrôle DNS';
$lang['paneldns.client_usage.portal_note']     = 'S\'ouvre dans une nouvelle fenêtre et vous connecte.';
$lang['paneldns.client_usage.intro'] = 'Choisissez vers où pointent votre site web et vos e-mails. Le panneau de contrôle DNS contient tout. Pour un petit changement, utilisez ici « Modification rapide ».';
$lang['paneldns.client_usage.connect_heading'] = 'Connecter votre domaine';
$lang['paneldns.client_usage.usage_heading'] = 'Votre utilisation';
$lang['paneldns.client_usage.portal_instead'] = 'Vous pouvez aussi faire votre changement ici, avec « Modification rapide ».';
$lang['paneldns.client_usage.portal_instead_zone'] = 'Vous pouvez aussi modifier %1$s ici, avec « Modification rapide ».';
$lang['paneldns.client_usage.portal_again'] = 'Réessayer';
$lang['paneldns.client_usage.sso_unavailable'] = 'Le panneau de contrôle DNS n\'a pas pu être ouvert. Veuillez réessayer ou contacter l\'assistance.';
$lang['paneldns.client_usage.sso_refused']     = 'Le panneau de contrôle DNS n\'est pas disponible pour ce compte. Veuillez contacter l\'assistance.';
$lang['paneldns.client_usage.not_provisioned'] = 'Votre compte DNS n\'est pas encore configuré. Veuillez contacter l\'assistance si cela ne change pas rapidement.';
$lang['paneldns.client_usage.error']           = 'Votre compte DNS n\'a pas pu être chargé. Veuillez réessayer ou contacter l\'assistance.';

// Navigation
$lang['paneldns.dns.nav_overview']    = 'Vue d\'ensemble';
$lang['paneldns.dns.nav_zones']       = 'Modification rapide';
$lang['paneldns.dns.nav_zone_create'] = 'Ajouter une zone';
$lang['paneldns.dns.nav_zone_import'] = 'Importer';

// Quick edit: a zone's pages, the nameserver steps and the record types
$lang['paneldns.dns.nameservers_link'] = 'Serveurs de noms et DNSSEC';
$lang['paneldns.dns.more'] = 'Plus';
$lang['paneldns.dns.state_short_not_live'] = 'Pas encore en ligne : ne dirigez pas encore votre domaine ici';
$lang['paneldns.dns.state_short_suspended'] = 'Cette zone est suspendue';
$lang['paneldns.dns.state_note_suspended'] = 'Cette zone est suspendue : son site web et ses e-mails peuvent ne pas fonctionner. Veuillez contacter l\'assistance.';
$lang['paneldns.dns.state_short_other'] = 'Cette zone est encore en préparation';
$lang['paneldns.dns.state_note_other'] = 'Cette zone est encore en préparation. Veuillez revenir plus tard ou contacter l\'assistance.';
$lang['paneldns.dns.ns_short'] = 'Serveurs de noms de ce domaine';
$lang['paneldns.dns.ns_all_steps'] = 'Voir toutes les étapes';
$lang['paneldns.dns.ns_step_records'] = 'Ajoutez d\'abord les enregistrements dont votre site web et vos e-mails ont besoin. Sans eux, les deux cessent de fonctionner quand vous changez les serveurs de noms.';
$lang['paneldns.dns.ns_step_wait'] = 'Puis patientez. Le changement peut mettre jusqu\'à deux jours à être visible partout.';
$lang['paneldns.dns.expiry_soon'] = 'Vérifiez les dates d\'expiration';
$lang['paneldns.dns.priority_note'] = 'Le plus petit nombre est essayé en premier, par exemple 10.';
$lang['paneldns.dns.record_more_settings'] = 'Autres réglages';
$lang['paneldns.dns.zone_delete_submit'] = 'Supprimer la zone';
$lang['paneldns.dns.zone_delete_copy'] = 'Vous pouvez d\'abord enregistrer une copie de ses enregistrements :';
$lang['paneldns.dns.record_delete_submit'] = 'Supprimer l\'enregistrement';
$lang['paneldns.dns.record_delete_ask'] = 'Supprimer cet enregistrement ? Ce qui l\'utilise, comme votre site web ou vos e-mails, peut cesser de fonctionner.';
$lang['paneldns.dns.redirect_delete_submit'] = 'Supprimer la redirection';
$lang['paneldns.dns.redirect_delete_ask'] = 'Supprimer cette redirection ? Les visiteurs de ce nom ne seront plus redirigés.';
$lang['paneldns.dns.zone_import_warning'] = 'Un import peut remplacer les enregistrements actuels de la zone. Si le fichier est erroné, son site web et ses e-mails peuvent cesser de fonctionner. Enregistrez d\'abord une copie des enregistrements actuels.';
$lang['paneldns.dns.zone_import_copy'] = 'Enregistrer une copie de %1$s';
$lang['paneldns.dns.zone_import_copies'] = 'Enregistrer une copie';
$lang['paneldns.dns.zone_import_confirm'] = 'Je comprends que les enregistrements actuels de cette zone peuvent être remplacés.';
$lang['paneldns.dns.error_import_confirm'] = 'Cochez la case pour confirmer que les enregistrements actuels peuvent être remplacés. Rien n\'a été modifié.';
$lang['paneldns.dns.dnssec_about'] = 'DNSSEC permet de vérifier que les réponses de votre DNS sont authentiques. Après l\'avoir activé, ajoutez ses enregistrements DS là où vous avez enregistré votre domaine.';
$lang['paneldns.dns.type_a'] = 'Fait pointer un nom vers une adresse IPv4, comme celle de votre site web.';
$lang['paneldns.dns.type_aaaa'] = 'Fait pointer un nom vers une adresse IPv6.';
$lang['paneldns.dns.type_cname'] = 'Fait suivre un nom par un autre, comme www vers votre site web.';
$lang['paneldns.dns.type_mx'] = 'Indique quel serveur reçoit vos e-mails.';
$lang['paneldns.dns.type_txt'] = 'Contient du texte, comme un code qui prouve que le domaine est à vous, ou des réglages de messagerie.';
$lang['paneldns.dns.type_ns'] = 'Confie une partie du domaine à d\'autres serveurs de noms.';
$lang['paneldns.dns.type_srv'] = 'Indique aux applications où trouver un service, comme la messagerie instantanée ou les appels.';
$lang['paneldns.dns.type_caa'] = 'Indique qui peut émettre des certificats de sécurité pour le domaine.';
$lang['paneldns.dns.type_ptr'] = 'Associe une adresse à un nom.';
$lang['paneldns.dns.type_tlsa'] = 'Lie un certificat à un service.';
$lang['paneldns.dns.type_sshfp'] = 'Publie l\'empreinte de la clé d\'un serveur SSH.';
$lang['paneldns.dns.type_https'] = 'Indique aux navigateurs comment se connecter à un site web.';
$lang['paneldns.dns.type_naptr'] = 'Réécrit des noms pour les services de téléphonie et de messagerie.';

// Zone states
$lang['paneldns.dns.state_active']    = 'Active';
$lang['paneldns.dns.state_not_live']  = 'Pas encore en ligne';
$lang['paneldns.dns.state_suspended'] = 'Suspendue';
$lang['paneldns.dns.state_other']     = 'En préparation';

// Zone list
$lang['paneldns.dns.zones_heading']       = 'Vos zones DNS';
$lang['paneldns.dns.zones_col_name']      = 'Zone';
$lang['paneldns.dns.zones_col_status']    = 'État';
$lang['paneldns.dns.zones_col_actions']   = 'Actions';
$lang['paneldns.dns.zones_count']         = 'Zones : %1$s';
$lang['paneldns.dns.zones_count_of']      = 'Zones : %1$s sur %2$s';
$lang['paneldns.dns.zones_empty']         = 'Vous n\'avez pas encore de zone.';
$lang['paneldns.dns.zone_manage_button']  = 'Enregistrements';
$lang['paneldns.dns.zone_export_button']  = 'Exporter';
$lang['paneldns.dns.zone_portal_button']  = 'Ouvrir dans le panneau de contrôle DNS';
$lang['paneldns.dns.zone_import_button']  = 'Importer';
$lang['paneldns.dns.zone_delete_button']  = 'Supprimer';
$lang['paneldns.dns.zone_delete_confirm'] = 'Supprimer la zone %1$s et tous ses enregistrements ? Cette action est irréversible.';

// Zone create form
$lang['paneldns.dns.zone_create_heading']    = 'Ajouter une zone';
$lang['paneldns.dns.zone_create_name_label'] = 'Nom de domaine';
$lang['paneldns.dns.zone_create_name_note']  = 'Par exemple example.com.';
$lang['paneldns.dns.zone_create_submit']     = 'Ajouter la zone';
$lang['paneldns.dns.cancel']                 = 'Annuler';

// Zone import form
$lang['paneldns.dns.zone_import_heading']     = 'Importer un fichier de zone';
$lang['paneldns.dns.zone_import_zone_label']  = 'Zone';
$lang['paneldns.dns.zone_import_zone_choose'] = 'Choisissez une zone';
$lang['paneldns.dns.zone_import_no_zones']    = 'Ajoutez d\'abord une zone, puis importez ses enregistrements.';
$lang['paneldns.dns.zone_import_bind_label']  = 'Texte du fichier de zone';
$lang['paneldns.dns.zone_import_bind_note']   = 'Collez un fichier de zone au format BIND, de %1$s caractères au maximum.';
$lang['paneldns.dns.zone_import_submit']      = 'Importer les enregistrements';

// Records page
$lang['paneldns.dns.records_back_to_zones'] = 'Retour aux zones';
$lang['paneldns.dns.records_col_name']      = 'Nom';
$lang['paneldns.dns.records_col_type']      = 'Type';
$lang['paneldns.dns.records_col_content']   = 'Valeur';
$lang['paneldns.dns.records_col_ttl']       = 'TTL';
$lang['paneldns.dns.records_col_priority']  = 'Priorité';
$lang['paneldns.dns.records_col_actions']   = 'Actions';
$lang['paneldns.dns.records_empty']         = 'Cette zone n\'a aucun enregistrement.';
$lang['paneldns.dns.records_no_match'] = 'Aucun enregistrement ne correspond.';
$lang['paneldns.dns.records_search_label'] = 'Rechercher dans les noms et les valeurs';
$lang['paneldns.dns.records_search_all'] = 'Tous les types';
$lang['paneldns.dns.records_search_button'] = 'Rechercher';
$lang['paneldns.dns.records_search_clear'] = 'Tout afficher';
$lang['paneldns.dns.records_search_count'] = '%1$s enregistrements sur %2$s';
$lang['paneldns.dns.record_add_heading']    = 'Ajouter un enregistrement';
$lang['paneldns.dns.record_edit_heading']   = 'Modifier l\'enregistrement';
$lang['paneldns.dns.record_add_submit']     = 'Ajouter l\'enregistrement';
$lang['paneldns.dns.record_edit_button']    = 'Modifier';
$lang['paneldns.dns.record_delete_button']  = 'Supprimer';
$lang['paneldns.dns.record_save_button']    = 'Enregistrer les modifications';
$lang['paneldns.dns.record_locked_soa']       = 'Cet enregistrement est géré pour vous et ne peut pas être modifié.';
$lang['paneldns.dns.record_locked_protected'] = 'Cet enregistrement est protégé. Veuillez contacter l\'assistance pour le modifier.';
$lang['paneldns.dns.record_locked_type']      = 'Les enregistrements de ce type ne peuvent pas être modifiés ici. Veuillez contacter l\'assistance.';

// Record form
$lang['paneldns.dns.record_name_label']     = 'Nom';
$lang['paneldns.dns.record_name_note']      = '@ est le domaine lui-même. Pour www.example.com, saisissez www.';
$lang['paneldns.dns.record_type_label']     = 'Type';
$lang['paneldns.dns.record_ttl_label']      = 'TTL (secondes)';
$lang['paneldns.dns.record_ttl_note']       = 'De %1$s à %2$s. 3600 correspond à une heure.';
$lang['paneldns.dns.record_type_choose'] = 'Choisissez le type d\'enregistrement :';
$lang['paneldns.dns.type_alias'] = 'Un enregistrement ALIAS dirige votre domaine lui-même vers un autre nom d\'hôte, comme celui qu\'un hébergeur web vous a donné.';
$lang['paneldns.dns.field_optional'] = '(facultatif)';
$lang['paneldns.dns.field_ipv4'] = 'Adresse IPv4';
$lang['paneldns.dns.field_ipv6'] = 'Adresse IPv6';
$lang['paneldns.dns.field_target'] = 'Pointe vers';
$lang['paneldns.dns.field_mail_server'] = 'Serveur de messagerie';
$lang['paneldns.dns.field_text'] = 'Texte';
$lang['paneldns.dns.field_nameserver'] = 'Serveur de noms';
$lang['paneldns.dns.field_value'] = 'Valeur';
$lang['paneldns.dns.field_priority'] = 'Priorité';
$lang['paneldns.dns.field_weight'] = 'Poids';
$lang['paneldns.dns.field_port'] = 'Port';
$lang['paneldns.dns.field_caa_flags'] = 'Indicateurs';
$lang['paneldns.dns.field_caa_tag'] = 'Étiquette';
$lang['paneldns.dns.field_caa_value'] = 'Autorité de certification ou adresse';
$lang['paneldns.dns.field_tlsa_usage'] = 'Utilisation';
$lang['paneldns.dns.field_tlsa_selector'] = 'Sélecteur';
$lang['paneldns.dns.field_tlsa_matching'] = 'Type de correspondance';
$lang['paneldns.dns.field_tlsa_data'] = 'Données du certificat (hexadécimal)';
$lang['paneldns.dns.field_sshfp_algorithm'] = 'Type de clé';
$lang['paneldns.dns.field_sshfp_digest'] = 'Type d\'empreinte';
$lang['paneldns.dns.field_sshfp_data'] = 'Empreinte (hexadécimal)';
$lang['paneldns.dns.field_https_params'] = 'Paramètres';
$lang['paneldns.dns.field_naptr_order'] = 'Ordre';
$lang['paneldns.dns.field_naptr_preference'] = 'Préférence';
$lang['paneldns.dns.field_naptr_flags'] = 'Indicateurs';
$lang['paneldns.dns.field_naptr_service'] = 'Service';
$lang['paneldns.dns.field_naptr_regexp'] = 'Expression régulière';
$lang['paneldns.dns.field_naptr_replacement'] = 'Remplacement';

// Nameservers
$lang['paneldns.dns.ns_card_intro']   = 'Là où vous avez enregistré votre domaine, définissez ces serveurs de noms :';
$lang['paneldns.dns.ns_card_none']    = 'Les serveurs de noms ne sont pas encore connus. Veuillez revenir plus tard ou contacter l\'assistance.';
$lang['paneldns.dns.state_note_not_live']   = 'Cette zone est enregistrée, mais elle n\'est pas encore en ligne. Veuillez contacter l\'assistance et ne dirigez pas votre domaine ici avant qu\'elle le soit.';

// DNSSEC
$lang['paneldns.dns.dnssec_heading']         = 'DNSSEC';
$lang['paneldns.dns.dnssec_status_enabled']  = 'Activé';
$lang['paneldns.dns.dnssec_status_disabled'] = 'Désactivé';
$lang['paneldns.dns.dnssec_status_pending']  = 'Désactivation en cours';
$lang['paneldns.dns.dnssec_pending_note']    = 'La zone reste signée jusqu\'à la disparition de ses enregistrements DS. Si ce n\'est pas encore fait, supprimez-les là où vous avez enregistré votre domaine.';
$lang['paneldns.dns.dnssec_ds_intro']        = 'Ajoutez ces enregistrements DS là où vous avez enregistré votre domaine :';
$lang['paneldns.dns.dnssec_ds_none']         = 'Les enregistrements DS ne sont pas encore prêts. Veuillez revenir plus tard.';
$lang['paneldns.dns.dnssec_enable_button']   = 'Activer DNSSEC';
$lang['paneldns.dns.dnssec_disable_button']  = 'Désactiver DNSSEC';
$lang['paneldns.dns.dnssec_disable_confirm'] = 'Avez-vous supprimé les enregistrements DS là où vous avez enregistré votre domaine, puis attendu un jour ? S\'ils y sont encore quand DNSSEC est désactivé, votre domaine cessera de fonctionner. Désactiver DNSSEC maintenant ?';
$lang['paneldns.dns.dnssec_unavailable']     = 'DNSSEC n\'est pas disponible pour cette zone.';
$lang['paneldns.dns.dnssec_check_button'] = 'Vérifier les enregistrements DS';
$lang['paneldns.dns.dnssec_check_matches'] = 'Les enregistrements DS du registre correspondent à cette zone. Il n\'y a rien d\'autre à faire.';
$lang['paneldns.dns.dnssec_check_mismatch'] = 'Les enregistrements DS du registre ne correspondent pas à cette zone. Remplacez-les par ceux ci-dessous là où vous avez enregistré votre domaine, sinon le domaine peut cesser de fonctionner.';
$lang['paneldns.dns.dnssec_check_no_ds'] = 'Le registre n\'a pas encore d\'enregistrement DS pour ce domaine. Ajoutez ceux ci-dessous là où vous avez enregistré votre domaine. Ils peuvent mettre un jour à apparaître.';
$lang['paneldns.dns.dnssec_check_still_there'] = 'Les enregistrements DS sont encore au registre. Supprimez-les là où vous avez enregistré votre domaine.';
$lang['paneldns.dns.dnssec_check_gone'] = 'Les enregistrements DS ont disparu. DNSSEC sera bientôt désactivé.';
$lang['paneldns.dns.dnssec_check_unknown'] = 'Le registre n\'a pas pu être vérifié. Veuillez réessayer plus tard.';

// Expiry dates
$lang['paneldns.dns.expiry_heading'] = 'Dates d\'expiration';
$lang['paneldns.dns.expiry_registration'] = 'Domaine %1$s :';
$lang['paneldns.dns.expiry_certificate'] = 'Certificat de %1$s :';
$lang['paneldns.dns.expiry_status_date'] = 'expire le %1$s (jours restants : %2$s)';
$lang['paneldns.dns.expiry_status_expired'] = 'expiré le %1$s';
$lang['paneldns.dns.expiry_status_mismatch'] = 'le certificat est pour un autre nom';
$lang['paneldns.dns.expiry_status_pending'] = 'pas encore vérifié';
$lang['paneldns.dns.expiry_status_unknown'] = 'la date n\'est pas connue';

// URL redirects
$lang['paneldns.dns.redirects_link'] = 'Redirections d\'URL';
$lang['paneldns.dns.redirects_intro'] = 'Envoyez les visiteurs d\'un nom de cette zone vers une autre adresse web. Les enregistrements DNS de ce nom sont définis pour vous et remplacent ses enregistrements A, AAAA ou CNAME éventuels.';
$lang['paneldns.dns.redirects_count'] = 'Redirections : %1$s sur %2$s';
$lang['paneldns.dns.redirects_unavailable'] = 'Les redirections d\'URL ne sont pas disponibles pour cette zone.';
$lang['paneldns.dns.redirects_col_from'] = 'De';
$lang['paneldns.dns.redirects_col_to'] = 'Vers';
$lang['paneldns.dns.redirect_off'] = '(désactivée)';
$lang['paneldns.dns.redirect_parked'] = 'Ce nom a une page de parking. Veuillez contacter l\'assistance pour la modifier.';
$lang['paneldns.dns.redirect_add_heading'] = 'Ajouter une redirection';
$lang['paneldns.dns.redirect_edit_heading'] = 'Modifier la redirection';
$lang['paneldns.dns.redirect_editing'] = 'Les visiteurs de %1$s vont vers :';
$lang['paneldns.dns.redirect_host_label'] = 'Nom';
$lang['paneldns.dns.redirect_target_label'] = 'Envoyer les visiteurs vers';
$lang['paneldns.dns.redirect_target_note'] = 'Une adresse web complète, par exemple https://www.example.com/shop.';
$lang['paneldns.dns.redirect_code_label'] = 'Genre';
$lang['paneldns.dns.redirect_code_301'] = 'Permanente (301)';
$lang['paneldns.dns.redirect_code_302'] = 'Temporaire (302)';
$lang['paneldns.dns.redirect_code_307'] = 'Temporaire, les formulaires continuent de fonctionner (307)';
$lang['paneldns.dns.redirect_code_308'] = 'Permanente, les formulaires continuent de fonctionner (308)';
$lang['paneldns.dns.redirect_keep_path'] = 'Ajouter le chemin demandé par le visiteur';
$lang['paneldns.dns.redirect_keep_query'] = 'Ajouter la partie après le point d\'interrogation';
$lang['paneldns.dns.redirect_enabled'] = 'La redirection est activée';
$lang['paneldns.dns.redirect_add_button'] = 'Ajouter la redirection';
$lang['paneldns.dns.redirect_save_button'] = 'Enregistrer la redirection';

// DMARC reports
$lang['paneldns.dns.dmarc_link'] = 'Rapports DMARC';
$lang['paneldns.dns.dmarc_intro'] = 'Ce que les serveurs de messagerie destinataires ont signalé sur le courrier envoyé depuis ce domaine au cours des 30 derniers jours.';
$lang['paneldns.dns.dmarc_unavailable'] = 'Les rapports DMARC ne sont pas disponibles pour cette zone.';
$lang['paneldns.dns.dmarc_empty'] = 'Il n\'y a aucun rapport pour les 30 derniers jours.';
$lang['paneldns.dns.dmarc_reports'] = 'Rapports';
$lang['paneldns.dns.dmarc_messages'] = 'Messages';
$lang['paneldns.dns.dmarc_pass'] = 'Réussis';
$lang['paneldns.dns.dmarc_fail'] = 'Échoués';
$lang['paneldns.dns.dmarc_quarantine'] = 'Classés comme indésirables';
$lang['paneldns.dns.dmarc_reject'] = 'Rejetés';
$lang['paneldns.dns.dmarc_sources'] = 'Serveurs ayant le plus envoyé';
$lang['paneldns.dns.dmarc_sources_note'] = 'Un serveur que vous ne connaissez pas, avec beaucoup de messages non réussis, envoie peut-être du courrier en votre nom.';
$lang['paneldns.dns.dmarc_col_server'] = 'Serveur';

// Query totals
$lang['paneldns.dns.queries_link'] = 'Requêtes';
$lang['paneldns.dns.queries_intro'] = 'Nombre de fois où cette zone a été demandée au cours des %1$s dernières heures.';
$lang['paneldns.dns.queries_unavailable'] = 'Les totaux des requêtes ne sont pas disponibles pour cette zone.';
$lang['paneldns.dns.queries_queries'] = 'Requêtes';
$lang['paneldns.dns.queries_nxdomain'] = 'Noms qui n\'existent pas';
$lang['paneldns.dns.queries_servfail'] = 'Erreurs du serveur';
$lang['paneldns.dns.queries_refused'] = 'Refusées';
$lang['paneldns.dns.queries_types'] = 'Par type d\'enregistrement';

// Results
$lang['paneldns.dns.flash_zone_created']          = 'Zone %1$s ajoutée.';
$lang['paneldns.dns.flash_zone_created_not_live'] = 'La zone %1$s est enregistrée, mais elle n\'est pas encore en ligne. Veuillez contacter l\'assistance pour qu\'elle en termine la configuration.';
$lang['paneldns.dns.flash_zone_created_partly']   = 'Zone %1$s ajoutée, mais certains de ses enregistrements standard manquent. Veuillez vérifier les enregistrements ci-dessous.';
$lang['paneldns.dns.flash_zone_deleted']          = 'Zone supprimée.';
$lang['paneldns.dns.flash_zone_deleted_pending']  = 'Zone supprimée. Il peut s\'écouler jusqu\'à un jour avant qu\'elle cesse de répondre.';
$lang['paneldns.dns.flash_zone_imported']         = 'Fichier de zone importé.';
$lang['paneldns.dns.flash_record_added']          = 'Enregistrement ajouté.';
$lang['paneldns.dns.flash_record_updated']        = 'Enregistrement modifié.';
$lang['paneldns.dns.flash_record_deleted']        = 'Enregistrement supprimé.';
$lang['paneldns.dns.flash_pending_approval']      = 'Votre modification a été envoyée pour approbation. Elle n\'est pas encore en ligne.';
$lang['paneldns.dns.flash_dnssec_enabled']        = 'DNSSEC est activé. Ajoutez les enregistrements DS ci-dessous là où vous avez enregistré votre domaine.';
$lang['paneldns.dns.flash_dnssec_disabled']       = 'DNSSEC est désactivé.';
$lang['paneldns.dns.flash_dnssec_disable_pending'] = 'DNSSEC est en cours de désactivation. La zone reste signée jusqu\'à la disparition de ses enregistrements DS : rien ne cesse de fonctionner.';
$lang['paneldns.dns.flash_redirect_added'] = 'Redirection ajoutée.';
$lang['paneldns.dns.flash_redirect_updated'] = 'Redirection enregistrée.';
$lang['paneldns.dns.flash_redirect_deleted'] = 'Redirection supprimée.';
$lang['paneldns.dns.flash_redirect_records'] = 'La redirection est enregistrée, mais ses enregistrements DNS n\'ont pas tous pu être modifiés. Veuillez vérifier les enregistrements de cette zone ou contacter l\'assistance.';

// Failures: each is followed by a reason, or by one of the four after them
$lang['paneldns.dns.flash_error_zone_create_failed']    = 'La zone n\'a pas été ajoutée.';
$lang['paneldns.dns.flash_error_zone_delete_failed']    = 'La zone n\'a pas été supprimée.';
$lang['paneldns.dns.flash_error_import_failed']         = 'Le fichier de zone n\'a pas été importé.';
$lang['paneldns.dns.flash_error_record_add_failed']     = 'L\'enregistrement n\'a pas été ajouté.';
$lang['paneldns.dns.flash_error_record_update_failed']  = 'L\'enregistrement n\'a pas été modifié.';
$lang['paneldns.dns.flash_error_record_delete_failed']  = 'L\'enregistrement n\'a pas été supprimé.';
$lang['paneldns.dns.flash_error_dnssec_enable_failed']  = 'DNSSEC n\'a pas été activé.';
$lang['paneldns.dns.flash_error_dnssec_disable_failed'] = 'DNSSEC n\'a pas été désactivé.';
$lang['paneldns.dns.flash_error_dnssec_check_failed'] = 'Le registre n\'a pas été vérifié.';
$lang['paneldns.dns.flash_error_redirect_add_failed'] = 'La redirection n\'a pas été ajoutée.';
$lang['paneldns.dns.flash_error_redirect_update_failed'] = 'La redirection n\'a pas été enregistrée.';
$lang['paneldns.dns.flash_error_redirect_delete_failed'] = 'La redirection n\'a pas été supprimée.';
$lang['paneldns.dns.error_support']    = 'Veuillez réessayer ou contacter l\'assistance.';
$lang['paneldns.dns.error_limit']      = 'Une limite de votre compte DNS est atteinte. Veuillez contacter l\'assistance.';
$lang['paneldns.dns.error_rate_limit'] = 'Trop de demandes. Veuillez attendre une minute et réessayer.';
$lang['paneldns.dns.error_csrf']       = 'Cette page a expiré, rien n\'a donc été modifié. Veuillez revenir en arrière, recharger la page et réessayer.';

$lang['paneldns.dns.flash_error_zone_not_found']   = 'Cette zone est introuvable ou n\'a pas pu être chargée. Veuillez réessayer.';
$lang['paneldns.dns.flash_error_record_not_found'] = 'Cet enregistrement est introuvable ou n\'a pas pu être chargé. Veuillez réessayer.';
$lang['paneldns.dns.flash_error_export_failed']    = 'La zone n\'a pas pu être exportée. Veuillez réessayer ou contacter l\'assistance.';
$lang['paneldns.dns.flash_error_load_zones']       = 'Vos zones n\'ont pas pu être chargées. Veuillez réessayer ou contacter l\'assistance.';
$lang['paneldns.dns.flash_error_load_records']     = 'Les enregistrements n\'ont pas pu être chargés. Veuillez réessayer ou contacter l\'assistance.';

// Form checks
$lang['paneldns.dns.error_zone_name_required']     = 'Saisissez un nom de domaine.';
$lang['paneldns.dns.error_zone_name_invalid']      = 'Ce nom de domaine n\'est pas valide.';
$lang['paneldns.dns.error_zone_id_required']       = 'Choisissez une de vos zones.';
$lang['paneldns.dns.error_bind_text_required']     = 'Collez le texte d\'un fichier de zone.';
$lang['paneldns.dns.error_bind_text_too_large']    = 'Le fichier de zone est trop long. Il peut contenir jusqu\'à %1$s caractères.';
$lang['paneldns.dns.error_record_type_invalid']    = 'Choisissez un type d\'enregistrement dans la liste.';
$lang['paneldns.dns.error_record_name_invalid']    = 'Le nom de l\'enregistrement n\'est pas valide. Il peut contenir jusqu\'à 253 caractères.';
$lang['paneldns.dns.error_record_content_invalid'] = 'Saisissez la valeur de l\'enregistrement sur une seule ligne, de 4096 caractères au maximum.';
$lang['paneldns.dns.error_record_ttl']             = 'Le TTL doit être un nombre entier de %1$s à %2$s.';
$lang['paneldns.dns.error_record_priority']        = 'La priorité doit être un nombre entier de 0 à 65535. Un enregistrement MX en a besoin.';
$lang['paneldns.dns.error_record_ipv4'] = 'Saisissez une adresse IPv4, par exemple 192.0.2.10.';
$lang['paneldns.dns.error_record_ipv6'] = 'Saisissez une adresse IPv6, par exemple 2001:db8::10.';
$lang['paneldns.dns.error_record_host'] = 'Saisissez un nom d\'hôte, par exemple www.example.com, et non une adresse IP.';
$lang['paneldns.dns.error_record_parts'] = 'Une partie de l\'enregistrement manque ou n\'est pas valide. Veuillez vérifier chaque champ.';
$lang['paneldns.dns.error_alias'] = 'Un nom peut avoir un seul enregistrement ALIAS, sans enregistrement A, AAAA ou CNAME à côté, et seulement si DNSSEC est désactivé. Si c\'est déjà le cas, veuillez contacter l\'assistance.';
$lang['paneldns.dns.error_redirect_host'] = 'Saisissez un nom de cette zone. Il ne peut contenir que des lettres, des chiffres et des tirets.';
$lang['paneldns.dns.error_redirect_target'] = 'Saisissez une adresse web complète commençant par https:// ou http://, de %1$s caractères au maximum.';
$lang['paneldns.dns.error_redirect_loop'] = 'La redirection ramènerait au même nom.';
$lang['paneldns.dns.error_redirect_code'] = 'Choisissez un genre dans la liste.';
$lang['paneldns.dns.error_redirect_limit'] = 'Vous avez utilisé toutes les redirections de cette zone (%1$s). Veuillez contacter l\'assistance pour en avoir plus.';
$lang['paneldns.dns.error_redirect_not_here'] = 'Une redirection pour ce nom ne peut pas être ajoutée à cette zone. Veuillez contacter l\'assistance.';
$lang['paneldns.dns.error_redirect_not_found'] = 'Cette redirection est introuvable ou n\'a pas pu être chargée. Veuillez réessayer.';
$lang['paneldns.dns.error_quota_exceeded']         = 'Vous avez utilisé toutes vos zones (%1$s sur %2$s). Veuillez contacter l\'assistance pour en avoir plus.';

// ── Admin service tab ────────────────────────────────────────────────────────

$lang['paneldns.admin_actions.not_provisioned']   = 'Ce service n\'a pas encore de sous-client PanelDNS. Activez le service pour en créer un, ou associez-en un existant ci-dessous.';
$lang['paneldns.admin_actions.title']             = 'Sous-client PanelDNS';
$lang['paneldns.admin_actions.field_id']          = 'ID du sous-client';
$lang['paneldns.admin_actions.field_name']        = 'Nom';
$lang['paneldns.admin_actions.field_email']       = 'E-mail';
$lang['paneldns.admin_actions.field_status']      = 'État';
$lang['paneldns.admin_actions.field_zones']       = 'Zones';
$lang['paneldns.admin_actions.field_records']     = 'Enregistrements dans toutes les zones';
$lang['paneldns.admin_actions.field_max_records'] = 'Limite d\'enregistrements par zone';
$lang['paneldns.admin_actions.used_of']           = '%1$s sur %2$s';
$lang['paneldns.admin_actions.zones_heading']     = 'Zones (%1$s)';
$lang['paneldns.admin_actions.zones_first']       = 'Zones (%1$s premières sur %2$s)';
$lang['paneldns.admin_actions.zones_empty']       = 'Ce sous-client n\'a aucune zone.';
$lang['paneldns.admin_actions.view_in_paneldns']  = 'Ouvrir dans PanelDNS';
$lang['paneldns.admin_actions.error']             = 'Le sous-client n\'a pas pu être chargé.';
$lang['paneldns.admin_actions.zones_error']       = 'Les zones n\'ont pas pu être chargées.';
$lang['paneldns.admin_actions.not_live']          = 'Zones qui ne sont sur aucun serveur DNS, donc pas en ligne : %1$s. Dans PanelDNS, définissez un serveur DNS par défaut, puis déplacez ces zones vers un serveur DNS.';
$lang['paneldns.admin_actions.not_found']         = 'La vérification quotidienne de l\'état n\'a pas trouvé ce sous-client dans PanelDNS le %1$s. Le service n\'a pas été modifié. Si le sous-client a été supprimé volontairement, annulez le service ; sinon, vérifiez son ID de sous-client.';
$lang['paneldns.admin_actions.deadline']          = 'Ce sous-client doit être supprimé, avec toutes ses zones, le %1$s. Rétablissez le service pour l\'empêcher.';
$lang['paneldns.admin_actions.no_welcome']        = 'Cette offre n\'a pas d\'e-mail de bienvenue : ses clients ne savent donc pas comment utiliser leur service DNS. Ajoutez-en un à l\'offre ; le README du module contient un texte à coller.';
// Comments on records (RECORD-NOTE-01)
$lang['paneldns.admin_actions.notes_link'] = 'Commentaires';
$lang['paneldns.admin_actions.notes_back'] = 'Retour au sous-client';
$lang['paneldns.admin_actions.notes_heading'] = 'Commentaires des enregistrements de %1$s';
$lang['paneldns.admin_actions.notes_intro'] = 'Les commentaires ne sont pas montrés aux clients dans Blesta, mais un client qui se connecte au panneau de contrôle DNS peut les y lire. N\'écrivez rien de confidentiel.';
$lang['paneldns.admin_actions.notes_col'] = 'Commentaire';
$lang['paneldns.admin_actions.notes_label'] = 'Commentaire sur %1$s %2$s';
$lang['paneldns.admin_actions.notes_save'] = 'Enregistrer le commentaire';
$lang['paneldns.admin_actions.notes_saved'] = 'Commentaire enregistré.';
$lang['paneldns.admin_actions.notes_unavailable'] = 'Ce PanelDNS n\'a pas encore de commentaires sur les enregistrements.';
$lang['paneldns.admin_actions.notes_no_zone'] = 'Cette zone n\'est pas une zone de ce service, ou n\'a pas pu être chargée.';
$lang['paneldns.admin_actions.notes_no_record'] = 'Cet enregistrement n\'a pas pu être chargé, ou ne peut pas avoir de commentaire.';
$lang['paneldns.admin_actions.notes_too_long'] = 'Le commentaire doit être un texte brut de %1$s caractères au maximum.';
$lang['paneldns.admin_actions.notes_load_error'] = 'Les enregistrements n\'ont pas pu être chargés.';
$lang['paneldns.admin_actions.notes_save_error'] = 'Le commentaire n\'a pas été enregistré.';

// Link an existing sub-client (SEC-LINK-03) — admin tab, unlinked services only
$lang['paneldns.admin_actions.link_heading']         = 'Associer un sous-client PanelDNS existant';
$lang['paneldns.admin_actions.link_intro']           = 'Rattachez à ce service un sous-client qui existe déjà dans votre compte PanelDNS, par son ID (le nombre à la fin de l\'adresse du sous-client dans PanelDNS). Le client pourra gérer ses zones et s\'y connecter : assurez-vous donc d\'abord qu\'il est bien à lui. Le module n\'associe jamais par adresse e-mail.';
$lang['paneldns.admin_actions.link_field_id']        = 'ID du sous-client PanelDNS';
$lang['paneldns.admin_actions.link_confirm']         = 'J\'ai confirmé que ce sous-client appartient au client de ce service.';
$lang['paneldns.admin_actions.link_button']          = 'Associer le sous-client';
$lang['paneldns.admin_actions.link_success']         = 'Sous-client associé à ce service.';
$lang['paneldns.admin_actions.link_error_id']        = 'Saisissez l\'ID numérique du sous-client PanelDNS.';
$lang['paneldns.admin_actions.link_error_confirm']   = 'Cochez la case de confirmation pour associer ce sous-client.';
$lang['paneldns.admin_actions.link_error_not_found'] = 'Aucun sous-client avec cet ID n\'existe dans ce compte PanelDNS.';
$lang['paneldns.admin_actions.link_error_in_use']    = 'Ce sous-client est déjà associé au service Blesta %1$s. Un sous-client ne peut pas être associé à deux services.';
$lang['paneldns.admin_actions.link_error_lookup']    = 'Le sous-client n\'a pas pu être vérifié, il n\'a donc pas été associé. Consultez le journal du module et réessayez.';
$lang['paneldns.admin_actions.link_error_store']     = 'Le sous-client a été vérifié mais n\'a pas pu être enregistré sur ce service. Consultez le journal du module.';

$lang['paneldns.uncancel.recreated'] = 'L\'ancien sous-client PanelDNS avait déjà été supprimé : un nouveau, vide, a été créé. Ses zones doivent être ajoutées à nouveau.';

// ── Errors for staff ─────────────────────────────────────────────────────────

// The reason that follows one of the errors below
$lang['paneldns.staff_error.unreachable'] = 'PanelDNS n\'a pas pu être joint. Vérifiez l\'URL de base du serveur et consultez le journal du module.';
$lang['paneldns.staff_error.token']       = 'PanelDNS a refusé le jeton d\'API (HTTP 401). Saisissez-en un nouveau sur le serveur.';
$lang['paneldns.staff_error.forbidden']   = 'PanelDNS a refusé la demande (HTTP 403) : %1$s. Vérifiez les autorisations du jeton d\'API et votre offre PanelDNS.';
$lang['paneldns.staff_error.answer']      = 'PanelDNS a répondu HTTP %1$s : %2$s';

$lang['paneldns.!error.name.empty']                = 'Saisissez un nom pour ce serveur.';
$lang['paneldns.!error.base_url.format']           = 'L\'URL de base doit être une adresse https://, par exemple https://app.paneldns.com.';
$lang['paneldns.!error.base_url.not_found']        = 'Le nom d\'hôte de l\'URL de base est introuvable.';
$lang['paneldns.!error.base_url.not_public']       = 'Le nom d\'hôte de l\'URL de base mène à une adresse privée ou réservée. Elle doit être publique.';
$lang['paneldns.!error.base_url.no_answer']        = 'Aucune réponse exploitable de PanelDNS à cette URL de base. Vérifiez l\'adresse, et que ce serveur peut établir des connexions HTTPS.';
$lang['paneldns.!error.api_token.empty']           = 'Saisissez le jeton d\'API.';
$lang['paneldns.!error.api_token.address_changed'] = 'Saisissez à nouveau le jeton d\'API : l\'URL de base a changé et le jeton enregistré ne vaut que pour l\'ancienne adresse.';
$lang['paneldns.!error.api_token.refused']         = 'PanelDNS a refusé ce jeton d\'API. Il est peut-être mal saisi, expiré ou révoqué, ou l\'adresse IP de ce serveur Blesta n\'est pas dans sa liste.';
$lang['paneldns.!error.api_token.restricted']      = 'Ce jeton d\'API est limité à certaines zones ou à certains enregistrements. Le module a besoin d\'un jeton sans cette limite.';
$lang['paneldns.!error.api_token.scopes']          = 'Il manque ces autorisations à ce jeton d\'API : %1$s. Créez dans PanelDNS un jeton qui les a.';
$lang['paneldns.!error.nameserver.format']         = 'Le serveur de noms %1$s doit être un nom d\'hôte tel que ns1.example.com, ou rester vide.';
$lang['paneldns.!error.soa_email.format']          = 'L\'e-mail de contact DNS doit être une adresse e-mail valide, ou rester vide.';
$lang['paneldns.!error.zone_limit.format']         = 'La limite de zones doit être un nombre entier de 0 à %1$s.';
$lang['paneldns.!error.max_records.format']        = 'La limite d\'enregistrements doit être un nombre entier de 0 à %1$s.';
$lang['paneldns.!error.dns_server_id.format']      = 'L\'ID du serveur DNS doit être un nombre entier, ou rester vide.';
$lang['paneldns.!error.grace_period.format']       = 'Le délai de grâce doit être un nombre entier de jours de 0 à 365.';
$lang['paneldns.!error.url_redirects.format'] = 'Le nombre de redirections d\'URL doit être un nombre entier de 0 à 100.';
$lang['paneldns.!error.default_records.too_many'] = 'Une offre peut avoir jusqu\'à %1$s enregistrements par défaut.';
$lang['paneldns.!error.default_records.line'] = 'Enregistrements par défaut, ligne %1$s : %2$s';
$lang['paneldns.!error.sub_client_email.format']   = 'L\'e-mail du compte DNS n\'est pas une adresse e-mail valide.';
$lang['paneldns.!error.cron.add']                  = 'La tâche planifiée "%1$s" n\'a pas pu être ajoutée.';
$lang['paneldns.!error.module_row.missing']        = 'Ce service n\'a pas de serveur PanelDNS. Ajoutez-en un dans les paramètres du module.';
$lang['paneldns.!error.service.not_linked']        = 'Ce service n\'a pas de sous-client PanelDNS. Associez-en un dans l\'onglet PanelDNS du service, ou recommencez sans le module.';
$lang['paneldns.!error.suspend']                   = 'Le sous-client n\'a pas été suspendu.';
$lang['paneldns.!error.unsuspend']                 = 'Le sous-client n\'a pas été réactivé.';
$lang['paneldns.!error.uncancel']                  = 'Le sous-client n\'a pas été rétabli.';
$lang['paneldns.!error.change_package']            = 'Les limites du sous-client n\'ont pas été modifiées.';
$lang['paneldns.!error.cancel.delete']             = 'Le sous-client n\'a pas été supprimé.';
$lang['paneldns.!error.cancel.suspend']            = 'Le sous-client n\'a pas pu être suspendu pour son délai de grâce : le service n\'a donc pas été annulé.';
$lang['paneldns.!error.cancel.lookup']             = 'Le module n\'a pas pu vérifier si un autre service utilise ce sous-client : rien n\'a donc été supprimé. Consultez le journal du module et réessayez.';

// Sub-client create failures (SEC-LINK-02). Provisioning stops; nothing is retried.
$lang['paneldns.!error.create.failed']                  = 'Le sous-client PanelDNS n\'a pas été créé.';
$lang['paneldns.!error.create.no_id']                   = 'PanelDNS n\'a donné aucun ID pour le nouveau sous-client. Vérifiez dans PanelDNS s\'il a été créé, puis associez-le dans l\'onglet PanelDNS du service.';
$lang['paneldns.!error.create.account_email_exists']    = 'Un compte PanelDNS utilise déjà %1$s. Un compte existant n\'est jamais rattaché automatiquement à un service. Modifiez le service et saisissez un autre e-mail de compte DNS. Si vous avez confirmé que le compte appartient à ce client, associez-le plutôt dans l\'onglet PanelDNS du service.';
$lang['paneldns.!error.create.sub_client_email_exists'] = 'Un sous-client de votre compte PanelDNS utilise déjà %1$s, par exemple parce que ce client a un autre service DNS. Un sous-client existant n\'est jamais rattaché automatiquement à un service. Modifiez le service et saisissez un autre e-mail de compte DNS. Si vous avez confirmé que ce sous-client appartient à ce client et qu\'aucun autre service ne l\'utilise, associez-le plutôt dans l\'onglet PanelDNS du service.';
