<?php
/**
 * PanelDNS Blesta module — Portuguese (Brazil) language strings.
 *
 * WHITE-LABEL-01: customers read `paneldns.tab_client_usage`, `paneldns.client_usage.*`,
 * `paneldns.dns.*`, `paneldns.service_fields.sub_client_email` and its client note. Those must
 * never name PanelDNS. Everything else is for staff.
 */

// Module
$lang['paneldns.name']         = 'PanelDNS';
$lang['paneldns.description']  = 'Venda contas de hospedagem DNS a partir da sua conta de revenda PanelDNS.';
$lang['paneldns.module_row']   = 'Servidor PanelDNS';
$lang['paneldns.module_rows']  = 'Servidores PanelDNS';
$lang['paneldns.module_group'] = 'Grupo de servidores PanelDNS';

// Cron tasks
$lang['paneldns.cron.paneldns_drift_sync']               = 'Verificação diária de status do PanelDNS';
$lang['paneldns.cron.paneldns_drift_sync_description']   = 'Compara cada serviço DNS com o seu subcliente do PanelDNS, suspende o que estiver desatualizado e registra tudo o que a equipe deve verificar.';
$lang['paneldns.cron.paneldns_grace_expiry']             = 'Fim do período de carência do PanelDNS';
$lang['paneldns.cron.paneldns_grace_expiry_description'] = 'Exclui os subclientes do PanelDNS de serviços cancelados quando termina o período de carência.';

// Server list
$lang['paneldns.manage.add_row']              = 'Adicionar servidor';
$lang['paneldns.manage.add_group']            = 'Adicionar grupo de servidores';
$lang['paneldns.manage.servers']              = 'Servidores';
$lang['paneldns.manage.groups']               = 'Grupos de servidores';
$lang['paneldns.manage.col_name']             = 'Nome';
$lang['paneldns.manage.col_base_url']         = 'URL base';
$lang['paneldns.manage.col_servers']          = 'Servidores';
$lang['paneldns.manage.col_options']          = 'Opções';
$lang['paneldns.manage.edit']                 = 'Editar';
$lang['paneldns.manage.delete']               = 'Excluir';
$lang['paneldns.manage.confirm_delete_row']   = 'Tem certeza de que deseja excluir este servidor?';
$lang['paneldns.manage.confirm_delete_group'] = 'Tem certeza de que deseja excluir este grupo de servidores?';
$lang['paneldns.manage.no_servers']           = 'Ainda não há servidores.';
$lang['paneldns.manage.no_groups']            = 'Não há grupos de servidores.';
// One server's page (SETUP-01)
$lang['paneldns.manage.server_link'] = 'Verificação e contas';
$lang['paneldns.manage.server_title'] = 'Servidor PanelDNS: %1$s';
$lang['paneldns.manage.server_ok'] = 'O PanelDNS respondeu, e o token de API tem tudo o que o módulo precisa.';
$lang['paneldns.manage.accounts_heading'] = 'Subclientes no PanelDNS';
$lang['paneldns.manage.accounts_empty'] = 'Esta conta do PanelDNS não tem subclientes.';
$lang['paneldns.manage.accounts_first'] = 'Apenas os primeiros %1$s são listados.';
$lang['paneldns.manage.accounts_error'] = 'Não foi possível carregar os subclientes.';
$lang['paneldns.manage.accounts_no_service'] = 'Nenhum';
$lang['paneldns.manage.col_services'] = 'Serviços do Blesta';
$lang['paneldns.manage.col_service'] = 'Serviço';
$lang['paneldns.manage.col_result'] = 'Detalhes';
$lang['paneldns.manage.setup_heading'] = 'Serviços sem subcliente (%1$s)';
$lang['paneldns.manage.setup_none'] = 'Todos os serviços ativos e suspensos deste servidor têm o seu subcliente.';
$lang['paneldns.manage.setup_intro'] = 'Cada um destes serviços recebe um subcliente novo e vazio com os limites do seu pacote, até %1$s por vez. Se um cliente já tem um subcliente no PanelDNS, vincule-o antes na aba PanelDNS do serviço: nada é associado pelo endereço de e-mail. O módulo não envia e-mails sobre isso.';
$lang['paneldns.manage.setup_confirm'] = 'Já vinculei os subclientes existentes. Criar novos para os serviços acima.';
$lang['paneldns.manage.setup_button'] = 'Criar subclientes';
$lang['paneldns.manage.setup_error_confirm'] = 'Marque a caixa de confirmação para criar os subclientes.';
$lang['paneldns.manage.setup_created'] = 'O subcliente %1$s foi criado.';
$lang['paneldns.manage.setup_no_package'] = 'Não foi possível carregar o pacote do serviço.';
$lang['paneldns.manage.setup_not_stored'] = 'O subcliente %1$s foi criado, mas não foi possível salvá-lo no serviço. Vincule-o na aba PanelDNS do serviço. Consulte o log do módulo.';
$lang['paneldns.manage.setup_not_suspended'] = 'O subcliente foi criado, mas não foi possível suspendê-lo como o seu serviço. A verificação diária de status tentará novamente.';
$lang['paneldns.manage.setup_stopped'] = 'Os demais não foram tentados, porque o mesmo problema também os impediria. Corrija-o, ou espere um minuto, e execute isto novamente.';
$lang['paneldns.manage.setup_stopped_max'] = '%1$s serviços foram processados. Execute isto novamente para os próximos.';
$lang['paneldns.manage.setup_result_created'] = 'Criado';
$lang['paneldns.manage.setup_result_review'] = 'Precisa de revisão';
$lang['paneldns.manage.setup_result_error'] = 'Não criado';

// The subscription check
$lang['paneldns.licence.cancelled'] = 'Assinatura do PanelDNS cancelada.';
$lang['paneldns.licence.cancelled_note'] = 'A criação de novas contas está desativada. Os clientes atuais continuam funcionando.';
$lang['paneldns.licence.past_due'] = 'Assinatura do PanelDNS em atraso (carência esgotada).';
$lang['paneldns.licence.past_due_note'] = 'O período de carência de 7 dias terminou. A criação de contas está pausada até a quitação do pagamento.';
$lang['paneldns.licence.free'] = 'Nenhuma assinatura ativa do PanelDNS.';
$lang['paneldns.licence.free_note'] = 'O módulo do Blesta requer uma assinatura ativa do PanelDNS.';
$lang['paneldns.licence.unknown'] = 'Não foi possível verificar a assinatura do PanelDNS.';
$lang['paneldns.licence.unknown_note'] = 'Verifique o nome do host e o token de API do PanelDNS neste servidor do módulo.';
$lang['paneldns.licence.failed'] = 'A verificação da licença do PanelDNS falhou.';
$lang['paneldns.licence.expired'] = 'Assinatura expirada: %1$s';
$lang['paneldns.licence.reason_stale'] = 'Desatualizado (usando a licença armazenada). %1$s';
$lang['paneldns.licence.reason_status'] = 'Status da assinatura: %1$s';
$lang['paneldns.licence.reason_not_unlocked'] = 'Status da assinatura: %1$s (módulo não desbloqueado)';
$lang['paneldns.licence.reason_grace'] = 'Assinatura em atraso (carência: %1$s dia(s) restante(s))';
$lang['paneldns.licence.refused'] = 'O PanelDNS recusou a verificação da licença (HTTP %1$s): %2$s';
$lang['paneldns.licence.refused_token'] = 'O PanelDNS recusou a verificação da licença (HTTP %1$s). Verifique o token de API.';
$lang['paneldns.licence.unreachable'] = 'Não é possível contatar o PanelDNS para verificar a licença: %1$s';
$lang['paneldns.licence.unreachable_later'] = 'Não é possível contatar o PanelDNS para verificar a licença. Tente novamente mais tarde.';

