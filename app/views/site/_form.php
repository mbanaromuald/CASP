<form class="form" method="post" action="<?= e(aurl($action)) ?>" enctype="multipart/form-data" data-ajax>
  <?= Csrf::field() ?>
  <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <input type="hidden" name="back" value="<?= e(Router::path()) ?>">
  <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
  <?php foreach ($fields as $f): $id = 'f' . substr(md5($action . json_encode($hidden) . $f), 0, 6); ?>
    <?php if ($f === 'topic'): ?>
      <label for="<?= $id ?>"><?= e(t('f.topic')) ?></label>
      <select id="<?= $id ?>" name="topic"><?php foreach (['general', 'partnership', 'press', 'candidate', 'volunteer', 'other'] as $o): ?><option value="<?= $o ?>"<?= ($topic ?? '') === $o ? ' selected' : '' ?>><?= e(t('topic.' . $o)) ?></option><?php endforeach; ?></select>
    <?php elseif ($f === 'message'): ?>
      <label for="<?= $id ?>"><?= e(t('f.message')) ?></label><textarea id="<?= $id ?>" name="message" rows="5" required maxlength="4000" placeholder="<?= e($msgph ?? '') ?>"></textarea>
    <?php elseif ($f === 'file'): ?>
      <label for="<?= $id ?>"><?= e(t('f.file')) ?></label><input id="<?= $id ?>" type="file" name="file" accept=".pdf,.doc,.docx">
    <?php else: ?>
      <label for="<?= $id ?>"><?= e(t('f.' . $f)) ?></label><input id="<?= $id ?>" name="<?= $f ?>" type="<?= $f === 'email' ? 'email' : 'text' ?>" <?= $f === 'country' ? '' : 'required' ?> maxlength="160" autocomplete="<?= $f === 'email' ? 'email' : ($f === 'name' ? 'name' : 'off') ?>">
    <?php endif; ?>
  <?php endforeach; ?>
  <button class="btn" type="submit"><?= e($submit) ?></button>
  <p class="form-msg" role="status"><?= e($flash ?? ($GLOBALS['FLASH'] ?? '')) ?></p>
</form>
