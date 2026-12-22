<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteService;
use Gestionale\Application\UtenteCorrente;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Presentazione\View;

/**
 * Pannello dello staff in wp-admin: menu "Gestionale" per elencare, creare e modificare i clienti,
 * reimpostare la password e aprire l'anteprima "Vedi come cliente".
 * Le azioni passano da admin-post.php e sono protette da permesso + nonce.
 */
final class AdminClienti
{
    private const PAGINA = 'gestionale';

    public function __construct(
        private ClienteService $clienti,
        private AdminReferenti $referenti,
        private AdminSedi $sedi,
        private UtenteCorrente $utente,
        private View $view
    ) {
    }

    public function registra(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_gst_salva_cliente', [$this, 'salva']);
        add_action('admin_post_gst_reset_password', [$this, 'reimpostaPassword']);
        add_action('admin_post_gst_anteprima_avvia', [$this, 'avviaAnteprima']);
        add_action('admin_post_gst_anteprima_ferma', [$this, 'fermaAnteprima']);
    }

    public function menu(): void
    {
        add_menu_page('Clienti', 'Gestionale', Auth::CAP_STAFF, self::PAGINA, [$this, 'pagina'], 'dashicons-groups', 26);
    }

    /* ---------- Pagine ---------- */

    public function pagina(): void
    {
        $azione = sanitize_key((string) ($_GET['azione'] ?? 'elenco'));
        $flash  = $this->prendi('flash');

        if ($azione === 'nuovo') {
            $this->form(null, $flash);
            return;
        }
        if ($azione === 'sedi') {
            if ($this->sedi->pagina((int) ($_GET['id'] ?? 0))) {
                return;
            }
            $flash = ['tipo' => 'errore', 'testo' => 'Cliente non trovato.'];
        }
        if ($azione === 'referenti') {
            if ($this->referenti->pagina((int) ($_GET['id'] ?? 0))) {
                return;
            }
            $flash = ['tipo' => 'errore', 'testo' => 'Cliente non trovato.'];
        }
        if ($azione === 'modifica') {
            try {
                $this->form($this->clienti->trova((int) ($_GET['id'] ?? 0)), $flash);
                return;
            } catch (NonTrovato $e) {
                $flash = ['tipo' => 'errore', 'testo' => 'Cliente non trovato.'];
            }
        }
        $this->elenco($flash);
    }

    private function elenco(?array $flash): void
    {
        $righe = [];
        foreach ($this->clienti->elenco() as $c) {
            $righe[] = [
                'cliente'     => $c,
                'creato'      => wp_date('d/m/Y', strtotime($c->creatoIl . ' UTC')),
                'urlModifica' => $this->urlPagina(['azione' => 'modifica', 'id' => $c->id]),
                'urlReferenti' => AdminReferenti::urlElenco((int) $c->id),
                'urlSedi'     => AdminSedi::urlElenco((int) $c->id),
            ];
        }

        $anteprimaNome = null;
        $idAnteprima = $this->utente->idClienteInAnteprima();
        if ($idAnteprima !== null) {
            try {
                $anteprimaNome = $this->clienti->trova($idAnteprima)->nome;
            } catch (NonTrovato $e) {
                $this->utente->impostaAnteprima(null);
            }
        }

        echo $this->view->render('admin/elenco', [
            'righe'            => $righe,
            'flash'            => $flash,
            'anteprimaNome'    => $anteprimaNome,
            'urlNuovo'         => $this->urlPagina(['azione' => 'nuovo']),
            'urlAdminPost'     => admin_url('admin-post.php'),
            'nonceAnteprima'   => wp_create_nonce('gst_anteprima_avvia'),
            'nonceReset'       => wp_create_nonce('gst_reset_password'),
            'urlFineAnteprima' => wp_nonce_url(admin_url('admin-post.php?action=gst_anteprima_ferma'), 'gst_anteprima_ferma'),
        ]);
    }

    private function form($cliente, ?array $flash): void
    {
        $esito = $this->prendi('form') ?? ['errori' => [], 'vecchi' => []];
        echo $this->view->render('admin/form', [
            'cliente'         => $cliente,
            'flash'           => $flash,
            'errori'          => $esito['errori'],
            'vecchi'          => $esito['vecchi'],
            'urlAdminPost'    => admin_url('admin-post.php'),
            'urlElenco'       => $this->urlPagina([]),
            'campiSicurezza'  => wp_nonce_field('gst_salva_cliente', '_wpnonce', true, false),
        ]);
    }

