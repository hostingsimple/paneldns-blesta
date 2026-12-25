<?php
/**
 * PanelDNS Blesta module — Spanish language strings.
 *
 * WHITE-LABEL-01: customers read `paneldns.tab_client_usage`, `paneldns.client_usage.*`,
 * `paneldns.dns.*`, `paneldns.service_fields.sub_client_email` and its client note. Those must
 * never name PanelDNS. Everything else is for staff.
 */

// Module
$lang['paneldns.name']         = 'PanelDNS';
$lang['paneldns.description']  = 'Venda cuentas de alojamiento DNS desde su cuenta de revendedor de PanelDNS.';
$lang['paneldns.module_row']   = 'Servidor PanelDNS';
$lang['paneldns.module_rows']  = 'Servidores PanelDNS';
$lang['paneldns.module_group'] = 'Grupo de servidores PanelDNS';

// Cron tasks
$lang['paneldns.cron.paneldns_drift_sync']               = 'Comprobación diaria de estado de PanelDNS';
$lang['paneldns.cron.paneldns_drift_sync_description']   = 'Compara cada servicio DNS con su subcliente de PanelDNS, suspende el que vaya por detrás y registra todo lo que el personal deba revisar.';
$lang['paneldns.cron.paneldns_grace_expiry']             = 'Fin del período de gracia de PanelDNS';
$lang['paneldns.cron.paneldns_grace_expiry_description'] = 'Elimina los subclientes de PanelDNS de los servicios cancelados cuando termina su período de gracia.';

// Server list
$lang['paneldns.manage.add_row']              = 'Añadir servidor';
$lang['paneldns.manage.add_group']            = 'Añadir grupo de servidores';
$lang['paneldns.manage.servers']              = 'Servidores';
$lang['paneldns.manage.groups']               = 'Grupos de servidores';
$lang['paneldns.manage.col_name']             = 'Nombre';
$lang['paneldns.manage.col_base_url']         = 'URL base';
$lang['paneldns.manage.col_servers']          = 'Servidores';
$lang['paneldns.manage.col_options']          = 'Opciones';
$lang['paneldns.manage.edit']                 = 'Editar';
$lang['paneldns.manage.delete']               = 'Eliminar';
$lang['paneldns.manage.confirm_delete_row']   = '¿Seguro que desea eliminar este servidor?';
$lang['paneldns.manage.confirm_delete_group'] = '¿Seguro que desea eliminar este grupo de servidores?';
$lang['paneldns.manage.no_servers']           = 'Todavía no hay servidores.';
$lang['paneldns.manage.no_groups']            = 'No hay grupos de servidores.';
// One server's page (SETUP-01)
$lang['paneldns.manage.server_link'] = 'Comprobación y cuentas';
$lang['paneldns.manage.server_title'] = 'Servidor PanelDNS: %1$s';
$lang['paneldns.manage.server_ok'] = 'PanelDNS ha respondido y el token de API tiene todo lo que el módulo necesita.';
$lang['paneldns.manage.accounts_heading'] = 'Subclientes en PanelDNS';
$lang['paneldns.manage.accounts_empty'] = 'Esta cuenta de PanelDNS no tiene subclientes.';
$lang['paneldns.manage.accounts_first'] = 'Solo se muestran los primeros %1$s.';
$lang['paneldns.manage.accounts_error'] = 'No se pudieron cargar los subclientes.';
$lang['paneldns.manage.accounts_no_service'] = 'Ninguno';
$lang['paneldns.manage.col_services'] = 'Servicios de Blesta';
$lang['paneldns.manage.col_service'] = 'Servicio';
$lang['paneldns.manage.col_result'] = 'Detalles';
$lang['paneldns.manage.setup_heading'] = 'Servicios sin subcliente (%1$s)';
$lang['paneldns.manage.setup_none'] = 'Todos los servicios activos y suspendidos de este servidor tienen su subcliente.';
$lang['paneldns.manage.setup_intro'] = 'Cada uno de estos servicios recibe un subcliente nuevo y vacío con los límites de su paquete, hasta %1$s a la vez. Si un cliente ya tiene un subcliente en PanelDNS, vincúlelo antes en la pestaña PanelDNS del servicio: nada se relaciona por la dirección de correo. El módulo no envía correos sobre esto.';
$lang['paneldns.manage.setup_confirm'] = 'He vinculado los subclientes que ya existen. Crear nuevos para los servicios anteriores.';
$lang['paneldns.manage.setup_button'] = 'Crear subclientes';
$lang['paneldns.manage.setup_error_confirm'] = 'Marque la casilla de confirmación para crear los subclientes.';
$lang['paneldns.manage.setup_created'] = 'Se ha creado el subcliente %1$s.';
$lang['paneldns.manage.setup_no_package'] = 'No se pudo cargar el paquete del servicio.';
$lang['paneldns.manage.setup_not_stored'] = 'Se ha creado el subcliente %1$s, pero no se pudo guardar en el servicio. Vincúlelo en la pestaña PanelDNS del servicio. Consulte el registro del módulo.';
$lang['paneldns.manage.setup_not_suspended'] = 'Se ha creado el subcliente, pero no se pudo suspender como su servicio. La comprobación diaria de estado lo intentará de nuevo.';
$lang['paneldns.manage.setup_stopped'] = 'No se intentó con los demás, porque el mismo problema también los detendría. Corríjalo, o espere un minuto, y ejecute esto de nuevo.';
$lang['paneldns.manage.setup_stopped_max'] = 'Se han procesado %1$s servicios. Ejecute esto de nuevo para los siguientes.';
$lang['paneldns.manage.setup_result_created'] = 'Creado';
$lang['paneldns.manage.setup_result_review'] = 'Requiere revisión';
$lang['paneldns.manage.setup_result_error'] = 'No creado';

// The subscription check
$lang['paneldns.licence.cancelled'] = 'Suscripción de PanelDNS cancelada.';
$lang['paneldns.licence.cancelled_note'] = 'El alta de cuentas nuevas está desactivada. Los clientes actuales siguen funcionando.';
$lang['paneldns.licence.past_due'] = 'Suscripción de PanelDNS con pago atrasado (gracia agotada).';
$lang['paneldns.licence.past_due_note'] = 'El período de gracia de 7 días ha terminado. El alta de cuentas está en pausa hasta que se liquide el pago.';
$lang['paneldns.licence.free'] = 'No hay ninguna suscripción de PanelDNS activa.';
$lang['paneldns.licence.free_note'] = 'El módulo de Blesta requiere una suscripción de PanelDNS activa.';
$lang['paneldns.licence.unknown'] = 'No se pudo verificar la suscripción de PanelDNS.';
$lang['paneldns.licence.unknown_note'] = 'Compruebe el nombre de host y el token de API de PanelDNS en este servidor del módulo.';
$lang['paneldns.licence.failed'] = 'Ha fallado la comprobación de la licencia de PanelDNS.';
$lang['paneldns.licence.expired'] = 'Suscripción caducada: %1$s';
$lang['paneldns.licence.reason_stale'] = 'Sin actualizar (se usa la licencia guardada). %1$s';
$lang['paneldns.licence.reason_status'] = 'Estado de la suscripción: %1$s';
$lang['paneldns.licence.reason_not_unlocked'] = 'Estado de la suscripción: %1$s (módulo no desbloqueado)';
$lang['paneldns.licence.reason_grace'] = 'Suscripción con pago atrasado (gracia: quedan %1$s días)';
$lang['paneldns.licence.refused'] = 'PanelDNS ha rechazado la comprobación de la licencia (HTTP %1$s): %2$s';
$lang['paneldns.licence.refused_token'] = 'PanelDNS ha rechazado la comprobación de la licencia (HTTP %1$s). Compruebe el token de API.';
$lang['paneldns.licence.unreachable'] = 'No se puede contactar con PanelDNS para verificar la licencia: %1$s';
$lang['paneldns.licence.unreachable_later'] = 'No se puede contactar con PanelDNS para verificar la licencia. Inténtelo de nuevo más tarde.';

