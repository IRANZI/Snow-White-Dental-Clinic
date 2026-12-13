<?php
/**
 * Email provider settings. Add credentials through the hosting provider's
 * environment-variable settings; never commit API keys.
 */
define('MAIL_PROVIDER', getenv('MAIL_PROVIDER') ?: 'brevo');
define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: '');
define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'SNOW WHITE DENTAL CLINIC');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: '');
define('MAIL_REPLY_TO', getenv('MAIL_REPLY_TO') ?: '');
