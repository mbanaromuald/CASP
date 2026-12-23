<section class="sec live-page" id="live-page" data-ed="<?= (int)($edition['id'] ?? 0) ?>">
  <h1 class="h1"><span class="dot"></span><?= e(t('nav.live')) ?> <small id="live-edition"><?= $edition ? 'CASP ' . (int)$edition['year'] . ' · ' . e($edition['city']) : '' ?></small></h1>
  <div class="live-grid">
    <div class="live-main">
      <div class="player" id="player" data-provider="<?= e($stream['provider'] ?? '') ?>" data-ref="<?= e($stream['ref'] ?? '') ?>" data-audio="<?= e($stream['audio_ref'] ?? '') ?>">
        <div class="player-empty" id="player-empty"<?= $stream ? ' hidden' : '' ?>><p><?= e(t('live.no_stream')) ?></p><p id="countdown" data-at="<?= e($nextStream['starts_at'] ?? '') ?>"></p></div>
        <div class="player-box" id="player-box"></div>
      </div>
      <div class="player-bar"><button class="btn ghost" id="btn-audio" type="button" hidden><?= e(t('live.audio_only')) ?></button><button class="btn ghost" id="btn-cinema" type="button"><?= e(t('live.cinema')) ?></button><button class="btn ghost" id="btn-wall" type="button"><?= e(t('live.wall')) ?></button><span class="stamp" id="stamp"></span></div>
      <div class="nowcard" id="nowcard"><p class="muted"><?= e(t('live.idle')) ?></p></div>
      <div class="react" id="react" aria-label="<?= e(t('live.react')) ?>">
        <button type="button" data-r="snap" aria-label="snap">🫰 <b>0</b></button><button type="button" data-r="applause" aria-label="applause">👏 <b>0</b></button><button type="button" data-r="fire" aria-label="fire">🔥 <b>0</b></button><button type="button" data-r="heart" aria-label="heart">❤️ <b>0</b></button>
      </div>
    </div>
    <aside class="live-side">
      <h2><?= e(t('live.standings')) ?></h2>
      <div id="live-std" class="mini-std"><p class="muted"><?= e(t('live.no_std')) ?></p></div>
      <h2><?= e(t('live.next')) ?></h2>
      <ol id="live-next" class="mini-list"></ol>
      <h2><?= e(t('live.chat')) ?></h2>
      <div class="chat" id="chat"><ul id="chat-log" aria-live="polite"></ul>
        <form id="chat-form"><input id="chat-nick" maxlength="30" placeholder="<?= e(t('live.nick')) ?>" aria-label="<?= e(t('live.nick')) ?>"><input id="chat-msg" maxlength="280" placeholder="<?= e(t('live.chat_ph')) ?>" aria-label="<?= e(t('live.chat_ph')) ?>" required><button class="btn" type="submit"><?= e(t('bot.send')) ?></button></form>
        <p class="meta"><a href="<?= e(url('/legal/conditions')) ?>"><?= e(t('foot.terms')) ?></a></p></div>
      <p><button class="btn ghost" id="btn-push2" type="button" hidden><?= e(t('push.enable')) ?></button></p>
    </aside>
  </div>
  <?php if ($vote): ?>
  <div class="vote" id="vote"><h2><?= e(t('vote.title')) ?></h2><p><?= e(t('vote.lead')) ?></p>
  <div class="vote-list"><?php foreach ($vote as $v): ?><button class="btn ghost" type="button" data-cand="<?= (int)$v['cid'] ?>"><?= e(flag($v['iso2'])) ?> <?= e($v['stage_name'] ?: $v['full_name']) ?></button><?php endforeach; ?></div><p class="form-msg" id="vote-msg"></p></div>
  <?php endif; ?>
</section>
