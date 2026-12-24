<?php
/**
 * The welcome email Blesta fills in on a new package (Module::getEmailTemplate()).
 * https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
 *
 * It is sent to customers, so it does not name PanelDNS. It gives no sign-in link either:
 * those work once, for a minute. The customer opens the service in the client area.
 */
Configure::set('Paneldns.email_templates', [
    'en_us' => [
        'lang' => 'en_us',
        'text' => 'Your DNS service is ready.

To manage your zones and records, log in to our client area, open this service and choose the DNS tab.

Your nameservers: {service.nameservers}

After you add a zone, its page in the DNS tab shows the nameservers to set where you registered your domain.

Your DNS account email: {service.sub_client_email}',
        'html' => '<p>Your DNS service is ready.</p>
<p>To manage your zones and records, log in to our client area, open this service and choose the DNS tab.</p>
<p>Your nameservers: {service.nameservers}</p>
<p>After you add a zone, its page in the DNS tab shows the nameservers to set where you registered your domain.</p>
<p>Your DNS account email: {service.sub_client_email}</p>',
    ],
    'es_es' => [
        'lang' => 'es_es',
        'text' => 'Su servicio DNS está listo.

Para gestionar sus zonas y registros, inicie sesión en nuestra área de clientes, abra este servicio y elija la pestaña DNS.

Sus servidores de nombres: {service.nameservers}

Después de añadir una zona, su página en la pestaña DNS muestra los servidores de nombres que debe poner donde registró su dominio.

Correo de su cuenta DNS: {service.sub_client_email}',
        'html' => '<p>Su servicio DNS está listo.</p>
<p>Para gestionar sus zonas y registros, inicie sesión en nuestra área de clientes, abra este servicio y elija la pestaña DNS.</p>
<p>Sus servidores de nombres: {service.nameservers}</p>
<p>Después de añadir una zona, su página en la pestaña DNS muestra los servidores de nombres que debe poner donde registró su dominio.</p>
<p>Correo de su cuenta DNS: {service.sub_client_email}</p>',
    ],
    'fr_fr' => [
        'lang' => 'fr_fr',
        'text' => 'Votre service DNS est prêt.

Pour gérer vos zones et vos enregistrements, connectez-vous à notre espace client, ouvrez ce service et choisissez l\'onglet DNS.

Vos serveurs de noms : {service.nameservers}

Une fois une zone ajoutée, sa page dans l\'onglet DNS indique les serveurs de noms à définir là où vous avez enregistré votre domaine.

E-mail de votre compte DNS : {service.sub_client_email}',
        'html' => '<p>Votre service DNS est prêt.</p>
<p>Pour gérer vos zones et vos enregistrements, connectez-vous à notre espace client, ouvrez ce service et choisissez l\'onglet DNS.</p>
<p>Vos serveurs de noms : {service.nameservers}</p>
<p>Une fois une zone ajoutée, sa page dans l\'onglet DNS indique les serveurs de noms à définir là où vous avez enregistré votre domaine.</p>
<p>E-mail de votre compte DNS : {service.sub_client_email}</p>',
    ],
    'de_de' => [
        'lang' => 'de_de',
        'text' => 'Ihr DNS-Dienst ist bereit.

Um Ihre Zonen und Einträge zu verwalten, melden Sie sich in unserem Kundenbereich an, öffnen Sie diesen Dienst und wählen Sie den Reiter DNS.

Ihre Nameserver: {service.nameservers}

Nachdem Sie eine Zone hinzugefügt haben, zeigt ihre Seite im Reiter DNS die Nameserver, die Sie dort eintragen, wo Sie Ihre Domain registriert haben.

E-Mail Ihres DNS-Kontos: {service.sub_client_email}',
        'html' => '<p>Ihr DNS-Dienst ist bereit.</p>
<p>Um Ihre Zonen und Einträge zu verwalten, melden Sie sich in unserem Kundenbereich an, öffnen Sie diesen Dienst und wählen Sie den Reiter DNS.</p>
<p>Ihre Nameserver: {service.nameservers}</p>
<p>Nachdem Sie eine Zone hinzugefügt haben, zeigt ihre Seite im Reiter DNS die Nameserver, die Sie dort eintragen, wo Sie Ihre Domain registriert haben.</p>
<p>E-Mail Ihres DNS-Kontos: {service.sub_client_email}</p>',
    ],
    'pt_pt' => [
        'lang' => 'pt_pt',
        'text' => 'O seu serviço DNS está pronto.

Para gerenciar as suas zonas e registros, entre na nossa área do cliente, abra este serviço e escolha a aba DNS.

Seus servidores de nomes: {service.nameservers}

Depois que você adicionar uma zona, a página dela na aba DNS mostra os servidores de nomes a definir onde você registrou o seu domínio.

E-mail da sua conta DNS: {service.sub_client_email}',
        'html' => '<p>O seu serviço DNS está pronto.</p>
<p>Para gerenciar as suas zonas e registros, entre na nossa área do cliente, abra este serviço e escolha a aba DNS.</p>
<p>Seus servidores de nomes: {service.nameservers}</p>
<p>Depois que você adicionar uma zona, a página dela na aba DNS mostra os servidores de nomes a definir onde você registrou o seu domínio.</p>
<p>E-mail da sua conta DNS: {service.sub_client_email}</p>',
    ],
    'pt_br' => [
        'lang' => 'pt_br',
        'text' => 'O seu serviço DNS está pronto.

Para gerenciar as suas zonas e registros, entre na nossa área do cliente, abra este serviço e escolha a aba DNS.

Seus servidores de nomes: {service.nameservers}

Depois que você adicionar uma zona, a página dela na aba DNS mostra os servidores de nomes a definir onde você registrou o seu domínio.

E-mail da sua conta DNS: {service.sub_client_email}',
        'html' => '<p>O seu serviço DNS está pronto.</p>
<p>Para gerenciar as suas zonas e registros, entre na nossa área do cliente, abra este serviço e escolha a aba DNS.</p>
<p>Seus servidores de nomes: {service.nameservers}</p>
<p>Depois que você adicionar uma zona, a página dela na aba DNS mostra os servidores de nomes a definir onde você registrou o seu domínio.</p>
<p>E-mail da sua conta DNS: {service.sub_client_email}</p>',
    ],
]);
