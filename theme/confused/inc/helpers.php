<?php
/**
 * Helpers: settings access, tokens, icons, images, breadcrumbs.
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }

/** Default values for Con-Fused > Settings. Everything here is editable in wp-admin. */
function cf_defaults() {
    return [
        // Business. PHONE: live site uses several (call tracking). Confirm with client before launch.
        'company'      => 'Con-Fused Installations Ltd',
        'trading_name' => 'Con-Fused',
        'phone'        => '0808 196 0615',
        'email'        => 'info@con-fused.co.uk',
        'address'      => '318c High Road, Benfleet, SS7 5HB',
        'reg_no'       => '10691425',
        'hours'        => 'Emergency call-outs available 24 hours a day, 7 days a week',
        'areas_text'   => 'Essex, London and Kent',
        // Integrations
        'notify_email' => 'info@con-fused.co.uk',
        'ghl_webhook'  => 'https://services.leadconnectorhq.com/hooks/xntLsWHUAXQnrEIFsX7B/webhook-trigger/c6e0169f-0472-4b3c-8b19-adcd50d6be0d',
        'ghl_chat_widget_id' => '6a84f3efaf859fb1da7d9f52',
        'booking_url'  => '',
        'gtm_id'       => '',
        'fb_pixel'     => '',
        'hotjar_id'    => '',
        'social_facebook'  => '',
        'social_instagram' => '',
        'social_linkedin'  => '',   
        // Home page
        'home_title'   => 'Electricians for Essex, London and Kent. Day or night.',
        'home_lead'    => 'Domestic and commercial electrical, fire and security work by our own directly employed engineers.',
        'home_facts'   => "24/7 call-outs\nNICEIC approved\nFully insured\n12-month warranty on parts and labour",
        'home_breakers_title' => 'What do you need? Flip a switch.',
        'home_breakers' => "emergency|Emergency call-out|/electrical/emergency-electrician/|Ask for a call-out\nrewire|Rewiring|/electrical/electrical-re-wiring/|Quote my rewire\nboard|Fuse board|/electrical/electrical-consumer-units/|Upgrade my board\neicr|EICR testing|/electrical/fixed-wire-testing/|Book an EICR\nev|EV charger|/electrical/ev-chargers/|Quote my charger\nfire|Fire and security|/fire-and-security/|Talk about protection",
        'home_services_title' => 'Everything on the circuit schedule',
        'home_services_intro' => 'Open a line to see what is covered.',
        'landlord_title' => 'Landlords: your rental needs an EICR at least every 5 years',
        'landlord_text'  => 'In England, the fixed wiring in rented homes must be inspected and tested by a qualified person, and tenants must be given a copy of the report. We carry out the inspection and can quote for any remedial work it finds.',
        'landlord_cta'   => 'Book an EICR',
        'landlord_link'  => '/electrical/landlord-electrical-safety-certificate/',
        'steps_title'    => 'From first call to finished job',
        'steps_intro'    => 'A fixed rate, agreed before we start.',
        'steps'          => "Tell us the problem|Call at any hour or send the form.\nGet your quote|Free, with no obligation.\nWe do the work|Phased payments are available on larger jobs.\nYou stay covered|Paperwork for the job, plus a 12-month warranty.",
        'projects_title' => 'Recent commercial work',
        'areas_title'    => 'Where we work',
        'areas_intro'    => 'Based in Essex, covering Essex, London and Kent.',
        'quote_title'    => 'Get a free quote',
        'quote_intro'    => 'Urgent? Do not wait for a reply, ring us.',
        // Why choose us (wording follows the live site's own claims)
        'why_title'      => 'Why choose Con-Fused?',
        'why_text'       => 'Con-Fused Installations is an established, trusted electrical contractor serving both domestic and commercial clients across Essex, London and Kent.',
        'why_points'     => "24/7 call-outs|Our certified electricians offer a 24/7 service that includes emergency call-outs for the most urgent situations.\nDirectly employed engineers|Our own electricians, fire and security engineers carry out the work promptly, professionally and efficiently.\nNICEIC approved|You can have the utmost faith in our integrity and our ability.\nFully insured|A full range of electrical, fire and security services, fully insured and at competitive prices.\n12-month warranty|Parts and labour are covered for 12 months.\nFree, no-obligation quotes|Contact our friendly team to find out more or to get a quote.",
        'onsite_title'   => 'Our engineers, on your kind of job',
        'onsite_text'    => 'Photos from recent jobs. Our directly employed engineers carry out the work from first fix through to testing.',
        'onsite_images'  => '',
        'news_title'     => 'Latest electrical advice',
        'faq_title'      => 'Frequently asked questions',
        'faq_intro'      => 'Quick answers to what customers ask us most.',
        // Reviews + trust
        'reviews_title'  => 'Don’t just take our word for it',
        'reviews_intro'  => 'What customers say about working with Con-Fused.',
        'reviews_iframe' => 'https://reputationhub.site/reputation/widgets/review_widget/xntLsWHUAXQnrEIFsX7B',
        'reviews_script' => 'https://reputationhub.site/reputation/assets/review-widget.js',
        'trustpilot_url' => '',
        'niceic_number'  => '',
    ];
}

