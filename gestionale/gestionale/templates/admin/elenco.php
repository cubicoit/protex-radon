<div class="wrap">
  <h1 class="wp-heading-inline">Clienti</h1>
  <a href="<?= $this->e($urlNuovo) ?>" class="page-title-action">Aggiungi cliente</a>
  <hr class="wp-header-end">

  <?php if ($flash): ?>
    <div class="notice notice-<?= $flash['tipo'] === 'ok' ? 'success' : 'error' ?>"><p><?= $this->e($flash['testo']) ?></p></div>
  <?php endif; ?>

  <?php if ($anteprimaNome): ?>
    <div class="notice notice-info"><p>Anteprima attiva come <strong><?= $this->e($anteprimaNome) ?></strong>.
      <a href="<?= $this->e($urlFineAnteprima) ?>">Termina anteprima</a></p></div>
  <?php endif; ?>

  <table class="widefat striped" style="margin-top:12px">
    <thead><tr><th>Cliente</th><th>Email (login)</th><th>Telefono</th><th>Creato il</th><th>Azioni</th></tr></thead>
    <tbody>
    <?php if (!$righe): ?>
      <tr><td colspan="5">Nessun cliente. Usa “Aggiungi cliente” per creare il primo.</td></tr>
    <?php endif; ?>
    <?php foreach ($righe as $r): $c = $r['cliente']; ?>
      <tr>
        <td><strong><?= $this->e($c->nome) ?></strong><br><span class="description"><?= $this->e($c->indirizzo) ?></span></td>
        <td><?= $this->e($c->email) ?></td>
        <td><?= $this->e($c->telefono) ?></td>
        <td><?= $this->e($r['creato']) ?></td>
        <td style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
          <a class="button" href="<?= $this->e($r['urlModifica']) ?>">Modifica</a>
          <a class="button" href="<?= $this->e($r['urlSedi']) ?>">Sedi</a>
          <a class="button" href="<?= $this->e($r['urlReferenti']) ?>">Referenti</a>
          <form method="post" action="<?= $this->e($urlAdminPost) ?>" target="_blank">
            <input type="hidden" name="action" value="gst_anteprima_avvia">
            <input type="hidden" name="id" value="<?= (int) $c->id ?>">
            <input type="hidden" name="_wpnonce" value="<?= $this->e($nonceAnteprima) ?>">
            <button type="submit" class="button button-primary">Vedi come cliente</button>
          </form>
          <form method="post" action="<?= $this->e($urlAdminPost) ?>" onsubmit="return confirm('Generare una nuova password temporanea? La precedente non funzionerà più.');">
            <input type="hidden" name="action" value="gst_reset_password">
            <input type="hidden" name="id" value="<?= (int) $c->id ?>">
            <input type="hidden" name="_wpnonce" value="<?= $this->e($nonceReset) ?>">
            <button type="submit" class="button">Reimposta password</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
