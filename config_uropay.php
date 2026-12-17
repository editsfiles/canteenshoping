<?php
/**
 * Payment gateway configuration.
 * Credentials must be supplied through the deployment environment.
 */
define("UROPAY_API_URL", rtrim(getenv('UROPAY_API_URL') ?: "https://api.uropay.me", '/'));
define("UROPAY_API_KEY", getenv('UROPAY_API_KEY') ?: '');
define("UROPAY_SECRET", getenv('UROPAY_SECRET') ?: '');
define("CANTEEN_UPI_ID", getenv('CANTEEN_UPI_ID') ?: '');

$configuredSiteUrl = trim((string)(getenv('SITE_URL') ?: ''));
$detectedSiteUrl = '';
if ($configuredSiteUrl === '' && !empty($_SERVER['HTTP_HOST'])) {
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    $proto = $isHttps ? 'https://' : 'http://';
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string)$_SERVER['HTTP_HOST']);
    if ($host !== '') {
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\') $scriptDir = '';
        if (substr($scriptDir, -6) === '/admin') $scriptDir = substr($scriptDir, 0, -6);
        $detectedSiteUrl = $proto . $host . $scriptDir;
    }
}
define("SITE_URL", rtrim($configuredSiteUrl ?: ($detectedSiteUrl ?: 'http://127.0.0.1:8080'), '/'));
define("UROPAY_REDIRECT_URL", SITE_URL . "/payment_success.php");
define("UROPAY_SUCCESS_URL", SITE_URL . "/payment_success.php");
define("UROPAY_FAILURE_URL", SITE_URL . "/payment_failed.php");
define("UROPAY_WEBHOOK_URL", getenv('UROPAY_WEBHOOK_URL') ?: (SITE_URL . "/webhook.php"));