/** Read one setting (falls back to the default above). */
function cf_opt($key, $fallback = '') {
    static $saved = null;
    if ($saved === null) {
        $saved = get_option('cf_settings', []);
        if (!is_array($saved)) { $saved = []; }
    }
    $d = cf_defaults();
    if (isset($saved[$key]) && $saved[$key] !== '') { return $saved[$key]; }
    return $d[$key] ?? $fallback;
}

function cf_phone()      { return cf_opt('phone'); }
function cf_phone_href() { return preg_replace('/[^0-9+]/', '', cf_phone()); }
function cf_email()      { return cf_opt('email'); }

/** Split a textarea setting into trimmed non-empty lines. */
function cf_lines($text) {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text)), 'strlen'));
}

/** Replace {{phone}} style tokens so contact details stay editable in one place. */
function cf_tokens($html) {
    if (strpos($html, '{{') === false) { return $html; }
    return strtr($html, [
        '{{phone}}'      => esc_html(cf_phone()),
        '{{phone_link}}' => esc_attr(cf_phone_href()), // digits only; content writes href="tel:{{phone_link}}"
        '{{email}}'      => esc_html(cf_email()),
        '{{address}}'    => esc_html(cf_opt('address')),
        '{{company}}'    => esc_html(cf_opt('company')),
        '{{reg_no}}'     => esc_html(cf_opt('reg_no')),
    ]);
}
add_filter('the_content', 'cf_tokens', 9);
add_filter('the_excerpt', 'cf_tokens', 9);

/** Inline SVG icon (stroke style, 24px grid). */
function cf_icon($name, $class = '') {
    $p = [
        'phone'   => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'check'   => '<path d="M5 12.5l4.5 4.5L19 7"/>',
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'   => '<path d="M6 6l12 12M18 6L6 18"/>',
        'chevron' => '<path d="M6 9l6 6 6-6"/>',
        'pin'     => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'mail'    => '<path d="M3 6h18v12H3z"/><path d="M3 7l9 7 9-7"/>',
        'bolt'    => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        'badge'   => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c3 0 4.5 2 4.5 5"/>',
        'wrench'  => '<path d="M14.5 6.5a4 4 0 0 0-5 5L3 18l3 3 6.5-6.5a4 4 0 0 0 5-5l-2.5 2.5-2.5-.5-.5-2.5z"/>',
        'star'    => '<path d="M12 3l2.7 5.6 6.1.8-4.5 4.2 1.1 6.1L12 16.9 6.6 19.7l1.1-6.1L3.2 9.400l6.100-.8z"/>',
        'external'=> '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'flame'   =>'<path d="M12 22c4 0 7-2.8 7-6.6 0-3-2-5-3.5-6.9-.4 1.4-1.2 2.3-2.2 2.9.3-3.6-1.2-6.3-3.8-8.4C9.5 7.700 5 10.600 5 15.400 5 19.200 8 22 12 22z"/>',
    ];
    $inner = $p[$name] ?? '';
    return '<svg class="ic ' . esc_attr($class) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
}

