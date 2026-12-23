<section class="sec"><h1 class="h1"><?= e(t('nav.join')) ?></h1>
<h2 class="h2"><?= e(t('join.jobs')) ?></h2>
<?php if ($jobs): foreach ($jobs as $j): ?>
<details class="job"><summary><?= e($j['title']) ?></summary><p><?= e($j['description']) ?></p>
<?= View::partial('site/_form', ['action' => '/api/v1/apply', 'fields' => ['name', 'email', 'country', 'message', 'file'], 'hidden' => ['kind' => 'job', 'job_id' => $j['id']], 'submit' => t('join.apply')]) ?></details>
<?php endforeach; else: ?><p><?= e(t('join.nojobs')) ?></p><?php endif; ?>
<h2 class="h2" id="benevole"><?= e(t('join.volunteer')) ?></h2><p><?= e(t('team.l4_text')) ?></p>
<?= View::partial('site/_form', ['action' => '/api/v1/apply', 'fields' => ['name', 'email', 'country', 'message'], 'hidden' => ['kind' => 'volunteer'], 'submit' => t('join.volunteer_go'), 'msgph' => t('join.volunteer_ph')]) ?>
<h2 class="h2"><?= e(t('join.press')) ?></h2><p><?= e(t('join.press_text')) ?></p>
<?= View::partial('site/_form', ['action' => '/api/v1/apply', 'fields' => ['name', 'email', 'country', 'message'], 'hidden' => ['kind' => 'press'], 'submit' => t('join.press_go'), 'msgph' => t('join.press_ph')]) ?>
</section>