// Server form
$lang['paneldns.row.add_title']             = 'Adicionar servidor PanelDNS';
$lang['paneldns.row.edit_title']            = 'Editar servidor PanelDNS';
$lang['paneldns.row.back']                  = 'Voltar aos servidores';
$lang['paneldns.row.intro']                 = 'Um servidor aqui é uma conta de revenda do PanelDNS.';
$lang['paneldns.row.save']                  = 'Salvar servidor';
$lang['paneldns.row.name']                  = 'Nome do servidor';
$lang['paneldns.row.name_note']             = 'Um rótulo para o seu próprio uso.';
$lang['paneldns.row.base_url']              = 'URL base';
$lang['paneldns.row.base_url_note']         = 'O endereço em que você entra no PanelDNS, começando com https://. Por exemplo, https://app.paneldns.com.';
$lang['paneldns.row.api_token']             = 'Token de API';
$lang['paneldns.row.api_token_note']        = 'No PanelDNS, vá em Configurações e depois em Tokens de API. Se o PanelDNS oferecer uma predefinição "Billing", escolha-a e informe o endereço IP deste servidor do Blesta: o token dura então até 365 dias. Qualquer outro token dura até 90 dias. O token precisa destas permissões: %1$s.';
$lang['paneldns.row.api_token_keep']        = 'Deixe em branco para manter o token atual.';
$lang['paneldns.row.nameservers_title']     = 'Servidores de nomes (opcional)';
$lang['paneldns.row.nameservers_note']      = 'Exibidos aos clientes e no e-mail de boas-vindas. Deixe em branco para usar os servidores de nomes informados pelo PanelDNS.';
$lang['paneldns.row.ns1_hostname']          = 'Servidor de nomes 1';
$lang['paneldns.row.ns2_hostname']          = 'Servidor de nomes 2';
$lang['paneldns.row.ns3_hostname']          = 'Servidor de nomes 3';
$lang['paneldns.row.ns4_hostname']          = 'Servidor de nomes 4';
$lang['paneldns.row.soa_email']             = 'E-mail de contato de DNS';
$lang['paneldns.row.soa_email_note']        = 'Usado apenas como tag no e-mail de boas-vindas.';

// What staff should know about a server's token (TOKEN-CHECK-01)
$lang['paneldns.server_notice.refused']           = 'O PanelDNS recusou o token de API deste servidor. Ele expirou, foi revogado ou o endereço IP deste servidor do Blesta não está na lista dele. Crie um novo token no PanelDNS e informe-o aqui.';
$lang['paneldns.server_notice.failed']            = 'Não foi possível contatar o PanelDNS, ou ele não deu uma resposta utilizável, na verificação do token de API deste servidor.';
$lang['paneldns.server_notice.restricted']        = 'O token de API deste servidor está limitado a algumas zonas ou registros, portanto o módulo não pode trabalhar com ele. Crie um token sem esse limite.';
$lang['paneldns.server_notice.scopes']            = 'Faltam estas permissões ao token de API deste servidor: %1$s. Crie um novo token com elas.';
$lang['paneldns.server_notice.expires']           = 'O token de API deste servidor expira em %1$s dias. Crie um novo no PanelDNS e informe-o aqui antes disso, ou os serviços DNS deixarão de funcionar.';
$lang['paneldns.server_notice.no_default_server'] = 'O PanelDNS não tem um servidor DNS padrão definido, portanto as zonas criadas pelos clientes não ficarão no ar, a menos que o pacote indique um servidor DNS. Defina um servidor DNS padrão no PanelDNS.';

// Package options
$lang['paneldns.package_fields.zone_limit']         = 'Limite de zonas';
$lang['paneldns.package_fields.zone_limit_note']    = 'Quantas zonas o cliente pode ter. 0 usa o limite do seu próprio plano do PanelDNS.';
$lang['paneldns.package_fields.max_records']        = 'Limite de registros por zona';
$lang['paneldns.package_fields.max_records_note']   = 'Quantos registros cada zona pode ter. 0 usa o limite do seu próprio plano do PanelDNS.';
$lang['paneldns.package_fields.dns_server_id']      = 'ID do servidor DNS';
$lang['paneldns.package_fields.dns_server_id_note'] = 'Opcional. O ID do servidor DNS do PanelDNS em que as novas zonas dos clientes são criadas. Deixe em branco para usar o servidor DNS padrão definido no PanelDNS.';
$lang['paneldns.package_fields.ns1_hostname']       = 'Servidor de nomes 1';
$lang['paneldns.package_fields.ns1_hostname_note']  = 'Opcional. Os servidores de nomes informados aqui são exibidos aos clientes deste pacote no lugar dos do servidor.';
$lang['paneldns.package_fields.ns2_hostname']       = 'Servidor de nomes 2';
$lang['paneldns.package_fields.ns2_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.ns3_hostname']       = 'Servidor de nomes 3';
$lang['paneldns.package_fields.ns3_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.ns4_hostname']       = 'Servidor de nomes 4';
$lang['paneldns.package_fields.ns4_hostname_note']  = 'Opcional.';
$lang['paneldns.package_fields.soa_email']          = 'E-mail de contato de DNS';
$lang['paneldns.package_fields.soa_email_note']     = 'Opcional. Usado apenas como tag no e-mail de boas-vindas.';
$lang['paneldns.package_fields.grace_period']       = 'Período de carência (dias)';
$lang['paneldns.package_fields.grace_period_note']  = 'Por quanto tempo a conta DNS de um cliente que cancelou é mantida, suspensa, antes de ser excluída com todas as suas zonas. 0 a exclui imediatamente. Até 365.';
$lang['paneldns.package_fields.default_records'] = 'Registros padrão';
$lang['paneldns.package_fields.default_records_note'] = 'Opcional. Adicionados a cada nova zona, um por linha: nome, tipo e valor, como "www CNAME @" ou "@ A 192.0.2.10". O valor de um registro MX ou SRV começa com a sua prioridade: "@ MX 10 mail.example.com". @ é o próprio domínio, e {domain} representa o nome dele. Até %1$s.';
$lang['paneldns.package_fields.url_redirects'] = 'Redirecionamentos de URL por zona';
$lang['paneldns.package_fields.url_redirects_note'] = 'Quantos redirecionamentos de URL os clientes podem adicionar a cada zona. 0 desativa a página. O seu plano do PanelDNS deve incluir redirecionamentos de URL. Até 100.';
$lang['paneldns.package_fields.dmarc_reports'] = 'Relatórios DMARC';
$lang['paneldns.package_fields.dmarc_reports_note'] = 'Mostra aos clientes o que os servidores de e-mail relataram sobre os e-mails de cada zona. O seu plano do PanelDNS deve incluir relatórios DMARC.';
$lang['paneldns.package_fields.query_totals'] = 'Totais de consultas';
$lang['paneldns.package_fields.query_totals_note'] = 'Mostra aos clientes quantas consultas cada zona recebeu no último dia, por resposta e por tipo. Nunca mostra quem consultou. O registro de consultas deve estar ativado no PanelDNS.';
$lang['paneldns.package_fields.domain_zones'] = 'Zonas para novos domínios';
$lang['paneldns.package_fields.domain_zones_note'] = 'Adiciona uma zona quando o cliente registra ou transfere um domínio aqui. Requer o plugin PanelDNS Domains que acompanha este módulo.';
$lang['paneldns.limit_plan']                        = 'O limite do seu plano do PanelDNS';