/** Attachment ID for a seeded media key (see data/media.json and the importer). */
function cf_media_id($key) {
    $map = get_option('cf_media_map', []);
    return (is_array($map) && isset($map[$key])) ? (int) $map[$key] : 0;
}

/** <img> for an attachment ID with width/height, srcset, lazy loading control. */
function cf_img($id, $size = 'large', $attr = []) {
    if (!$id) { return ''; }
    $attr = array_merge(['loading' => 'lazy', 'decoding' => 'async'], $attr);
    return wp_get_attachment_image((int) $id, $size, false, $attr);
}

/** Featured image ID for a post, or a seeded fallback key. */
function cf_post_image_id($post_id, $fallback_key = '') {
    $id = get_post_thumbnail_id($post_id);
    if (!$id && $fallback_key) { $id = cf_media_id($fallback_key); }
    return (int) $id;
}

/** Site logo <img>: Media Library logo (Appearance > Customize) or the bundled SVG. */
function cf_logo($class = 'brand-img') {
    $id = (int) get_theme_mod('custom_logo');
    if ($id) {
        return wp_get_attachment_image($id, 'full', false, ['class' => $class, 'alt' => cf_opt('trading_name') . ' logo', 'loading' => 'eager', 'decoding' => 'async']);
    }
    return '<img class="' . esc_attr($class) . '" src="' . esc_url(CF_URI . '/assets/img/logo.svg') . '" width="244" height="105" alt="' . esc_attr(cf_opt('trading_name')) . ' logo">';
}

/** NICEIC logo <img> (from the Media Library, seeded as media key niceic-logo), or nothing. */
function cf_niceic_logo($class = 'niceic-logo') {
    $id = cf_media_id('niceic-logo');
    return $id ? cf_img($id, 'full', ['class' => $class, 'alt' => 'NICEIC approved contractor logo']) : '';
}

/** Page meta with a default. */
function cf_meta($post_id, $key, $default = '') {
    $v = get_post_meta($post_id, '_cf_' . $key, true);
    return ($v === '' || $v === null) ? $default : $v;
}

/** Short summary for cards: summary meta, else lead, else trimmed excerpt/content. */
function cf_summary($post_id, $words = 24) {
    $s = cf_meta($post_id, 'summary');
    if (!$s) { $s = cf_meta($post_id, 'lead'); }
    if (!$s) {
        $p = get_post($post_id);
        $s = has_excerpt($post_id) ? $p->post_excerpt : wp_strip_all_tags(strip_shortcodes($p->post_content));
        $s = wp_trim_words($s, $words);
    }
    return cf_tokens(esc_html($s));
}

/** Breadcrumb trail as [[label, url], ...]; last item has an empty url. */
function cf_breadcrumbs() {
    if (is_front_page()) { return []; }
    $t = [['Home', home_url('/')]];
    if (is_singular('page')) {
        $anc = array_reverse(get_post_ancestors(get_queried_object_id()));
        foreach ($anc as $aid) { $t[] = [get_the_title($aid), get_permalink($aid)]; }
        $t[] = [get_the_title(), ''];
    } elseif (is_singular('post')) {
        $blog = (int) get_option('page_for_posts');
        $t[] = ['Advice', $blog ? get_permalink($blog) : home_url('/blog/')];
        $t[] = [get_the_title(), ''];
    } elseif (is_singular('case_study')) {
        $c = get_page_by_path('commercial-work');
        $t[] = ['Commercial work', $c ? get_permalink($c) : home_url('/commercial-work/')];
        $t[] = [get_the_title(), ''];
    } elseif (is_singular('locations')) {
        $a = get_page_by_path('areas-covered');
        $t[] = ['Areas covered', $a ? get_permalink($a) : home_url('/areas-covered/')];
        $t[] = [get_the_title(), ''];
    } elseif (is_home()) {
        $t[] = ['Advice', ''];
    } elseif (is_404()) {
        $t[] = ['Page not found', ''];
    } elseif (is_search()) {
        $t[] = ['Search', ''];
    } else {
        $t[] = [wp_get_document_title(), ''];
    }
    return $t;
}

