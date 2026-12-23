<h1>Le tue sedi</h1>
<?php if (!$sedi): ?>
  <p class="vuoto">Non risultano ancora sedi collegate al tuo account.</p>
<?php else: ?>
  <div class="blocchi">
    <?php foreach ($sedi as $s): ?>
      <section class="blocco">
        <h2><a href="<?= $this->e($urlSede($s)) ?>"><?= $this->e($s->nominativo) ?></a></h2>
        <?php if ($s->indirizzo !== ''): ?><p><?= $this->e($s->indirizzo) ?></p><?php endif; ?>
        <?php if ($s->tecnico !== ''): ?><p class="sottotitolo">Tecnico addetto: <?= $this->e($s->tecnico) ?></p><?php endif; ?>
        <p><a href="<?= $this->e($urlSede($s)) ?>">Rapporto di prova e documenti →</a></p>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