// Service fields
$lang['paneldns.service_fields.sub_client_id']                = 'ID do subcliente do PanelDNS';
$lang['paneldns.service_fields.sub_client_email']             = 'E-mail da conta DNS';
$lang['paneldns.service_fields.sub_client_email_admin_note']  = 'Deixe em branco para usar o endereço de e-mail do cliente. Cada conta DNS precisa do seu próprio endereço, portanto informe outro se o cliente já tiver um serviço DNS.';
$lang['paneldns.service_fields.sub_client_email_client_note'] = 'Deixe em branco para usar o seu próprio endereço de e-mail. Se você já tem um serviço DNS conosco, informe outro endereço para este.';
$lang['paneldns.service_fields.grace_period_deadline']        = 'Data de exclusão';

// Tabs
$lang['paneldns.tab_client_usage']  = 'DNS';
$lang['paneldns.tab_admin_actions'] = 'PanelDNS';

// ── Client area ──────────────────────────────────────────────────────────────

// Overview
$lang['paneldns.client_usage.title']           = 'Conta DNS';
$lang['paneldns.client_usage.zones']           = 'Zonas';
$lang['paneldns.client_usage.records']         = 'Registros';
$lang['paneldns.client_usage.used_of']         = '%1$s de %2$s';
$lang['paneldns.client_usage.suspended']       = 'A sua conta DNS está suspensa. Entre em contato com o suporte.';
$lang['paneldns.client_usage.attention']       = 'Zonas que precisam de atenção';
$lang['paneldns.client_usage.portal_button']   = 'Abrir o painel de controle de DNS';
$lang['paneldns.client_usage.portal_note']     = 'Abre em uma nova janela, já conectado à sua conta.';
$lang['paneldns.client_usage.intro'] = 'Controle para onde apontam o seu site e o seu e-mail. O painel de controle de DNS tem tudo. Para uma alteração pequena, você pode usar aqui a “Edição rápida”.';
$lang['paneldns.client_usage.connect_heading'] = 'Conectar o seu domínio';
$lang['paneldns.client_usage.usage_heading'] = 'O seu uso';
$lang['paneldns.client_usage.portal_instead'] = 'Você também pode fazer a sua alteração aqui, com a “Edição rápida”.';
$lang['paneldns.client_usage.portal_instead_zone'] = 'Você também pode alterar %1$s aqui, com a “Edição rápida”.';
$lang['paneldns.client_usage.portal_again'] = 'Tentar novamente';
$lang['paneldns.client_usage.sso_unavailable'] = 'Não foi possível abrir o painel de controle de DNS. Tente novamente ou entre em contato com o suporte.';
$lang['paneldns.client_usage.sso_refused']     = 'O painel de controle de DNS não está disponível para esta conta. Entre em contato com o suporte.';
$lang['paneldns.client_usage.not_provisioned'] = 'A sua conta DNS ainda não está configurada. Entre em contato com o suporte se isso não mudar em breve.';
$lang['paneldns.client_usage.error']           = 'Não foi possível carregar a sua conta DNS. Tente novamente ou entre em contato com o suporte.';

// Navigation
$lang['paneldns.dns.nav_overview']    = 'Visão geral';
$lang['paneldns.dns.nav_zones']       = 'Edição rápida';
$lang['paneldns.dns.nav_zone_create'] = 'Adicionar zona';
$lang['paneldns.dns.nav_zone_import'] = 'Importar';

// Quick edit: a zone's pages, the nameserver steps and the record types
$lang['paneldns.dns.nameservers_link'] = 'Servidores de nomes e DNSSEC';
$lang['paneldns.dns.more'] = 'Mais';
$lang['paneldns.dns.state_short_not_live'] = 'Ainda não está no ar: não aponte o seu domínio para cá';
$lang['paneldns.dns.state_short_suspended'] = 'Esta zona está suspensa';
$lang['paneldns.dns.state_note_suspended'] = 'Esta zona está suspensa, por isso o site e o e-mail podem não funcionar. Entre em contato com o suporte.';
$lang['paneldns.dns.state_short_other'] = 'Esta zona ainda está em preparação';
$lang['paneldns.dns.state_note_other'] = 'Esta zona ainda está em preparação. Verifique novamente mais tarde ou entre em contato com o suporte.';
$lang['paneldns.dns.ns_short'] = 'Servidores de nomes deste domínio';
$lang['paneldns.dns.ns_all_steps'] = 'Ver todos os passos';
$lang['paneldns.dns.ns_step_records'] = 'Primeiro adicione os registros de que o seu site e o seu e-mail precisam. Sem eles, os dois param de funcionar quando você muda os servidores de nomes.';
$lang['paneldns.dns.ns_step_wait'] = 'Depois aguarde. A mudança pode levar até dois dias para chegar a todos.';
$lang['paneldns.dns.expiry_soon'] = 'Verifique as datas de vencimento';
$lang['paneldns.dns.priority_note'] = 'O número mais baixo é tentado primeiro, por exemplo 10.';
$lang['paneldns.dns.record_more_settings'] = 'Mais configurações';
$lang['paneldns.dns.zone_delete_submit'] = 'Excluir zona';
$lang['paneldns.dns.zone_delete_copy'] = 'Antes você pode salvar uma cópia dos registros:';
$lang['paneldns.dns.record_delete_submit'] = 'Excluir registro';
$lang['paneldns.dns.record_delete_ask'] = 'Excluir este registro? O que o utiliza, como o seu site ou e-mail, pode parar de funcionar.';
$lang['paneldns.dns.redirect_delete_submit'] = 'Excluir redirecionamento';
$lang['paneldns.dns.redirect_delete_ask'] = 'Excluir este redirecionamento? Os visitantes deste nome não serão mais redirecionados.';
$lang['paneldns.dns.zone_import_warning'] = 'Uma importação pode substituir os registros que a zona tem agora. Se o arquivo estiver errado, o site e o e-mail podem parar de funcionar. Salve antes uma cópia dos registros atuais.';
$lang['paneldns.dns.zone_import_copy'] = 'Salvar uma cópia de %1$s';
$lang['paneldns.dns.zone_import_copies'] = 'Salvar uma cópia';
$lang['paneldns.dns.zone_import_confirm'] = 'Entendo que os registros atuais desta zona podem ser substituídos.';
$lang['paneldns.dns.error_import_confirm'] = 'Marque a caixa para confirmar que os registros atuais podem ser substituídos. Nada foi alterado.';
$lang['paneldns.dns.dnssec_about'] = 'O DNSSEC permite verificar que as respostas do seu DNS são autênticas. Depois de ativá-lo, adicione os registros DS onde você registrou o seu domínio.';
$lang['paneldns.dns.type_a'] = 'Aponta um nome para um endereço IPv4, como o do seu site.';
$lang['paneldns.dns.type_aaaa'] = 'Aponta um nome para um endereço IPv6.';
$lang['paneldns.dns.type_cname'] = 'Faz um nome seguir outro, como www para o seu site.';
$lang['paneldns.dns.type_mx'] = 'Indica qual servidor recebe o seu e-mail.';
$lang['paneldns.dns.type_txt'] = 'Contém texto, como um código que prova que o domínio é seu ou configurações de e-mail.';
$lang['paneldns.dns.type_ns'] = 'Entrega uma parte do domínio a outros servidores de nomes.';
$lang['paneldns.dns.type_srv'] = 'Indica aos aplicativos onde encontrar um serviço, como chat ou chamadas.';
$lang['paneldns.dns.type_caa'] = 'Indica quem pode emitir certificados de segurança para o domínio.';
$lang['paneldns.dns.type_ptr'] = 'Associa um endereço a um nome.';
$lang['paneldns.dns.type_tlsa'] = 'Vincula um certificado a um serviço.';
$lang['paneldns.dns.type_sshfp'] = 'Publica a impressão digital da chave de um servidor SSH.';
$lang['paneldns.dns.type_https'] = 'Indica aos navegadores como se conectar a um site.';
$lang['paneldns.dns.type_naptr'] = 'Reescreve nomes para serviços de telefone e mensagens.';

