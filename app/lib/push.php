<?php
/** Web Push avec VAPID, notifications sans charge utile : le service worker récupère le message sur /api/v1/push/latest. */
class Push
{
    public static function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    public static function generate_keys()
    {
        $res = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (!$res) { return false; }
        openssl_pkey_export($res, $pem);
        $d = openssl_pkey_get_details($res);
        $x = str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
        set_setting('vapid_pem_enc', Secrets::enc($pem));
        set_setting('vapid_public', self::b64u("\x04" . $x . $y));
        return true;
    }

    public static function public_key() { return setting('vapid_public', ''); }

    private static function der_to_raw($der)
    {
        $o = 2;
        if (ord($der[1]) & 0x80) { $o = 2 + (ord($der[1]) & 0x7f); }
        $rl = ord($der[$o + 1]);
        $r = substr($der, $o + 2, $rl);
        $o2 = $o + 2 + $rl;
        $sl = ord($der[$o2 + 1]);
        $s = substr($der, $o2 + 2, $sl);
        $r = str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
        return $r . $s;
    }

    private static function jwt($aud)
    {
        $pem = Secrets::dec(setting('vapid_pem_enc', ''));
        if (!$pem) { return null; }
        $h = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $c = self::b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => 'mailto:' . setting('contact_email', 'info@casp-acsp.org')]));
        $sig = '';
        if (!openssl_sign($h . '.' . $c, $sig, $pem, OPENSSL_ALGO_SHA256)) { return null; }
        return $h . '.' . $c . '.' . self::b64u(self::der_to_raw($sig));
    }

    /** Envoie un réveil à une souscription. Renvoie le code HTTP. */
    public static function ping($endpoint)
    {
        $p = parse_url($endpoint);
        if (empty($p['scheme']) || empty($p['host'])) { return 0; }
        $aud = $p['scheme'] . '://' . $p['host'];
        $jwt = self::jwt($aud);
        if (!$jwt) { return 0; }
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Authorization: vapid t=' . $jwt . ', k=' . self::public_key(), 'TTL: 300', 'Urgency: high', 'Content-Length: 0']]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code;
    }

    /** Met en file une notification (traitée par le worker). $type : turn|result|final|news */
    public static function queue($type, $title, $body, $url = '/direct', $country = null)
    {
        set_setting('push_last', json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'ts' => time()], JSON_UNESCAPED_UNICODE));
        DB::insert('jobs_queue', ['type' => 'push', 'payload' => json_encode(['type' => $type, 'country' => $country, 'offset' => 0]), 'run_at' => now()]);
    }

    /** Traite un lot de 80 souscriptions. Renvoie true si terminé. */
    public static function process($payload)
    {
        $type = $payload['type'] ?? 'news';
        $offset = (int)($payload['offset'] ?? 0);
        $subs = DB::all('SELECT * FROM push_subs ORDER BY id ASC LIMIT 80 OFFSET ' . $offset);
        foreach ($subs as $s) {
            $types = $s['types'] ? explode(',', $s['types']) : ['turn', 'result', 'final', 'news'];
            if (!in_array($type, $types, true)) { continue; }
            if (!empty($payload['country']) && $s['country'] && strtolower($s['country']) !== strtolower($payload['country']) && $type === 'result') { /* abonnement à un pays : reçoit aussi les résultats généraux */ }
            $code = self::ping($s['endpoint']);
            if ($code === 404 || $code === 410) { DB::exec('DELETE FROM push_subs WHERE id=?', [$s['id']]); }
        }
        return count($subs) < 80;
    }
}
