<?php
namespace Gestionale\Domain;

/**
 * Una persona di riferimento del cliente (massimo 4 per cliente).
 * Oggetto semplice: solo dati. Per ora non ha un account di accesso.
 */
final class Referente
{
    public ?int $id = null;
    public int $clienteId = 0;
    public string $nome = '';
    public string $ruolo = '';
    public string $email = '';
    public string $telefono = '';
    public string $creatoIl = '';

    public static function daRiga(array $r): self
    {
        $x = new self();
        $x->id        = (int) $r['id'];
        $x->clienteId = (int) $r['cliente_id'];
        $x->nome      = (string) $r['nome'];
        $x->ruolo     = (string) $r['ruolo'];
        $x->email     = (string) $r['email'];
        $x->telefono  = (string) $r['telefono'];
        $x->creatoIl  = (string) $r['creato_il'];
        return $x;
    }

    public function inRiga(): array
    {
        return [
            'cliente_id' => $this->clienteId,
            'nome'       => $this->nome,
            'ruolo'      => $this->ruolo,
            'email'      => $this->email,
            'telefono'   => $this->telefono,
            'creato_il'  => $this->creatoIl,
        ];
    }
}