// Zone states
$lang['paneldns.dns.state_active']    = 'Ativa';
$lang['paneldns.dns.state_not_live']  = 'Ainda não está no ar';
$lang['paneldns.dns.state_suspended'] = 'Suspensa';
$lang['paneldns.dns.state_other']     = 'Em preparação';

// Zone list
$lang['paneldns.dns.zones_heading']       = 'Suas zonas DNS';
$lang['paneldns.dns.zones_col_name']      = 'Zona';
$lang['paneldns.dns.zones_col_status']    = 'Status';
$lang['paneldns.dns.zones_col_actions']   = 'Ações';
$lang['paneldns.dns.zones_count']         = 'Zonas: %1$s';
$lang['paneldns.dns.zones_count_of']      = 'Zonas: %1$s de %2$s';
$lang['paneldns.dns.zones_empty']         = 'Você ainda não tem zonas.';
$lang['paneldns.dns.zone_manage_button']  = 'Registros';
$lang['paneldns.dns.zone_export_button']  = 'Exportar';
$lang['paneldns.dns.zone_portal_button']  = 'Abrir no painel de controle de DNS';
$lang['paneldns.dns.zone_import_button']  = 'Importar';
$lang['paneldns.dns.zone_delete_button']  = 'Excluir';
$lang['paneldns.dns.zone_delete_confirm'] = 'Excluir a zona %1$s e todos os seus registros? Isso não pode ser desfeito.';

// Zone create form
$lang['paneldns.dns.zone_create_heading']    = 'Adicionar uma zona';
$lang['paneldns.dns.zone_create_name_label'] = 'Nome de domínio';
$lang['paneldns.dns.zone_create_name_note']  = 'Por exemplo, example.com.';
$lang['paneldns.dns.zone_create_submit']     = 'Adicionar zona';
$lang['paneldns.dns.cancel']                 = 'Cancelar';

// Zone import form
$lang['paneldns.dns.zone_import_heading']     = 'Importar um arquivo de zona';
$lang['paneldns.dns.zone_import_zone_label']  = 'Zona';
$lang['paneldns.dns.zone_import_zone_choose'] = 'Escolha uma zona';
$lang['paneldns.dns.zone_import_no_zones']    = 'Primeiro adicione uma zona e depois importe os registros dela.';
$lang['paneldns.dns.zone_import_bind_label']  = 'Texto do arquivo de zona';
$lang['paneldns.dns.zone_import_bind_note']   = 'Cole um arquivo de zona no formato BIND, com até %1$s caracteres.';
$lang['paneldns.dns.zone_import_submit']      = 'Importar registros';

// Records page
$lang['paneldns.dns.records_back_to_zones'] = 'Voltar às zonas';
$lang['paneldns.dns.records_col_name']      = 'Nome';
$lang['paneldns.dns.records_col_type']      = 'Tipo';
$lang['paneldns.dns.records_col_content']   = 'Valor';
$lang['paneldns.dns.records_col_ttl']       = 'TTL';
$lang['paneldns.dns.records_col_priority']  = 'Prioridade';
$lang['paneldns.dns.records_col_actions']   = 'Ações';
$lang['paneldns.dns.records_empty']         = 'Esta zona não tem registros.';
$lang['paneldns.dns.records_no_match'] = 'Nenhum registro corresponde.';
$lang['paneldns.dns.records_search_label'] = 'Buscar em nomes e valores';
$lang['paneldns.dns.records_search_all'] = 'Todos os tipos';
$lang['paneldns.dns.records_search_button'] = 'Buscar';
$lang['paneldns.dns.records_search_clear'] = 'Mostrar todos';
$lang['paneldns.dns.records_search_count'] = '%1$s de %2$s registros';
$lang['paneldns.dns.record_add_heading']    = 'Adicionar um registro';
$lang['paneldns.dns.record_edit_heading']   = 'Editar registro';
$lang['paneldns.dns.record_add_submit']     = 'Adicionar registro';
$lang['paneldns.dns.record_edit_button']    = 'Editar';
$lang['paneldns.dns.record_delete_button']  = 'Excluir';
$lang['paneldns.dns.record_save_button']    = 'Salvar registro';
$lang['paneldns.dns.record_locked_soa']       = 'Este registro é gerenciado para você e não pode ser alterado.';
$lang['paneldns.dns.record_locked_protected'] = 'Este registro está protegido. Entre em contato com o suporte para alterá-lo.';
$lang['paneldns.dns.record_locked_type']      = 'Registros deste tipo não podem ser alterados aqui. Entre em contato com o suporte.';

// Record form
$lang['paneldns.dns.record_name_label']     = 'Nome';
$lang['paneldns.dns.record_name_note']      = '@ é o próprio domínio. Para www.example.com, digite www.';
$lang['paneldns.dns.record_type_label']     = 'Tipo';
$lang['paneldns.dns.record_ttl_label']      = 'TTL (segundos)';
$lang['paneldns.dns.record_ttl_note']       = 'De %1$s a %2$s. 3600 é uma hora.';
$lang['paneldns.dns.record_type_choose'] = 'Escolha o tipo do registro:';
$lang['paneldns.dns.type_alias'] = 'Um registro ALIAS aponta o seu próprio domínio para outro nome de host, como um fornecido por um serviço de hospedagem web.';
$lang['paneldns.dns.field_optional'] = '(opcional)';
$lang['paneldns.dns.field_ipv4'] = 'Endereço IPv4';
$lang['paneldns.dns.field_ipv6'] = 'Endereço IPv6';
$lang['paneldns.dns.field_target'] = 'Aponta para';
$lang['paneldns.dns.field_mail_server'] = 'Servidor de e-mail';
$lang['paneldns.dns.field_text'] = 'Texto';
$lang['paneldns.dns.field_nameserver'] = 'Servidor de nomes';
$lang['paneldns.dns.field_value'] = 'Valor';
$lang['paneldns.dns.field_priority'] = 'Prioridade';
$lang['paneldns.dns.field_weight'] = 'Peso';
$lang['paneldns.dns.field_port'] = 'Porta';
$lang['paneldns.dns.field_caa_flags'] = 'Sinalizadores';
$lang['paneldns.dns.field_caa_tag'] = 'Tag';
$lang['paneldns.dns.field_caa_value'] = 'Autoridade certificadora ou endereço';
$lang['paneldns.dns.field_tlsa_usage'] = 'Uso';
$lang['paneldns.dns.field_tlsa_selector'] = 'Seletor';
$lang['paneldns.dns.field_tlsa_matching'] = 'Tipo de correspondência';
$lang['paneldns.dns.field_tlsa_data'] = 'Dados do certificado (hexadecimal)';
$lang['paneldns.dns.field_sshfp_algorithm'] = 'Tipo de chave';
$lang['paneldns.dns.field_sshfp_digest'] = 'Tipo de impressão digital';
$lang['paneldns.dns.field_sshfp_data'] = 'Impressão digital (hexadecimal)';
$lang['paneldns.dns.field_https_params'] = 'Parâmetros';
$lang['paneldns.dns.field_naptr_order'] = 'Ordem';
$lang['paneldns.dns.field_naptr_preference'] = 'Preferência';
$lang['paneldns.dns.field_naptr_flags'] = 'Sinalizadores';
$lang['paneldns.dns.field_naptr_service'] = 'Serviço';
$lang['paneldns.dns.field_naptr_regexp'] = 'Expressão regular';
$lang['paneldns.dns.field_naptr_replacement'] = 'Substituição';

