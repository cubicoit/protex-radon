<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteCorrente;
use Gestionale\Application\ClienteService;
use Gestionale\Infrastructure\Migrations\Installer;
use Gestionale\Infrastructure\Wpdb\WpdbClienteRepository;
use Gestionale\Presentazione\View;

/**
 * Punto di ingresso: qui (e solo qui) si assemblano i pezzi.
 * Ogni classe riceve ciò che le serve dal costruttore, senza variabili globali.
 */
final class Plugin
{
    public static function avvia(): void
    {
        global $wpdb;
        Installer::aggiornaSeServe();

        $repository = new WpdbClienteRepository($wpdb);
        $utente     = new WpUtenteCorrente();
        $servizio   = new ClienteService($repository, new WpAccountGateway());
        $corrente   = new ClienteCorrente($repository, $utente);
        $view       = new View(GST_PATH . 'templates');

        (new Auth())->registra();
        (new AreaClienti($corrente, $view))->registra();

        if (is_admin()) {
            (new AdminClienti($servizio, $utente, $view))->registra();
        }
    }

    public static function attiva(): void
    {
        Auth::registraRuoli();
        Installer::esegui();
        AreaClienti::aggiungiRegole();
        flush_rewrite_rules();
    }

    public static function disattiva(): void
    {
        flush_rewrite_rules();
    }
}