// Server form
$lang['paneldns.row.add_title']             = 'Añadir servidor PanelDNS';
$lang['paneldns.row.edit_title']            = 'Editar servidor PanelDNS';
$lang['paneldns.row.back']                  = 'Volver a los servidores';
$lang['paneldns.row.intro']                 = 'Un servidor aquí es una cuenta de revendedor de PanelDNS.';
$lang['paneldns.row.save']                  = 'Guardar servidor';
$lang['paneldns.row.name']                  = 'Nombre del servidor';
$lang['paneldns.row.name_note']             = 'Una etiqueta para su propio uso.';
$lang['paneldns.row.base_url']              = 'URL base';
$lang['paneldns.row.base_url_note']         = 'La dirección en la que inicia sesión en PanelDNS, que empieza por https://. Por ejemplo, https://app.paneldns.com.';
$lang['paneldns.row.api_token']             = 'Token de API';
$lang['paneldns.row.api_token_note']        = 'En PanelDNS, vaya a Configuración y luego a Tokens de API. Si PanelDNS ofrece un ajuste "Billing", elíjalo e introduzca la dirección IP de este servidor de Blesta: el token dura entonces hasta 365 días. Cualquier otro token dura hasta 90 días. El token necesita estos permisos: %1$s.';
$lang['paneldns.row.api_token_keep']        = 'Déjelo en blanco para conservar el token actual.';
$lang['paneldns.row.nameservers_title']     = 'Servidores de nombres (opcional)';
$lang['paneldns.row.nameservers_note']      = 'Se muestran a los clientes y en el correo de bienvenida. Déjelos en blanco para usar los servidores de nombres que indique PanelDNS.';
$lang['paneldns.row.ns1_hostname']          = 'Servidor de nombres 1';
$lang['paneldns.row.ns2_hostname']          = 'Servidor de nombres 2';
$lang['paneldns.row.ns3_hostname']          = 'Servidor de nombres 3';
$lang['paneldns.row.ns4_hostname']          = 'Servidor de nombres 4';
$lang['paneldns.row.soa_email']             = 'Correo de contacto de DNS';
$lang['paneldns.row.soa_email_note']        = 'Solo se usa como etiqueta en el correo de bienvenida.';

// What staff should know about a server's token (TOKEN-CHECK-01)
$lang['paneldns.server_notice.refused']           = 'PanelDNS ha rechazado el token de API de este servidor. Ha caducado, se ha revocado o la dirección IP de este servidor de Blesta no está en su lista. Cree un token nuevo en PanelDNS e introdúzcalo aquí.';
$lang['paneldns.server_notice.failed']            = 'No se pudo contactar con PanelDNS, o no dio una respuesta válida, al comprobar el token de API de este servidor.';
$lang['paneldns.server_notice.restricted']        = 'El token de API de este servidor está limitado a algunas zonas o registros, así que el módulo no puede trabajar con él. Cree un token sin ese límite.';
$lang['paneldns.server_notice.scopes']            = 'Al token de API de este servidor le faltan estos permisos: %1$s. Cree un token nuevo que los tenga.';
$lang['paneldns.server_notice.expires']           = 'El token de API de este servidor caduca en %1$s días. Cree uno nuevo en PanelDNS e introdúzcalo aquí antes, o los servicios DNS dejarán de funcionar.';
$lang['paneldns.server_notice.no_default_server'] = 'PanelDNS no tiene un servidor DNS predeterminado, así que las zonas que creen los clientes no estarán activas a menos que el paquete indique un servidor DNS. Defina un servidor DNS predeterminado en PanelDNS.';

// Package options
$lang['paneldns.package_fields.zone_limit']         = 'Límite de zonas';
$lang['paneldns.package_fields.zone_limit_note']    = 'Cuántas zonas puede tener el cliente. 0 usa el límite de su propio plan de PanelDNS.';
$lang['paneldns.package_fields.max_records']        = 'Límite de registros por zona';
$lang['paneldns.package_fields.max_records_note']   = 'Cuántos registros puede tener cada zona. 0 usa el límite de su propio plan de PanelDNS.';
$lang['paneldns.package_fields.dns_server_id']      = 'ID del servidor DNS';
$lang['paneldns.package_fields.dns_server_id_note'] = 'Opcional. El ID del servidor DNS de PanelDNS en el que se crean las zonas nuevas de los clientes. Déjelo en blanco para usar el servidor DNS predeterminado de PanelDNS.';
$lang['paneldns.package_fields.ns1_hostname']       = 'Servidor de nombres 1';
$lang['paneldns.package_fields.ns1_hostname_note']  = 'Opcional. Los servidores de nombres que introduzca aquí se muestran a los clientes de este paquete en lugar de los del servidor.';
$lang['paneldns.package_fields.ns2_hostname']       = 'Servidor de nombres 2';
$lang['paneldns.package_fields.ns2_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.ns3_hostname']       = 'Servidor de nombres 3';
$lang['paneldns.package_fields.ns3_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.ns4_hostname']       = 'Servidor de nombres 4';
$lang['paneldns.package_fields.ns4_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.soa_email']          = 'Correo de contacto de DNS';
$lang['paneldns.package_fields.soa_email_note']     = 'Opcional. Solo se usa como etiqueta en el correo de bienvenida.';
$lang['paneldns.package_fields.grace_period']       = 'Período de gracia (días)';
$lang['paneldns.package_fields.grace_period_note']  = 'Cuánto tiempo se conserva, suspendida, la cuenta DNS de un cliente que ha cancelado antes de eliminarla con todas sus zonas. 0 la elimina de inmediato. Hasta 365.';
$lang['paneldns.package_fields.default_records'] = 'Registros predeterminados';
$lang['paneldns.package_fields.default_records_note'] = 'Opcional. Se añaden a cada zona nueva, uno por línea: nombre, tipo y valor, como "www CNAME @" o "@ A 192.0.2.10". El valor de un registro MX o SRV empieza por su prioridad: "@ MX 10 mail.example.com". @ es el propio dominio y {domain} representa su nombre. Hasta %1$s.';
$lang['paneldns.package_fields.url_redirects'] = 'Redirecciones de URL por zona';
$lang['paneldns.package_fields.url_redirects_note'] = 'Cuántas redirecciones de URL pueden añadir los clientes a cada zona. 0 desactiva la página. Su plan de PanelDNS debe incluir redirecciones de URL. Hasta 100.';
$lang['paneldns.package_fields.dmarc_reports'] = 'Informes DMARC';
$lang['paneldns.package_fields.dmarc_reports_note'] = 'Muestra a los clientes lo que los servidores de correo han comunicado sobre el correo de cada zona. Su plan de PanelDNS debe incluir informes DMARC.';
$lang['paneldns.package_fields.query_totals'] = 'Totales de consultas';
$lang['paneldns.package_fields.query_totals_note'] = 'Muestra a los clientes cuántas consultas recibió cada zona en el último día, por respuesta y por tipo. Nunca muestra quién preguntó. El registro de consultas debe estar activado en PanelDNS.';
$lang['paneldns.package_fields.domain_zones'] = 'Zonas para dominios nuevos';
$lang['paneldns.package_fields.domain_zones_note'] = 'Añade una zona cuando el cliente registra o transfiere un dominio aquí. Necesita el complemento PanelDNS Domains que acompaña a este módulo.';
$lang['paneldns.limit_plan']                        = 'El límite de su plan de PanelDNS';

