<?php
/**
 * In-app notification + email for every event (Section 11).
 * Email goes out through Brevo or Resend (MAIL_PROVIDER in app/config/mail.php); every attempt is logged to storage/mail.log.
 */
class Notifier
{
    /** In-app notification, and the same message by email with a button to the page */
    public static function notify(int $userId, string $title, string $body = '', string $link = '', bool $email = true): void
    {
        DB::insert('tbl_notifications', [
            'user_id' => $userId, 'title' => $title, 'body' => $body, 'link' => $link,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($email) {
            $to = DB::value('SELECT user_email FROM tbl_users WHERE user_id = ?', [$userId]);
            if ($to) {
                self::mail($to, $title, $body, $link ? ['Open in my account', self::absolute($link)] : null);
            }
        }
    }

    /** Notify every active Administrator */
    public static function admins(string $title, string $body = '', string $link = '', bool $email = true): void
    {
        $ids = DB::all("SELECT user_id FROM tbl_users WHERE role_id = ? AND status = 'active'", [Auth::ADMIN]);
        foreach ($ids as $r) {
            self::notify((int) $r['user_id'], $title, $body, $link, $email);
        }
    }

    /**
     * Send one email. $action = [button label, absolute URL] adds a button (and the plain link).
     * $unsubscribe = absolute link shown at the bottom (announcement emails to subscribers).
     * Returns true when the mail provider accepted it.
     */
    public static function mail(string $to, string $subject, string $body, ?array $action = null, string $unsubscribe = ''): bool
    {
        $name = clinic_name();
        $subject = "$name - $subject";
        $text = $body . ($action ? "\n\n{$action[0]}: {$action[1]}" : '')
            . "\n\n--\n$name\n" . setting('address') . "\nTel: " . setting('phone') . "\n" . setting('email')
            . ($unsubscribe ? "\n\nStop these emails: $unsubscribe" : '');

        $html = self::html($subject, $body, $action, $unsubscribe);
        [$ok, $result] = (defined('MAIL_PROVIDER') && MAIL_PROVIDER === 'resend')
            ? self::sendResend($to, $subject, $html, $text)
            : self::sendBrevo($to, $subject, $html, $text);

        if (!is_dir(STORAGE)) {
            mkdir(STORAGE, 0775, true);
        }
        file_put_contents(
            STORAGE . '/mail.log',
            '[' . date('Y-m-d H:i:s') . "] To: $to\nSubject: $subject\nMail (" . (defined('MAIL_PROVIDER') ? MAIL_PROVIDER : 'brevo') . '): ' . ($ok ? 'sent, id ' : 'FAILED: ') . $result . "\n"
            . (APP_DEBUG ? $text . "\n" : '') . str_repeat('-', 60) . "\n",
            FILE_APPEND
        );
        if (!$ok) {
            error_log("Email to $to failed: $result");
        }
        return $ok;
    }

    /** POST https://api.brevo.com/v3/smtp/email; returns [ok, message id or error] */
    private static function sendBrevo(string $to, string $subject, string $html, string $text): array
    {
        if (!defined('BREVO_API_KEY') || BREVO_API_KEY === '') {
            return [false, 'no BREVO_API_KEY in app/config/mail.php'];
        }
        $payload = [
            'sender' => ['name' => MAIL_FROM_NAME, 'email' => MAIL_FROM_ADDRESS],
            'to' => [['email' => $to]],
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ];
        if (defined('MAIL_REPLY_TO') && MAIL_REPLY_TO !== '') {
            $payload['replyTo'] = ['email' => MAIL_REPLY_TO, 'name' => MAIL_FROM_NAME];
        }
        [$status, $json, $raw] = self::postJson('https://api.brevo.com/v3/smtp/email', $payload, ['api-key: ' . BREVO_API_KEY]);
        if ($status === 0) {
            return [false, 'network error: ' . $raw];
        }
        if ($status >= 200 && $status < 300 && !empty($json['messageId'])) {
            return [true, $json['messageId']];
        }
        return [false, "Brevo HTTP $status " . ($json['message'] ?? substr($raw, 0, 300))];
    }

    /** JSON POST with curl; returns [http status (0 = network error), decoded body, raw body or error] */
    private static function postJson(string $url, array $payload, array $headers): array
    {
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => array_merge($headers, ['Content-Type: application/json', 'Accept: application/json']),
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $raw = curl_exec($c);
        $status = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $error = curl_error($c);
        curl_close($c);
        if ($raw === false) {
            return [0, [], $error];
        }
        return [$status, json_decode($raw, true) ?: [], $raw];
    }

    /** POST https://api.resend.com/emails; returns [ok, message id or error] */
    private static function sendResend(string $to, string $subject, string $html, string $text): array
    {
        if (!defined('RESEND_API_KEY') || RESEND_API_KEY === '') {
            return [false, 'no RESEND_API_KEY in app/config/mail.php'];
        }
        $payload = [
            'from' => MAIL_FROM_NAME . ' <' . MAIL_FROM_ADDRESS . '>',
            'to' => [$to],
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
        ];
        if (defined('MAIL_REPLY_TO') && MAIL_REPLY_TO !== '') {
            $payload['reply_to'] = MAIL_REPLY_TO;
        }
        $c = curl_init('https://api.resend.com/emails');
        curl_setopt_array($c, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . RESEND_API_KEY, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $response = curl_exec($c);
        $status = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        $error = curl_error($c);
        curl_close($c);
        if ($response === false) {
            return [false, 'network error: ' . $error];
        }
        $json = json_decode($response, true) ?: [];
        if ($status >= 200 && $status < 300 && !empty($json['id'])) {
            return [true, $json['id']];
        }
        return [false, "HTTP $status " . ($json['message'] ?? substr($response, 0, 300))];
    }

    /** Branded HTML email (inline styles: email programs ignore stylesheets) */
    private static function html(string $subject, string $body, ?array $action, string $unsubscribe = ''): string
    {
        $paragraphs = '';
        foreach (preg_split('/\n{2,}/', trim($body)) as $p) {
            $paragraphs .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#1f2937">' . nl2br(e($p)) . '</p>';
        }
        $button = '';
        if ($action) {
            $button = '<p style="margin:24px 0 8px"><a href="' . e($action[1]) . '" style="display:inline-block;background:#1b4fc8;color:#ffffff;'
                . 'text-decoration:none;font-weight:bold;font-size:15px;padding:12px 26px;border-radius:30px">' . e($action[0]) . '</a></p>'
                . '<p style="margin:0 0 14px;font-size:12px;color:#6b7280">If the button does not work, copy this link into your browser:<br>'
                . '<a href="' . e($action[1]) . '" style="color:#1b4fc8;word-break:break-all">' . e($action[1]) . '</a></p>';
        }
        $name = e(clinic_name());
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . e($subject) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#e8eff9;font-family:Arial,Helvetica,sans-serif">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8eff9;padding:24px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden">'
            . '<tr><td style="background:#0b2e7a;padding:22px 28px;color:#ffffff">'
            . '<div style="font-size:20px;font-weight:bold;letter-spacing:.5px">' . $name . '</div>'
            . '<div style="font-size:12px;font-weight:bold;letter-spacing:1px;color:#9db8f2;margin-top:4px">' . e(setting('tagline')) . '</div></td></tr>'
            . '<tr><td style="padding:28px">' . $paragraphs . $button . '</td></tr>'
            . '<tr><td style="background:#f6f8fc;padding:18px 28px;font-size:12px;line-height:1.6;color:#6b7280">'
            . '<strong style="color:#0b2e7a">' . $name . '</strong><br>' . e(setting('address')) . '<br>'
            . 'Tel: <a href="' . e(tel_href(setting('phone'))) . '" style="color:#1b4fc8">' . e(setting('phone')) . '</a> &nbsp; '
            . 'Email: <a href="mailto:' . e(setting('email')) . '" style="color:#1b4fc8">' . e(setting('email')) . '</a><br>'
            . 'For urgent dental problems please call the clinic. This message was sent automatically.'
            . ($unsubscribe ? '<br><a href="' . e($unsubscribe) . '" style="color:#6b7280">Unsubscribe from clinic announcements</a>' : '') . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    public static function absolute(string $path): string
    {
        if (empty($_SERVER['HTTP_HOST'])) {
            // command line (reminder job): no request to read the address from
            return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url($path);
    }
}