function cf_render_breadcrumbs($class = 'crumbs') {
    $trail = cf_breadcrumbs();
    if (count($trail) < 2) { return; }
    echo '<nav class="' . esc_attr($class) . '" aria-label="Breadcrumb"><ol>';
    $last = count($trail) - 1;
    foreach ($trail as $i => $c) {
        if ($i === $last) {
            echo '<li aria-current="page"><span>' . esc_html($c[0]) . '</span></li>';
        } else {
            echo '<li><a href="' . esc_url($c[1]) . '">' . esc_html($c[0]) . '</a></li>';
        }
    }
    echo '</ol></nav>';
}

function cf_reading_time($post = null) {
    $p = get_post($post);
    $w = str_word_count(wp_strip_all_tags($p->post_content));
    return max(1, (int) ceil($w / 220));
}

/** Question/answer rows saved on a page or post (meta _cf_faqs, JSON). Returns [['q'=>,'a'=>,'g'=>], ...]. */
function cf_faqs($post_id = 0) {
    $post_id = $post_id ?: get_the_ID();
    $raw = $post_id ? get_post_meta($post_id, '_cf_faqs', true) : '';
    $list = is_array($raw) ? $raw : json_decode((string) $raw, true);
    if (!is_array($list)) { return []; }
    $out = [];
    foreach ($list as $f) {
        $q = trim((string) ($f['q'] ?? ''));
        $a = trim((string) ($f['a'] ?? ''));
        if ($q === '' || $a === '') { continue; }
        $out[] = ['q' => $q, 'a' => $a, 'g' => trim((string) ($f['g'] ?? ''))];
    }
    return $out;
}

/** Allowed markup inside an FAQ answer. */
function cf_faq_kses($html) {
    return wp_kses(cf_tokens($html), [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href' => true, 'title' => true, 'rel' => true, 'target' => true],
    ]);
}

/** One accordion row. */
function cf_render_faq_item($f, $extra_class = '') {
    echo '<details class="faq ' . esc_attr($extra_class) . '"><summary><span>' . esc_html($f['q']) . '</span><i class="faq-ic" aria-hidden="true"></i></summary>';
    echo '<div class="faq-a">' . cf_faq_kses($f['a']) . '</div></details>';
}

/** Editable list of Media Library IDs for the on-site photo band, else the bundled photos. */
function cf_onsite_ids() {
    $ids = array_filter(array_map('intval', preg_split('/[\s,]+/', (string) cf_opt('onsite_images'))));
    if (!$ids) {
        foreach (['site-cable-pull-beam', 'site-extension-conduit', 'site-cable-labelling', 'site-cable-run-joists', 'site-back-box-fixing'] as $k) {
            $id = cf_media_id($k);
            if ($id) { $ids[] = $id; }
        }
    }
    return array_values($ids);
}

/** Child pages of a page (published, menu order then title). */
function cf_children($post_id, $limit = -1) {
    return get_posts([
        'post_type' => 'page', 'post_parent' => $post_id, 'post_status' => 'publish',
        'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'], 'numberposts' => $limit, 'suppress_filters' => true,
    ]);
}


/**
 * Related service pages for internal linking (Furqan Raza).
 * Groups are page paths; every page in a group links to the others in it,
 * so no service page is left orphaned and clusters cross-link.
 */
