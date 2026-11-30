<?php
// ============================================
// ONYX GYM — Email
// Every email is stored in `email_outbox` (Admin → Email Outbox).
// If SMTP_HOST is set in config.php it is also sent with the small SMTP client below
// (STARTTLS / SSL + AUTH LOGIN — enough for Gmail, Outlook, Mailtrap; no Composer needed).
// ============================================

/** Absolute URL for links inside emails */
function app_url(string $path = ''): string
{
    $base = APP_URL;
    if ($base === '') {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = "$scheme://$host$dir";
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Wraps content in the ONYX GYM email layout */
function email_layout(string $title, string $innerHtml, ?string $buttonText = null, ?string $buttonUrl = null): string
{
    $btn = $buttonText && $buttonUrl
        ? '<p style="margin:28px 0 8px"><a href="' . e($buttonUrl) . '" style="background:#ccff00;color:#000;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:999px;display:inline-block;letter-spacing:.04em">' . e($buttonText) . '</a></p>'
        : '';
    return '<div style="background:#0a0a0a;padding:32px 16px;font-family:Arial,Helvetica,sans-serif;color:#e8e8e8">'
        . '<div style="max-width:560px;margin:0 auto;background:#141414;border:1px solid #262626;border-radius:16px;padding:32px">'
        . '<p style="margin:0 0 24px;font-weight:800;letter-spacing:.12em;color:#ccff00">ONYX GYM</p>'
        . '<h2 style="margin:0 0 16px;color:#fff;font-size:22px">' . e($title) . '</h2>'
        . '<div style="font-size:15px;line-height:1.6;color:#cfcfcf">' . $innerHtml . '</div>' . $btn
        . '<p style="margin:32px 0 0;font-size:12px;color:#777">ONYX GYM · BGC High Ridge Tower, Taguig · hello@onyxgym.ph</p>'
        . '</div></div>';
}

/**
 * Queue (and, if SMTP is configured, send) an email.
 * $transactional = receipts / password resets: sent even if the member turned off email notifications.
 */
function send_mail(?int $userId, string $to, string $subject, string $html, bool $transactional = false): void
{
    if (!$transactional && $userId) {
        $optIn = val('SELECT email_notifications FROM users WHERE id = ?', [$userId]);
        if ($optIn !== null && !(int) $optIn) return;
    }
    $id = insert('email_outbox', [
        'user_id' => $userId, 'to_email' => $to, 'subject' => $subject, 'body_html' => $html,
        'status' => 'QUEUED', 'created_at' => now(),
    ]);
    if (SMTP_HOST === '') return;
    try {
        smtp_send($to, $subject, $html);
        update('email_outbox', ['status' => 'SENT', 'sent_at' => now()], 'id = ?', [$id]);
    } catch (Throwable $ex) {
        update('email_outbox', ['status' => 'FAILED', 'error' => mb_substr($ex->getMessage(), 0, 500)], 'id = ?', [$id]);
    }
}

/** Email a user by id using the standard layout */
function mail_user(int $userId, string $subject, string $title, string $innerHtml, ?string $buttonText = null, ?string $buttonPath = null, bool $transactional = false): void
{
    $u = row('SELECT email FROM users WHERE id = ?', [$userId]);
    if (!$u) return;
    send_mail($userId, $u['email'], $subject, email_layout($title, $innerHtml, $buttonText, $buttonPath ? app_url($buttonPath) : null), $transactional);
}

/** Minimal SMTP client. Throws RuntimeException on any server error. */
function smtp_send(string $to, string $subject, string $html): void
{
    $port = (int) SMTP_PORT;
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT,
        stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]));
    if (!$fp) throw new RuntimeException("SMTP connect failed: $errstr ($errno)");
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (?string $line, array $ok) use ($fp, $read): string {
        if ($line !== null) fwrite($fp, $line . "\r\n");
        $resp = $read();
        if (!in_array((int) substr($resp, 0, 3), $ok, true)) {
            throw new RuntimeException('SMTP error: ' . trim($resp));
        }
        return $resp;
    };

    $hostName = gethostname() ?: 'localhost';
    $cmd(null, [220]);
    $cmd("EHLO $hostName", [250]);
    if ($port !== 465) {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP STARTTLS failed');
        $cmd("EHLO $hostName", [250]);
    }
    if (SMTP_USER !== '') {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode(SMTP_USER), [334]);
        $cmd(base64_encode(SMTP_PASS), [235]);
    }
    $cmd('MAIL FROM:<' . MAIL_FROM . '>', [250]);
    $cmd('RCPT TO:<' . $to . '>', [250, 251]);
    $cmd('DATA', [354]);

    $headers = [
        'Date: ' . date('r'),
        'From: ' . '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?= <' . MAIL_FROM . '>',
        'To: <' . $to . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $body = chunk_split(base64_encode($html));
    $cmd(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.", [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
}
