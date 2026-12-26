<?php
/**
 * Edit-screen boxes: "Page details" and "Search results". Plain custom fields, no plugin needed.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

function cf_meta_fields($post_type) {
    $f = [
        'eyebrow' => ['Small label above the heading', 'text', 'For example: Electrical, PAT testing.'],
        'h1'      => ['Heading (if different from title)', 'text', 'Leave empty to use the page title.'],
        'lead'    => ['Intro paragraph', 'textarea', 'Large text under the heading.'],
        'summary' => ['Short summary (cards, menus, home page)', 'textarea', 'About 120 characters.'],
    ];
    if ($post_type === 'page') {
        $f['town']    = ['Town / area (area pages only)', 'text', 'Used to link the same town across services.'];
        $f['service'] = ['Service name (area pages only)', 'text', 'For example: PAT testing.'];
    }
    if ($post_type === 'locations') { $f['town'] = ['Town', 'text', '']; }
    if ($post_type === 'case_study') {
        $f['sector'] = ['Sector', 'text', 'For example: Commercial, Hospitality.'];
        $f['place']  = ['Place', 'text', 'For example: Braintree.'];
    }
    if ($post_type === 'post') { unset($f['eyebrow'], $f['h1']); }
    return $f;
}

add_action('add_meta_boxes', function () {
    foreach (['page', 'post', 'locations', 'case_study'] as $pt) {
        add_meta_box('cf_details', 'Page details', 'cf_box_details', $pt, 'normal', 'high');
        add_meta_box('cf_faqs', 'Frequently asked questions', 'cf_box_faqs', $pt, 'normal', 'default');
        add_meta_box('cf_seo', 'Search results (SEO)', 'cf_box_seo', $pt, 'normal', 'default');
    }
});

function cf_box_details($post) {
    wp_nonce_field('cf_meta_save', 'cf_meta_nonce');
    echo '<table class="form-table" role="presentation">';
    foreach (cf_meta_fields($post->post_type) as $k => $f) {
        $v = get_post_meta($post->ID, '_cf_' . $k, true);
        echo '<tr><th scope="row"><label for="cf_f_' . esc_attr($k) . '">' . esc_html($f[0]) . '</label></th><td>';
        if ($f[1] === 'textarea') {
            echo '<textarea id="cf_f_' . esc_attr($k) . '" name="cf_meta[' . esc_attr($k) . ']" rows="3" class="large-text">' . esc_textarea($v) . '</textarea>';
        } else {
            echo '<input id="cf_f_' . esc_attr($k) . '" name="cf_meta[' . esc_attr($k) . ']" type="text" class="large-text" value="' . esc_attr($v) . '">';
        }
        if ($f[2]) { echo '<p class="description">' . esc_html($f[2]) . '</p>'; }
        echo '</td></tr>';
    }
    echo '</table>';
}

/** FAQ rows: question + answer (+ optional topic, used on the FAQs page). Rendered as an accordion under the page text. */
function cf_box_faqs($post) {
    $rows = cf_faqs($post->ID);
    $slug = $post->post_name;
    $grouped = ($slug === 'faq');
    echo '<p class="description">Shown as an accordion under the page text and added to Google as FAQ data. Answers can use bold, lists and links. You can type {{phone}} and {{email}}.</p>';
    echo '<input type="hidden" name="cf_faq_present" value="1"><div id="cf-faq-rows">';
    $row = function ($i, $f) use ($grouped) {
        echo '<div class="cf-faq-row" style="border:1px solid #c3c4c7;border-radius:4px;padding:10px;margin:0 0 10px;background:#fff">';
        echo '<p style="margin:0 0 6px"><label>Question<input type="text" class="large-text" name="cf_faq[q][]" value="' . esc_attr($f['q'] ?? '') . '"></label></p>';
        echo '<p style="margin:0 0 6px"><label>Answer<textarea class="large-text" rows="3" name="cf_faq[a][]">' . esc_textarea($f['a'] ?? '') . '</textarea></label></p>';
        if ($grouped) {
            echo '<p style="margin:0 0 6px"><label>Topic heading (FAQs page only)<input type="text" class="regular-text" name="cf_faq[g][]" value="' . esc_attr($f['g'] ?? '') . '"></label></p>';
        } else {
            echo '<input type="hidden" name="cf_faq[g][]" value="' . esc_attr($f['g'] ?? '') . '">';
        }
        echo '<p style="margin:0"><button type="button" class="button-link-delete cf-faq-del">Remove this question</button></p></div>';
    };
    foreach ($rows as $i => $f) { $row($i, $f); }
    echo '</div>';
    echo '<template id="cf-faq-tpl">'; $row(0, []); echo '</template>';
    echo '<p><button type="button" class="button" id="cf-faq-add">Add a question</button></p>';
    echo '<script>(function(){var w=document.getElementById("cf-faq-rows"),t=document.getElementById("cf-faq-tpl"),b=document.getElementById("cf-faq-add");if(!w||!t||!b){return;}'
        . 'b.addEventListener("click",function(){w.appendChild(t.content.cloneNode(true));});'
        . 'w.addEventListener("click",function(e){if(e.target.classList.contains("cf-faq-del")){e.target.closest(".cf-faq-row").remove();}});})();</script>';
}

