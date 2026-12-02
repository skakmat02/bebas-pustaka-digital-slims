<?php

if (!defined('BP_PLUGIN_ROOT')) {
    define('BP_PLUGIN_ROOT', dirname(__DIR__));
}

require_once __DIR__ . '/Repository.php';
require_once __DIR__ . '/Service.php';
require_once __DIR__ . '/Pdf.php';

function bp_config($key = null, $default = null)
{
    static $config;
    static $databaseConfig;
    if ($config === null) {
        $config = require BP_PLUGIN_ROOT . '/config.php';
    }
    if ($key === null) {
        return $config;
    }

    if ($databaseConfig === null) {
        $databaseConfig = [];
        global $dbs;
        if ($dbs instanceof mysqli) {
            try {
                $result = $dbs->query('SELECT setting_key, setting_value FROM bebas_pustaka_setting');
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $databaseConfig[$row['setting_key']] = $row['setting_value'];
                    }
                }
            } catch (Throwable $e) {
                // Tabel belum ada pada aktivasi pertama; gunakan fallback file.
            }
        }
    }

    if (array_key_exists($key, $databaseConfig) && $databaseConfig[$key] !== '') {
        return $databaseConfig[$key];
    }

    // Identitas utama mengikuti pengaturan System SLiMS.
    global $sysconf;
    $slimsKeys = [
        'institution_name' => 'library_name',
        'institution_parent' => 'library_subname',
        'address' => 'library_address',
        'city' => 'library_city',
    ];
    if (isset($slimsKeys[$key]) && !empty($sysconf[$slimsKeys[$key]])) {
        return $sysconf[$slimsKeys[$key]];
    }

    return $config[$key] ?? $default;
}

function bp_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function bp_base_url()
{
    $configured = trim((string) bp_config('public_base_url', ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $https = $forwardedProto === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $slimsBase = defined('SWB') ? trim((string) SWB) : '';

    if (preg_match('#^https?://#i', $slimsBase)) {
        return rtrim($slimsBase, '/');
    }
    if (strpos($slimsBase, '//') === 0) {
        return $scheme . ':' . rtrim($slimsBase, '/');
    }
    if ($slimsBase === '') {
        $slimsBase = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $slimsBase = preg_replace('#/admin$#', '', $slimsBase);
    }

    return rtrim($scheme . '://' . $host . '/' . ltrim(rtrim($slimsBase, '/'), '/'), '/');
}

function bp_verification_url($token)
{
    return bp_base_url() . '/index.php?p=verifikasi_bebas_pustaka&token=' . rawurlencode($token);
}

function bp_csrf_token()
{
    if (empty($_SESSION['bp_csrf'])) {
        $_SESSION['bp_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['bp_csrf'];
}

function bp_check_csrf($token)
{
    return is_string($token) && hash_equals(bp_csrf_token(), $token);
}

