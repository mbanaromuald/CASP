<article class="sec narrow"><p class="crumb"><a href="<?= e(url('/actualites')) ?>"><?= e(t('nav.news')) ?></a></p>
<h1 class="h1"><?= e($n['title']) ?></h1><p class="meta"><?= e(fmt_date($n['published_at'])) ?><?= $n['category'] ? ' · ' . e($n['category']) : '' ?><?= $n['ai_generated'] ? ' · ' . e(t('ai.generated')) : '' ?></p>
<?php if ($n['cover']): ?><img class="cover" src="<?= e(aurl('/' . $n['cover'])) ?>" alt="<?= e($n['title']) ?>"><?php endif; ?>
<div class="prose"><?= $n['body'] /* HTML assaini à l'enregistrement */ ?></div>
<p class="share"><button class="btn ghost" type="button" data-share="<?= e($n['title']) ?>"><?= e(t('share')) ?></button></p>
<?php if ($alts): ?><p class="meta"><?php foreach ($alts as $a): ?><a href="<?= e(url('/actualites/' . $a['slug'], $a['lang'])) ?>" hreflang="<?= e($a['lang']) ?>"><?= strtoupper(e($a['lang'])) ?></a> <?php endforeach; ?></p><?php endif; ?>
</article>
