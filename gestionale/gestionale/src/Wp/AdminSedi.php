<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteService;
use Gestionale\Application\SedeService;
use Gestionale\Application\UtenteCorrente;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Presentazione\View;

/**
 * Sedi di un cliente, gestite dallo staff in wp-admin.
 * La pagina si apre da AdminClienti (azione "sedi"); il salvataggio passa da admin-post.php
 * ed è protetto da permesso + nonce.
 */
final class AdminSedi
{
    private const PAGINA = 'gestionale';

    public function __construct(
        private SedeService $sedi,
        private ClienteService $clienti,
        private UtenteCorrente $utente,
        private View $view
    ) {
    }

    public function registra(): void
    {
        add_action('admin_post_gst_salva_sede', [$this, 'salva']);
    }

    public static function urlElenco(int $clienteId, array $extra = []): string
    {
        return add_query_arg(
            array_merge(['page' => self::PAGINA, 'azione' => 'sedi', 'id' => $clienteId], $extra),
            admin_url('admin.php')
        );
    }

    /** Disegna la pagina delle sedi di un cliente. Restituisce false se il cliente non esiste. */
    public function pagina(int $clienteId): bool
    {
        try {
            $cliente = $this->clienti->trova($clienteId);
            $elenco  = $this->sedi->elenco($clienteId);
        } catch (NonTrovato $e) {
            return false;
        }

        $modifica = null;
        $idModifica = (int) ($_GET['sede'] ?? 0);
        if ($idModifica > 0) {
            try {
                $modifica = $this->sedi->trova($clienteId, $idModifica);
            } catch (NonTrovato $e) {
                $modifica = null;
            }
        }

        $righe = [];
        foreach ($elenco as $s) {
            $righe[] = [
                'sede'        => $s,
                'urlModifica' => self::urlElenco($clienteId, ['sede' => $s->id]),
                'urlRapporto' => AdminRapporti::url($clienteId, (int) $s->id),
            ];
        }
        $esito = $this->prendi('form') ?? ['errori' => [], 'vecchi' => []];

        echo $this->view->render('admin/sedi', [
            'cliente'        => $cliente,
            'righe'          => $righe,
            'modifica'       => $modifica,
            'errori'         => $esito['errori'],
            'vecchi'         => $esito['vecchi'],
            'flash'          => $this->prendi('flash'),
            'urlAdminPost'   => admin_url('admin-post.php'),
            'urlClienti'     => add_query_arg(['page' => self::PAGINA], admin_url('admin.php')),
            'urlPagina'      => self::urlElenco($clienteId),
            'campiSicurezza' => wp_nonce_field('gst_salva_sede', '_wpnonce', true, false),
        ]);
        return true;
    }

    public function salva(): void
    {
        if (!current_user_can(Auth::CAP_STAFF)) {
            wp_die('Permesso negato.', 403);
        }
        check_admin_referer('gst_salva_sede');

        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);
        $dati = [
            'nominativo' => sanitize_text_field((string) wp_unslash($_POST['nominativo'] ?? '')),
            'indirizzo'  => sanitize_text_field((string) wp_unslash($_POST['indirizzo'] ?? '')),
            'tecnico'    => sanitize_text_field((string) wp_unslash($_POST['tecnico'] ?? '')),
        ];

        try {
            if ($id > 0) {
                $this->sedi->modifica($clienteId, $id, $dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Sede aggiornata.']);
            } else {
                $this->sedi->aggiungi($clienteId, $dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Sede aggiunta.']);
            }
            wp_safe_redirect(self::urlElenco($clienteId));
        } catch (DatiNonValidi $e) {
            $this->ricorda('form', ['errori' => $e->errori, 'vecchi' => $dati]);
            wp_safe_redirect(self::urlElenco($clienteId, $id > 0 ? ['sede' => $id] : []));
        } catch (NonTrovato $e) {
            $this->ricorda('flash', ['tipo' => 'errore', 'testo' => 'Cliente o sede non trovati.']);
            wp_safe_redirect(self::urlElenco($clienteId));
        }
        exit;
    }

    private function ricorda(string $chiave, array $valore): void
    {
        set_transient("gst_sed_{$chiave}_" . $this->utente->id(), $valore, 60);
    }

    private function prendi(string $chiave): ?array
    {
        $k = "gst_sed_{$chiave}_" . $this->utente->id();
        $valore = get_transient($k);
        if ($valore === false) {
            return null;
        }
        delete_transient($k);
        return $valore;
    }
}
