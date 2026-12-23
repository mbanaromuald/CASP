<section class="sec"><p class="crumb"><a href="<?= e(url('/pays/' . $c['iso2'])) ?>"><?= e(flag($c['iso2'])) ?> <?= e(Content::country_name($c)) ?></a></p>
<h1 class="h1"><?= e($c['stage_name'] ?: $c['full_name']) ?><?php if ($c['stage_name'] && $c['stage_name'] !== $c['full_name']): ?> <small><?= e($c['full_name']) ?></small><?php endif; ?></h1>
<?php if ($c['photo']): ?><img class="portrait" src="<?= e(aurl('/' . $c['photo'])) ?>" alt="<?= e($c['full_name']) ?>"><?php endif; ?>
<?php if ($c['bio']): ?><div class="prose"><p><?= nl2br(e($c['bio'])) ?></p></div><?php endif; ?>
<?php if ($c['video_url'] && preg_match('#^https://(www\.)?(youtube\.com|youtu\.be)/#', $c['video_url'])): ?><?= View::partial('site/_video', ['ref' => $c['video_url']]) ?><?php endif; ?>
<h2 class="h2"><?= e(t('country.parts')) ?></h2>
<ul class="facts"><?php foreach ($parts as $p): ?><li><b>CASP <?= (int)$p['year'] ?></b><?= e($p['result'] ?: '—') ?></li><?php endforeach; ?></ul>
<?php if ($perfs): ?><h2 class="h2"><?= e(t('cand.perfs')) ?></h2>
<table class="tbl"><thead><tr><th><?= e(t('nav.editions')) ?></th><th><?= e(t('std.round')) ?></th><th class="num"><?= e(t('std.score')) ?></th></tr></thead><tbody>
<?php foreach ($perfs as $p): ?><tr><td><?= (int)$p['year'] ?></td><td><?= e($p['label']) ?></td><td class="num"><?= number_format((float)$p['final_score'], 2, ',', '') ?></td></tr><?php endforeach; ?></tbody></table>
<?php endif; ?>
<?php foreach ($perfs as $p): if ($p['text_consent'] && ($p['text_body'] || $p['ai_summary'])): ?>
  <h2 class="h2"><?= e(t('cand.text')) ?></h2>
  <?php if ($p['ai_summary']): $s = json_decode($p['ai_summary'], true); if (is_array($s)): ?>
  <aside class="ai-note"><b><?= e(t('ai.generated')) ?></b><p><?= e($s['summary'] ?? '') ?></p>
  <?php if (!empty($s['themes'])): ?><p><?= e(t('cand.themes')) ?> : <?= e(implode(', ', (array)$s['themes'])) ?></p><?php endif; ?>
  <?php if (!empty($s['odd'])): ?><p>ODD : <?= e(implode(', ', (array)$s['odd'])) ?></p><?php endif; ?></aside><?php endif; endif; ?>
  <?php if ($p['text_body']): ?><div class="prose poem"><?= nl2br(e($p['text_body'])) ?></div><?php endif; ?>
<?php break; endif; endforeach; ?>
</section>
