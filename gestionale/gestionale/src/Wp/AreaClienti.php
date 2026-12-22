<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteCorrente;
use Gestionale\Application\ReferenteService;
use Gestionale\Application\SedeService;
use Gestionale\Presentazione\View;

/**
 * L'area riservata nel frontend: indirizzi virtuali /area-clienti/... (nessuna pagina o articolo da creare).
 * Richiede i permalink "belli" (qualsiasi impostazione diversa da "Semplice").
 *
 * Per aggiungere una nuova pagina: 1) aggiungi la vista in match() in gestisci();
 * 2) crea templates/area/<vista>.php; 3) aggiungila al menu in mostra().
 */
final class AreaClienti
{
    public const BASE = 'area-clienti';
    public const VAR  = 'gst_vista';

    /** Voci del menu dell'area clienti, nell'ordine in cui compaiono: vista => etichetta. */
    public const MENU = ['panoramica' => 'Panoramica', 'sedi' => 'Sedi', 'profilo' => 'Profilo'];

    public function __construct(
        private ClienteCorrente $corrente,
        private ReferenteService $referenti,
        private SedeService $sedi,
        private View $view
    )
    {
    }

    public static function url(string $percorso = ''): string
    {
        $percorso = trim($percorso, '/');
        return home_url('/' . self::BASE . '/' . ($percorso !== '' ? $percorso . '/' : ''));
    }

    public static function aggiungiRegole(): void
    {
        add_rewrite_rule('^' . self::BASE . '/?$', 'index.php?' . self::VAR . '=panoramica', 'top');
        add_rewrite_rule('^' . self::BASE . '/([a-z-]+)/?$', 'index.php?' . self::VAR . '=$matches[1]', 'top');
    }

    public function registra(): void
    {
        add_action('init', [self::class, 'aggiungiRegole']);
        add_filter('query_vars', static fn(array $v) => array_merge($v, [self::VAR]));
        // Priorità 1: interveniamo prima che WordPress tenti redirect o pagine 404.
        add_action('template_redirect', [$this, 'gestisci'], 1);
    }

    public function gestisci(): void
    {
        $vista = (string) get_query_var(self::VAR);
        if ($vista === '') {
            return;
        }
        nocache_headers();

        match ($vista) {
            'login'                => $this->login(),
            'esci'                 => $this->esci(),
            'panoramica', 'sedi', 'profilo' => $this->pagina($vista),
            default                => $this->mostra('area/non-trovata', [], 'Pagina non trovata', $vista, 404),
        };
        exit;
    }

    private function pagina(string $vista): void
    {
        if (!is_user_logged_in()) {
            wp_safe_redirect(self::url('login'));
            exit;
        }
        $cliente = $this->corrente->cliente();
        if ($cliente === null) {
            $this->mostra(
                'area/nessun-cliente',
                ['staff' => current_user_can(Auth::CAP_STAFF)],
                'Accesso non disponibile',
                $vista
            );
            return;
        }
        $titoli = self::MENU;
        $dati = ['cliente' => $cliente];
        if ($vista === 'panoramica' || $vista === 'sedi') {
            $dati['sedi'] = $this->sedi->elenco((int) $cliente->id);
        }
        if ($vista === 'profilo') {
            $dati['referenti'] = $this->referenti->elenco((int) $cliente->id);
        }
        $this->mostra('area/' . $vista, $dati, $titoli[$vista], $vista);
    }

    private function login(): void
    {
        if (is_user_logged_in() && $this->corrente->cliente() !== null) {
            wp_safe_redirect(self::url());
            exit;
        }

        $errore = '';
        $email  = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!wp_verify_nonce((string) wp_unslash($_POST['_wpnonce'] ?? ''), 'gst_login')) {
                $errore = 'La sessione è scaduta. Riprova.';
            } else {
                $email  = sanitize_email((string) wp_unslash($_POST['email'] ?? ''));
                $utente = wp_signon([
                    'user_login'    => $email,
                    'user_password' => (string) wp_unslash($_POST['password'] ?? ''),
                    'remember'      => !empty($_POST['ricorda']),
                ], is_ssl());
                if (is_wp_error($utente)) {
                    $errore = 'Email o password non corretti.';
                } else {
                    wp_safe_redirect(self::url());
                    exit;
                }
            }
        }

        $this->mostra(
            'area/login',
            ['errore' => $errore, 'email' => $email, 'nonce' => wp_create_nonce('gst_login')],
            'Accesso',
            'login'
        );
    }

    private function esci(): void
    {
        if (wp_verify_nonce((string) wp_unslash($_GET['_wpnonce'] ?? ''), 'gst_esci')) {
            wp_logout();
        }
        wp_safe_redirect(self::url('login'));
        exit;
    }

    /** Disegna una pagina dentro al layout comune. */
    private function mostra(string $template, array $dati, string $titolo, string $vista, int $stato = 200): void
    {
        $contenuto = $this->view->render($template, $dati);
        status_header($stato);
        echo $this->view->render('area/layout', [
            'titolo'           => $titolo,
            'contenuto'        => $contenuto,
            'cliente'          => $dati['cliente'] ?? null,
            'anteprima'        => $this->corrente->inAnteprima(),
            'nomeSito'         => get_bloginfo('name'),
            'urlCss'           => GST_URL . 'assets/area.css?v=' . GST_VERSION,
            'vistaAttiva'      => $vista,
            'menu'             => self::MENU,
            'urlMenu'          => static fn(string $v): string => self::url($v === 'panoramica' ? '' : $v),
            'urlEsci'          => wp_nonce_url(self::url('esci'), 'gst_esci'),
            'urlFineAnteprima' => wp_nonce_url(admin_url('admin-post.php?action=gst_anteprima_ferma'), 'gst_anteprima_ferma'),
        ]);
    }
}