// Service fields
$lang['paneldns.service_fields.sub_client_id']                = 'ID de subcliente de PanelDNS';
$lang['paneldns.service_fields.sub_client_email']             = 'Correo de la cuenta DNS';
$lang['paneldns.service_fields.sub_client_email_admin_note']  = 'Déjelo en blanco para usar la dirección de correo del cliente. Cada cuenta DNS necesita su propia dirección, así que introduzca otra si el cliente ya tiene un servicio DNS.';
$lang['paneldns.service_fields.sub_client_email_client_note'] = 'Déjelo en blanco para usar su propia dirección de correo. Si ya tiene un servicio DNS con nosotros, introduzca otra dirección para este.';
$lang['paneldns.service_fields.grace_period_deadline']        = 'Fecha de eliminación';

// Tabs
$lang['paneldns.tab_client_usage']  = 'DNS';
$lang['paneldns.tab_admin_actions'] = 'PanelDNS';

// ── Client area ──────────────────────────────────────────────────────────────

// Overview
$lang['paneldns.client_usage.title']           = 'Cuenta DNS';
$lang['paneldns.client_usage.zones']           = 'Zonas';
$lang['paneldns.client_usage.records']         = 'Registros';
$lang['paneldns.client_usage.used_of']         = '%1$s de %2$s';
$lang['paneldns.client_usage.suspended']       = 'Su cuenta DNS está suspendida. Póngase en contacto con el servicio de asistencia.';
$lang['paneldns.client_usage.attention']       = 'Zonas que requieren atención';
$lang['paneldns.client_usage.portal_button']   = 'Abrir el panel de control de DNS';
$lang['paneldns.client_usage.portal_note']     = 'Se abre en una ventana nueva con la sesión iniciada.';
$lang['paneldns.client_usage.intro'] = 'Controle a dónde apuntan su sitio web y su correo. El panel de control de DNS lo tiene todo. Para un cambio pequeño, puede usar aquí «Edición rápida».';
$lang['paneldns.client_usage.connect_heading'] = 'Conectar su dominio';
$lang['paneldns.client_usage.usage_heading'] = 'Su uso';
$lang['paneldns.client_usage.portal_instead'] = 'También puede hacer su cambio aquí, con «Edición rápida».';
$lang['paneldns.client_usage.portal_instead_zone'] = 'También puede cambiar %1$s aquí, con «Edición rápida».';
$lang['paneldns.client_usage.portal_again'] = 'Intentar de nuevo';
$lang['paneldns.client_usage.sso_unavailable'] = 'No se pudo abrir el panel de control de DNS. Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.client_usage.sso_refused']     = 'El panel de control de DNS no está disponible para esta cuenta. Póngase en contacto con el servicio de asistencia.';
$lang['paneldns.client_usage.not_provisioned'] = 'Su cuenta DNS aún no está configurada. Póngase en contacto con el servicio de asistencia si esto no cambia pronto.';
$lang['paneldns.client_usage.error']           = 'No se pudo cargar su cuenta DNS. Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';

// Navigation
$lang['paneldns.dns.nav_overview']    = 'Resumen';
$lang['paneldns.dns.nav_zones']       = 'Edición rápida';
$lang['paneldns.dns.nav_zone_create'] = 'Añadir zona';
$lang['paneldns.dns.nav_zone_import'] = 'Importar';

// Quick edit: a zone's pages, the nameserver steps and the record types
$lang['paneldns.dns.nameservers_link'] = 'Servidores de nombres y DNSSEC';
$lang['paneldns.dns.more'] = 'Más';
$lang['paneldns.dns.state_short_not_live'] = 'Aún no está en línea: no dirija su dominio aquí';
$lang['paneldns.dns.state_short_suspended'] = 'Esta zona está suspendida';
$lang['paneldns.dns.state_note_suspended'] = 'Esta zona está suspendida, así que su sitio web y su correo pueden no funcionar. Póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.state_short_other'] = 'Esta zona aún está en preparación';
$lang['paneldns.dns.state_note_other'] = 'Esta zona aún está en preparación. Vuelva a mirarlo más tarde o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.ns_short'] = 'Servidores de nombres del dominio';
$lang['paneldns.dns.ns_all_steps'] = 'Ver todos los pasos';
$lang['paneldns.dns.ns_step_records'] = 'Primero añada los registros que necesitan su sitio web y su correo. Sin ellos, ambos dejan de funcionar al cambiar los servidores de nombres.';
$lang['paneldns.dns.ns_step_wait'] = 'Después espere. El cambio puede tardar hasta dos días en llegar a todas partes.';
$lang['paneldns.dns.expiry_soon'] = 'Revise las fechas de caducidad';
$lang['paneldns.dns.priority_note'] = 'Primero se prueba el número más bajo, por ejemplo 10.';
$lang['paneldns.dns.record_more_settings'] = 'Más ajustes';
$lang['paneldns.dns.zone_delete_submit'] = 'Eliminar zona';
$lang['paneldns.dns.zone_delete_copy'] = 'Antes puede guardar una copia de sus registros:';
$lang['paneldns.dns.record_delete_submit'] = 'Eliminar registro';
$lang['paneldns.dns.record_delete_ask'] = '¿Eliminar este registro? Lo que lo usa, como su sitio web o su correo, puede dejar de funcionar.';
$lang['paneldns.dns.redirect_delete_submit'] = 'Eliminar redirección';
$lang['paneldns.dns.redirect_delete_ask'] = '¿Eliminar esta redirección? Los visitantes de este nombre ya no se redirigirán.';
$lang['paneldns.dns.zone_import_warning'] = 'Una importación puede sustituir los registros que la zona tiene ahora. Si el archivo es incorrecto, su sitio web y su correo pueden dejar de funcionar. Guarde antes una copia de los registros actuales.';
$lang['paneldns.dns.zone_import_copy'] = 'Guardar una copia de %1$s';
$lang['paneldns.dns.zone_import_copies'] = 'Guardar una copia';
$lang['paneldns.dns.zone_import_confirm'] = 'Entiendo que los registros actuales de esta zona pueden sustituirse.';
$lang['paneldns.dns.error_import_confirm'] = 'Marque la casilla para confirmar que los registros actuales pueden sustituirse. No se ha cambiado nada.';
$lang['paneldns.dns.dnssec_about'] = 'DNSSEC permite comprobar que las respuestas de su DNS son auténticas. Después de activarlo, añada sus registros DS donde registró su dominio.';
$lang['paneldns.dns.type_a'] = 'Dirige un nombre a una dirección IPv4, como la de su sitio web.';
$lang['paneldns.dns.type_aaaa'] = 'Dirige un nombre a una dirección IPv6.';
$lang['paneldns.dns.type_cname'] = 'Hace que un nombre siga a otro, como www a su sitio web.';
$lang['paneldns.dns.type_mx'] = 'Indica qué servidor recibe su correo.';
$lang['paneldns.dns.type_txt'] = 'Contiene texto, como un código que demuestra que el dominio es suyo o ajustes de correo.';
$lang['paneldns.dns.type_ns'] = 'Entrega una parte del dominio a otros servidores de nombres.';
$lang['paneldns.dns.type_srv'] = 'Indica a las aplicaciones dónde encontrar un servicio, como chat o llamadas.';
$lang['paneldns.dns.type_caa'] = 'Indica quién puede emitir certificados de seguridad para el dominio.';
$lang['paneldns.dns.type_ptr'] = 'Asocia una dirección con un nombre.';
$lang['paneldns.dns.type_tlsa'] = 'Vincula un certificado a un servicio.';
$lang['paneldns.dns.type_sshfp'] = 'Publica la huella de la clave de un servidor SSH.';
$lang['paneldns.dns.type_https'] = 'Indica a los navegadores cómo conectarse a un sitio web.';
$lang['paneldns.dns.type_naptr'] = 'Reescribe nombres para servicios de telefonía y mensajería.';

