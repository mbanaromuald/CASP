<section class="sec narrow"><h1 class="h1"><?= e(t('nav.apply')) ?></h1><p class="lead"><?= e(t('apply.lead')) ?></p>
<?= View::partial('site/_form', ['action' => '/api/v1/apply', 'fields' => ['name', 'email', 'country', 'message', 'file'], 'hidden' => ['kind' => 'candidate'], 'submit' => t('apply.go'), 'msgph' => t('apply.ph')]) ?></section>
