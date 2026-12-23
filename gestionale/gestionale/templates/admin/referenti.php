<?php
$valore = static fn(string $k) => $vecchi[$k] ?? ($modifica ? $modifica->$k : '');
?>
<div class="wrap">
  <h1>Referenti di <?= $this->e($cliente->nome) ?></h1>
  <p><a href="<?= $this->e($urlClienti) ?>">← Torna ai clienti</a></p>

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['tipo'] === 'ok' ? 'success' : 'error' ?>"><p><?= $this->e($flash['testo']) ?></p></div>
  <?php endif; ?>
  <?php if (isset($errori['limite'])): ?>
    <div class="notice notice-error"><p><?= $this->e($errori['limite']) ?></p></div>
  <?php endif; ?>

  <p class="description">Massimo <?= (int) $massimo ?> referenti per cliente (ora: <?= count($righe) ?>).</p>

  <table class="widefat striped" style="margin-top:12px">
    <thead><tr><th>Nome</th><th>Ruolo</th><th>Email</th><th>Telefono</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php if (!$righe): ?>
      <tr><td colspan="5">Nessun referente. Aggiungine uno con il modulo qui sotto.</td></tr>
    <?php endif; ?>
    <?php foreach ($righe as $r): $x = $r['referente']; ?>
      <tr>
        <td><strong><?= $this->e($x->nome) ?></strong></td>
        <td><?= $this->e($x->ruolo) ?></td>
        <td><?= $this->e($x->email) ?></td>
        <td><?= $this->e($x->telefono) ?></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
          <a class="button" href="<?= $this->e($r['urlModifica']) ?>">Modifica</a>
          <form method="post" action="<?= $this->e($urlAdminPost) ?>" onsubmit="return confirm('Eliminare questo referente?');">
            <input type="hidden" name="action" value="gst_elimina_referente">
            <input type="hidden" name="cliente_id" value="<?= (int) $cliente->id ?>">
            <input type="hidden" name="id" value="<?= (int) $x->id ?>">
            <input type="hidden" name="_wpnonce" value="<?= $this->e($nonceElimina) ?>">
            <button type="submit" class="button">Elimina</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($modifica || $puoAggiungere): ?>
    <h2 style="margin-top:28px"><?= $modifica ? 'Modifica referente' : 'Aggiungi referente' ?></h2>
    <form method="post" action="<?= $this->e($urlAdminPost) ?>">
      <input type="hidden" name="action" value="gst_salva_referente">
      <input type="hidden" name="cliente_id" value="<?= (int) $cliente->id ?>">
      <input type="hidden" name="id" value="<?= $modifica ? (int) $modifica->id : 0 ?>">
      <?= $campiSicurezza ?>
      <table class="form-table" role="presentation">
        <?php foreach ([
          'nome'     => ['Nome e cognome', 'text', true],
          'ruolo'    => ['Ruolo', 'text', false],
          'email'    => ['Email', 'email', false],
          'telefono' => ['Telefono', 'text', false],
        ] as $campo => [$etichetta, $tipo, $obbligatorio]): ?>
          <tr>
            <th scope="row"><label for="<?= $campo ?>"><?= $etichetta ?><?= $obbligatorio ? ' *' : '' ?></label></th>
            <td>
              <input class="regular-text" type="<?= $tipo ?>" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= $this->e($valore($campo)) ?>">
              <?php if (isset($errori[$campo])): ?><p class="description" style="color:#b32d2e"><?= $this->e($errori[$campo]) ?></p><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
      <p class="submit">
        <button type="submit" class="button button-primary"><?= $modifica ? 'Salva modifiche' : 'Aggiungi referente' ?></button>
        <?php if ($modifica): ?><a class="button" href="<?= $this->e($urlPagina) ?>">Annulla</a><?php endif; ?>
      </p>
    </form>
  <?php else: ?>
    <div class="notice notice-warning inline"><p>Raggiunto il limite di <?= (int) $massimo ?> referenti: elimina o modifica uno di quelli esistenti.</p></div>
  <?php endif; ?>
</div>