// Zone states
$lang['paneldns.dns.state_active']    = 'Activa';
$lang['paneldns.dns.state_not_live']  = 'Aún no está en línea';
$lang['paneldns.dns.state_suspended'] = 'Suspendida';
$lang['paneldns.dns.state_other']     = 'En preparación';

// Zone list
$lang['paneldns.dns.zones_heading']       = 'Sus zonas DNS';
$lang['paneldns.dns.zones_col_name']      = 'Zona';
$lang['paneldns.dns.zones_col_status']    = 'Estado';
$lang['paneldns.dns.zones_col_actions']   = 'Acciones';
$lang['paneldns.dns.zones_count']         = 'Zonas: %1$s';
$lang['paneldns.dns.zones_count_of']      = 'Zonas: %1$s de %2$s';
$lang['paneldns.dns.zones_empty']         = 'Todavía no tiene zonas.';
$lang['paneldns.dns.zone_manage_button']  = 'Registros';
$lang['paneldns.dns.zone_export_button']  = 'Exportar';
$lang['paneldns.dns.zone_portal_button']  = 'Abrir en el panel de control de DNS';
$lang['paneldns.dns.zone_import_button']  = 'Importar';
$lang['paneldns.dns.zone_delete_button']  = 'Eliminar';
$lang['paneldns.dns.zone_delete_confirm'] = '¿Eliminar la zona %1$s y todos sus registros? No se puede deshacer.';

// Zone create form
$lang['paneldns.dns.zone_create_heading']    = 'Añadir una zona';
$lang['paneldns.dns.zone_create_name_label'] = 'Nombre de dominio';
$lang['paneldns.dns.zone_create_name_note']  = 'Por ejemplo, example.com.';
$lang['paneldns.dns.zone_create_submit']     = 'Añadir zona';
$lang['paneldns.dns.cancel']                 = 'Cancelar';

// Zone import form
$lang['paneldns.dns.zone_import_heading']     = 'Importar un archivo de zona';
$lang['paneldns.dns.zone_import_zone_label']  = 'Zona';
$lang['paneldns.dns.zone_import_zone_choose'] = 'Elija una zona';
$lang['paneldns.dns.zone_import_no_zones']    = 'Primero añada una zona y después importe sus registros.';
$lang['paneldns.dns.zone_import_bind_label']  = 'Texto del archivo de zona';
$lang['paneldns.dns.zone_import_bind_note']   = 'Pegue un archivo de zona en formato BIND, de hasta %1$s caracteres.';
$lang['paneldns.dns.zone_import_submit']      = 'Importar registros';

// Records page
$lang['paneldns.dns.records_back_to_zones'] = 'Volver a las zonas';
$lang['paneldns.dns.records_col_name']      = 'Nombre';
$lang['paneldns.dns.records_col_type']      = 'Tipo';
$lang['paneldns.dns.records_col_content']   = 'Valor';
$lang['paneldns.dns.records_col_ttl']       = 'TTL';
$lang['paneldns.dns.records_col_priority']  = 'Prioridad';
$lang['paneldns.dns.records_col_actions']   = 'Acciones';
$lang['paneldns.dns.records_empty']         = 'Esta zona no tiene registros.';
$lang['paneldns.dns.records_no_match'] = 'Ningún registro coincide.';
$lang['paneldns.dns.records_search_label'] = 'Buscar en nombres y valores';
$lang['paneldns.dns.records_search_all'] = 'Todos los tipos';
$lang['paneldns.dns.records_search_button'] = 'Buscar';
$lang['paneldns.dns.records_search_clear'] = 'Mostrar todos';
$lang['paneldns.dns.records_search_count'] = '%1$s de %2$s registros';
$lang['paneldns.dns.record_add_heading']    = 'Añadir un registro';
$lang['paneldns.dns.record_edit_heading']   = 'Editar registro';
$lang['paneldns.dns.record_add_submit']     = 'Añadir registro';
$lang['paneldns.dns.record_edit_button']    = 'Editar';
$lang['paneldns.dns.record_delete_button']  = 'Eliminar';
$lang['paneldns.dns.record_save_button']    = 'Guardar registro';
$lang['paneldns.dns.record_locked_soa']       = 'Este registro lo gestionamos nosotros y no se puede cambiar.';
$lang['paneldns.dns.record_locked_protected'] = 'Este registro está protegido. Póngase en contacto con el servicio de asistencia para cambiarlo.';
$lang['paneldns.dns.record_locked_type']      = 'Los registros de este tipo no se pueden cambiar aquí. Póngase en contacto con el servicio de asistencia.';

// Record form
$lang['paneldns.dns.record_name_label']     = 'Nombre';
$lang['paneldns.dns.record_name_note']      = '@ es el propio dominio. Para www.example.com, escriba www.';
$lang['paneldns.dns.record_type_label']     = 'Tipo';
$lang['paneldns.dns.record_ttl_label']      = 'TTL (segundos)';
$lang['paneldns.dns.record_ttl_note']       = 'De %1$s a %2$s. 3600 es una hora.';
$lang['paneldns.dns.record_type_choose'] = 'Elija el tipo de registro:';
$lang['paneldns.dns.type_alias'] = 'Un registro ALIAS dirige su propio dominio a otro nombre de host, como el que le haya dado un proveedor de alojamiento web.';
$lang['paneldns.dns.field_optional'] = '(opcional)';
$lang['paneldns.dns.field_ipv4'] = 'Dirección IPv4';
$lang['paneldns.dns.field_ipv6'] = 'Dirección IPv6';
$lang['paneldns.dns.field_target'] = 'Apunta a';
$lang['paneldns.dns.field_mail_server'] = 'Servidor de correo';
$lang['paneldns.dns.field_text'] = 'Texto';
$lang['paneldns.dns.field_nameserver'] = 'Servidor de nombres';
$lang['paneldns.dns.field_value'] = 'Valor';
$lang['paneldns.dns.field_priority'] = 'Prioridad';
$lang['paneldns.dns.field_weight'] = 'Peso';
$lang['paneldns.dns.field_port'] = 'Puerto';
$lang['paneldns.dns.field_caa_flags'] = 'Indicadores';
$lang['paneldns.dns.field_caa_tag'] = 'Etiqueta';
$lang['paneldns.dns.field_caa_value'] = 'Autoridad de certificación o dirección';
$lang['paneldns.dns.field_tlsa_usage'] = 'Uso';
$lang['paneldns.dns.field_tlsa_selector'] = 'Selector';
$lang['paneldns.dns.field_tlsa_matching'] = 'Tipo de coincidencia';
$lang['paneldns.dns.field_tlsa_data'] = 'Datos del certificado (hexadecimal)';
$lang['paneldns.dns.field_sshfp_algorithm'] = 'Tipo de clave';
$lang['paneldns.dns.field_sshfp_digest'] = 'Tipo de huella';
$lang['paneldns.dns.field_sshfp_data'] = 'Huella (hexadecimal)';
$lang['paneldns.dns.field_https_params'] = 'Parámetros';
$lang['paneldns.dns.field_naptr_order'] = 'Orden';
$lang['paneldns.dns.field_naptr_preference'] = 'Preferencia';
$lang['paneldns.dns.field_naptr_flags'] = 'Indicadores';
$lang['paneldns.dns.field_naptr_service'] = 'Servicio';
$lang['paneldns.dns.field_naptr_regexp'] = 'Expresión regular';
$lang['paneldns.dns.field_naptr_replacement'] = 'Reemplazo';

