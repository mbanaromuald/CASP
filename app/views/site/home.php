<section class="hero">
  <div class="hero-bg" aria-hidden="true"><img class="hero-pen logo-dark" src="<?= e(asset('img/hero-hand-white.png')) ?>" alt="" width="394" height="457"><img class="hero-pen logo-light" src="<?= e(asset('img/hero-hand-black.png')) ?>" alt="" width="394" height="457"></div>
  <div class="hero-in">
    <h1 class="engrave" data-split><span>Coupe d'Afrique</span><span>de slam poésie</span></h1>
    <p class="lead"><?= e(t('home.lead', ['n' => $stats['participants']])) ?></p>
    <?php $slides = [1 => '/a-propos', 2 => '/format', 3 => '/direct', 4 => '/pays', 5 => '/candidature']; ?>
    <div class="slides" data-slides role="region" aria-roledescription="carousel" aria-label="<?= e(t('home.slides')) ?>">
      <div class="slides-track" aria-live="off">
        <?php foreach ($slides as $i => $href): ?>
        <figure class="slide<?= $i === 1 ? ' on' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= $i ?> / <?= count($slides) ?>"<?= $i === 1 ? '' : ' aria-hidden="true"' ?>>
          <small class="slide-k"><?= e(t('home.slide' . $i . '.k')) ?></small>
          <blockquote><p><?= e(t('home.slide' . $i . '.t')) ?></p></blockquote>
          <a href="<?= e(url($href)) ?>"><?= e(t('home.slide.go')) ?></a>
        </figure>
        <?php endforeach; ?>
      </div>
      <div class="slides-ui">
        <button type="button" data-act="prev" aria-label="<?= e(t('home.slides.prev')) ?>">‹</button>
        <span class="slides-dots"><?php foreach ($slides as $i => $href): ?><button type="button" aria-label="<?= $i ?> / <?= count($slides) ?>"<?= $i === 1 ? ' aria-current="true"' : '' ?>></button><?php endforeach; ?></span>
        <button type="button" data-act="next" aria-label="<?= e(t('home.slides.next')) ?>">›</button>
        <button type="button" data-act="pause" aria-pressed="false" aria-label="<?= e(t('home.slides.pause')) ?>" data-pause="<?= e(t('home.slides.pause')) ?>" data-play="<?= e(t('home.slides.play')) ?>">❚❚</button>
        <i class="slides-bar" aria-hidden="true"><b></b></i>
      </div>
    </div>
    <div class="cta"><a class="btn" href="<?= e(url('/direct')) ?>"><?= e(t('nav.live')) ?></a><a class="btn ghost" href="<?= e(url('/classements')) ?>"><?= e(t('nav.standings')) ?></a><a class="btn ghost" href="<?= e(url('/editions')) ?>"><?= e(t('nav.editions')) ?></a></div>
    <div class="hero-live" id="home-live" hidden></div>
  </div>
  <span class="scroll-cue" aria-hidden="true"></span>
</section>

<?php $mq = array_values(array_filter(array_map('trim', explode('·', t('home.marquee'))))); ?>
<div class="marquee" aria-hidden="true"><div class="marquee-in"><?php for ($k = 0; $k < 2; $k++): ?><span><?php foreach ($mq as $i => $w): ?><b<?= $i % 2 ? ' class="engrave"' : '' ?>><?= e($w) ?></b><?php endforeach; ?></span><?php endfor; ?></div></div>

<section class="band stats" aria-label="<?= e(t('home.stats')) ?>">
  <dl>
    <div><dd data-count="<?= (int)$stats['members'] ?>">0</dd><dt><?= e(t('stat.members')) ?></dt></div>
    <div><dd data-count="<?= (int)$stats['editions'] ?>">0</dd><dt><?= e(t('stat.editions')) ?></dt></div>
    <div><dd data-count="<?= (int)$stats['participants'] ?>">0</dd><dt><?= e(t('stat.participants')) ?></dt></div>
    <div><dd data-count="<?= (int)$stats['entries'] ?>" data-suffix="+">0</dd><dt><?= e(t('stat.entries')) ?></dt></div>
  </dl>
</section>

<section class="sec">
  <div class="sec-head"><h2><?= e(t('home.champions')) ?></h2><a href="<?= e(url('/palmares')) ?>"><?= e(t('home.all')) ?></a></div>
  <div class="champs">
    <?php foreach ($champions as $c): ?>
    <a class="champ" href="<?= e(url('/slameurs/' . $c['cid'])) ?>">
      <span class="yr"><?= (int)$c['year'] ?></span>
      <strong><?= e($c['stage_name'] ?: $c['full_name']) ?></strong>
      <span><?= e(flag($c['iso2'])) ?> <?= e(Content::country_name($c)) ?> · <?= e($c['city']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($news): ?>
<section class="sec alt">
  <div class="sec-head"><h2><?= e(t('nav.news')) ?></h2><a href="<?= e(url('/actualites')) ?>"><?= e(t('home.all')) ?></a></div>
  <div class="news-grid">
    <?php foreach ($news as $n): ?>
    <article class="news-card"><a href="<?= e(url('/actualites/' . $n['slug'])) ?>">
      <?php if ($n['cover']): ?><img src="<?= e(aurl('/' . $n['cover'])) ?>" alt="" loading="lazy"><?php endif; ?>
      <small><?= e(fmt_date($n['published_at'])) ?><?= $n['category'] ? ' · ' . e($n['category']) : '' ?></small>
      <h3><?= e($n['title']) ?></h3><p><?= e(excerpt($n['excerpt'] ?: $n['body'], 130)) ?></p>
    </a></article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="sec">
  <div class="sec-head"><h2><?= e(t('nav.editions')) ?></h2><a href="<?= e(url('/editions')) ?>"><?= e(t('home.all')) ?></a></div>
  <ol class="timeline">
    <?php foreach ($editions as $ed): ?>
    <li><a href="<?= e(url('/editions/' . $ed['year'])) ?>"><span class="yr"><?= (int)$ed['year'] ?></span><strong><?= e($ed['city']) ?></strong><em><?= e(t('format.' . $ed['format'])) ?></em><?php if ($ed['status'] !== 'finished'): ?><b class="tag"><?= e(t('status.' . $ed['status'])) ?></b><?php endif; ?></a></li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="sec alt">
  <div class="sec-head"><h2><?= e(t('nav.countries')) ?></h2><a href="<?= e(url('/pays')) ?>"><?= e(t('home.all')) ?></a></div>
  <p class="flags"><?php foreach ($flags as $fi => $f): ?><a style="--i:<?= (int)$fi ?>" href="<?= e(url('/pays/' . $f['iso2'])) ?>" title="<?= e(Content::country_name($f)) ?>"><?= e(flag($f['iso2'])) ?></a><?php endforeach; ?></p>
</section>

<?php if ($partners): ?>
<section class="sec">
  <div class="sec-head"><h2><?= e(t('nav.partners')) ?></h2><a href="<?= e(url('/partenaires')) ?>"><?= e(t('home.all')) ?></a></div>
  <ul class="partner-row"><?php foreach ($partners as $p): ?><li><?= e($p['name']) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
