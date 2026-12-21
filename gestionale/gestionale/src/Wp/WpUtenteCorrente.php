<?php
namespace Gestionale\Wp;

use Gestionale\Application\UtenteCorrente;

/** Chi è l'utente collegato. L'anteprima dello staff è salvata nei meta dell'utente staff. */
final class WpUtenteCorrente implements UtenteCorrente
{
    private const META_ANTEPRIMA = 'gst_anteprima_cliente_id';

    public function id(): int
    {
        return get_current_user_id();
    }

    public function eStaff(): bool
    {
        return current_user_can(Auth::CAP_STAFF);
    }

    public function idClienteInAnteprima(): ?int
    {
        if (!$this->eStaff()) {
            return null;
        }
        $id = (int) get_user_meta($this->id(), self::META_ANTEPRIMA, true);
        return $id > 0 ? $id : null;
    }

    public function impostaAnteprima(?int $clienteId): void
    {
        if ($clienteId === null) {
            delete_user_meta($this->id(), self::META_ANTEPRIMA);
        } else {
            update_user_meta($this->id(), self::META_ANTEPRIMA, $clienteId);
        }
    }
}