// Nameservers
$lang['paneldns.dns.ns_card_intro']   = 'Donde registró su dominio, ponga estos servidores de nombres:';
$lang['paneldns.dns.ns_card_none']    = 'Los servidores de nombres aún no se conocen. Vuelva a mirarlo más tarde o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.state_note_not_live']   = 'Esta zona está guardada, pero aún no está en línea. Póngase en contacto con el servicio de asistencia y no dirija su dominio aquí hasta que lo esté.';

// DNSSEC
$lang['paneldns.dns.dnssec_heading']         = 'DNSSEC';
$lang['paneldns.dns.dnssec_status_enabled']  = 'Activado';
$lang['paneldns.dns.dnssec_status_disabled'] = 'Desactivado';
$lang['paneldns.dns.dnssec_status_pending']  = 'Desactivándose';
$lang['paneldns.dns.dnssec_pending_note']    = 'La zona sigue firmada hasta que desaparezcan sus registros DS. Si aún no lo ha hecho, elimínelos donde registró su dominio.';
$lang['paneldns.dns.dnssec_ds_intro']        = 'Añada estos registros DS donde registró su dominio:';
$lang['paneldns.dns.dnssec_ds_none']         = 'Los registros DS aún no están listos. Vuelva a mirarlo más tarde.';
$lang['paneldns.dns.dnssec_enable_button']   = 'Activar DNSSEC';
$lang['paneldns.dns.dnssec_disable_button']  = 'Desactivar DNSSEC';
$lang['paneldns.dns.dnssec_disable_confirm'] = '¿Ha eliminado los registros DS donde registró su dominio y ha esperado un día? Si siguen ahí cuando se desactive DNSSEC, su dominio dejará de funcionar. ¿Desactivar DNSSEC ahora?';
$lang['paneldns.dns.dnssec_unavailable']     = 'DNSSEC no está disponible para esta zona.';
$lang['paneldns.dns.dnssec_check_button'] = 'Comprobar registros DS';
$lang['paneldns.dns.dnssec_check_matches'] = 'Los registros DS del registro de dominios coinciden con esta zona. No hace falta nada más.';
$lang['paneldns.dns.dnssec_check_mismatch'] = 'Los registros DS del registro de dominios no coinciden con esta zona. Sustitúyalos por los de abajo donde registró su dominio, o el dominio puede dejar de funcionar.';
$lang['paneldns.dns.dnssec_check_no_ds'] = 'El registro de dominios aún no tiene registros DS para este dominio. Añada los de abajo donde registró su dominio. Pueden tardar un día en aparecer.';
$lang['paneldns.dns.dnssec_check_still_there'] = 'Los registros DS siguen en el registro de dominios. Elimínelos donde registró su dominio.';
$lang['paneldns.dns.dnssec_check_gone'] = 'Los registros DS han desaparecido. DNSSEC se desactivará pronto.';
$lang['paneldns.dns.dnssec_check_unknown'] = 'No se pudo consultar el registro de dominios. Inténtelo de nuevo más tarde.';

// Expiry dates
$lang['paneldns.dns.expiry_heading'] = 'Fechas de caducidad';
$lang['paneldns.dns.expiry_registration'] = 'Dominio %1$s:';
$lang['paneldns.dns.expiry_certificate'] = 'Certificado de %1$s:';
$lang['paneldns.dns.expiry_status_date'] = 'caduca el %1$s (días restantes: %2$s)';
$lang['paneldns.dns.expiry_status_expired'] = 'caducó el %1$s';
$lang['paneldns.dns.expiry_status_mismatch'] = 'el certificado es para otro nombre';
$lang['paneldns.dns.expiry_status_pending'] = 'aún no se ha comprobado';
$lang['paneldns.dns.expiry_status_unknown'] = 'no se conoce la fecha';

// URL redirects
$lang['paneldns.dns.redirects_link'] = 'Redirecciones de URL';
$lang['paneldns.dns.redirects_intro'] = 'Envíe a los visitantes de un nombre de esta zona a otra dirección web. Los registros DNS de ese nombre se configuran por usted y sustituyen los registros A, AAAA o CNAME que tenga.';
$lang['paneldns.dns.redirects_count'] = 'Redirecciones: %1$s de %2$s';
$lang['paneldns.dns.redirects_unavailable'] = 'Las redirecciones de URL no están disponibles para esta zona.';
$lang['paneldns.dns.redirects_col_from'] = 'De';
$lang['paneldns.dns.redirects_col_to'] = 'A';
$lang['paneldns.dns.redirect_off'] = '(desactivada)';
$lang['paneldns.dns.redirect_parked'] = 'Este nombre tiene una página de aparcamiento. Póngase en contacto con el servicio de asistencia para cambiarla.';
$lang['paneldns.dns.redirect_add_heading'] = 'Añadir una redirección';
$lang['paneldns.dns.redirect_edit_heading'] = 'Editar redirección';
$lang['paneldns.dns.redirect_editing'] = 'Los visitantes de %1$s van a:';
$lang['paneldns.dns.redirect_host_label'] = 'Nombre';
$lang['paneldns.dns.redirect_target_label'] = 'Enviar a los visitantes a';
$lang['paneldns.dns.redirect_target_note'] = 'Una dirección web completa, como https://www.example.com/shop.';
$lang['paneldns.dns.redirect_code_label'] = 'Clase';
$lang['paneldns.dns.redirect_code_301'] = 'Permanente (301)';
$lang['paneldns.dns.redirect_code_302'] = 'Temporal (302)';
$lang['paneldns.dns.redirect_code_307'] = 'Temporal, los formularios siguen funcionando (307)';
$lang['paneldns.dns.redirect_code_308'] = 'Permanente, los formularios siguen funcionando (308)';
$lang['paneldns.dns.redirect_keep_path'] = 'Añadir la ruta que pidió el visitante';
$lang['paneldns.dns.redirect_keep_query'] = 'Añadir la parte después del signo de interrogación';
$lang['paneldns.dns.redirect_enabled'] = 'La redirección está activada';
$lang['paneldns.dns.redirect_add_button'] = 'Añadir redirección';
$lang['paneldns.dns.redirect_save_button'] = 'Guardar redirección';

