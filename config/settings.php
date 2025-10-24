<?php
// config/settings.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!function_exists('e')) {
  function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('settings_load')) {
  function settings_load(PDO $pdo): array {
    static $cache = null;
    if ($cache !== null) return $cache;

    $cache = [];
    $stmt = $pdo->query("SELECT `key`, `value` FROM settings");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $cache[$row['key']] = $row['value'];
    }

    // Defaults for any missing keys
    $cache += [
      'salon_name'        => 'SalonPro',
      'address'           => '',
      'phone'             => '',
      'email'             => '',
      'currency'          => 'TK',
      'currency_position' => 'before',
      'tax_percent'       => '0',
      'working_hours'     => '',
      'facebook'          => '',
      'instagram'         => '',
      'twitter'           => '',
      'primary_color'     => '#0d6efd',
      'secondary_color'   => '',         // optional, falls back to primary
      'footer_text'       => '',
      'theme'             => 'light',
      'logo'              => '',
      'favicon'           => '',
      'map_enabled'       => '1',        // NEW: show map by default
      'map_zoom'          => '15',       // NEW: default zoom
    ];
    return $cache;
  }
}

if (!function_exists('setting')) {
  function setting(string $key, $default = '') {
    global $pdo;
    $s = settings_load($pdo);
    return $s[$key] ?? $default;
  }
}

if (!function_exists('money')) {
  function money($amount, int $decimals = 2): string {
    $symbol = setting('currency', 'TK');
    $pos    = setting('currency_position', 'before');
    $num    = number_format((float)$amount, $decimals);
    return $pos === 'after' ? "$num $symbol" : "$symbol $num";
  }
}

if (!function_exists('brand_logo_url')) {
  function brand_logo_url(): string {
    $file = setting('logo', '');
    return $file ? APP_URL . '/admin/uploads/' . rawurlencode($file) : '';
  }
}

if (!function_exists('favicon_url')) {
  function favicon_url(): string {
    $file = setting('favicon', '');
    return $file ? APP_URL . '/admin/uploads/' . rawurlencode($file) : '';
  }
}