// Nameservers
$lang['paneldns.dns.ns_card_intro']   = 'Onde você registrou o seu domínio, defina estes servidores de nomes:';
$lang['paneldns.dns.ns_card_none']    = 'Os servidores de nomes ainda não são conhecidos. Verifique novamente mais tarde ou entre em contato com o suporte.';
$lang['paneldns.dns.state_note_not_live']   = 'Esta zona está salva, mas ainda não está no ar. Entre em contato com o suporte e não aponte o seu domínio para cá até que ela esteja.';

// DNSSEC
$lang['paneldns.dns.dnssec_heading']         = 'DNSSEC';
$lang['paneldns.dns.dnssec_status_enabled']  = 'Ativado';
$lang['paneldns.dns.dnssec_status_disabled'] = 'Desativado';
$lang['paneldns.dns.dnssec_status_pending']  = 'Sendo desativado';
$lang['paneldns.dns.dnssec_pending_note']    = 'A zona continua assinada até que os registros DS desapareçam. Remova-os onde você registrou o seu domínio, se ainda não o fez.';
$lang['paneldns.dns.dnssec_ds_intro']        = 'Adicione estes registros DS onde você registrou o seu domínio:';
$lang['paneldns.dns.dnssec_ds_none']         = 'Os registros DS ainda não estão prontos. Verifique novamente mais tarde.';
$lang['paneldns.dns.dnssec_enable_button']   = 'Ativar DNSSEC';
$lang['paneldns.dns.dnssec_disable_button']  = 'Desativar DNSSEC';
$lang['paneldns.dns.dnssec_disable_confirm'] = 'Você removeu os registros DS onde registrou o seu domínio e esperou um dia? Se eles ainda estiverem lá quando o DNSSEC for desativado, o seu domínio deixará de funcionar. Desativar o DNSSEC agora?';
$lang['paneldns.dns.dnssec_unavailable']     = 'O DNSSEC não está disponível para esta zona.';
$lang['paneldns.dns.dnssec_check_button'] = 'Verificar registros DS';
$lang['paneldns.dns.dnssec_check_matches'] = 'Os registros DS na entidade de registro correspondem a esta zona. Nada mais é necessário.';
$lang['paneldns.dns.dnssec_check_mismatch'] = 'Os registros DS na entidade de registro não correspondem a esta zona. Substitua-os pelos listados abaixo onde você registrou o seu domínio, ou o domínio pode deixar de funcionar.';
$lang['paneldns.dns.dnssec_check_no_ds'] = 'A entidade de registro ainda não tem registros DS para este domínio. Adicione os listados abaixo onde você registrou o seu domínio. Pode levar um dia até que apareçam.';
$lang['paneldns.dns.dnssec_check_still_there'] = 'Os registros DS ainda estão na entidade de registro. Remova-os onde você registrou o seu domínio.';
$lang['paneldns.dns.dnssec_check_gone'] = 'Os registros DS desapareceram. O DNSSEC será desativado em breve.';
$lang['paneldns.dns.dnssec_check_unknown'] = 'Não foi possível verificar a entidade de registro. Tente novamente mais tarde.';

// Expiry dates
$lang['paneldns.dns.expiry_heading'] = 'Datas de expiração';
$lang['paneldns.dns.expiry_registration'] = 'Domínio %1$s:';
$lang['paneldns.dns.expiry_certificate'] = 'Certificado de %1$s:';
$lang['paneldns.dns.expiry_status_date'] = 'expira em %1$s (dias restantes: %2$s)';
$lang['paneldns.dns.expiry_status_expired'] = 'expirou em %1$s';
$lang['paneldns.dns.expiry_status_mismatch'] = 'o certificado é para outro nome';
$lang['paneldns.dns.expiry_status_pending'] = 'ainda não verificado';
$lang['paneldns.dns.expiry_status_unknown'] = 'a data não é conhecida';

// URL redirects
$lang['paneldns.dns.redirects_link'] = 'Redirecionamentos de URL';
$lang['paneldns.dns.redirects_intro'] = 'Envie os visitantes de um nome desta zona para outro endereço web. Os registros DNS desse nome são definidos para você e substituem os registros A, AAAA ou CNAME que ele tiver.';
$lang['paneldns.dns.redirects_count'] = 'Redirecionamentos: %1$s de %2$s';
$lang['paneldns.dns.redirects_unavailable'] = 'Os redirecionamentos de URL não estão disponíveis para esta zona.';
$lang['paneldns.dns.redirects_col_from'] = 'De';
$lang['paneldns.dns.redirects_col_to'] = 'Para';
$lang['paneldns.dns.redirect_off'] = '(desativado)';
$lang['paneldns.dns.redirect_parked'] = 'Este nome tem uma página de estacionamento. Entre em contato com o suporte para alterá-la.';
$lang['paneldns.dns.redirect_add_heading'] = 'Adicionar um redirecionamento';
$lang['paneldns.dns.redirect_edit_heading'] = 'Editar redirecionamento';
$lang['paneldns.dns.redirect_editing'] = 'Os visitantes de %1$s vão para:';
$lang['paneldns.dns.redirect_host_label'] = 'Nome';
$lang['paneldns.dns.redirect_target_label'] = 'Enviar visitantes para';
$lang['paneldns.dns.redirect_target_note'] = 'Um endereço web completo, como https://www.example.com/shop.';
$lang['paneldns.dns.redirect_code_label'] = 'Modalidade';
$lang['paneldns.dns.redirect_code_301'] = 'Permanente (301)';
$lang['paneldns.dns.redirect_code_302'] = 'Temporário (302)';
$lang['paneldns.dns.redirect_code_307'] = 'Temporário, os formulários continuam funcionando (307)';
$lang['paneldns.dns.redirect_code_308'] = 'Permanente, os formulários continuam funcionando (308)';
$lang['paneldns.dns.redirect_keep_path'] = 'Acrescentar o caminho pedido pelo visitante';
$lang['paneldns.dns.redirect_keep_query'] = 'Acrescentar a parte depois do ponto de interrogação';
$lang['paneldns.dns.redirect_enabled'] = 'O redirecionamento está ativado';
$lang['paneldns.dns.redirect_add_button'] = 'Adicionar redirecionamento';
$lang['paneldns.dns.redirect_save_button'] = 'Salvar redirecionamento';

