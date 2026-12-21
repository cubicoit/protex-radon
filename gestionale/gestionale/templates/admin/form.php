<?php
$modifica = $cliente !== null;
$valore = static fn(string $k) => $vecchi[$k] ?? ($modifica ? $cliente->$k : '');
?>
<div class="wrap">
  <h1><?= $modifica ? 'Modifica cliente' : 'Nuovo cliente' ?></h1>

  <?php if ($flash): ?>
    <div class="notice notice-error"><p><?= $this->e($flash['testo']) ?></p></div>
  <?php endif; ?>

  <form method="post" action="<?= $this->e($urlAdminPost) ?>">
    <input type="hidden" name="action" value="gst_salva_cliente">
    <input type="hidden" name="id" value="<?= $modifica ? (int) $cliente->id : 0 ?>">
    <?= $campiSicurezza ?>
    <table class="form-table" role="presentation">
      <?php foreach ([
        'nome'      => ['Nome o ragione sociale', 'text', true],
        'indirizzo' => ['Indirizzo', 'text', false],
        'telefono'  => ['Telefono', 'text', false],
      ] as $campo => [$etichetta, $tipo, $obbligatorio]): ?>
        <tr>
          <th scope="row"><label for="<?= $campo ?>"><?= $etichetta ?><?= $obbligatorio ? ' *' : '' ?></label></th>
          <td>
            <input class="regular-text" type="<?= $tipo ?>" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= $this->e($valore($campo)) ?>">
            <?php if (isset($errori[$campo])): ?><p class="description" style="color:#b32d2e"><?= $this->e($errori[$campo]) ?></p><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <th scope="row"><label for="email">Email (è anche il login) *</label></th>
        <td>
          <input class="regular-text" type="email" id="email" name="email" value="<?= $this->e($valore('email')) ?>"<?= $modifica ? ' readonly' : '' ?>>
          <?php if (isset($errori['email'])): ?><p class="description" style="color:#b32d2e"><?= $this->e($errori['email']) ?></p><?php endif; ?>
          <?php if ($modifica): ?><p class="description">L’email di accesso non si modifica in questa versione.</p>
          <?php else: ?><p class="description">Alla creazione verrà generata una password temporanea, mostrata una sola volta.</p><?php endif; ?>
        </td>
      </tr>
    </table>
    <p class="submit">
      <button type="submit" class="button button-primary"><?= $modifica ? 'Salva modifiche' : 'Crea cliente' ?></button>
      <a class="button" href="<?= $this->e($urlElenco) ?>">Annulla</a>
    </p>
  </form>
</div>