// DMARC reports
$lang['paneldns.dns.dmarc_link'] = 'Informes DMARC';
$lang['paneldns.dns.dmarc_intro'] = 'Lo que los servidores de correo receptores han comunicado sobre el correo enviado desde este dominio en los últimos 30 días.';
$lang['paneldns.dns.dmarc_unavailable'] = 'Los informes DMARC no están disponibles para esta zona.';
$lang['paneldns.dns.dmarc_empty'] = 'No hay informes de los últimos 30 días.';
$lang['paneldns.dns.dmarc_reports'] = 'Informes';
$lang['paneldns.dns.dmarc_messages'] = 'Mensajes';
$lang['paneldns.dns.dmarc_pass'] = 'Superados';
$lang['paneldns.dns.dmarc_fail'] = 'Fallidos';
$lang['paneldns.dns.dmarc_quarantine'] = 'Enviados a spam';
$lang['paneldns.dns.dmarc_reject'] = 'Rechazados';
$lang['paneldns.dns.dmarc_sources'] = 'Servidores que más enviaron';
$lang['paneldns.dns.dmarc_sources_note'] = 'Un servidor que no conoce, con muchos mensajes no superados, puede estar enviando correo en su nombre.';
$lang['paneldns.dns.dmarc_col_server'] = 'Servidor';

// Query totals
$lang['paneldns.dns.queries_link'] = 'Consultas';
$lang['paneldns.dns.queries_intro'] = 'Cuántas veces se consultó esta zona en las últimas %1$s horas.';
$lang['paneldns.dns.queries_unavailable'] = 'Los totales de consultas no están disponibles para esta zona.';
$lang['paneldns.dns.queries_queries'] = 'Consultas';
$lang['paneldns.dns.queries_nxdomain'] = 'Nombres que no existen';
$lang['paneldns.dns.queries_servfail'] = 'Errores del servidor';
$lang['paneldns.dns.queries_refused'] = 'Rechazadas';
$lang['paneldns.dns.queries_types'] = 'Por tipo de registro';

// Results
$lang['paneldns.dns.flash_zone_created']          = 'Zona %1$s añadida.';
$lang['paneldns.dns.flash_zone_created_not_live'] = 'La zona %1$s está guardada, pero aún no está en línea. Póngase en contacto con el servicio de asistencia para que terminen de configurarla.';
$lang['paneldns.dns.flash_zone_created_partly']   = 'Zona %1$s añadida, pero faltan algunos de sus registros estándar. Compruebe los registros de abajo.';
$lang['paneldns.dns.flash_zone_deleted']          = 'Zona eliminada.';
$lang['paneldns.dns.flash_zone_deleted_pending']  = 'Zona eliminada. Puede tardar hasta un día en dejar de responder.';
$lang['paneldns.dns.flash_zone_imported']         = 'Archivo de zona importado.';
$lang['paneldns.dns.flash_record_added']          = 'Registro añadido.';
$lang['paneldns.dns.flash_record_updated']        = 'Registro guardado.';
$lang['paneldns.dns.flash_record_deleted']        = 'Registro eliminado.';
$lang['paneldns.dns.flash_pending_approval']      = 'Su cambio se ha enviado para su aprobación. Todavía no está en línea.';
$lang['paneldns.dns.flash_dnssec_enabled']        = 'DNSSEC está activado. Añada los registros DS de abajo donde registró su dominio.';
$lang['paneldns.dns.flash_dnssec_disabled']       = 'DNSSEC está desactivado.';
$lang['paneldns.dns.flash_dnssec_disable_pending'] = 'DNSSEC se está desactivando. La zona sigue firmada hasta que desaparezcan sus registros DS, así que nada deja de funcionar.';
$lang['paneldns.dns.flash_redirect_added'] = 'Redirección añadida.';
$lang['paneldns.dns.flash_redirect_updated'] = 'Redirección guardada.';
$lang['paneldns.dns.flash_redirect_deleted'] = 'Redirección eliminada.';
$lang['paneldns.dns.flash_redirect_records'] = 'La redirección está guardada, pero no se pudieron cambiar todos sus registros DNS. Compruebe los registros de esta zona o póngase en contacto con el servicio de asistencia.';

// Failures: each is followed by a reason, or by one of the four after them
$lang['paneldns.dns.flash_error_zone_create_failed']    = 'No se añadió la zona.';
$lang['paneldns.dns.flash_error_zone_delete_failed']    = 'No se eliminó la zona.';
$lang['paneldns.dns.flash_error_import_failed']         = 'No se importó el archivo de zona.';
$lang['paneldns.dns.flash_error_record_add_failed']     = 'No se añadió el registro.';
$lang['paneldns.dns.flash_error_record_update_failed']  = 'No se guardó el registro.';
$lang['paneldns.dns.flash_error_record_delete_failed']  = 'No se eliminó el registro.';
$lang['paneldns.dns.flash_error_dnssec_enable_failed']  = 'No se activó DNSSEC.';
$lang['paneldns.dns.flash_error_dnssec_disable_failed'] = 'No se desactivó DNSSEC.';
$lang['paneldns.dns.flash_error_dnssec_check_failed'] = 'No se consultó el registro de dominios.';
$lang['paneldns.dns.flash_error_redirect_add_failed'] = 'No se añadió la redirección.';
$lang['paneldns.dns.flash_error_redirect_update_failed'] = 'No se guardó la redirección.';
$lang['paneldns.dns.flash_error_redirect_delete_failed'] = 'No se eliminó la redirección.';
$lang['paneldns.dns.error_support']    = 'Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.error_limit']      = 'Se ha alcanzado un límite de su cuenta DNS. Póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.error_rate_limit'] = 'Demasiadas solicitudes. Espere un minuto e inténtelo de nuevo.';
$lang['paneldns.dns.error_csrf']       = 'Esta página ha caducado, así que no se cambió nada. Vuelva atrás, recargue la página e inténtelo de nuevo.';

$lang['paneldns.dns.flash_error_zone_not_found']   = 'No se pudo encontrar o cargar esa zona. Inténtelo de nuevo.';
$lang['paneldns.dns.flash_error_record_not_found'] = 'No se pudo encontrar o cargar ese registro. Inténtelo de nuevo.';
$lang['paneldns.dns.flash_error_export_failed']    = 'No se pudo exportar la zona. Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.flash_error_load_zones']       = 'No se pudieron cargar sus zonas. Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.flash_error_load_records']     = 'No se pudieron cargar los registros. Inténtelo de nuevo o póngase en contacto con el servicio de asistencia.';

