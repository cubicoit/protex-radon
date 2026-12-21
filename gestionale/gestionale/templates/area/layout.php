<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $this->e($titolo) ?> – <?= $this->e($nomeSito) ?></title>
<link rel="stylesheet" href="<?= $this->e($urlCss) ?>">
</head>
<body>
<?php if ($anteprima && $cliente): ?>
  <div class="anteprima" role="status">
    Anteprima staff: stai vedendo l’area come <strong><?= $this->e($cliente->nome) ?></strong>.
    <a href="<?= $this->e($urlFineAnteprima) ?>">Termina anteprima</a>
  </div>
<?php endif; ?>
<header class="testata">
  <span class="marchio"><?= $this->e($nomeSito) ?></span>
  <?php if ($cliente): ?>
    <nav class="menu" aria-label="Menu principale">
      <?php foreach ($menu as $vista => $etichetta): ?>
        <a href="<?= $this->e($urlMenu($vista)) ?>"<?= $vista === $vistaAttiva ? ' aria-current="page"' : '' ?>><?= $this->e($etichetta) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="esci" href="<?= $this->e($urlEsci) ?>">Esci</a>
  <?php endif; ?>
</header>
<main class="contenuto">
<?= $contenuto ?>
</main>
</body>
</html>
