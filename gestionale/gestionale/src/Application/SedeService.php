<?php
namespace Gestionale\Application;

use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Domain\Repository\ClienteRepository;
use Gestionale\Domain\Repository\SedeRepository;
use Gestionale\Domain\Sede;
use Gestionale\Domain\Uuid;

/**
 * Regole delle sedi: una sede appartiene sempre a un cliente e si legge o modifica
 * solo passando dal cliente a cui appartiene.
 */
final class SedeService
{
    public function __construct(
        private SedeRepository $sedi,
        private ClienteRepository $clienti
    ) {
    }

    /** @return Sede[] */
    public function elenco(int $clienteId): array
    {
        $this->controllaCliente($clienteId);
        return $this->sedi->tutteDelCliente($clienteId);
    }

    public function trova(int $clienteId, int $id): Sede
    {
        $this->controllaCliente($clienteId);
        $s = $this->sedi->trova($id);
        if ($s === null || $s->clienteId !== $clienteId) {
            throw new NonTrovato("Sede $id non trovata.");
        }
        return $s;
    }

    /** Trova una sede dal suo uuid pubblico, solo se appartiene al cliente indicato. */
    public function trovaPerUuid(int $clienteId, string $uuid): Sede
    {
        $this->controllaCliente($clienteId);
        $s = $this->sedi->trovaPerUuid($uuid);
        if ($s === null || $s->clienteId !== $clienteId) {
            throw new NonTrovato('Sede non trovata.');
        }
        return $s;
    }

    /** A quale cliente appartiene la sede (null se la sede non esiste). */
    public function clienteIdDi(int $sedeId): ?int
    {
        return $this->sedi->trova($sedeId)?->clienteId;
    }

    /**
     * @param array{nominativo?:string, indirizzo?:string, tecnico?:string} $dati
     * @throws DatiNonValidi
     */
    public function aggiungi(int $clienteId, array $dati): Sede
    {
        $this->controllaCliente($clienteId);
        $d = $this->pulisci($dati);
        $errori = $this->valida($d);
        if ($errori) {
            throw new DatiNonValidi($errori);
        }
        $s = new Sede();
        $s->uuid      = Uuid::v4();
        $s->clienteId = $clienteId;
        $s->creatoIl  = gmdate('Y-m-d H:i:s');
        return $this->sedi->salva($this->compila($s, $d));
    }

    /** @throws DatiNonValidi|NonTrovato */
    public function modifica(int $clienteId, int $id, array $dati): Sede
    {
        $s = $this->trova($clienteId, $id);
        $d = $this->pulisci($dati);
        $errori = $this->valida($d);
        if ($errori) {
            throw new DatiNonValidi($errori);
        }
        return $this->sedi->salva($this->compila($s, $d));
    }

    private function controllaCliente(int $clienteId): void
    {
        if ($this->clienti->trova($clienteId) === null) {
            throw new NonTrovato("Cliente $clienteId non trovato.");
        }
    }

    private function compila(Sede $s, array $d): Sede
    {
        $s->nominativo = $d['nominativo'];
        $s->indirizzo  = $d['indirizzo'];
        $s->tecnico    = $d['tecnico'];
        return $s;
    }

    /** @return array{nominativo:string, indirizzo:string, tecnico:string} */
    private function pulisci(array $dati): array
    {
        return [
            'nominativo' => trim((string) ($dati['nominativo'] ?? '')),
            'indirizzo'  => trim((string) ($dati['indirizzo'] ?? '')),
            'tecnico'    => trim((string) ($dati['tecnico'] ?? '')),
        ];
    }

    /** @return array<string,string> */
    private function valida(array $d): array
    {
        $e = [];
        if ($d['nominativo'] === '') {
            $e['nominativo'] = 'Il nominativo della sede è obbligatorio.';
        } elseif (mb_strlen($d['nominativo']) > 190) {
            $e['nominativo'] = 'Il nominativo è troppo lungo (massimo 190 caratteri).';
        }
        if (mb_strlen($d['indirizzo']) > 255) {
            $e['indirizzo'] = 'L’indirizzo è troppo lungo (massimo 255 caratteri).';
        }
        if (mb_strlen($d['tecnico']) > 190) {
            $e['tecnico'] = 'Il nome del tecnico è troppo lungo (massimo 190 caratteri).';
        }
        return $e;
    }
}
