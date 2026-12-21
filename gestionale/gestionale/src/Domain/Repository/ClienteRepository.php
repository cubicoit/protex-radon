<?php
namespace Gestionale\Domain\Repository;

use Gestionale\Domain\Cliente;

/**
 * Contratto per leggere e salvare i clienti.
 * Chi lo usa non sa DOVE sono i dati (database WordPress, memoria nei test, altro).
 */
interface ClienteRepository
{
    public function trova(int $id): ?Cliente;

    public function trovaPerUtente(int $userId): ?Cliente;

    /** @return Cliente[] in ordine alfabetico */
    public function tutti(): array;

    /** Inserisce (se id è null) o aggiorna. Restituisce il cliente con l'id valorizzato. */
    public function salva(Cliente $cliente): Cliente;
}
