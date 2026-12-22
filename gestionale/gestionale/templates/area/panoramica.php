<h1>Benvenuto, <?= $this->e($cliente->nome) ?></h1>
<p class="sottotitolo">Qui troverai le tue sedi, i rapporti di prova e i documenti collegati.</p>
<div class="blocchi">
  <section class="blocco">
    <h2>Le tue sedi</h2>
    <?php if (!$sedi): ?>
      <p class="vuoto">Le sedi collegate al tuo account compariranno qui.</p>
    <?php else: ?>
      <?php foreach ($sedi as $s): ?>
        <p><strong><?= $this->e($s->nominativo) ?></strong><?= $s->indirizzo !== '' ? '<br><span class="sottotitolo">' . $this->e($s->indirizzo) . '</span>' : '' ?></p>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
  <section class="blocco">
    <h2>Rapporti di prova</h2>
    <p class="vuoto">I rapporti di prova e i relativi documenti compariranno qui.</p>
  </section>
</div>
