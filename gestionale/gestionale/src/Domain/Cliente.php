<?php
namespace Gestionale\Domain;

/**
 * Un cliente dell'azienda. Oggetto semplice: solo dati, nessuna dipendenza da WordPress.
 * Il campo userId collega il cliente al suo account di accesso (utente WordPress di livello basso).
 */
final class Cliente
{
    public ?int $id = null;
    public string $uuid = '';
    public int $userId = 0;
    public string $nome = '';
    public string $indirizzo = '';
    public string $email = '';
    public string $telefono = '';
    public string $creatoIl = '';

    /** Costruisce il cliente da una riga della tabella gst_clienti. */
    public static function daRiga(array $r): self
    {
        $c = new self();
        $c->id        = (int) $r['id'];
        $c->uuid      = (string) $r['uuid'];
        $c->userId    = (int) $r['user_id'];
        $c->nome      = (string) $r['nome'];
        $c->indirizzo = (string) $r['indirizzo'];
        $c->email     = (string) $r['email'];
        $c->telefono  = (string) $r['telefono'];
        $c->creatoIl  = (string) $r['creato_il'];
        return $c;
    }

    /** Dati pronti per essere scritti nella tabella gst_clienti. */
    public function inRiga(): array
    {
        return [
            'uuid'      => $this->uuid,
            'user_id'   => $this->userId,
            'nome'      => $this->nome,
            'indirizzo' => $this->indirizzo,
            'email'     => $this->email,
            'telefono'  => $this->telefono,
            'creato_il' => $this->creatoIl,
        ];
    }
}