    /* ---------- Azioni (admin-post.php) ---------- */

    public function salva(): void
    {
        $this->controlla('gst_salva_cliente');
        $id = (int) ($_POST['id'] ?? 0);
        $dati = [
            'nome'      => sanitize_text_field((string) wp_unslash($_POST['nome'] ?? '')),
            'indirizzo' => sanitize_text_field((string) wp_unslash($_POST['indirizzo'] ?? '')),
            'email'     => sanitize_email((string) wp_unslash($_POST['email'] ?? '')),
            'telefono'  => sanitize_text_field((string) wp_unslash($_POST['telefono'] ?? '')),
        ];

        try {
            if ($id > 0) {
                $this->clienti->modifica($id, $dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => 'Cliente aggiornato.']);
            } else {
                $r = $this->clienti->crea($dati);
                $this->ricorda('flash', ['tipo' => 'ok', 'testo' => sprintf(
                    'Cliente creato. Accesso: %s · password temporanea: %s (viene mostrata una sola volta, copiala ora).',
                    $r['cliente']->email,
                    $r['password']
                )], 120);
            }
            wp_safe_redirect($this->urlPagina([]));
        } catch (DatiNonValidi $e) {
            $this->ricorda('form', ['errori' => $e->errori, 'vecchi' => $dati]);
            wp_safe_redirect($this->urlPagina($id > 0 ? ['azione' => 'modifica', 'id' => $id] : ['azione' => 'nuovo']));
        } catch (NonTrovato $e) {
            $this->ricorda('flash', ['tipo' => 'errore', 'testo' => 'Cliente non trovato.']);
            wp_safe_redirect($this->urlPagina([]));
        }
        exit;
    }

    public function reimpostaPassword(): void
    {
        $this->controlla('gst_reset_password');
        try {
            $c = $this->clienti->trova((int) ($_POST['id'] ?? 0));
            $password = $this->clienti->reimpostaPassword((int) $c->id);
            $this->ricorda('flash', ['tipo' => 'ok', 'testo' => sprintf(
                'Nuova password temporanea per %s: %s (viene mostrata una sola volta).',
                $c->email,
                $password
            )], 120);
        } catch (NonTrovato $e) {
            $this->ricorda('flash', ['tipo' => 'errore', 'testo' => 'Cliente non trovato.']);
        }
        wp_safe_redirect($this->urlPagina([]));
        exit;
    }

    /** "Vedi come cliente": lo staff resta se stesso ma l'area mostra i dati del cliente scelto. */
    public function avviaAnteprima(): void
    {
        $this->controlla('gst_anteprima_avvia');
        try {
            $c = $this->clienti->trova((int) ($_POST['id'] ?? 0));
        } catch (NonTrovato $e) {
            wp_die('Cliente non trovato.', 404);
        }
        $this->utente->impostaAnteprima((int) $c->id);
        wp_safe_redirect(AreaClienti::url());
        exit;
    }

    public function fermaAnteprima(): void
    {
        $this->controlla('gst_anteprima_ferma');
        $this->utente->impostaAnteprima(null);
        wp_safe_redirect($this->urlPagina([]));
        exit;
    }

    /* ---------- Utilità ---------- */

    private function controlla(string $azione): void
    {
        if (!current_user_can(Auth::CAP_STAFF)) {
            wp_die('Permesso negato.', 403);
        }
        check_admin_referer($azione);
    }

    private function urlPagina(array $extra): string
    {
        return add_query_arg(array_merge(['page' => self::PAGINA], $extra), admin_url('admin.php'));
    }

    /** Messaggi "una tantum" tra una richiesta e la successiva (si leggono una volta sola). */
    private function ricorda(string $chiave, array $valore, int $secondi = 60): void
    {
        set_transient("gst_{$chiave}_" . $this->utente->id(), $valore, $secondi);
    }

    private function prendi(string $chiave): ?array
    {
        $k = "gst_{$chiave}_" . $this->utente->id();
        $valore = get_transient($k);
        if ($valore === false) {
            return null;
        }
        delete_transient($k);
        return $valore;
    }
}
