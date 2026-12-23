<section class="sec"><h1 class="h1"><?= e(t('nav.media')) ?></h1>
<?php if ($streams): ?><h2 class="h2"><?= e(t('media.replays')) ?></h2><div class="vid-grid"><?php foreach ($streams as $s): ?><figure><?= View::partial('site/_video', ['ref' => $s['replay_ref']]) ?><figcaption><?= e($s['title']) ?></figcaption></figure><?php endforeach; ?></div><?php endif; ?>
<?php if ($items): ?><h2 class="h2"><?= e(t('media.photos')) ?></h2><div class="photo-grid"><?php foreach ($items as $m): ?><figure><img src="<?= e(aurl('/' . $m['path'])) ?>" alt="<?= e($m['alt'] ?: $m['title']) ?>" loading="lazy"><?php if ($m['title']): ?><figcaption><?= e($m['title']) ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div><?php endif; ?>
<?php if (!$items && !$streams): ?><p><?= e(t('media.none')) ?></p><?php endif; ?>
<p><a class="btn ghost" href="<?= e(url('/contact') . '?topic=press') ?>"><?= e(t('media.kit')) ?></a></p></section>
