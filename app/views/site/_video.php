<?php
$id = '';
if (preg_match('#(?:v=|youtu\.be/|embed/|live/)([A-Za-z0-9_-]{6,15})#', $ref, $m)) { $id = $m[1]; } elseif (preg_match('/^[A-Za-z0-9_-]{6,15}$/', $ref)) { $id = $ref; }
if ($id): ?>
<div class="video"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($id) ?>?rel=0&modestbranding=1" title="Vidéo" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
<?php endif; ?>
