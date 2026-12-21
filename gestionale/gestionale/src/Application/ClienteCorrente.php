<?php
namespace Gestionale\Application;

use Gestionale\Domain\Cliente;
use Gestionale\Domain\Repository\ClienteRepository;

/**
 * Risponde a una domanda sola: "quale cliente sta guardando l'area riservata adesso?"
 *  - un cliente autenticato vede se stesso;
 *  - lo staff con un'anteprima attiva vede il cliente scelto;
 *  - chiunque altro non vede nessun cliente.
 */
final class ClienteCorrente
{
    public function __construct(
        private ClienteRepository $clienti,
        private UtenteCorrente $utente
    ) {
    }

    public function cliente(): ?Cliente
    {
        if ($this->utente->eStaff()) {
            $id = $this->utente->idClienteInAnteprima();
            return $id !== null ? $this->clienti->trova($id) : null;
        }
        $userId = $this->utente->id();
        return $userId > 0 ? $this->clienti->trovaPerUtente($userId) : null;
    }

    public function inAnteprima(): bool
    {
        return $this->utente->eStaff() && $this->utente->idClienteInAnteprima() !== null;
    }
}
