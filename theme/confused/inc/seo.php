<?php
/**
 * SEO: titles, descriptions, canonical, robots, Open Graph, JSON-LD, sitemap tidy-up.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

function cf_seo_post_id() {
    if (is_singular()) { return get_queried_object_id(); }
    if (is_home() && get_option('page_for_posts')) { return (int) get_option('page_for_posts'); }
    return 0;
}

add_filter('pre_get_document_title', function ($title) {
    $id = cf_seo_post_id();
    if ($id) {
        $t = get_post_meta($id, '_cf_seo_title', true);
        if ($t) { return $t; }
        if (is_front_page()) { return cf_opt('trading_name') . ' | Electricians in ' . cf_opt('areas_text'); }
        return get_the_title($id) . ' | ' . cf_opt('trading_name');
    }
    if (is_404()) { return 'Page not found | ' . cf_opt('trading_name'); }
    if (is_search()) { return 'Search results | ' . cf_opt('trading_name'); }
    return $title;
}, 20);

function cf_seo_description() {
    $id = cf_seo_post_id();
    if (!$id) { return ''; }
    $d = get_post_meta($id, '_cf_seo_desc', true);
    if (!$d) { $d = get_post_meta($id, '_cf_lead', true); }
    if (!$d) { $d = get_post_meta($id, '_cf_summary', true); }
    if (!$d) {
        $p = get_post($id);
        $d = has_excerpt($id) ? $p->post_excerpt : wp_trim_words(wp_strip_all_tags(strip_shortcodes($p->post_content)), 28, '…');
    }
    return trim(wp_strip_all_tags(cf_tokens($d)));
}

function cf_canonical_url() {
    if (is_front_page()) { return home_url('/'); }
    $id = cf_seo_post_id();
    return $id ? get_permalink($id) : '';
}

add_action('wp_head', function () {
    remove_action('wp_head', 'rel_canonical');
    $url = cf_canonical_url();
    if ($url) { echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n"; }
    $desc = cf_seo_description();
    if ($desc) { echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n"; }
    $id = cf_seo_post_id();
    $title = wp_get_document_title();
    $img = '';
    if ($id && has_post_thumbnail($id)) { $img = get_the_post_thumbnail_url($id, 'large'); }
    echo '<meta property="og:locale" content="en_GB">' . "\n";
    echo '<meta property="og:type" content="' . (is_singular('post') ? 'article' : 'website') . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(cf_opt('trading_name')) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    if ($desc) { echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n"; }
    if ($url)  { echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n"; }
    if ($img)  { echo '<meta property="og:image" content="' . esc_url($img) . '">' . "\n"; }
    echo '<meta name="twitter:card" content="' . ($img ? 'summary_large_image' : 'summary') . '">' . "\n";
}, 1);
// core rel_canonical runs at priority 10; remove it at init so only ours prints.
add_action('init', function () { remove_action('wp_head', 'rel_canonical'); });

add_filter('wp_robots', function ($r) {
    $id = cf_seo_post_id();
    if (is_search() || is_404() || ($id && get_post_meta($id, '_cf_noindex', true) === '1')) {
        unset($r['index']);
        $r['noindex'] = true;
        $r['follow'] = true;
    }
    return $r;
});

/* ---------- JSON-LD ---------- */
function cf_business_node() {
    $addr = array_map('trim', explode(',', cf_opt('address')));
    $postal = ['@type' => 'PostalAddress', 'addressCountry' => 'GB'];
    if (count($addr) >= 3) {
        $postal['streetAddress'] = $addr[0];
        $postal['addressLocality'] = $addr[1];
        $postal['postalCode'] = $addr[count($addr) - 1];
    } else {
        $postal['streetAddress'] = cf_opt('address');
    }
    $logo_id = get_theme_mod('custom_logo');
    $logo = $logo_id ? wp_get_attachment_image_url($logo_id, 'full') : CF_URI . '/assets/img/logo.svg';
    $same = array_values(array_filter([cf_opt('social_facebook'), cf_opt('social_instagram'), cf_opt('social_linkedin')]));
    $n = [
        '@type' => ['Electrician', 'LocalBusiness'],
        '@id' => home_url('/#business'),
        'name' => cf_opt('trading_name'),
        'legalName' => cf_opt('company'),
        'url' => home_url('/'),
        'telephone' => cf_phone(),
        'email' => cf_email(),
        'logo' => $logo,
        'image' => $logo,
        'address' => $postal,
        'areaServed' => [
            ['@type' => 'AdministrativeArea', 'name' => 'Essex'],
            ['@type' => 'AdministrativeArea', 'name' => 'London'],
            ['@type' => 'AdministrativeArea', 'name' => 'Kent'],
        ],
        'identifier' => ['@type' => 'PropertyValue', 'name' => 'Companies House number', 'value' => cf_opt('reg_no')],
        'description' => 'Domestic and commercial electrical, fire and security contractor covering ' . cf_opt('areas_text') . '.',
    ];
    if ($same) { $n['sameAs'] = $same; }
    return $n;
}

