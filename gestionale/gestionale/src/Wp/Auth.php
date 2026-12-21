<?php
namespace Gestionale\Wp;

/**
 * Ruoli e accessi.
 *  - ruolo "gst_cliente": utente di livello basso, senza accesso a wp-admin né alla barra di amministrazione;
 *  - capability "gst_gestisci": data agli amministratori, serve per gestire i clienti.
 */
final class Auth
{
    public const RUOLO_CLIENTE = 'gst_cliente';
    public const CAP_STAFF     = 'gst_gestisci';

    public static function registraRuoli(): void
    {
        add_role(self::RUOLO_CLIENTE, 'Cliente', ['read' => true]);
        $admin = get_role('administrator');
        if ($admin) {
            $admin->add_cap(self::CAP_STAFF);
        }
    }

    public function registra(): void
    {
        add_filter('show_admin_bar', fn($mostra) => $this->eCliente() ? false : $mostra);
        add_action('admin_init', [$this, 'bloccaAdmin']);
        add_filter('login_redirect', [$this, 'dopoLogin'], 10, 3);
        add_filter('logout_redirect', [$this, 'dopoLogout'], 10, 3);
    }

    /** Un cliente che prova ad aprire wp-admin viene riportato nella sua area. */
    public function bloccaAdmin(): void
    {
        global $pagenow;
        if (!$this->eCliente() || wp_doing_ajax() || $pagenow === 'admin-post.php') {
            return;
        }
        wp_safe_redirect(AreaClienti::url());
        exit;
    }

    public function dopoLogin($destinazione, $richiesta, $utente)
    {
        return $this->haRuoloCliente($utente) ? AreaClienti::url() : $destinazione;
    }

    public function dopoLogout($destinazione, $richiesta, $utente)
    {
        return $this->haRuoloCliente($utente) ? AreaClienti::url('login') : $destinazione;
    }

    private function eCliente(): bool
    {
        return $this->haRuoloCliente(wp_get_current_user());
    }

    private function haRuoloCliente($utente): bool
    {
        return $utente instanceof \WP_User && in_array(self::RUOLO_CLIENTE, (array) $utente->roles, true);
    }
}
