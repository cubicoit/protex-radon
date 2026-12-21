<section class="accesso">
  <h1>Accedi alla tua area</h1>
  <p class="sottotitolo">Usa l’email e la password che ti abbiamo comunicato.</p>
  <?php if ($errore !== ''): ?>
    <p class="errore" role="alert"><?= $this->e($errore) ?></p>
  <?php endif; ?>
  <form method="post" autocomplete="on">
    <input type="hidden" name="_wpnonce" value="<?= $this->e($nonce) ?>">
    <label>Email
      <input type="email" name="email" value="<?= $this->e($email) ?>" required autofocus autocomplete="username">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <label class="spunta"><input type="checkbox" name="ricorda" value="1"> Resta collegato su questo dispositivo</label>
    <button type="submit" class="pulsante">Accedi</button>
  </form>
</section>
