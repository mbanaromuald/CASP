<?php
class View
{
    public static $title = '';
    public static $desc = '';
    public static $og = '';
    public static $bodyClass = '';

    /** Rend app/views/$tpl.php dans le gabarit $layout. */
    public static function render($tpl, $vars = [], $layout = 'site/layout')
    {
        $content = self::partial($tpl, $vars);
        if ($layout === null) { return $content; }
        return self::partial($layout, array_merge($vars, ['content' => $content]));
    }

    public static function partial($tpl, $vars = [])
    {
        $file = ROOT . '/app/views/' . $tpl . '.php';
        if (!is_file($file)) { throw new RuntimeException('Vue introuvable : ' . $tpl); }
        extract($vars, EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    public static function page($tpl, $vars = [], $title = '', $desc = '')
    {
        self::$title = $title;
        self::$desc = $desc;
        echo self::render($tpl, $vars);
    }

    public static function admin($tpl, $vars = [], $title = '')
    {
        self::$title = $title;
        echo self::render($tpl, $vars, 'admin/layout');
    }
}
