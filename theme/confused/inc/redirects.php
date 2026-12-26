<?php
/**
 * 301 redirects from the old site (data/redirects.json). For more, use the free Redirection plugin.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

add_action('template_redirect', function () {
    if (is_admin()) { return; }
    $file = CF_DIR . '/data/redirects.json';
    if (!file_exists($file)) { return; }
    $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
    $path = trailingslashit('/' . ltrim($path, '/'));
    $map = json_decode((string) file_get_contents($file), true);
    if (!is_array($map)) { return; }
    foreach ($map as $r) {
        if (isset($r['from'], $r['to']) && strcasecmp(trailingslashit($r['from']), $path) === 0) {
            wp_safe_redirect(home_url($r['to']), 301);
            exit;
        }
    }
}, 1);
