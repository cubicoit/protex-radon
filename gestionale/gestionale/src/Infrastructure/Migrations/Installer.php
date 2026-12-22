<?php
namespace Gestionale\Infrastructure\Migrations;

/**
 * Crea/aggiorna le tabelle. Per aggiungere campi o tabelle nelle iterazioni future
 * basta modificare lo SQL qui sotto e aumentare GST_VERSION: dbDelta fa la differenza.
 * (Le chiavi esterne non sono gestite da dbDelta: i vincoli li applichiamo nel codice.)
 */
final class Installer
{
    public static function esegui(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $p  = $wpdb->prefix;
        $cc = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE {$p}gst_clienti (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid CHAR(36) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(190) NOT NULL,
  indirizzo VARCHAR(255) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL,
  telefono VARCHAR(50) NOT NULL DEFAULT '',
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  UNIQUE KEY user_id (user_id),
  KEY nome (nome)
) $cc;");

        dbDelta("CREATE TABLE {$p}gst_referenti (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_id BIGINT UNSIGNED NOT NULL,
  nome VARCHAR(190) NOT NULL,
  ruolo VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  telefono VARCHAR(50) NOT NULL DEFAULT '',
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  KEY cliente_id (cliente_id)
) $cc;");

        dbDelta("CREATE TABLE {$p}gst_sedi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid CHAR(36) NOT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  nominativo VARCHAR(190) NOT NULL,
  indirizzo VARCHAR(255) NOT NULL DEFAULT '',
  tecnico VARCHAR(190) NOT NULL DEFAULT '',
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  KEY cliente_id (cliente_id)
) $cc;");

        update_option('gst_db_version', GST_VERSION);
    }

    public static function aggiornaSeServe(): void
    {
        if (get_option('gst_db_version') !== GST_VERSION) {
            self::esegui();
        }
    }
}
