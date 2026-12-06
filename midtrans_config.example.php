
<?php
define('MIDTRANS_IS_PRODUCTION', false);

define('MIDTRANS_SERVER_KEY', 'ISI_SERVER_KEY_MIDTRANS');
define('MIDTRANS_CLIENT_KEY', 'ISI_CLIENT_KEY_MIDTRANS');

function midtrans_base_url(): string {
    return MIDTRANS_IS_PRODUCTION ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
}

function midtrans_api_url(): string {
    return MIDTRANS_IS_PRODUCTION ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
}