function cf_related_services($post, $limit = 6) {
    $groups = [
        // Commercial cluster (incl. former orphans).
        ['commercial-work', 'commercial-electricians', 'commercial-electrical-certificate',
         'commercial-pat-testing', 'commercial-fire-alarm-installation', 'electrical/commercial-electricians'],
        // Fire & security cluster.
        ['fire-and-security', 'fire-alarm-installation', 'commercial-fire-alarm-installation',
         'fire-and-security/fire-protection', 'fire-and-security/emergency-lighting', 'fire-and-security/security'],
        // Domestic / wiring cluster (incl. former orphans).
        ['domestic-electrical-services', 'electrical-wiring', 'electrical', 'rewiring',
         'electrical/electrical-re-wiring', 'electrical/electrical-alterations',
         'electrical/electrical-wire-replacements', 'electrical/electrical-consumer-units'],
        // Testing & certificates cluster.
        ['eicr', 'fixed-wire-testing', 'electrical/fixed-wire-testing',
         'electrical/landlord-electrical-safety-certificate', 'electrical/electrical-safety-inspections',
         'pat-testing', 'electrical/pat-testing', 'commercial-pat-testing',
         'commercial-electrical-certificate', 'epc'],
        // EV / emergency / general electrical.
        ['ev-charger-installation', 'electrical/ev-chargers', 'electricians',
         'electrical/emergency-electrician', 'domestic-electrical-services', 'electrical'],
    ];
    $current = strtolower(get_page_uri($post));
    // Location children relate via their parent service.
    $parent_id = wp_get_post_parent_id($post);
    $lookup = $current;
    if ($parent_id) {
        $parent_path = strtolower(get_page_uri($parent_id));
        foreach ($groups as $g) {
            if (in_array($parent_path, $g, true)) { $lookup = $parent_path; break; }
        }
    }
    $paths = [];
    foreach ($groups as $g) {
        if (in_array($lookup, $g, true)) {
            foreach ($g as $path) {
                if ($path !== $current && $path !== $lookup) { $paths[$path] = true; }
            }
        }
    }
    $out = [];
    foreach (array_keys($paths) as $path) {
        $page = get_page_by_path($path);
        if ($page && $page->post_status === 'publish') { $out[] = $page; }
        if (count($out) >= $limit) { break; }
    }
    return $out;
}

/** Pre-select the enquiry form's service from the page address. */
function cf_preset_for($post) {
    $path = strtolower(get_page_uri($post));
    $map = [
        'emergency-lighting' => 'Emergency lighting', 'emergency' => 'Emergency electrician', 'consumer' => 'Consumer unit / fuse board',
        'landlord' => 'Landlord electrical safety certificate', 'fixed-wire' => 'EICR / fixed wire testing', 'eicr' => 'EICR / fixed wire testing',
        'safety-inspection' => 'EICR / fixed wire testing', 'pat-testing' => 'PAT testing', 'ev-charg' => 'EV charger', 'car-charger' => 'EV charger',
        'alteration' => 'Electrical alterations', 'rewir' => 'Rewiring', 're-wir' => 'Rewiring', 'wire-replacement' => 'Rewiring', 'commercial-electric' => 'Commercial electrical work',
        'fire' => 'Fire protection / alarms', 'security' => 'Security systems',
    ];
    foreach ($map as $needle => $label) {
        if (strpos($path, $needle) !== false) { return $label; }
    }
    return '';
}

/** Arguments for template-parts/page-hero.php built from the current page's fields. */
function cf_hero_args($extra = []) {
    $id = get_the_ID();
    return array_merge([
        'eyebrow'  => cf_meta($id, 'eyebrow'),
        'title'    => cf_meta($id, 'h1', get_the_title($id)),
        'lead'     => cf_meta($id, 'lead'),
        'image_id' => get_post_thumbnail_id($id),
    ], $extra);
}

/** Output a template part with variables. */
function cf_part($name, $vars = []) {
    $file = CF_DIR . '/template-parts/' . $name . '.php';
    if (!file_exists($file)) { return; }
    extract($vars, EXTR_SKIP);
    include $file;
}