function cf_jsonld_graph() {
    $g = [cf_business_node()];
    $g[] = ['@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => cf_opt('trading_name'), 'inLanguage' => 'en-GB', 'publisher' => ['@id' => home_url('/#business')]];
    $url = cf_canonical_url();
    $id = cf_seo_post_id();
    if ($url && !is_front_page()) {
        $crumbs = cf_breadcrumbs();
        $items = [];
        foreach ($crumbs as $i => $c) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?: $url];
        }
        $g[] = ['@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => wp_get_document_title(), 'isPartOf' => ['@id' => home_url('/#website')], 'breadcrumb' => ['@id' => $url . '#breadcrumb']];
        if ($items) { $g[] = ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items]; }
    }
    if ($id && (is_singular('post') || is_singular('case_study'))) {
        $a = [
            '@type' => is_singular('post') ? 'BlogPosting' : 'Article',
            '@id' => $url . '#article',
            'headline' => get_the_title($id),
            'datePublished' => get_the_date('c', $id),
            'dateModified' => get_the_modified_date('c', $id),
            'mainEntityOfPage' => ['@id' => $url . '#webpage'],
            'author' => ['@id' => home_url('/#business')],
            'publisher' => ['@id' => home_url('/#business')],
            'inLanguage' => 'en-GB',
        ];
        if (has_post_thumbnail($id)) { $a['image'] = get_the_post_thumbnail_url($id, 'large'); }
        $d = cf_seo_description();
        if ($d) { $a['description'] = $d; }
        $g[] = $a;
    }
    if ($id && is_singular('page')) {
        $tpl = basename((string) get_page_template_slug($id), '.php');
        if (in_array($tpl, ['page-service', 'page-area'], true)) {
            $svc = [
                '@type' => 'Service', '@id' => $url . '#service', 'name' => get_the_title($id),
                'serviceType' => cf_meta($id, 'service', get_the_title($id)),
                'provider' => ['@id' => home_url('/#business')], 'url' => $url,
            ];
            $town = cf_meta($id, 'town');
            $svc['areaServed'] = $town ? ['@type' => 'AdministrativeArea', 'name' => $town] : cf_business_node()['areaServed'];
            $d = cf_seo_description();
            if ($d) { $svc['description'] = $d; }
            $g[] = $svc;
        }
    }
    // FAQPage data mirrors the visible accordion (capped, so a long FAQs page stays light).
    if ($id && is_singular()) {
        $faqs = array_slice(cf_faqs($id), 0, 30);
        if ($faqs) {
            $main = [];
            foreach ($faqs as $f) {
                $main[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(wp_strip_all_tags(cf_faq_kses($f['a'])))]];
            }
            $g[] = ['@type' => 'FAQPage', '@id' => ($url ?: home_url('/')) . '#faq', 'mainEntity' => $main];
        }
    }
    return ['@context' => 'https://schema.org', '@graph' => $g];
}

add_action('wp_head', function () {
    if (is_404() || is_search()) { return; }
    echo '<script type="application/ld+json">' . wp_json_encode(cf_jsonld_graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 30);

/* ---------- Core XML sitemap (/wp-sitemap.xml): only what should be indexed ---------- */
add_filter('wp_sitemaps_add_provider', function ($provider, $name) {
    return in_array($name, ['users', 'taxonomies'], true) ? false : $provider;
}, 10, 2);
add_filter('wp_sitemaps_posts_query_args', function ($args) {
    $args['meta_query'] = [['key' => '_cf_noindex', 'compare' => 'NOT EXISTS']];
    return $args;
});
