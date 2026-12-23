<?php
$GLOBALS['LANG'] = 'fr';
$GLOBALS['I18N'] = [];

function i18n_load($lang)
{
    $GLOBALS['LANG'] = $lang;
    $f = ROOT . '/app/lang/' . $lang . '.php';
    $GLOBALS['I18N'] = is_file($f) ? (require $f) : [];
}

function t($key, $vars = [])
{
    $s = $GLOBALS['I18N'][$key] ?? null;
    if ($s === null) {
        static $fr = null;
        if ($fr === null) { $fr = is_file(ROOT . '/app/lang/fr.php') ? (require ROOT . '/app/lang/fr.php') : []; }
        $s = $fr[$key] ?? $key;
    }
    foreach ($vars as $k => $v) { $s = str_replace('{' . $k . '}', (string)$v, $s); }
    return $s;
}

function supported_langs() { return ['fr', 'en', 'pt', 'ar']; }

function lang_is_rtl() { return ($GLOBALS['LANG'] ?? 'fr') === 'ar'; }

/** Choisit le champ _fr/_en d'une ligne selon la langue (repli sur le français). */
function lf($row, $field)
{
    $l = $GLOBALS['LANG'] ?? 'fr';
    $k = $field . '_' . $l;
    if (isset($row[$k]) && $row[$k] !== null && $row[$k] !== '') { return $row[$k]; }
    return $row[$field . '_fr'] ?? '';
}
