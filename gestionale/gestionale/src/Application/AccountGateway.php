<?php
namespace Gestionale\Application;

/**
 * Contratto per gestire gli account di accesso dei clienti.
 * L'implementazione reale usa gli utenti di WordPress; nei test è finta.
 */
interface AccountGateway
{
    public function emailInUso(string $email): bool;

    /** @return array{userId:int, password:string} password temporanea in chiaro, da mostrare una sola volta */
    public function creaAccountCliente(string $email, string $nome): array;

    /** @return string nuova password temporanea */
    public function reimpostaPassword(int $userId): string;

    public function eliminaAccount(int $userId): void;
}