// DMARC reports
$lang['paneldns.dns.dmarc_link'] = 'Relatórios DMARC';
$lang['paneldns.dns.dmarc_intro'] = 'O que os servidores de e-mail de destino relataram sobre os e-mails enviados deste domínio nos últimos 30 dias.';
$lang['paneldns.dns.dmarc_unavailable'] = 'Os relatórios DMARC não estão disponíveis para esta zona.';
$lang['paneldns.dns.dmarc_empty'] = 'Não há relatórios dos últimos 30 dias.';
$lang['paneldns.dns.dmarc_reports'] = 'Relatórios';
$lang['paneldns.dns.dmarc_messages'] = 'Mensagens';
$lang['paneldns.dns.dmarc_pass'] = 'Aprovadas';
$lang['paneldns.dns.dmarc_fail'] = 'Reprovadas';
$lang['paneldns.dns.dmarc_quarantine'] = 'Enviadas para o spam';
$lang['paneldns.dns.dmarc_reject'] = 'Rejeitadas';
$lang['paneldns.dns.dmarc_sources'] = 'Servidores que mais enviaram';
$lang['paneldns.dns.dmarc_sources_note'] = 'Um servidor que você não conhece, com muitas mensagens não aprovadas, pode estar enviando e-mails em seu nome.';
$lang['paneldns.dns.dmarc_col_server'] = 'Servidor';

// Query totals
$lang['paneldns.dns.queries_link'] = 'Consultas';
$lang['paneldns.dns.queries_intro'] = 'Quantas vezes esta zona foi consultada nas últimas %1$s horas.';
$lang['paneldns.dns.queries_unavailable'] = 'Os totais de consultas não estão disponíveis para esta zona.';
$lang['paneldns.dns.queries_queries'] = 'Consultas';
$lang['paneldns.dns.queries_nxdomain'] = 'Nomes que não existem';
$lang['paneldns.dns.queries_servfail'] = 'Erros do servidor';
$lang['paneldns.dns.queries_refused'] = 'Recusadas';
$lang['paneldns.dns.queries_types'] = 'Por tipo de registro';

// Results
$lang['paneldns.dns.flash_zone_created']          = 'Zona %1$s adicionada.';
$lang['paneldns.dns.flash_zone_created_not_live'] = 'A zona %1$s está salva, mas ainda não está no ar. Entre em contato com o suporte para que concluam a configuração.';
$lang['paneldns.dns.flash_zone_created_partly']   = 'Zona %1$s adicionada, mas faltam alguns dos seus registros padrão. Verifique os registros abaixo.';
$lang['paneldns.dns.flash_zone_deleted']          = 'Zona excluída.';
$lang['paneldns.dns.flash_zone_deleted_pending']  = 'Zona excluída. Pode levar até um dia para que ela deixe de responder.';
$lang['paneldns.dns.flash_zone_imported']         = 'Arquivo de zona importado.';
$lang['paneldns.dns.flash_record_added']          = 'Registro adicionado.';
$lang['paneldns.dns.flash_record_updated']        = 'Registro salvo.';
$lang['paneldns.dns.flash_record_deleted']        = 'Registro excluído.';
$lang['paneldns.dns.flash_pending_approval']      = 'A sua alteração foi enviada para aprovação. Ela ainda não está no ar.';
$lang['paneldns.dns.flash_dnssec_enabled']        = 'O DNSSEC está ativado. Adicione os registros DS abaixo onde você registrou o seu domínio.';
$lang['paneldns.dns.flash_dnssec_disabled']       = 'O DNSSEC está desativado.';
$lang['paneldns.dns.flash_dnssec_disable_pending'] = 'O DNSSEC está sendo desativado. A zona continua assinada até que os registros DS desapareçam, para que nada pare de funcionar.';
$lang['paneldns.dns.flash_redirect_added'] = 'Redirecionamento adicionado.';
$lang['paneldns.dns.flash_redirect_updated'] = 'Redirecionamento salvo.';
$lang['paneldns.dns.flash_redirect_deleted'] = 'Redirecionamento excluído.';
$lang['paneldns.dns.flash_redirect_records'] = 'O redirecionamento está salvo, mas nem todos os seus registros DNS puderam ser alterados. Verifique os registros desta zona ou entre em contato com o suporte.';

// Failures: each is followed by a reason, or by one of the four after them
$lang['paneldns.dns.flash_error_zone_create_failed']    = 'A zona não foi adicionada.';
$lang['paneldns.dns.flash_error_zone_delete_failed']    = 'A zona não foi excluída.';
$lang['paneldns.dns.flash_error_import_failed']         = 'O arquivo de zona não foi importado.';
$lang['paneldns.dns.flash_error_record_add_failed']     = 'O registro não foi adicionado.';
$lang['paneldns.dns.flash_error_record_update_failed']  = 'O registro não foi salvo.';
$lang['paneldns.dns.flash_error_record_delete_failed']  = 'O registro não foi excluído.';
$lang['paneldns.dns.flash_error_dnssec_enable_failed']  = 'O DNSSEC não foi ativado.';
$lang['paneldns.dns.flash_error_dnssec_disable_failed'] = 'O DNSSEC não foi desativado.';
$lang['paneldns.dns.flash_error_dnssec_check_failed'] = 'A entidade de registro não foi verificada.';
$lang['paneldns.dns.flash_error_redirect_add_failed'] = 'O redirecionamento não foi adicionado.';
$lang['paneldns.dns.flash_error_redirect_update_failed'] = 'O redirecionamento não foi salvo.';
$lang['paneldns.dns.flash_error_redirect_delete_failed'] = 'O redirecionamento não foi excluído.';
$lang['paneldns.dns.error_support']    = 'Tente novamente ou entre em contato com o suporte.';
$lang['paneldns.dns.error_limit']      = 'Um limite da sua conta DNS foi atingido. Entre em contato com o suporte.';
$lang['paneldns.dns.error_rate_limit'] = 'Muitas solicitações. Espere um minuto e tente novamente.';
$lang['paneldns.dns.error_csrf']       = 'Esta página expirou, portanto nada foi alterado. Volte, recarregue a página e tente novamente.';

$lang['paneldns.dns.flash_error_zone_not_found']   = 'Não foi possível encontrar ou carregar essa zona. Tente novamente.';
$lang['paneldns.dns.flash_error_record_not_found'] = 'Não foi possível encontrar ou carregar esse registro. Tente novamente.';
$lang['paneldns.dns.flash_error_export_failed']    = 'Não foi possível exportar a zona. Tente novamente ou entre em contato com o suporte.';
$lang['paneldns.dns.flash_error_load_zones']       = 'Não foi possível carregar as suas zonas. Tente novamente ou entre em contato com o suporte.';
$lang['paneldns.dns.flash_error_load_records']     = 'Não foi possível carregar os registros. Tente novamente ou entre em contato com o suporte.';

