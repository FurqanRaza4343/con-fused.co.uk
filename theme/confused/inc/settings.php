<?php
/**
 * Con-Fused > Settings: contact details, home page text, integrations.
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }

function cf_settings_schema() {
    return [
        'business' => ['Business details', 'Used in the header, footer, contact page, forms and search-engine data. You can also type {{phone}}, {{email}}, {{address}} inside page text and it will show the value below.', [
            'company'      => ['Company name', 'text', 'Legal name shown in the footer.'],
            'trading_name' => ['Trading name', 'text', ''],
            'phone'        => ['Main phone number', 'text', 'Shown in the header, footer, mobile Call button and text. Confirm the correct (or call-tracking) number with the client.'],
            'email'        => ['Email', 'email', ''],
            'address'      => ['Address', 'text', ''],
            'reg_no'       => ['Company number', 'text', ''],
            'hours'        => ['Availability line', 'text', 'Only state what is true for the business.'],
            'areas_text'   => ['Areas covered (short)', 'text', ''],
        ]],
        'home' => ['Home page text', 'Text for the home page sections. Services open from the pages they link to, using each page\'s "Short summary".', [
            'home_title'          => ['Hero heading', 'text', ''],
            'home_lead'           => ['Hero intro', 'textarea', ''],
            'home_facts'          => ['Hero facts (one per line)', 'textarea', 'Only claims the client can back up.'],
            'home_breakers_title' => ['Switch board heading', 'text', ''],
            'home_breakers'       => ['Switch board items', 'textarea', 'One per line: key|Label|/page-path/|Button text. Keys must stay as they are: emergency, rewire, board, eicr, ev, fire.'],
            'home_services_title' => ['Service list heading', 'text', ''],
            'home_services_intro' => ['Service list intro', 'text', ''],
            'landlord_title'      => ['Landlord band heading', 'text', ''],
            'landlord_text'       => ['Landlord band text', 'textarea', ''],
            'landlord_cta'        => ['Landlord button text', 'text', ''],
            'landlord_link'       => ['Landlord button link (path)', 'text', ''],
            'steps_title'         => ['Steps heading', 'text', ''],
            'steps_intro'         => ['Steps intro', 'text', ''],
            'steps'               => ['Steps (one per line)', 'textarea', 'Title|Text'],
            'projects_title'      => ['Projects heading', 'text', ''],
            'areas_title'         => ['Areas heading', 'text', ''],
            'areas_intro'         => ['Areas intro', 'text', ''],
            'quote_title'         => ['Quote form heading', 'text', ''],
            'quote_intro'         => ['Quote form intro', 'text', ''],
            'why_title'           => ['Why choose us: heading', 'text', ''],
            'why_text'            => ['Why choose us: intro', 'textarea', ''],
            'why_points'          => ['Why choose us: points (one per line)', 'textarea', 'Title|Text. Only claims the client can back up.'],
            'onsite_title'        => ['On-site photos: heading', 'text', ''],
            'onsite_text'         => ['On-site photos: text', 'textarea', ''],
            'onsite_images'       => ['On-site photos: Media Library IDs', 'text', 'Comma-separated image IDs, for example 41,42,43 (open an image in Media and read the number in the address bar). Leave empty for the photos that came with the theme.'],
            'news_title'          => ['Latest advice heading', 'text', ''],
            'faq_title'           => ['FAQ heading (home page)', 'text', ''],
            'faq_intro'           => ['FAQ intro (home page)', 'text', 'The questions themselves are edited on each page, in the "Frequently asked questions" box.'],
        ]],
        'trust' => ['Reviews and trust badges', 'Customer reviews come from the ReputationHub (GoHighLevel) widget. Copy the iframe address and the script address from the widget code in Reputation Hub.', [
            'reviews_title'  => ['Reviews heading', 'text', ''],
            'reviews_intro'  => ['Reviews intro', 'text', ''],
            'reviews_iframe' => ['Review widget address (iframe src)', 'url', 'Looks like https://reputationhub.site/reputation/widgets/review_widget/XXXX. Empty = the reviews section is hidden.'],
            'reviews_script' => ['Review widget script address', 'url', 'Looks like https://reputationhub.site/reputation/assets/review-widget.js'],
            'trustpilot_url' => ['Trustpilot profile address', 'url', 'For example https://uk.trustpilot.com/review/con-fused.co.uk (use the real profile address). Empty = no Trustpilot link is shown.'],
            'niceic_number'  => ['NICEIC enrolment number (optional)', 'text', 'Shown beside the NICEIC logo only if you fill it in. Take it from the client\'s NICEIC certificate.'],
        ]],
        'integrations' => ['Forms and tracking', 'Leave blank to switch a feature off. Tracking scripts only load after a visitor accepts cookies, and never on a staging site (site set to "Discourage search engines").', [
            'notify_email' => ['Send enquiries to', 'email', 'Every enquiry is also saved under Con-Fused > Enquiries.'],
            'ghl_webhook'  => ['GoHighLevel webhook URL', 'url', 'Inbound webhook URL from the GHL workflow (Hamza folder) Inbound Webhook trigger. Enquiries are sent here as JSON; empty = form does not trigger GHL.'],
            'ghl_chat_widget_id' => ['GoHighLevel chat widget ID', 'text', 'Chat widget ID from GHL Sites > Chat Widget (Website Chat Widget). Empty = chatbot hidden.'],
            'booking_url'  => ['Booking calendar embed URL', 'url', 'Optional. Shown on the Booking page.'],
            'gtm_id'       => ['Google Tag Manager ID', 'text', 'Like GTM-XXXXXXX'],
            'fb_pixel'     => ['Facebook Pixel ID', 'text', ''],
            'hotjar_id'    => ['Hotjar site ID', 'text', ''],
            'social_facebook'  => ['Facebook page URL', 'url', ''],
            'social_instagram' => ['Instagram URL', 'url', ''],
            'social_linkedin'  => ['LinkedIn URL', 'url', ''],
        ]],
    ];
}

add_action('admin_menu', function () {
    add_menu_page('Con-Fused settings', 'Con-Fused', 'manage_options', 'cf-settings', 'cf_render_settings', 'dashicons-superhero', 3);
    add_submenu_page('cf-settings', 'Con-Fused settings', 'Settings', 'manage_options', 'cf-settings', 'cf_render_settings');
});

add_action('admin_init', function () {
    register_setting('cf_settings_group', 'cf_settings', ['type' => 'array', 'sanitize_callback' => 'cf_sanitize_settings']);
});

function cf_sanitize_settings($in) {
    $out = [];
    foreach (cf_settings_schema() as $sec) {
        foreach ($sec[2] as $key => $f) {
            $v = isset($in[$key]) ? wp_unslash($in[$key]) : '';
            switch ($f[1]) {
                case 'textarea': $v = sanitize_textarea_field($v); break;
                case 'url':      $v = esc_url_raw($v); break;
                case 'email':    $v = sanitize_email($v); break;
                default:         $v = sanitize_text_field($v);
            }
            if ($v !== '') { $out[$key] = $v; }
        }
    }
    return $out;
}

function cf_render_settings() {
    if (!current_user_can('manage_options')) { return; }
    $saved = get_option('cf_settings', []);
    echo '<div class="wrap"><h1>Con-Fused settings</h1>';
    if (cf_is_staging()) {
        echo '<div class="notice notice-warning"><p><strong>Staging mode:</strong> search engines are blocked and tracking is switched off. Turn off "Discourage search engines" in Settings &gt; Reading only at launch.</p></div>';
    }
    echo '<form method="post" action="options.php">';
    settings_fields('cf_settings_group');
    $d = cf_defaults();
    foreach (cf_settings_schema() as $sec) {
        echo '<h2>' . esc_html($sec[0]) . '</h2><p class="description">' . esc_html($sec[1]) . '</p><table class="form-table" role="presentation">';
        foreach ($sec[2] as $key => $f) {
            $val = $saved[$key] ?? '';
            $ph  = $d[$key] ?? '';
            echo '<tr><th scope="row"><label for="cf_' . esc_attr($key) . '">' . esc_html($f[0]) . '</label></th><td>';
            $name = 'cf_settings[' . esc_attr($key) . ']';
            if ($f[1] === 'textarea') {
                echo '<textarea id="cf_' . esc_attr($key) . '" name="' . $name . '" rows="5" class="large-text code" placeholder="' . esc_attr($ph) . '">' . esc_textarea($val) . '</textarea>';
            } else {
                $type = in_array($f[1], ['url', 'email'], true) ? $f[1] : 'text';
                echo '<input id="cf_' . esc_attr($key) . '" name="' . $name . '" type="' . $type . '" class="large-text" value="' . esc_attr($val) . '" placeholder="' . esc_attr($ph) . '">';
            }
            if ($f[2]) { echo '<p class="description">' . esc_html($f[2]) . '</p>'; }
            echo '</td></tr>';
        }
        echo '</table>';
    }
    echo '<p class="description">Empty fields use the built-in default shown as a placeholder.</p>';
    submit_button();
    echo '</form></div>';
}
