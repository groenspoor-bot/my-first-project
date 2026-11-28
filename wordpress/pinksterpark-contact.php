<?php
/**
 * Pinksterpark: home page "Get in Contact with Us" form endpoint.
 * POST /wp-json/pinksterpark/v1/contact  (JSON: name, email, phone, topic, message, consent, ts, company)
 * - Emails the Pinksterpark Office (WordPress option pp_application_admin_email, default admin@pinksterpark.co.za)
 *   with Reply-To set to the enquirer, and sends the enquirer a short acknowledgement.
 * - Spam protection: hidden honeypot field "company", minimum fill time, per-IP rate limit, link limit.
 *
 * Installed on pinksterpark.co.za as Code Snippets snippet "Pinksterpark contact form endpoint".
 * Source of truth: paste the contents (without the opening <?php line) into the snippet when this file changes.
 */
if (!defined('ABSPATH')) { exit; }

add_action('rest_api_init', function () {
    register_rest_route('pinksterpark/v1', '/contact', array(
        'methods' => 'POST',
        'callback' => 'ppcontact_handle',
        'permission_callback' => '__return_true',
    ));
});

function ppcontact_err($code, $msg, $status) { return new WP_Error($code, $msg, array('status' => $status)); }

function ppcontact_handle(WP_REST_Request $r) {
    $ip  = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0';
    $key = 'ppcontact_rl_' . md5($ip);
    $n   = (int) get_transient($key);
    if ($n >= 5) { return ppcontact_err('pp_rate', 'Too many messages in a short time. Please try again in a few minutes.', 429); }

    $p = $r->get_json_params();
    if (!is_array($p)) { return ppcontact_err('pp_bad', 'Invalid request.', 400); }

    // Bots: filled honeypot or form submitted within three seconds of loading.
    $ts = isset($p['ts']) ? (float) $p['ts'] : 0;
    if (!empty($p['company']) || ($ts > 0 && (microtime(true) * 1000 - $ts) < 3000)) {
        return array('ok' => true); // pretend success, send nothing
    }

    $name    = sanitize_text_field(isset($p['name']) ? $p['name'] : '');
    $email   = sanitize_email(isset($p['email']) ? $p['email'] : '');
    $phone   = sanitize_text_field(isset($p['phone']) ? $p['phone'] : '');
    $topic   = sanitize_text_field(isset($p['topic']) ? $p['topic'] : '');
    $message = sanitize_textarea_field(isset($p['message']) ? $p['message'] : '');
    $consent = !empty($p['consent']);

    if ($name === '' || strlen($name) > 120) { return ppcontact_err('pp_name', 'Please enter your name.', 400); }
    if (!is_email($email)) { return ppcontact_err('pp_email', 'Please enter a valid email address.', 400); }
    if (strlen($message) < 5 || strlen($message) > 5000) { return ppcontact_err('pp_message', 'Please write a short message (up to 5000 characters).', 400); }
    if ($topic === '' || strlen($topic) > 160) { return ppcontact_err('pp_topic', 'Please choose what your message is about.', 400); }
    if (!$consent) { return ppcontact_err('pp_consent', 'Please tick the box to agree that we may use your details to reply.', 400); }
    if (preg_match_all('#https?://#i', $message) > 2) { return ppcontact_err('pp_links', 'Please remove the links from your message.', 400); }

    set_transient($key, $n + 1, 10 * MINUTE_IN_SECONDS);

    $to = get_option('pp_application_admin_email', 'admin@pinksterpark.co.za');
    if (!is_email($to)) { $to = 'admin@pinksterpark.co.za'; }
    $row = function ($k, $v) { return '<tr><td style="color:#666;padding:4px 14px 4px 0;vertical-align:top;white-space:nowrap">' . esc_html($k) . '</td><td style="padding:4px 0">' . nl2br(esc_html($v)) . '</td></tr>'; };
    $html = '<div style="font-family:Segoe UI,Arial,sans-serif;color:#222;max-width:680px"><h2 style="color:#004274;margin:0 0 12px">New message from the Pinksterpark website</h2><table style="border-collapse:collapse;font-size:15px">'
        . $row('Name', $name) . $row('Email', $email) . $row('Phone', $phone !== '' ? $phone : '-') . $row('About', $topic) . $row('Message', $message)
        . '</table><p style="color:#888;font-size:12px;margin-top:18px">Sent from the "Get in Contact with Us" form on pinksterpark.co.za. Reply to this email to answer ' . esc_html($name) . ' directly.</p></div>';
    $headers = array('Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $name . ' <' . $email . '>');
    $sent = wp_mail($to, 'Website message: ' . $topic . ' - ' . $name, $html, $headers);
    if (!$sent) { return ppcontact_err('pp_mail', 'Your message could not be sent right now. Please email admin@pinksterpark.co.za or phone +27 60 989 1144.', 500); }

    $first = trim(explode(' ', $name)[0]);
    $ack = '<div style="font-family:Segoe UI,Arial,sans-serif;color:#222;max-width:600px"><h2 style="color:#004274">Thank you, ' . esc_html($first) . '</h2>'
        . '<p>We have received your message about <b>' . esc_html($topic) . '</b>. The Pinksterpark Office will get back to you as soon as possible during office hours (Monday to Friday, 9 am to 5 pm).</p>'
        . '<p style="color:#666;font-size:13px">AFM of SA Pinkster Park Trust &middot; C/O N2 Highway &amp; Mondeor Road, Helderberg Rural, Cape Town, 7135 &middot; +27 60 989 1144</p></div>';
    wp_mail($email, 'We received your message - Pinksterpark', $ack, array('Content-Type: text/html; charset=UTF-8'));

    return array('ok' => true);
}
