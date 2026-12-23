<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteService;
use Gestionale\Application\ReferenteService;
use Gestionale\Application\UtenteCorrente;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Presentazione\View;

/**
 * Referenti di un cliente (massimo 4), gestiti dallo staff in wp-admin.
 * La pagina si apre da AdminClienti (azione "referenti"); le azioni passano da admin-post.php
 * e sono protette da permesso + nonce.
 */
final class AdminReferenti
{
    private const PAGINA = 'gestionale';

    public function __construct(
        private ReferenteService $referenti,
        private ClienteService $clienti,
        private UtenteCorrente $utente,
        private View $view
    ) {
    }

    public function registra(): void
    {
        add_action('admin_post_gst_salva_referente', [$this, 'salva']);
        add_action('admin_post_gst_elimina_referente', [$this, 'elimina']);
    }

    public static function urlElenco(int $clienteId, array $extra = []): string
    {
        return add_query_arg(
            array_merge(['page' => self::PAGINA, 'azione' => 'referenti', 'id' => $clienteId], $extra),
            admin_url('admin.php')
        );
    }

    /** Disegna la pagina dei referenti di un cliente. Restituisce false se il cliente non esiste. */
    public function pagina(int $clienteId): bool
    {
        try {
            $cliente = $this->clienti->trova($clienteId);
            $elenco  = $this->referenti->elenco($clienteId);
        } catch (NonTrovato $e) {
            return false;
        }

        $modifica = null;
        $idModifica = (int) ($_GET['referente'] ?? 0);
        if ($idModifica > 0) {
            try {
                $modifica = $this->referenti->trova($clienteId, $idModifica);
            } catch (NonTrovato $e) {
                $modifica = null;
            }
        }

        $righe = [];
        foreach ($elenco as $r) {
            $righe[] = ['referente' => $r, 'urlModifica' => self::urlElenco($clienteId, ['referente' => $r->id])];
        }
        $esito = $this->prendi('form') ?? ['errori' => [], 'vecchi' => []];

        echo $this->view->render('admin/referenti', [
            'cliente'        => $cliente,
            'righe'          => $righe,
            'massimo'        => ReferenteService::MASSIMO,
            'puoAggiungere'  => $this->referenti->puoAggiungere($clienteId),
            'modifica'       => $modifica,
            'errori'         => $esito['errori'],
            'vecchi'         => $esito['vecchi'],
            'flash'          => $this->prendi('flash'),
            'urlAdminPost'   => admin_url('admin-post.php'),
            'urlClienti'     => add_query_arg(['page' => self::PAGINA], admin_url('admin.php')),
            'urlPagina'      => self::urlElenco($clienteId),
            'campiSicurezza' => wp_nonce_field('gst_salva_referente', '_wpnonce', true, false),
            'nonceElimina'   => wp_create_nonce('gst_elimina_referente'),
        ]);
        return true;
    }

    public function salva(): void
    {
        $this->controlla('gst_salva_referente');
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        $dati = [
            'nome'     => sanitize_text_field((string) wp_unslash($_POST['nome'] ?? '')),
            'ruolo'    => sanitize_text_field((string) wp_unslash($_POST['ruolo'] ?? '')),
            'email'    => sanitize_email((string) wp_unslash($_POST['email'] ?? '')),
            'telefono' => sanitize_text_field((string) wp_unslash($_POST['telefono'] ?? '')),
        ];

        try {
            if ($id > 0) {
                $this->referenti->modifica($clienteId, $id, $dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Referente aggiornato.']);
            } else {
                $this->referenti->aggiungi($clienteId, $dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Referente aggiunto.']);
            }
            wp_safe_redirect(self::urlElenco($clienteId));
        } catch (DatiNonValidi $e) {
            $this->ricorda('form', ['errori' => $e->errori, 'vecchi' => $dati]);
            wp_safe_redirect(self::urlElenco($clienteId, $id > 0 ? ['referente' => $id] : []));
        } catch (NonTrovato $e) {
            $this->ricorda('flash', ['tipo' => 'errore', 'testo' => 'Cliente o referente non trovato.']);
            wp_safe_redirect(self::urlElenco($clienteId));
        }
        exit;
    }

    public function elimina(): void
    {
        $this->controlla('gst_elimina_referente');
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        try {
            $this->referenti->elimina($clienteId, (int) ($_POST['id'] ?? 0));
            $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Referente eliminato.']);
        } catch (NonTrovato $e) {
            $this->ricorda('flash', ['tipo' => 'errore', 'testo' => 'Referente non trovato.']);
        }
        wp_safe_redirect(self::urlElenco($clienteId));
        exit;
    }

    private function controlla(string $azione): void
    {
        if (!current_user_can(Auth::CAP_STAFF)) {
            wp_die('Permesso negato.', 403);
        }
        check_admin_referer($azione);
    }

    private function ricorda(string $chiave, array $valore): void
    {
        set_transient("gst_ref_{$chiave}_" . $this->utente->id(), $valore, 60);
    }

    private function prendi(string $chiave): ?array
    {
        $k = "gst_ref_{$chiave}_" . $this->utente->id();
        $valore = get_transient($k);
        if ($valore === false) {
            return null;
        }
        delete_transient($k);
        return $valore;
    }
}
