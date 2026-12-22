<h1>Il tuo profilo</h1>
<dl class="dati">
  <dt>Nome</dt><dd><?= $this->e($cliente->nome) ?></dd>
  <dt>Indirizzo</dt><dd><?= $cliente->indirizzo !== '' ? $this->e($cliente->indirizzo) : '–' ?></dd>
  <dt>Email di accesso</dt><dd><?= $this->e($cliente->email) ?></dd>
  <dt>Telefono</dt><dd><?= $cliente->telefono !== '' ? $this->e($cliente->telefono) : '–' ?></dd>
</dl>

<h2>Referenti</h2>
<?php if (!$referenti): ?>
  <p class="vuoto">Nessun referente indicato.</p>
<?php else: ?>
  <div class="blocchi">
    <?php foreach ($referenti as $r): ?>
      <section class="blocco">
        <h2><?= $this->e($r->nome) ?></h2>
        <?php if ($r->ruolo !== ''): ?><p class="sottotitolo"><?= $this->e($r->ruolo) ?></p><?php endif; ?>
        <?php if ($r->email !== ''): ?><p><a href="mailto:<?= $this->e($r->email) ?>"><?= $this->e($r->email) ?></a></p><?php endif; ?>
        <?php if ($r->telefono !== ''): ?><p><?= $this->e($r->telefono) ?></p><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<p class="nota">Per modificare questi dati scrivi al nostro ufficio.</p>