// Form checks
$lang['paneldns.dns.error_zone_name_required']     = 'Digite um nome de domínio.';
$lang['paneldns.dns.error_zone_name_invalid']      = 'Esse nome de domínio não é válido.';
$lang['paneldns.dns.error_zone_id_required']       = 'Escolha uma das suas zonas.';
$lang['paneldns.dns.error_bind_text_required']     = 'Cole o texto de um arquivo de zona.';
$lang['paneldns.dns.error_bind_text_too_large']    = 'O arquivo de zona é longo demais. Ele pode ter até %1$s caracteres.';
$lang['paneldns.dns.error_record_type_invalid']    = 'Escolha um tipo de registro da lista.';
$lang['paneldns.dns.error_record_name_invalid']    = 'O nome do registro não é válido. Ele pode ter até 253 caracteres.';
$lang['paneldns.dns.error_record_content_invalid'] = 'Digite o valor do registro em uma única linha, com até 4096 caracteres.';
$lang['paneldns.dns.error_record_ttl']             = 'O TTL deve ser um número inteiro de %1$s a %2$s.';
$lang['paneldns.dns.error_record_priority']        = 'A prioridade deve ser um número inteiro de 0 a 65535. Um registro MX precisa de uma.';
$lang['paneldns.dns.error_record_ipv4'] = 'Digite um endereço IPv4, como 192.0.2.10.';
$lang['paneldns.dns.error_record_ipv6'] = 'Digite um endereço IPv6, como 2001:db8::10.';
$lang['paneldns.dns.error_record_host'] = 'Digite um nome de host, como www.example.com, e não um endereço IP.';
$lang['paneldns.dns.error_record_parts'] = 'Uma parte do registro está faltando ou não é válida. Verifique cada campo.';
$lang['paneldns.dns.error_alias'] = 'Um nome pode ter um único registro ALIAS, sem nenhum registro A, AAAA ou CNAME ao lado, e somente enquanto o DNSSEC estiver desativado. Se já for assim, entre em contato com o suporte.';
$lang['paneldns.dns.error_redirect_host'] = 'Digite um nome desta zona. Ele só pode ter letras, dígitos e hifens.';
$lang['paneldns.dns.error_redirect_target'] = 'Digite um endereço web completo que comece com https:// ou http://, com até %1$s caracteres.';
$lang['paneldns.dns.error_redirect_loop'] = 'O redirecionamento voltaria ao mesmo nome.';
$lang['paneldns.dns.error_redirect_code'] = 'Escolha uma modalidade da lista.';
$lang['paneldns.dns.error_redirect_limit'] = 'Você usou todos os redirecionamentos desta zona (%1$s). Entre em contato com o suporte para ter mais.';
$lang['paneldns.dns.error_redirect_not_here'] = 'Não é possível adicionar a esta zona um redirecionamento para esse nome. Entre em contato com o suporte.';
$lang['paneldns.dns.error_redirect_not_found'] = 'Não foi possível encontrar ou carregar esse redirecionamento. Tente novamente.';
$lang['paneldns.dns.error_quota_exceeded']         = 'Você usou todas as suas zonas (%1$s de %2$s). Entre em contato com o suporte para ter mais.';

// ── Admin service tab ────────────────────────────────────────────────────────

$lang['paneldns.admin_actions.not_provisioned']   = 'Este serviço ainda não tem um subcliente do PanelDNS. Ative o serviço para criar um ou vincule um existente abaixo.';
$lang['paneldns.admin_actions.title']             = 'Subcliente do PanelDNS';
$lang['paneldns.admin_actions.field_id']          = 'ID do subcliente';
$lang['paneldns.admin_actions.field_name']        = 'Nome';
$lang['paneldns.admin_actions.field_email']       = 'E-mail';
$lang['paneldns.admin_actions.field_status']      = 'Status';
$lang['paneldns.admin_actions.field_zones']       = 'Zonas';
$lang['paneldns.admin_actions.field_records']     = 'Registros em todas as zonas';
$lang['paneldns.admin_actions.field_max_records'] = 'Limite de registros por zona';
$lang['paneldns.admin_actions.used_of']           = '%1$s de %2$s';
$lang['paneldns.admin_actions.zones_heading']     = 'Zonas (%1$s)';
$lang['paneldns.admin_actions.zones_first']       = 'Zonas (primeiras %1$s de %2$s)';
$lang['paneldns.admin_actions.zones_empty']       = 'Este subcliente não tem zonas.';
$lang['paneldns.admin_actions.view_in_paneldns']  = 'Abrir no PanelDNS';
$lang['paneldns.admin_actions.error']             = 'Não foi possível carregar o subcliente.';
$lang['paneldns.admin_actions.zones_error']       = 'Não foi possível carregar as zonas.';
$lang['paneldns.admin_actions.not_live']          = 'Zonas que não estão em nenhum servidor DNS e, portanto, não estão no ar: %1$s. No PanelDNS, defina um servidor DNS padrão e depois mova estas zonas para um servidor DNS.';
$lang['paneldns.admin_actions.not_found']         = 'A verificação diária de status não encontrou este subcliente no PanelDNS em %1$s. O serviço não foi alterado. Se o subcliente foi excluído de propósito, cancele o serviço; caso contrário, verifique o ID do subcliente.';
$lang['paneldns.admin_actions.deadline']          = 'Este subcliente será excluído, com todas as suas zonas, em %1$s. Restaure o serviço para impedir isso.';
$lang['paneldns.admin_actions.no_welcome']        = 'Este pacote não tem e-mail de boas-vindas, portanto os seus clientes não são informados de como usar o serviço DNS. Adicione um ao pacote; o README do módulo tem um texto para colar.';
// Comments on records (RECORD-NOTE-01)
$lang['paneldns.admin_actions.notes_link'] = 'Comentários';
$lang['paneldns.admin_actions.notes_back'] = 'Voltar ao subcliente';
$lang['paneldns.admin_actions.notes_heading'] = 'Comentários dos registros de %1$s';
$lang['paneldns.admin_actions.notes_intro'] = 'Os comentários não são mostrados aos clientes no Blesta, mas um cliente que entra no painel de controle de DNS pode lê-los lá. Não escreva nada confidencial.';
$lang['paneldns.admin_actions.notes_col'] = 'Comentário';
$lang['paneldns.admin_actions.notes_label'] = 'Comentário em %1$s %2$s';
$lang['paneldns.admin_actions.notes_save'] = 'Salvar comentário';
$lang['paneldns.admin_actions.notes_saved'] = 'Comentário salvo.';
$lang['paneldns.admin_actions.notes_unavailable'] = 'Este PanelDNS ainda não tem comentários em registros.';
$lang['paneldns.admin_actions.notes_no_zone'] = 'Essa zona não é deste serviço ou não pôde ser carregada.';
$lang['paneldns.admin_actions.notes_no_record'] = 'Esse registro não pôde ser carregado ou não pode ter um comentário.';
$lang['paneldns.admin_actions.notes_too_long'] = 'O comentário deve ser texto simples com até %1$s caracteres.';
$lang['paneldns.admin_actions.notes_load_error'] = 'Não foi possível carregar os registros.';
$lang['paneldns.admin_actions.notes_save_error'] = 'O comentário não foi salvo.';