// Form checks
$lang['paneldns.dns.error_zone_name_required']     = 'Introduzca un nombre de dominio.';
$lang['paneldns.dns.error_zone_name_invalid']      = 'Ese nombre de dominio no es válido.';
$lang['paneldns.dns.error_zone_id_required']       = 'Elija una de sus zonas.';
$lang['paneldns.dns.error_bind_text_required']     = 'Pegue el texto de un archivo de zona.';
$lang['paneldns.dns.error_bind_text_too_large']    = 'El archivo de zona es demasiado largo. Puede tener hasta %1$s caracteres.';
$lang['paneldns.dns.error_record_type_invalid']    = 'Elija un tipo de registro de la lista.';
$lang['paneldns.dns.error_record_name_invalid']    = 'El nombre del registro no es válido. Puede tener hasta 253 caracteres.';
$lang['paneldns.dns.error_record_content_invalid'] = 'Introduzca el valor del registro en una sola línea, de hasta 4096 caracteres.';
$lang['paneldns.dns.error_record_ttl']             = 'El TTL debe ser un número entero de %1$s a %2$s.';
$lang['paneldns.dns.error_record_priority']        = 'La prioridad debe ser un número entero de 0 a 65535. Un registro MX la necesita.';
$lang['paneldns.dns.error_record_ipv4'] = 'Introduzca una dirección IPv4, como 192.0.2.10.';
$lang['paneldns.dns.error_record_ipv6'] = 'Introduzca una dirección IPv6, como 2001:db8::10.';
$lang['paneldns.dns.error_record_host'] = 'Introduzca un nombre de host, como www.example.com, y no una dirección IP.';
$lang['paneldns.dns.error_record_parts'] = 'Falta una parte del registro o no es válida. Compruebe cada campo.';
$lang['paneldns.dns.error_alias'] = 'Un nombre puede tener un solo registro ALIAS, sin ningún registro A, AAAA o CNAME al lado, y solo mientras DNSSEC esté desactivado. Si ya es así, póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.error_redirect_host'] = 'Introduzca un nombre de esta zona. Solo puede tener letras, dígitos y guiones.';
$lang['paneldns.dns.error_redirect_target'] = 'Introduzca una dirección web completa que empiece por https:// o http://, de hasta %1$s caracteres.';
$lang['paneldns.dns.error_redirect_loop'] = 'La redirección volvería al mismo nombre.';
$lang['paneldns.dns.error_redirect_code'] = 'Elija una clase de la lista.';
$lang['paneldns.dns.error_redirect_limit'] = 'Ha usado todas las redirecciones de esta zona (%1$s). Póngase en contacto con el servicio de asistencia si necesita más.';
$lang['paneldns.dns.error_redirect_not_here'] = 'No se puede añadir a esta zona una redirección para ese nombre. Póngase en contacto con el servicio de asistencia.';
$lang['paneldns.dns.error_redirect_not_found'] = 'No se pudo encontrar o cargar esa redirección. Inténtelo de nuevo.';
$lang['paneldns.dns.error_quota_exceeded']         = 'Ha usado todas sus zonas (%1$s de %2$s). Póngase en contacto con el servicio de asistencia si necesita más.';

// ── Admin service tab ────────────────────────────────────────────────────────

$lang['paneldns.admin_actions.not_provisioned']   = 'Este servicio aún no tiene un subcliente de PanelDNS. Active el servicio para crear uno o vincule abajo uno que ya exista.';
$lang['paneldns.admin_actions.title']             = 'Subcliente de PanelDNS';
$lang['paneldns.admin_actions.field_id']          = 'ID de subcliente';
$lang['paneldns.admin_actions.field_name']        = 'Nombre';
$lang['paneldns.admin_actions.field_email']       = 'Correo';
$lang['paneldns.admin_actions.field_status']      = 'Estado';
$lang['paneldns.admin_actions.field_zones']       = 'Zonas';
$lang['paneldns.admin_actions.field_records']     = 'Registros en todas las zonas';
$lang['paneldns.admin_actions.field_max_records'] = 'Límite de registros por zona';
$lang['paneldns.admin_actions.used_of']           = '%1$s de %2$s';
$lang['paneldns.admin_actions.zones_heading']     = 'Zonas (%1$s)';
$lang['paneldns.admin_actions.zones_first']       = 'Zonas (primeras %1$s de %2$s)';
$lang['paneldns.admin_actions.zones_empty']       = 'Este subcliente no tiene zonas.';
$lang['paneldns.admin_actions.view_in_paneldns']  = 'Abrir en PanelDNS';
$lang['paneldns.admin_actions.error']             = 'No se pudo cargar el subcliente.';
$lang['paneldns.admin_actions.zones_error']       = 'No se pudieron cargar las zonas.';
$lang['paneldns.admin_actions.not_live']          = 'Zonas que no están en ningún servidor DNS y, por tanto, no están en línea: %1$s. En PanelDNS, defina un servidor DNS predeterminado y mueva después estas zonas a un servidor DNS.';
$lang['paneldns.admin_actions.not_found']         = 'La comprobación diaria de estado no encontró este subcliente en PanelDNS el %1$s. El servicio no se cambió. Si el subcliente se eliminó a propósito, cancele el servicio; si no, compruebe su ID de subcliente.';
$lang['paneldns.admin_actions.deadline']          = 'Este subcliente se eliminará, con todas sus zonas, el %1$s. Restaure el servicio para impedirlo.';
$lang['paneldns.admin_actions.no_welcome']        = 'Este paquete no tiene correo de bienvenida, así que a sus clientes no se les explica cómo usar su servicio DNS. Añada uno en el paquete; el README del módulo tiene un texto para pegar.';
// Comments on records (RECORD-NOTE-01)
$lang['paneldns.admin_actions.notes_link'] = 'Comentarios';
$lang['paneldns.admin_actions.notes_back'] = 'Volver al subcliente';
$lang['paneldns.admin_actions.notes_heading'] = 'Comentarios de los registros de %1$s';
$lang['paneldns.admin_actions.notes_intro'] = 'Los comentarios no se muestran a los clientes en Blesta, pero un cliente que inicie sesión en el panel de control de DNS puede leerlos allí. No escriba nada privado.';
$lang['paneldns.admin_actions.notes_col'] = 'Comentario';
$lang['paneldns.admin_actions.notes_label'] = 'Comentario de %1$s %2$s';
$lang['paneldns.admin_actions.notes_save'] = 'Guardar comentario';
$lang['paneldns.admin_actions.notes_saved'] = 'Comentario guardado.';
$lang['paneldns.admin_actions.notes_unavailable'] = 'Este PanelDNS todavía no tiene comentarios en los registros.';
$lang['paneldns.admin_actions.notes_no_zone'] = 'Esa zona no es de este servicio o no se pudo cargar.';
$lang['paneldns.admin_actions.notes_no_record'] = 'Ese registro no se pudo cargar o no puede tener un comentario.';
$lang['paneldns.admin_actions.notes_too_long'] = 'El comentario debe ser texto sin formato de hasta %1$s caracteres.';
$lang['paneldns.admin_actions.notes_load_error'] = 'No se pudieron cargar los registros.';
$lang['paneldns.admin_actions.notes_save_error'] = 'No se guardó el comentario.';

