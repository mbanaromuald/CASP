<?php
class Auth
{
    private static $user = false;

    public static function user()
    {
        if (self::$user === false) {
            self::$user = null;
            if (!empty($_SESSION['uid'])) {
                $u = DB::one('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]);
                self::$user = $u ?: null;
            }
        }
        return self::$user;
    }

    public static function id() { $u = self::user(); return $u ? (int)$u['id'] : null; }

    public static function role() { $u = self::user(); return $u ? $u['role'] : null; }

    /** Droits par rôle (matrice B.13.1). */
    public static function perms()
    {
        return [
            'superadmin' => ['*'],
            'admin' => ['users', 'network', 'competition', 'live', 'content', 'comms', 'ai', 'moderate', 'audit', 'settings_basic', 'team'],
            'com' => ['content', 'comms', 'ai', 'moderate_light'],
            'regie' => ['live', 'competition_light', 'moderate', 'comms_push'],
            'jury' => ['score'],
            'ambassador' => ['own_country'],
            'moderator' => ['moderate'],
        ];
    }

    public static function can($perm)
    {
        $r = self::role();
        if (!$r) { return false; }
        $p = self::perms();
        if (!isset($p[$r])) { return false; }
        return in_array('*', $p[$r], true) || in_array($perm, $p[$r], true);
    }

    public static function require_perm($perm)
    {
        if (!self::user()) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) { json_err('unauthorized', 'Connexion requise', 401); }
            redirect(aurl('/admin/login'));
        }
        if (!self::can($perm)) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) { json_err('forbidden', 'Droits insuffisants', 403); }
            http_response_code(403);
            echo View::render('admin/forbidden', [], 'admin/layout');
            exit;
        }
    }

    public static function attempt($email, $pass, $totp = '')
    {
        $key = 'login:' . ip_hash();
        if (!RateLimit::hit($key, 8, 600)) { return 'locked'; }
        $u = DB::one('SELECT * FROM users WHERE email=? AND active=1', [mb_strtolower(trim($email))]);
        if (!$u || !password_verify($pass, $u['pass'])) { return 'bad'; }
        if (!empty($u['totp_secret'])) {
            if ($totp === '' ) { return 'need_totp'; }
            if (!TOTP::verify($u['totp_secret'], $totp)) { return 'bad_totp'; }
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        self::$user = false;
        DB::exec('UPDATE users SET last_login=? WHERE id=?', [now(), $u['id']]);
        if (password_needs_rehash($u['pass'], self::algo())) { DB::exec('UPDATE users SET pass=? WHERE id=?', [self::hash($pass), $u['id']]); }
        audit('login', 'user', $u['id']);
        return 'ok';
    }

    public static function algo() { return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT; }

    public static function hash($p) { return password_hash($p, self::algo()); }

    public static function logout()
    {
        audit('logout', 'user', self::id());
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = false;
    }
}

class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(24)); }
        return $_SESSION['csrf'];
    }

    public static function field() { return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">'; }

    public static function check()
    {
        $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) { json_err('csrf', 'Jeton de sécurité invalide, rechargez la page', 419); }
            http_response_code(419);
            echo 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
            exit;
        }
    }
}

class RateLimit
{
    /** Renvoie false si la limite est dépassée. */
    public static function hit($key, $max, $windowSec)
    {
        $now = time();
        try {
            $r = DB::one('SELECT hits, reset_at FROM rate_limits WHERE k=?', [$key]);
            if (!$r || (int)$r['reset_at'] < $now) {
                if ($r) { DB::exec('UPDATE rate_limits SET hits=1, reset_at=? WHERE k=?', [$now + $windowSec, $key]); }
                else { DB::exec('INSERT INTO rate_limits (k, hits, reset_at) VALUES (?,?,?)', [$key, 1, $now + $windowSec]); }
                return true;
            }
            if ((int)$r['hits'] >= $max) { return false; }
            DB::exec('UPDATE rate_limits SET hits = hits + 1 WHERE k=?', [$key]);
            return true;
        } catch (Throwable $e) { return true; }
    }

    public static function guard($name, $max, $window)
    {
        if (!self::hit($name . ':' . ip_hash(), $max, $window)) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) { json_err('rate_limited', 'Trop de requêtes, réessayez plus tard', 429); }
            http_response_code(429);
            echo 'Trop de requêtes. Réessayez plus tard.';
            exit;
        }
    }
}

class TOTP
{
    const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret()
    {
        $s = '';
        for ($i = 0; $i < 16; $i++) { $s .= self::B32[random_int(0, 31)]; }
        return $s;
    }

    private static function b32decode($s)
    {
        $s = strtoupper(preg_replace('/[^A-Z2-7]/', '', $s));
        $bits = '';
        foreach (str_split($s) as $c) { $bits .= str_pad(decbin(strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT); }
        $out = '';
        foreach (str_split($bits, 8) as $b) { if (strlen($b) === 8) { $out .= chr(bindec($b)); } }
        return $out;
    }

    public static function code($secret, $slice = null)
    {
        if ($slice === null) { $slice = (int)floor(time() / 30); }
        $key = self::b32decode($secret);
        $msg = pack('N2', 0, $slice);
        $h = hash_hmac('sha1', $msg, $key, true);
        $o = ord($h[19]) & 15;
        $n = ((ord($h[$o]) & 0x7f) << 24) | ((ord($h[$o + 1]) & 0xff) << 16) | ((ord($h[$o + 2]) & 0xff) << 8) | (ord($h[$o + 3]) & 0xff);
        return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function verify($secret, $code)
    {
        $code = preg_replace('/\D/', '', (string)$code);
        $s = (int)floor(time() / 30);
        for ($i = -1; $i <= 1; $i++) { if (hash_equals(self::code($secret, $s + $i), $code)) { return true; } }
        return false;
    }

    public static function uri($secret, $email)
    {
        return 'otpauth://totp/CASP:' . rawurlencode($email) . '?secret=' . $secret . '&issuer=CASP';
    }
}
