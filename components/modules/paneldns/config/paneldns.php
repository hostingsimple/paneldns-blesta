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
]);
