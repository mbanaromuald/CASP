<?php
class Mailer
{
    private static function b64h($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; }

    private static function expect($fp, $codes)
    {
        $line = '';
        while (($l = fgets($fp, 1024)) !== false) {
            $line .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') { break; }
        }
        $code = (int)substr($line, 0, 3);
        if (!in_array($code, (array)$codes, true)) { throw new RuntimeException('SMTP: ' . trim($line)); }
        return $line;
    }

    private static function cmd($fp, $c, $codes) { fwrite($fp, $c . "\r\n"); return self::expect($fp, $codes); }

    public static function configured() { return (bool)setting('smtp_host') || setting('mail_driver') === 'mail'; }

    /** Enveloppe HTML aux couleurs de la charte. */
    public static function wrap($html, $unsubUrl = null)
    {
        $extra = trim((string)setting('newsletter_footer', ''));
        $foot = $unsubUrl ? ($extra !== '' ? '<p style="font-size:12px;color:#777;margin-top:24px">' . nl2br(e($extra)) . '</p>' : '') . '<p style="font-size:12px;color:#777;margin-top:12px">Vous recevez ce message car vous êtes abonné(e) à la newsletter de la CASP.<br><a href="' . e($unsubUrl) . '" style="color:#777">Se désabonner en un clic</a></p>' : '';
        return '<!doctype html><html><body style="margin:0;background:#f5f2ed;font-family:Arial,Helvetica,sans-serif;color:#0d0d0d"><div style="max-width:620px;margin:0 auto;background:#fff">'
            . '<div style="background:#0d0d0d;padding:22px 28px"><img src="' . e(site_url()) . '/assets/img/logo-white-bg.png" alt="CASP" width="260" style="display:block;border:0"></div>'
            . '<div style="padding:28px;line-height:1.6;font-size:16px">' . $html . $foot . '</div>'
            . '<div style="background:#0d0d0d;color:#aaa;padding:16px 28px;font-size:12px">Coupe d\'Afrique de Slam Poésie · Yaoundé · info@casp-acsp.org</div></div></body></html>';
    }

    /** Envoie un message. Renvoie [bool ok, string erreur]. */
    public static function send($to, $subject, $html, $opts = [])
    {
        $from = setting('mail_from', 'no-reply@' . preg_replace('/^www\./', '', parse_url(site_url(), PHP_URL_HOST) ?: 'localhost'));
        $fromName = setting('mail_from_name', 'CASP');
        $text = $opts['text'] ?? trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</p>|</h\d>|</li>#i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $bound = 'b' . bin2hex(random_bytes(8));
        $hdr = ['Date: ' . gmdate('r'), 'From: ' . self::b64h($fromName) . ' <' . $from . '>', 'To: <' . $to . '>', 'Subject: ' . self::b64h($subject), 'MIME-Version: 1.0',
            'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . (parse_url(site_url(), PHP_URL_HOST) ?: 'localhost') . '>', 'Content-Type: multipart/alternative; boundary="' . $bound . '"'];
        if (!empty($opts['unsub'])) { $hdr[] = 'List-Unsubscribe: <' . $opts['unsub'] . '>'; $hdr[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'; }
        $rt = $opts['reply_to'] ?? setting('mail_reply_to', '');
        if (!empty($rt) && filter_var($rt, FILTER_VALIDATE_EMAIL)) { $hdr[] = 'Reply-To: ' . $rt; }
        $body = '--' . $bound . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
            . '--' . $bound . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . '--' . $bound . "--\r\n";

        $host = setting('smtp_host');
        if (!$host) {
            $ok = @mail($to, self::b64h($subject), $body, implode("\r\n", array_slice($hdr, 5)) . "\r\nFrom: " . self::b64h($fromName) . ' <' . $from . '>', '-f' . $from);
            return [$ok, $ok ? '' : 'mail() a échoué'];
        }
        try {
            $secure = setting('smtp_secure', 'tls');
            $port = (int)setting('smtp_port', $secure === 'ssl' ? 465 : 587);
            $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $en, $es, 15);
            if (!$fp) { throw new RuntimeException("Connexion SMTP impossible ($es)"); }
            stream_set_timeout($fp, 15);
            self::expect($fp, 220);
            $ehlo = parse_url(site_url(), PHP_URL_HOST) ?: 'localhost';
            self::cmd($fp, 'EHLO ' . $ehlo, 250);
            if ($secure === 'tls') {
                self::cmd($fp, 'STARTTLS', 220);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new RuntimeException('STARTTLS refusé'); }
                self::cmd($fp, 'EHLO ' . $ehlo, 250);
            }
            $user = setting('smtp_user');
            if ($user) {
                self::cmd($fp, 'AUTH LOGIN', 334);
                self::cmd($fp, base64_encode($user), 334);
                self::cmd($fp, base64_encode(Secrets::dec(setting('smtp_pass_enc', ''))), 235);
            }
            self::cmd($fp, 'MAIL FROM:<' . $from . '>', 250);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::cmd($fp, 'DATA', 354);
            $data = implode("\r\n", $hdr) . "\r\n\r\n" . $body;
            $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $data));
            $data = str_replace("\n", "\r\n", $data);
            fwrite($fp, $data . "\r\n.\r\n");
            self::expect($fp, 250);
            self::cmd($fp, 'QUIT', [221, 250]);
            fclose($fp);
            return [true, ''];
        } catch (Throwable $e) {
            log_error('MAIL ' . $e->getMessage());
            return [false, $e->getMessage()];
        }
    }
}
