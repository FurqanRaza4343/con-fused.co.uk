<?php
/**
 * Enquiry form: server-side validation, spam traps, backup copy, email, GoHighLevel webhook.
 * Furqan Raza
 */
if (!defined('ABSPATH')) { exit; }

/** Services offered in the form drop-down (labels only; sent to the CRM as text). */
function cf_form_services() {
    return [
        'Emergency electrician', 'Rewiring', 'Consumer unit / fuse board', 'EICR / fixed wire testing',
        'Landlord electrical safety certificate', 'PAT testing', 'EV charger', 'Electrical alterations',
        'Commercial electrical work', 'Fire protection / alarms', 'Emergency lighting', 'Security systems', 'Something else',
    ];
}

function cf_form_token() {
    $ts = time();
    return $ts . '.' . hash_hmac('sha256', (string) $ts, wp_salt('auth'));
}

function cf_form_token_ok($tok) {
    $p = explode('.', (string) $tok);
    if (count($p) !== 2 || !ctype_digit($p[0])) { return false; }
    if (!hash_equals(hash_hmac('sha256', $p[0], wp_salt('auth')), $p[1])) { return false; }
    $age = time() - (int) $p[0];
    return $age >= 3 && $age <= 3 * DAY_IN_SECONDS;
}

/** Render the enquiry form. $args: id, preset (service label), heading (bool) */
function cf_render_form($args = []) {
    $id = $args['id'] ?? 'enquiry';
    $preset = $args['preset'] ?? '';
    $err = isset($_GET['cf_err']) ? sanitize_key(wp_unslash($_GET['cf_err'])) : '';
    $msgs = [
        'missing' => 'Please fill in your name, phone number and email.',
        'email'   => 'That email address does not look right.',
        'privacy' => 'Please tick the box so we can contact you about your enquiry.',
        'spam'    => 'We could not send that. Please wait a few seconds and try again, or call us.',
        'rate'    => 'Too many enquiries from this connection. Please call us instead.',
    ];
    ?>
    <form class="cf-form" id="<?php echo esc_attr($id); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate>
        <input type="hidden" name="action" value="cf_enquiry">
        <input type="hidden" name="cf_tok" value="<?php echo esc_attr(cf_form_token()); ?>">
        <input type="hidden" name="cf_src" value="<?php echo esc_url(home_url(add_query_arg([]))); ?>">
        <div class="hp" aria-hidden="true"><label>Leave this empty<input type="text" name="cf_website" tabindex="-1" autocomplete="off"></label></div>
        <?php if ($err && isset($msgs[$err])) : ?>
            <p class="form-msg form-msg--err" role="alert"><?php echo esc_html($msgs[$err]); ?></p>
        <?php endif; ?>
        <label>Name<input name="cf_name" required autocomplete="name"></label>
        <label>Phone<input name="cf_phone" type="tel" required autocomplete="tel"></label>
        <label class="full">Email<input name="cf_email" type="email" required autocomplete="email"></label>
        <label>Service
            <select name="cf_service">
                <?php foreach (cf_form_services() as $s) : ?>
                    <option<?php selected(($preset !== '' ? $preset : 'Something else') === $s); ?>><?php echo esc_html($s); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Property
            <select name="cf_property">
                <option>My home</option><option>A rental property I own</option><option>A business or commercial premises</option><option>Other</option>
            </select>
        </label>
        <label class="full">What is going on?<textarea name="cf_message" rows="4"></textarea></label>
        <label class="check full"><input type="checkbox" name="cf_consent" value="1" required>
            <span>I agree to <?php echo esc_html(cf_opt('trading_name')); ?> contacting me about this enquiry. See the <a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">privacy policy</a>.</span></label>
        <div class="full"><button class="btn volt" type="submit">Send enquiry</button></div>
    </form>
    <?php
}
add_action('admin_post_nopriv_cf_enquiry', 'cf_handle_enquiry');
add_action('admin_post_cf_enquiry', 'cf_handle_enquiry');

