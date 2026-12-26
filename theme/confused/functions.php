<?php
/**
 * Con-Fused theme bootstrap.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

define('CF_VERSION', '1.1.0');
define('CF_DIR', get_template_directory());
define('CF_URI', get_template_directory_uri());

foreach (['helpers', 'walker', 'setup', 'cpt', 'settings', 'meta', 'seo', 'forms', 'redirects', 'importer'] as $cf_part) {
    require_once CF_DIR . '/inc/' . $cf_part . '.php';
}
unset($cf_part);
