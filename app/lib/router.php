<?php
class Router
{
    private static $routes = [];

    public static function add($method, $pattern, $handler)
    {
        $re = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);
        self::$routes[] = [$method, '#^' . $re . '$#u', $handler];
    }

    public static function get($p, $h) { self::add('GET', $p, $h); }
    public static function post($p, $h) { self::add('POST', $p, $h); }
    public static function any($p, $h) { self::add('GET', $p, $h); self::add('POST', $p, $h); }

    public static function path()
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = rawurldecode($uri ?: '/');
        $uri = preg_replace('#/index\.php(?=/|$)#', '', $uri); // fonctionne aussi sans réécriture d'URL (/index.php/admin)
        $b = base_path();
        if ($b !== '' && strpos($uri, $b) === 0) { $uri = substr($uri, strlen($b)); }
        if ($uri === '' || $uri[0] !== '/') { $uri = '/' . $uri; }
        return $uri;
    }

    public static function dispatch()
    {
        $path = self::path();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'HEAD') { $method = 'GET'; }
        if ($path !== '/' && substr($path, -1) === '/') { $path = rtrim($path, '/'); }

        // préfixe de langue /en /pt /ar
        $lang = 'fr';
        if (preg_match('#^/(en|pt|ar)(/.*)?$#', $path, $m)) { $lang = $m[1]; $path = $m[2] ?? '/'; if ($path === '') { $path = '/'; } }
        i18n_load($lang);

        $allowed = false;
        foreach (self::$routes as $r) {
            if (preg_match($r[1], $path, $mm)) {
                if ($r[0] !== $method) { $allowed = true; continue; }
                $args = [];
                foreach ($mm as $k => $v) { if (is_string($k)) { $args[] = $v; } }
                call_user_func_array($r[2], $args);
                return;
            }
        }
        if ($allowed) { json_err('method_not_allowed', 'Méthode non autorisée', 405); }
        self::not_found();
    }

    public static function not_found()
    {
        http_response_code(404);
        if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) { json_err('not_found', 'Ressource introuvable', 404); }
        View::page('site/404', [], t('err.404'));
        exit;
    }
}
