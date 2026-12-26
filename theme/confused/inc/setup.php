<?php
/**
 * Theme setup, assets, head clean-up.
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }

/** True on staging/dev: site set to "discourage search engines" or CF_STAGING defined. */
function cf_is_staging() {
    return (defined('CF_STAGING') && CF_STAGING) || !get_option('blog_public');
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo', ['height' => 90, 'width' => 320, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor.css');
    register_nav_menus([
        'primary'         => 'Primary menu (header)',
        'footer_services' => 'Footer: services',
        'footer_areas'    => 'Footer: areas',
        'footer_company'  => 'Footer: company',
    ]);
    add_image_size('cf-card', 640, 420, true);
    add_image_size('cf-hero', 1200, 860, true);
});

/** Front-end assets. Block library CSS is replaced by our own small block styles. */
add_action('wp_enqueue_scripts', function () {
    // Use the minified build only when it is at least as new as the source file.
    $pick = function ($dir, $base, $ext) {
        $min = CF_DIR . "/assets/$dir/$base.min.$ext";
        $src = CF_DIR . "/assets/$dir/$base.$ext";
        return (file_exists($min) && filemtime($min) >= filemtime($src)) ? "$base.min.$ext" : "$base.$ext";
    };
    $css = $pick('css', 'main', 'css');
    $js  = $pick('js', 'main', 'js');
    wp_enqueue_style('cf-main', CF_URI . '/assets/css/' . $css, [], filemtime(CF_DIR . '/assets/css/' . $css));
    wp_enqueue_script('cf-main', CF_URI . '/assets/js/' . $js, [], filemtime(CF_DIR . '/assets/js/' . $js), ['in_footer' => true, 'strategy' => 'defer']);
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('classic-theme-styles');
    wp_dequeue_style('global-styles');
}, 20);

add_action('wp_head', function () {
    echo '<meta name="author" content="Furqan Raza">' . "\n";
    echo '<meta name="theme-color" content="#182234">' . "\n";
    echo '<link rel="preload" href="' . esc_url(CF_URI . '/assets/fonts/archivo-wdth.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<link rel="preload" href="' . esc_url(CF_URI . '/assets/fonts/source-sans-3.woff2') . '" as="font" type="font/woff2" crossorigin>' . "\n";
    echo '<script>document.documentElement.className=document.documentElement.className.replace("no-js","js");</script>' . "\n";
    $fav = CF_URI . '/assets/img/favicon.svg';
    echo '<link rel="icon" href="' . esc_url($fav) . '" type="image/svg+xml">' . "\n";
}, 1);

/** Remove head bloat (emoji, generator, wlw, rsd, shortlinks, oEmbed discovery). */
add_action('init', function () {
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'wp_oembed_add_host_js');
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('template_redirect', 'rest_output_link_header', 11);
});
add_filter('emoji_svg_url', '__return_false');
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('excerpt_length', function () { return 28; });
add_filter('excerpt_more', function () { return '…'; });

/** Staging must never be indexed: header as well as meta robots. */
add_action('send_headers', function () {
    if (cf_is_staging()) { header('X-Robots-Tag: noindex, nofollow', true); }
});

/** Body classes: template hints for CSS. */
add_filter('body_class', function ($c) {
    if (is_page()) {
        $t = get_page_template_slug();
        if ($t) { $c[] = 'tpl-' . sanitize_html_class(basename($t, '.php')); }
    }
    return $c;
});

/** Allow SVG logo upload for admins only (client logo is SVG). */
add_filter('upload_mimes', function ($m) {
    if (current_user_can('manage_options')) { $m['svg'] = 'image/svg+xml'; }
    return $m;
});

/** Cookie banner + mobile bar + analytics config in the footer. */
add_action('wp_footer', function () {
    $cfg = [
        'analytics' => !cf_is_staging(),
        'gtm'    => trim((string) cf_opt('gtm_id')),
        'pixel'  => trim((string) cf_opt('fb_pixel')),
        'hotjar' => trim((string) cf_opt('hotjar_id')),
    ];
    echo '<script>window.cfConfig=' . wp_json_encode($cfg) . ';</script>' . "\n";
}, 5);

/** GoHighLevel chat widget (chatbot) embed, only when an ID is set. */
add_action('wp_footer', function () {
    $wid = trim((string) cf_opt('ghl_chat_widget_id'));
    if ($wid === '' || is_admin()) { return; }
    echo '<script src="https://widgets.leadconnectorhq.com/loader.js" data-resources-url="https://widgets.leadconnectorhq.com/chat-widget/loader.js" data-widget-id="' . esc_attr($wid) . '"></script>' . "\n";
}, 20);