// Link an existing sub-client (SEC-LINK-03) — admin tab, unlinked services only
$lang['paneldns.admin_actions.link_heading']         = 'Vincular um subcliente existente do PanelDNS';
$lang['paneldns.admin_actions.link_intro']           = 'Associe a este serviço um subcliente que já existe na sua conta do PanelDNS, pelo ID dele (o número no fim do endereço do subcliente no PanelDNS). O cliente poderá gerenciar as zonas dele e entrar nele, portanto confirme antes que ele é mesmo desse cliente. O módulo nunca vincula pelo endereço de e-mail.';
$lang['paneldns.admin_actions.link_field_id']        = 'ID do subcliente do PanelDNS';
$lang['paneldns.admin_actions.link_confirm']         = 'Confirmei que este subcliente pertence ao cliente deste serviço.';
$lang['paneldns.admin_actions.link_button']          = 'Vincular subcliente';
$lang['paneldns.admin_actions.link_success']         = 'Subcliente vinculado a este serviço.';
$lang['paneldns.admin_actions.link_error_id']        = 'Informe o ID numérico do subcliente do PanelDNS.';
$lang['paneldns.admin_actions.link_error_confirm']   = 'Marque a caixa de confirmação para vincular este subcliente.';
$lang['paneldns.admin_actions.link_error_not_found'] = 'Não existe nenhum subcliente com esse ID nesta conta do PanelDNS.';
$lang['paneldns.admin_actions.link_error_in_use']    = 'Esse subcliente já está vinculado ao serviço %1$s do Blesta. Um subcliente não pode ser vinculado a dois serviços.';
$lang['paneldns.admin_actions.link_error_lookup']    = 'Não foi possível verificar o subcliente, portanto ele não foi vinculado. Consulte o log do módulo e tente novamente.';
$lang['paneldns.admin_actions.link_error_store']     = 'O subcliente foi verificado, mas não foi possível salvá-lo neste serviço. Consulte o log do módulo.';

$lang['paneldns.uncancel.recreated'] = 'O subcliente antigo do PanelDNS já havia sido excluído, portanto um novo, vazio, foi criado. As zonas dele precisam ser adicionadas novamente.';

// ── Errors for staff ─────────────────────────────────────────────────────────

// The reason that follows one of the errors below
$lang['paneldns.staff_error.unreachable'] = 'Não foi possível contatar o PanelDNS. Verifique a URL base do servidor e consulte o log do módulo.';
$lang['paneldns.staff_error.token']       = 'O PanelDNS recusou o token de API (HTTP 401). Informe um novo no servidor.';
$lang['paneldns.staff_error.forbidden']   = 'O PanelDNS recusou a solicitação (HTTP 403): %1$s. Verifique as permissões do token de API e o seu plano do PanelDNS.';
$lang['paneldns.staff_error.answer']      = 'O PanelDNS respondeu HTTP %1$s: %2$s';

$lang['paneldns.!error.name.empty']                = 'Informe um nome para este servidor.';
$lang['paneldns.!error.base_url.format']           = 'A URL base deve ser um endereço https://, como https://app.paneldns.com.';
$lang['paneldns.!error.base_url.not_found']        = 'O nome do host na URL base não foi encontrado.';
$lang['paneldns.!error.base_url.not_public']       = 'O nome do host na URL base aponta para um endereço privado ou reservado. Ele deve ser público.';
$lang['paneldns.!error.base_url.no_answer']        = 'Não houve uma resposta utilizável do PanelDNS nessa URL base. Verifique o endereço e se este servidor consegue fazer conexões HTTPS.';
$lang['paneldns.!error.api_token.empty']           = 'Informe o token de API.';
$lang['paneldns.!error.api_token.address_changed'] = 'Informe o token de API novamente: a URL base mudou, e o token armazenado vale apenas para o endereço antigo.';
$lang['paneldns.!error.api_token.refused']         = 'O PanelDNS recusou este token de API. Ele pode ter sido digitado errado, ter expirado ou sido revogado, ou o endereço IP deste servidor do Blesta pode não estar na lista dele.';
$lang['paneldns.!error.api_token.restricted']      = 'Este token de API está limitado a algumas zonas ou registros. O módulo precisa de um sem esse limite.';
$lang['paneldns.!error.api_token.scopes']          = 'Faltam estas permissões a este token de API: %1$s. Crie no PanelDNS um token com elas.';
$lang['paneldns.!error.nameserver.format']         = 'O servidor de nomes %1$s deve ser um nome de host, como ns1.example.com, ou ficar em branco.';
$lang['paneldns.!error.soa_email.format']          = 'O e-mail de contato de DNS deve ser um endereço de e-mail válido ou ficar em branco.';
$lang['paneldns.!error.zone_limit.format']         = 'O limite de zonas deve ser um número inteiro de 0 a %1$s.';
$lang['paneldns.!error.max_records.format']        = 'O limite de registros deve ser um número inteiro de 0 a %1$s.';
$lang['paneldns.!error.dns_server_id.format']      = 'O ID do servidor DNS deve ser um número inteiro ou ficar em branco.';
$lang['paneldns.!error.grace_period.format']       = 'O período de carência deve ser um número inteiro de dias de 0 a 365.';
$lang['paneldns.!error.url_redirects.format'] = 'O número de redirecionamentos de URL deve ser um número inteiro de 0 a 100.';
$lang['paneldns.!error.default_records.too_many'] = 'Um pacote pode ter até %1$s registros padrão.';
$lang['paneldns.!error.default_records.line'] = 'Registros padrão, linha %1$s: %2$s';
$lang['paneldns.!error.sub_client_email.format']   = 'O e-mail da conta DNS não é um endereço de e-mail válido.';
$lang['paneldns.!error.cron.add']                  = 'Não foi possível adicionar a tarefa agendada "%1$s".';
$lang['paneldns.!error.module_row.missing']        = 'Este serviço não tem servidor PanelDNS. Adicione um nas configurações do módulo.';
$lang['paneldns.!error.service.not_linked']        = 'Este serviço não tem subcliente do PanelDNS. Vincule um na aba PanelDNS do serviço ou repita isto sem o módulo.';
$lang['paneldns.!error.suspend']                   = 'O subcliente não foi suspenso.';
$lang['paneldns.!error.unsuspend']                 = 'O subcliente não foi reativado.';
$lang['paneldns.!error.uncancel']                  = 'O subcliente não foi restaurado.';
$lang['paneldns.!error.change_package']            = 'Os limites do subcliente não foram alterados.';
$lang['paneldns.!error.cancel.delete']             = 'O subcliente não foi excluído.';
$lang['paneldns.!error.cancel.suspend']            = 'Não foi possível suspender o subcliente durante o período de carência, portanto o serviço não foi cancelado.';
$lang['paneldns.!error.cancel.lookup']             = 'O módulo não conseguiu verificar se outro serviço usa este subcliente, portanto nada foi excluído. Consulte o log do módulo e tente novamente.';

// Sub-client create failures (SEC-LINK-02). Provisioning stops; nothing is retried.
$lang['paneldns.!error.create.failed']                  = 'O subcliente do PanelDNS não foi criado.';
$lang['paneldns.!error.create.no_id']                   = 'O PanelDNS não informou um ID para o novo subcliente. Verifique no PanelDNS se ele foi criado e depois vincule-o na aba PanelDNS do serviço.';
$lang['paneldns.!error.create.account_email_exists']    = 'Uma conta do PanelDNS já usa %1$s. Uma conta existente nunca é associada automaticamente a um serviço. Edite o serviço e informe outro e-mail para a conta DNS. Se você confirmou que a conta pertence a este cliente, vincule-a na aba PanelDNS do serviço.';
$lang['paneldns.!error.create.sub_client_email_exists'] = 'Um subcliente da sua conta do PanelDNS já usa %1$s, por exemplo porque este cliente tem outro serviço DNS. Um subcliente existente nunca é associado automaticamente a um serviço. Edite o serviço e informe outro e-mail para a conta DNS. Se você confirmou que esse subcliente pertence a este cliente e que nenhum outro serviço o usa, vincule-o na aba PanelDNS do serviço.';
