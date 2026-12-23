<?php
namespace Gestionale\Application;

use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Domain\Referente;
use Gestionale\Domain\Repository\ClienteRepository;
use Gestionale\Domain\Repository\ReferenteRepository;

/**
 * Regole dei referenti: al massimo 4 per cliente, e ogni referente si può leggere,
 * modificare o eliminare solo passando dal cliente a cui appartiene.
 */
final class ReferenteService
{
    public const MASSIMO = 4;

    public function __construct(
        private ReferenteRepository $referenti,
        private ClienteRepository $clienti
    ) {
    }

    /** @return Referente[] */
    public function elenco(int $clienteId): array
    {
        $this->controllaCliente($clienteId);
        return $this->referenti->tuttiDelCliente($clienteId);
    }

    public function trova(int $clienteId, int $id): Referente
    {
        $this->controllaCliente($clienteId);
        $r = $this->referenti->trova($id);
        if ($r === null || $r->clienteId !== $clienteId) {
            throw new NonTrovato("Referente $id non trovato.");
        }
        return $r;
    }

    public function puoAggiungere(int $clienteId): bool
    {
        return $this->referenti->contaDelCliente($clienteId) < self::MASSIMO;
    }

    /**
     * @param array{nome?:string, ruolo?:string, email?:string, telefono?:string} $dati
     * @throws DatiNonValidi
     */
    public function aggiungi(int $clienteId, array $dati): Referente
    {
        $this->controllaCliente($clienteId);
        $d = $this->pulisci($dati);
        $errori = $this->valida($d);
        if (!$this->puoAggiungere($clienteId)) {
            $errori['limite'] = 'Questo cliente ha già ' . self::MASSIMO . ' referenti: elimina o modifica uno di quelli esistenti.';
        }
        if ($errori) {
            throw new DatiNonValidi($errori);
        }
        $r = new Referente();
        $r->clienteId = $clienteId;
        $r->creatoIl  = gmdate('Y-m-d H:i:s');
        return $this->referenti->salva($this->compila($r, $d));
    }

    /** @throws DatiNonValidi|NonTrovato */
    public function modifica(int $clienteId, int $id, array $dati): Referente
    {
        $r = $this->trova($clienteId, $id);
        $d = $this->pulisci($dati);
        $errori = $this->valida($d);
        if ($errori) {
            throw new DatiNonValidi($errori);
        }
        return $this->referenti->salva($this->compila($r, $d));
    }

    /** @throws NonTrovato */
    public function elimina(int $clienteId, int $id): void
    {
        $this->referenti->elimina($this->trova($clienteId, $id)->id);
    }

    private function controllaCliente(int $clienteId): void
    {
        if ($this->clienti->trova($clienteId) === null) {
            throw new NonTrovato("Cliente $clienteId non trovato.");
        }
    }

    private function compila(Referente $r, array $d): Referente
    {
        $r->nome     = $d['nome'];
        $r->ruolo    = $d['ruolo'];
        $r->email    = $d['email'];
        $r->telefono = $d['telefono'];
        return $r;
    }

    /** @return array{nome:string, ruolo:string, email:string, telefono:string} */
    private function pulisci(array $dati): array
    {
        return [
            'nome'     => trim((string) ($dati['nome'] ?? '')),
            'ruolo'    => trim((string) ($dati['ruolo'] ?? '')),
            'email'    => strtolower(trim((string) ($dati['email'] ?? ''))),
            'telefono' => trim((string) ($dati['telefono'] ?? '')),
        ];
    }

    /** @return array<string,string> */
    private function valida(array $d): array
    {
        $e = [];
        if ($d['nome'] === '') {
            $e['nome'] = 'Il nome è obbligatorio.';
        } elseif (mb_strlen($d['nome']) > 190) {
            $e['nome'] = 'Il nome è troppo lungo (massimo 190 caratteri).';
        }
        if (mb_strlen($d['ruolo']) > 100) {
            $e['ruolo'] = 'Il ruolo è troppo lungo (massimo 100 caratteri).';
        }
        if ($d['email'] !== '') {
            if (mb_strlen($d['email']) > 190) {
                $e['email'] = 'L’email è troppo lunga (massimo 190 caratteri).';
            } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $e['email'] = 'L’email non è valida.';
            }
        }
        if (mb_strlen($d['telefono']) > 50) {
            $e['telefono'] = 'Il telefono è troppo lungo (massimo 50 caratteri).';
        }
        return $e;
    }
}
