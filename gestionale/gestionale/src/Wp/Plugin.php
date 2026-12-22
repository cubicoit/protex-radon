<?php
namespace Gestionale\Wp;

use Gestionale\Application\ClienteCorrente;
use Gestionale\Application\ClienteService;
use Gestionale\Application\ReferenteService;
use Gestionale\Application\SedeService;
use Gestionale\Infrastructure\Migrations\Installer;
use Gestionale\Infrastructure\Wpdb\WpdbClienteRepository;
use Gestionale\Infrastructure\Wpdb\WpdbReferenteRepository;
use Gestionale\Infrastructure\Wpdb\WpdbSedeRepository;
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
        $referenti  = new ReferenteService(new WpdbReferenteRepository($wpdb), $repository);
        $sedi       = new SedeService(new WpdbSedeRepository($wpdb), $repository);
        $view       = new View(GST_PATH . 'templates');

        (new Auth())->registra();
        (new AreaClienti($corrente, $referenti, $sedi, $view))->registra();

        if (is_admin()) {
            $adminReferenti = new AdminReferenti($referenti, $servizio, $utente, $view);
            $adminReferenti->registra();
            $adminSedi = new AdminSedi($sedi, $servizio, $utente, $view);
            $adminSedi->registra();
            (new AdminClienti($servizio, $adminReferenti, $adminSedi, $utente, $view))->registra();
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
