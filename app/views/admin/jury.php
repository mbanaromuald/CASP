<div id="jury" class="jury" data-csrf="<?= e(Csrf::token()) ?>">
  <div class="jury-head"><div id="jy-perf"><p class="meta">En attente du prochain passage…</p></div><div class="jury-clock"><b id="jy-clock">0:00</b><span id="jy-conn" class="conn ok">en ligne</span><small id="jy-queue"></small></div></div>
  <div id="jy-form" class="jury-form" hidden></div>
  <p class="form-msg" id="jy-msg" role="status"></p>
  <p class="meta">Les notes sont enregistrées automatiquement. En cas de coupure réseau, elles sont conservées sur cette tablette et envoyées dès le retour de la connexion. Les scores sont verrouillés à la publication par la régie.</p>
</div>
<script src="<?= e(asset('js/jury.js')) ?>" defer></script>
