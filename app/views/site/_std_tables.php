<?php
$fmt = function ($rows) {
    $o = '<table class="tbl std"><thead><tr><th>#</th><th>' . e(t('std.slammer')) . '</th><th>' . e(t('std.country')) . '</th><th class="num">' . e(t('std.score')) . '</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $name = ($GLOBALS['LANG'] !== 'fr' && !empty($r['country_name_en'])) ? $r['country_name_en'] : $r['country_name'];
        $o .= '<tr data-country="' . e($r['country']) . '" data-key="' . (int)$r['cid'] . '"><td>' . (int)$r['rank'] . '</td><td><a href="' . e(url('/slameurs/' . $r['cid'])) . '">' . e($r['candidate']) . '</a></td><td>' . e(flag($r['country'])) . ' ' . e($name) . '</td><td class="num">' . number_format((float)$r['score'], 2, ',', '') . '</td></tr>';
    }
    return $o . '</tbody></table>';
};
?>
<div data-pane="general"><?= $std['general'] ? $fmt($std['general']) : '' ?></div>
<?php foreach ($std['rounds'] as $r): ?>
<div data-pane="r<?= (int)$r['id'] ?>" hidden>
<?php foreach ($r['groups'] as $g => $rows): ?><?php if (count($r['groups']) > 1): ?><h3><?= e(t('std.group')) ?> <?= e($g) ?></h3><?php endif; ?><?= $fmt($rows) ?><?php endforeach; ?>
<?php if (!$r['groups']): ?><p class="muted"><?= e(t('std.empty')) ?></p><?php endif; ?>
</div>
<?php endforeach; ?>
