<?php
/**
 * Plugin Name: Gestionale
 * Description: Gestionale clienti, sedi e rapporti di prova con area riservata nel frontend del sito.
 * Version: 0.3.0
 * Requires PHP: 8.0
 * Text Domain: gestionale
 *  author: cubico.it@gmail.com
 */

defined('ABSPATH') || exit;

define('GST_VERSION', '0.3.0');
define('GST_PATH', plugin_dir_path(__FILE__));
define('GST_URL', plugin_dir_url(__FILE__));

require_once GST_PATH . 'src/autoload.php';

register_activation_hook(__FILE__, [\Gestionale\Wp\Plugin::class, 'attiva']);
register_deactivation_hook(__FILE__, [\Gestionale\Wp\Plugin::class, 'disattiva']);

add_action('plugins_loaded', [\Gestionale\Wp\Plugin::class, 'avvia']);
