<?php
$valore = static fn(string $k) => $vecchi[$k] ?? ($modifica ? $modifica->$k : '');
?>
<div class="wrap">
  <h1>Sedi di <?= $this->e($cliente->nome) ?></h1>
  <p><a href="<?= $this->e($urlClienti) ?>">← Torna ai clienti</a></p>

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['tipo'] === 'ok' ? 'success' : 'error' ?>"><p><?= $this->e($flash['testo']) ?></p></div>
  <?php endif; ?>

  <table class="widefat striped" style="margin-top:12px">
    <thead><tr><th>Sede</th><th>Indirizzo</th><th>Tecnico addetto</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php if (!$righe): ?>
      <tr><td colspan="4">Nessuna sede. Aggiungine una con il modulo qui sotto.</td></tr>
    <?php endif; ?>
    <?php foreach ($righe as $r): $s = $r['sede']; ?>
      <tr>
        <td><strong><?= $this->e($s->nominativo) ?></strong></td>
        <td><?= $this->e($s->indirizzo) ?></td>
        <td><?= $this->e($s->tecnico) ?></td>
        <td style="white-space:nowrap"><a class="button" href="<?= $this->e($r['urlModifica']) ?>">Modifica</a>
          <a class="button button-primary" href="<?= $this->e($r['urlRapporto']) ?>">Rapporto di prova</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2 style="margin-top:28px"><?= $modifica ? 'Modifica sede' : 'Aggiungi sede' ?></h2>
  <form method="post" action="<?= $this->e($urlAdminPost) ?>">
    <input type="hidden" name="action" value="gst_salva_sede">
    <input type="hidden" name="cliente_id" value="<?= (int) $cliente->id ?>">
    <input type="hidden" name="id" value="<?= $modifica ? (int) $modifica->id : 0 ?>">
    <?= $campiSicurezza ?>
    <table class="form-table" role="presentation">
      <?php foreach ([
        'nominativo' => ['Nominativo sede', true],
        'indirizzo'  => ['Indirizzo', false],
        'tecnico'    => ['Tecnico addetto', false],
      ] as $campo => [$etichetta, $obbligatorio]): ?>
        <tr>
          <th scope="row"><label for="<?= $campo ?>"><?= $etichetta ?><?= $obbligatorio ? ' *' : '' ?></label></th>
          <td>
            <input class="regular-text" type="text" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= $this->e($valore($campo)) ?>">
            <?php if (isset($errori[$campo])): ?><p class="description" style="color:#b32d2e"><?= $this->e($errori[$campo]) ?></p><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p class="submit">
      <button type="submit" class="button button-primary"><?= $modifica ? 'Salva modifiche' : 'Aggiungi sede' ?></button>
      <?php if ($modifica): ?><a class="button" href="<?= $this->e($urlPagina) ?>">Annulla</a><?php endif; ?>
    </p>
  </form>
</div>
