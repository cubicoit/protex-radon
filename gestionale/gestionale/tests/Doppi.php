<?php
namespace Gestionale\Tests;

use Gestionale\Application\AccountGateway;
use Gestionale\Application\UtenteCorrente;
use Gestionale\Domain\Cliente;
use Gestionale\Domain\Referente;
use Gestionale\Domain\Repository\ReferenteRepository;
use Gestionale\Domain\Repository\SedeRepository;
use Gestionale\Domain\Sede;
use Gestionale\Domain\Repository\ClienteRepository;

/** Repository "finto": tiene i clienti in memoria, senza database. */
class MemoriaClienteRepository implements ClienteRepository
{
    /** @var array<int,Cliente> */
    public array $clienti = [];
    private int $prossimo = 1;

    public function trova(int $id): ?Cliente { return $this->clienti[$id] ?? null; }

    public function trovaPerUtente(int $userId): ?Cliente
    {
        foreach ($this->clienti as $c) {
            if ($c->userId === $userId) { return $c; }
        }
        return null;
    }

    public function tutti(): array
    {
        $tutti = array_values($this->clienti);
        usort($tutti, fn($a, $b) => strcmp($a->nome, $b->nome));
        return $tutti;
    }

    public function salva(Cliente $c): Cliente
    {
        $c->id ??= $this->prossimo++;
        $this->clienti[$c->id] = $c;
        return $c;
    }
}

/** Referenti in memoria, senza database. */
final class MemoriaReferenteRepository implements ReferenteRepository
{
    /** @var array<int,Referente> */
    public array $referenti = [];
    private int $prossimo = 1;

    public function trova(int $id): ?Referente { return $this->referenti[$id] ?? null; }

    public function tuttiDelCliente(int $clienteId): array
    {
        return array_values(array_filter($this->referenti, fn($r) => $r->clienteId === $clienteId));
    }

    public function contaDelCliente(int $clienteId): int { return count($this->tuttiDelCliente($clienteId)); }

    public function salva(Referente $r): Referente
    {
        $r->id ??= $this->prossimo++;
        $this->referenti[$r->id] = $r;
        return $r;
    }

    public function elimina(int $id): void { unset($this->referenti[$id]); }
}

/** Sedi in memoria, senza database. */
final class MemoriaSedeRepository implements SedeRepository
{
    /** @var array<int,Sede> */
    public array $sedi = [];
    private int $prossimo = 1;

    public function trova(int $id): ?Sede { return $this->sedi[$id] ?? null; }

    public function tutteDelCliente(int $clienteId): array
    {
        $sue = array_values(array_filter($this->sedi, fn($s) => $s->clienteId === $clienteId));
        usort($sue, fn($a, $b) => strcmp($a->nominativo, $b->nominativo));
        return $sue;
    }

    public function salva(Sede $s): Sede
    {
        $s->id ??= $this->prossimo++;
        $this->sedi[$s->id] = $s;
        return $s;
    }
}

/** Simula un database che si rompe al salvataggio. */
final class RepositoryRotto extends MemoriaClienteRepository
{
    public function salva(Cliente $c): Cliente { throw new \RuntimeException('database non raggiungibile'); }
}

/** Account "finti": nessun utente WordPress reale. */
final class AccountFinto implements AccountGateway
{
    public array $emailUsate = [];
    public array $creati = [];
    public array $eliminati = [];
    private int $prossimo = 100;

    public function emailInUso(string $email): bool { return in_array($email, $this->emailUsate, true); }

    public function creaAccountCliente(string $email, string $nome): array
    {
        $id = $this->prossimo++;
        $this->creati[$id] = $email;
        $this->emailUsate[] = $email;
        return ['userId' => $id, 'password' => 'temp-' . $id];
    }

    public function reimpostaPassword(int $userId): string { return 'nuova-' . $userId; }

    public function eliminaAccount(int $userId): void
    {
        $this->eliminati[] = $userId;
        unset($this->creati[$userId]);
    }
}

final class UtenteFinto implements UtenteCorrente
{
    public function __construct(public int $idUtente = 0, public bool $staff = false, public ?int $anteprima = null) {}

    public function id(): int { return $this->idUtente; }
    public function eStaff(): bool { return $this->staff; }
    public function idClienteInAnteprima(): ?int { return $this->staff ? $this->anteprima : null; }
    public function impostaAnteprima(?int $clienteId): void { $this->anteprima = $clienteId; }
}
