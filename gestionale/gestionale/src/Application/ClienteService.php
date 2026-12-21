<?php
namespace Gestionale\Application;

use Gestionale\Domain\Cliente;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Domain\Repository\ClienteRepository;
use Gestionale\Domain\Uuid;

/** Operazioni sui clienti: creare (con il suo account), modificare, elencare, reimpostare la password. */
final class ClienteService
{
    public function __construct(
        private ClienteRepository $clienti,
        private AccountGateway $account
    ) {
    }

    /** @return Cliente[] */
    public function elenco(): array
    {
        return $this->clienti->tutti();
    }

    public function trova(int $id): Cliente
    {
        return $this->clienti->trova($id) ?? throw new NonTrovato("Cliente $id non trovato.");
    }

    /**
     * Crea il cliente e il suo account di accesso.
     * @param array{nome?:string, indirizzo?:string, email?:string, telefono?:string} $dati
     * @return array{cliente: Cliente, password: string}
     * @throws DatiNonValidi
     */
    public function crea(array $dati): array
    {
        $d = $this->pulisci($dati);
        $errori = $this->valida($d, true);
        if (!isset($errori['email']) && $this->account->emailInUso($d['email'])) {
            $errori['email'] = 'Esiste già un account con questa email.';
        }
        if ($errori) {
            throw new DatiNonValidi($errori);
        }

        $account = $this->account->creaAccountCliente($d['email'], $d['nome']);

        try {
            $c = new Cliente();
            $c->uuid      = Uuid::v4();
            $c->userId    = $account['userId'];
            $c->nome      = $d['nome'];
            $c->indirizzo = $d['indirizzo'];
            $c->email     = $d['email'];
            $c->telefono  = $d['telefono'];
            $c->creatoIl  = gmdate('Y-m-d H:i:s');
            $c = $this->clienti->salva($c);
        } catch (\Throwable $e) {
            // Se il salvataggio fallisce non lasciamo un account "orfano".
            $this->account->eliminaAccount($account['userId']);
            throw $e;
        }

        return ['cliente' => $c, 'password' => $account['password']];
    }

    /** L'email coincide con il login e per ora non si modifica. */
    public function modifica(int $id, array $dati): Cliente
    {
        $c = $this->trova($id);
        $d = $this->pulisci($dati);
        $errori = $this->valida($d, false);
        if ($errori) {
            throw new DatiNonValidi($errori);
        }
        $c->nome      = $d['nome'];
        $c->indirizzo = $d['indirizzo'];
        $c->telefono  = $d['telefono'];
        return $this->clienti->salva($c);
    }

    /** @return string nuova password temporanea */
    public function reimpostaPassword(int $id): string
    {
        return $this->account->reimpostaPassword($this->trova($id)->userId);
    }

    /** @return array{nome:string, indirizzo:string, email:string, telefono:string} */
    private function pulisci(array $dati): array
    {
        return [
            'nome'      => trim((string) ($dati['nome'] ?? '')),
            'indirizzo' => trim((string) ($dati['indirizzo'] ?? '')),
            'email'     => strtolower(trim((string) ($dati['email'] ?? ''))),
            'telefono'  => trim((string) ($dati['telefono'] ?? '')),
        ];
    }

    /** @return array<string,string> */
    private function valida(array $d, bool $conEmail): array
    {
        $e = [];
        if ($d['nome'] === '') {
            $e['nome'] = 'Il nome è obbligatorio.';
        } elseif (strlen($d['nome']) > 190) {
            $e['nome'] = 'Il nome è troppo lungo (massimo 190 caratteri).';
        }
        if (strlen($d['indirizzo']) > 255) {
            $e['indirizzo'] = 'L’indirizzo è troppo lungo (massimo 255 caratteri).';
        }
        if (strlen($d['telefono']) > 50) {
            $e['telefono'] = 'Il telefono è troppo lungo (massimo 50 caratteri).';
        }
        if ($conEmail) {
            if ($d['email'] === '') {
                $e['email'] = 'L’email è obbligatoria.';
            } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $e['email'] = 'L’email non è valida.';
            }
        }
        return $e;
    }
}
