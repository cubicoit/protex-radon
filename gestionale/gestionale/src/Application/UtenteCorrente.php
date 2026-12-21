<?php
namespace Gestionale\Application;

/** Contratto per sapere chi sta navigando e se lo staff sta facendo un'anteprima "come cliente". */
interface UtenteCorrente
{
    /** 0 se nessuno è autenticato. */
    public function id(): int;

    public function eStaff(): bool;

    public function idClienteInAnteprima(): ?int;

    public function impostaAnteprima(?int $clienteId): void;
}
