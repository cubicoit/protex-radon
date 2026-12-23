<?php
namespace Gestionale\Domain;

/**
 * Una sede di un cliente (un cliente può averne più d'una).
 * Il tecnico addetto è per ora un semplice testo. L'uuid è l'identificativo pubblico per gli URL.
 */
final class Sede
{
    public ?int $id = null;
    public string $uuid = '';
    public int $clienteId = 0;
    public string $nominativo = '';
    public string $indirizzo = '';
    public string $tecnico = '';
    public string $creatoIl = '';

    public static function daRiga(array $r): self
    {
        $s = new self();
        $s->id         = (int) $r['id'];
        $s->uuid       = (string) $r['uuid'];
        $s->clienteId  = (int) $r['cliente_id'];
        $s->nominativo = (string) $r['nominativo'];
        $s->indirizzo  = (string) $r['indirizzo'];
        $s->tecnico    = (string) $r['tecnico'];
        $s->creatoIl   = (string) $r['creato_il'];
        return $s;
    }

    public function inRiga(): array
    {
        return [
            'uuid'       => $this->uuid,
            'cliente_id' => $this->clienteId,
            'nominativo' => $this->nominativo,
            'indirizzo'  => $this->indirizzo,
            'tecnico'    => $this->tecnico,
            'creato_il'  => $this->creatoIl,
        ];
    }
}