function cf_back($code) {
    $src = isset($_POST['cf_src']) ? esc_url_raw(wp_unslash($_POST['cf_src'])) : home_url('/');
    if (strpos($src, home_url()) !== 0) { $src = home_url('/'); }
    wp_safe_redirect(add_query_arg('cf_err', $code, $src) . '#enquiry', 303);
    exit;
}

function cf_handle_enquiry() {
    if (!empty($_POST['cf_website'])) { cf_back('spam'); }               // honeypot
    if (!cf_form_token_ok($_POST['cf_tok'] ?? '')) { cf_back('spam'); }  // too fast / forged / stale

    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $rk = 'cf_rate_' . md5($ip . wp_salt('nonce'));
    $n = (int) get_transient($rk);
    if ($n >= 5) { cf_back('rate'); }
    set_transient($rk, $n + 1, HOUR_IN_SECONDS);

    $d = [
        'name'     => sanitize_text_field(wp_unslash($_POST['cf_name'] ?? '')),
        'phone'    => sanitize_text_field(wp_unslash($_POST['cf_phone'] ?? '')),
        'email'    => sanitize_email(wp_unslash($_POST['cf_email'] ?? '')),
        'service'  => sanitize_text_field(wp_unslash($_POST['cf_service'] ?? '')),
        'property' => sanitize_text_field(wp_unslash($_POST['cf_property'] ?? '')),
        'message'  => sanitize_textarea_field(wp_unslash($_POST['cf_message'] ?? '')),
        'page'     => esc_url_raw(wp_unslash($_POST['cf_src'] ?? '')),
    ];
    if ($d['name'] === '' || $d['phone'] === '' || $d['email'] === '') { cf_back('missing'); }
    if (!is_email($d['email'])) { cf_back('email'); }
    if (empty($_POST['cf_consent'])) { cf_back('privacy'); }

    // 1. Backup copy in wp-admin.
    $eid = wp_insert_post([
        'post_type' => 'cf_enquiry', 'post_status' => 'publish',
        'post_title' => $d['name'] . ' - ' . $d['service'],
        'post_content' => wp_json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ]);

    // 2. Email.
    $to = cf_opt('notify_email');
    if ($to) {
        $body = "New website enquiry\n\n";
        foreach ($d as $k => $v) { $body .= ucfirst($k) . ': ' . $v . "\n"; }
        wp_mail($to, 'Website enquiry: ' . $d['service'], $body, ['Reply-To: ' . $d['name'] . ' <' . $d['email'] . '>']);
    }

    // 3. CRM hand-off (GoHighLevel inbound webhook).
    $hook = cf_opt('ghl_webhook');
    if ($hook) {
        $parts = explode(' ', $d['name'], 2);
        $payload = [
            'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'name' => $d['name'],
            'phone' => $d['phone'], 'email' => $d['email'], 'service' => $d['service'],
            'property_type' => $d['property'], 'message' => $d['message'], 'source_page' => $d['page'],
            'source' => 'con-fused.co.uk website', 'tags' => ['website-enquiry'], 'form_name' => 'Website enquiry form',
        ];
        $res = wp_remote_post($hook, ['timeout' => 8, 'headers' => ['Content-Type' => 'application/json'], 'body' => wp_json_encode($payload)]);
        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) >= 300) { $res = wp_remote_post($hook, ['timeout' => 8, 'headers' => ['Content-Type' => 'application/json'], 'body' => wp_json_encode($payload)]); } // one retry so the GHL trigger is not lost
        $ok = !is_wp_error($res) && (int) wp_remote_retrieve_response_code($res) < 300;
        if ($eid && !is_wp_error($eid)) { update_post_meta($eid, '_cf_crm_status', $ok ? 'sent' : 'failed'); update_post_meta($eid, '_cf_crm_code', is_wp_error($res) ? $res->get_error_message() : (string) wp_remote_retrieve_response_code($res)); }
    }

    $ty = get_page_by_path('thank-you');
    wp_safe_redirect($ty ? get_permalink($ty) : home_url('/thank-you/'), 303);
    exit;
}