// Link an existing sub-client (SEC-LINK-03) — admin tab, unlinked services only
$lang['paneldns.admin_actions.link_heading']         = 'Vincular un subcliente de PanelDNS existente';
$lang['paneldns.admin_actions.link_intro']           = 'Asocie a este servicio un subcliente que ya existe en su cuenta de PanelDNS, por su ID (el número al final de la dirección del subcliente en PanelDNS). El cliente podrá gestionar sus zonas e iniciar sesión en él, así que asegúrese antes de que es suyo. El módulo nunca vincula por la dirección de correo.';
$lang['paneldns.admin_actions.link_field_id']        = 'ID de subcliente de PanelDNS';
$lang['paneldns.admin_actions.link_confirm']         = 'He confirmado que este subcliente pertenece al cliente de este servicio.';
$lang['paneldns.admin_actions.link_button']          = 'Vincular subcliente';
$lang['paneldns.admin_actions.link_success']         = 'Subcliente vinculado a este servicio.';
$lang['paneldns.admin_actions.link_error_id']        = 'Introduzca el ID numérico del subcliente de PanelDNS.';
$lang['paneldns.admin_actions.link_error_confirm']   = 'Marque la casilla de confirmación para vincular este subcliente.';
$lang['paneldns.admin_actions.link_error_not_found'] = 'No existe ningún subcliente con ese ID en esta cuenta de PanelDNS.';
$lang['paneldns.admin_actions.link_error_in_use']    = 'Ese subcliente ya está vinculado al servicio %1$s de Blesta. Un subcliente no puede vincularse a dos servicios.';
$lang['paneldns.admin_actions.link_error_lookup']    = 'No se pudo comprobar el subcliente, así que no se vinculó. Consulte el registro del módulo e inténtelo de nuevo.';
$lang['paneldns.admin_actions.link_error_store']     = 'El subcliente se comprobó, pero no se pudo guardar en este servicio. Consulte el registro del módulo.';

$lang['paneldns.uncancel.recreated'] = 'El subcliente anterior de PanelDNS ya se había eliminado, así que se creó uno nuevo y vacío. Hay que volver a añadir sus zonas.';

// ── Errors for staff ─────────────────────────────────────────────────────────

// The reason that follows one of the errors below
$lang['paneldns.staff_error.unreachable'] = 'No se pudo contactar con PanelDNS. Compruebe la URL base del servidor y consulte el registro del módulo.';
$lang['paneldns.staff_error.token']       = 'PanelDNS ha rechazado el token de API (HTTP 401). Introduzca uno nuevo en el servidor.';
$lang['paneldns.staff_error.forbidden']   = 'PanelDNS ha rechazado la solicitud (HTTP 403): %1$s. Compruebe los permisos del token de API y su plan de PanelDNS.';
$lang['paneldns.staff_error.answer']      = 'PanelDNS respondió HTTP %1$s: %2$s';

$lang['paneldns.!error.name.empty']                = 'Introduzca un nombre para este servidor.';
$lang['paneldns.!error.base_url.format']           = 'La URL base debe ser una dirección https://, como https://app.paneldns.com.';
$lang['paneldns.!error.base_url.not_found']        = 'No se encontró el nombre de host de la URL base.';
$lang['paneldns.!error.base_url.not_public']       = 'El nombre de host de la URL base apunta a una dirección privada o reservada. Debe ser pública.';
$lang['paneldns.!error.base_url.no_answer']        = 'No hubo una respuesta válida de PanelDNS en esa URL base. Compruebe la dirección y que este servidor pueda establecer conexiones HTTPS.';
$lang['paneldns.!error.api_token.empty']           = 'Introduzca el token de API.';
$lang['paneldns.!error.api_token.address_changed'] = 'Introduzca de nuevo el token de API: la URL base ha cambiado y el token guardado es solo para la dirección anterior.';
$lang['paneldns.!error.api_token.refused']         = 'PanelDNS ha rechazado este token de API. Puede estar mal escrito, caducado o revocado, o la dirección IP de este servidor de Blesta puede no estar en su lista.';
$lang['paneldns.!error.api_token.restricted']      = 'Este token de API está limitado a algunas zonas o registros. El módulo necesita uno sin ese límite.';
$lang['paneldns.!error.api_token.scopes']          = 'A este token de API le faltan estos permisos: %1$s. Cree en PanelDNS un token que los tenga.';
$lang['paneldns.!error.nameserver.format']         = 'El servidor de nombres %1$s debe ser un nombre de host, como ns1.example.com, o quedar en blanco.';
$lang['paneldns.!error.soa_email.format']          = 'El correo de contacto de DNS debe ser una dirección de correo válida o quedar en blanco.';
$lang['paneldns.!error.zone_limit.format']         = 'El límite de zonas debe ser un número entero de 0 a %1$s.';
$lang['paneldns.!error.max_records.format']        = 'El límite de registros debe ser un número entero de 0 a %1$s.';
$lang['paneldns.!error.dns_server_id.format']      = 'El ID del servidor DNS debe ser un número entero o quedar en blanco.';
$lang['paneldns.!error.grace_period.format']       = 'El período de gracia debe ser un número entero de días de 0 a 365.';
$lang['paneldns.!error.url_redirects.format'] = 'El número de redirecciones de URL debe ser un número entero de 0 a 100.';
$lang['paneldns.!error.default_records.too_many'] = 'Un paquete puede tener hasta %1$s registros predeterminados.';
$lang['paneldns.!error.default_records.line'] = 'Registros predeterminados, línea %1$s: %2$s';
$lang['paneldns.!error.sub_client_email.format']   = 'El correo de la cuenta DNS no es una dirección de correo válida.';
$lang['paneldns.!error.cron.add']                  = 'No se pudo añadir la tarea programada "%1$s".';
$lang['paneldns.!error.module_row.missing']        = 'Este servicio no tiene servidor PanelDNS. Añada uno en la configuración del módulo.';
$lang['paneldns.!error.service.not_linked']        = 'Este servicio no tiene subcliente de PanelDNS. Vincule uno en la pestaña PanelDNS del servicio o repita esto sin el módulo.';
$lang['paneldns.!error.suspend']                   = 'No se suspendió el subcliente.';
$lang['paneldns.!error.unsuspend']                 = 'No se reactivó el subcliente.';
$lang['paneldns.!error.uncancel']                  = 'No se restauró el subcliente.';
$lang['paneldns.!error.change_package']            = 'No se cambiaron los límites del subcliente.';
$lang['paneldns.!error.cancel.delete']             = 'No se eliminó el subcliente.';
$lang['paneldns.!error.cancel.suspend']            = 'No se pudo suspender el subcliente durante su período de gracia, así que no se canceló el servicio.';
$lang['paneldns.!error.cancel.lookup']             = 'El módulo no pudo comprobar si otro servicio usa este subcliente, así que no se eliminó nada. Consulte el registro del módulo e inténtelo de nuevo.';

// Sub-client create failures (SEC-LINK-02). Provisioning stops; nothing is retried.
$lang['paneldns.!error.create.failed']                  = 'No se creó el subcliente de PanelDNS.';
$lang['paneldns.!error.create.no_id']                   = 'PanelDNS no dio un ID para el subcliente nuevo. Compruebe en PanelDNS si se creó y vincúlelo después en la pestaña PanelDNS del servicio.';
$lang['paneldns.!error.create.account_email_exists']    = 'Una cuenta de PanelDNS ya usa %1$s. Una cuenta existente nunca se asocia automáticamente a un servicio. Edite el servicio e introduzca otro correo para la cuenta DNS. Si ha confirmado que la cuenta pertenece a este cliente, vincúlela en la pestaña PanelDNS del servicio.';
$lang['paneldns.!error.create.sub_client_email_exists'] = 'Un subcliente de su cuenta de PanelDNS ya usa %1$s, por ejemplo porque este cliente tiene otro servicio DNS. Un subcliente existente nunca se asocia automáticamente a un servicio. Edite el servicio e introduzca otro correo para la cuenta DNS. Si ha confirmado que ese subcliente pertenece a este cliente y que ningún otro servicio lo usa, vincúlelo en la pestaña PanelDNS del servicio.';
