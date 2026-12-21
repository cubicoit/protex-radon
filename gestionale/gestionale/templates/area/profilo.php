<h1>Il tuo profilo</h1>
<dl class="dati">
  <dt>Nome</dt><dd><?= $this->e($cliente->nome) ?></dd>
  <dt>Indirizzo</dt><dd><?= $cliente->indirizzo !== '' ? $this->e($cliente->indirizzo) : '–' ?></dd>
  <dt>Email di accesso</dt><dd><?= $this->e($cliente->email) ?></dd>
  <dt>Telefono</dt><dd><?= $cliente->telefono !== '' ? $this->e($cliente->telefono) : '–' ?></dd>
</dl>
<p class="nota">Per modificare questi dati scrivi al nostro ufficio.</p>