function cf_box_seo($post) {
    $t = get_post_meta($post->ID, '_cf_seo_title', true);
    $d = get_post_meta($post->ID, '_cf_seo_desc', true);
    $n = get_post_meta($post->ID, '_cf_noindex', true);
    echo '<table class="form-table" role="presentation">';
    echo '<tr><th scope="row"><label for="cf_f_seo_title">Title shown in Google</label></th><td><input id="cf_f_seo_title" name="cf_meta[seo_title]" type="text" class="large-text" value="' . esc_attr($t) . '"><p class="description">Aim for under 60 characters.</p></td></tr>';
    echo '<tr><th scope="row"><label for="cf_f_seo_desc">Description shown in Google</label></th><td><textarea id="cf_f_seo_desc" name="cf_meta[seo_desc]" rows="3" class="large-text">' . esc_textarea($d) . '</textarea><p class="description">Aim for under 160 characters.</p></td></tr>';
    echo '<tr><th scope="row">Hide from Google</th><td><label><input type="checkbox" name="cf_meta[noindex]" value="1"' . checked($n, '1', false) . '> Do not let search engines index this page</label></td></tr>';
    echo '</table>';
}

add_action('save_post', function ($post_id) {
    if (!isset($_POST['cf_meta_nonce']) || !wp_verify_nonce($_POST['cf_meta_nonce'], 'cf_meta_save')) { return; }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) { return; }
    if (!current_user_can('edit_post', $post_id)) { return; }
    $in = isset($_POST['cf_meta']) && is_array($_POST['cf_meta']) ? wp_unslash($_POST['cf_meta']) : [];
    $pt = get_post_type($post_id);
    $keys = array_merge(array_keys(cf_meta_fields($pt)), ['seo_title', 'seo_desc', 'noindex']);
    foreach ($keys as $k) {
        $v = $in[$k] ?? '';
        $v = in_array($k, ['lead', 'summary', 'seo_desc'], true) ? sanitize_textarea_field($v) : sanitize_text_field($v);
        if ($v === '') { delete_post_meta($post_id, '_cf_' . $k); } else { update_post_meta($post_id, '_cf_' . $k, $v); }
    }
    // FAQ rows (kept as JSON text so they export and import cleanly).
    if (isset($_POST['cf_faq_present'])) {
        $fq = isset($_POST['cf_faq']) && is_array($_POST['cf_faq']) ? wp_unslash($_POST['cf_faq']) : [];
        $rows = [];
        $qs = (array) ($fq['q'] ?? []);
        foreach ($qs as $i => $q) {
            $q = sanitize_text_field($q);
            $a = cf_faq_kses_save((string) (($fq['a'][$i] ?? '')));
            if ($q === '' || $a === '') { continue; }
            $row = ['q' => $q, 'a' => $a];
            $g = sanitize_text_field((string) ($fq['g'][$i] ?? ''));
            if ($g !== '') { $row['g'] = $g; }
            $rows[] = $row;
        }
        if ($rows) { update_post_meta($post_id, '_cf_faqs', wp_slash(wp_json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))); }
        else { delete_post_meta($post_id, '_cf_faqs'); }
    }
});

/** Like cf_faq_kses but keeps {{tokens}} so phone and email stay editable in Settings. */
function cf_faq_kses_save($html) {
    $html = trim($html);
    if ($html !== '' && !preg_match('/<(p|ul|ol)[\s>]/i', $html)) { $html = wpautop($html); }
    return trim(wp_kses($html, [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href' => true, 'title' => true, 'rel' => true, 'target' => true],
    ]));
}
