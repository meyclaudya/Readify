<?php
// Midtrans Configuration

define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-e-Q34kiXpAMDPUazOT7vy5Ic');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-fO4yQt0FggCgqUnR');
define('MIDTRANS_IS_PRODUCTION', false);

define('MIDTRANS_API_URL', MIDTRANS_IS_PRODUCTION
    ? 'https://app.midtrans.com'
    : 'https://app.sandbox.midtrans.com');

