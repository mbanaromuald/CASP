<section class="sec narrow"><h1 class="h1"><?= e(t('nav.contact')) ?></h1><p class="lead"><?= e(t('contact.lead')) ?></p>
<?= View::partial('site/_form', ['action' => '/api/v1/contact', 'fields' => ['topic', 'name', 'email', 'message'], 'hidden' => [], 'submit' => t('contact.go'), 'topic' => $topic]) ?>
<h2 class="h2"><?= e(t('contact.office')) ?></h2><p><?= e(setting('contact_address', '')) ?><br><?= e(setting('contact_phone', '')) ?><br><a href="mailto:<?= e(setting('contact_email', '')) ?>"><?= e(setting('contact_email', '')) ?></a></p>
<p><?= e(t('contact.coorg')) ?></p></section>
