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

        dbDelta("CREATE TABLE {$p}gst_rapporti (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid CHAR(36) NOT NULL,
  sede_id BIGINT UNSIGNED NOT NULL,
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  UNIQUE KEY sede_id (sede_id)
) $cc;");

        dbDelta("CREATE TABLE {$p}gst_periodi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rapporto_id BIGINT UNSIGNED NOT NULL,
  numero SMALLINT UNSIGNED NOT NULL,
  data_inizio DATE NOT NULL,
  data_fine DATE NOT NULL,
  data_invio_lab DATE DEFAULT NULL,
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY rapporto_numero (rapporto_id,numero)
) $cc;");

        dbDelta("CREATE TABLE {$p}gst_misurazioni (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  periodo_id BIGINT UNSIGNED NOT NULL,
  numero_punto SMALLINT UNSIGNED NOT NULL,
  cr39 VARCHAR(50) NOT NULL DEFAULT '',
  locale VARCHAR(190) NOT NULL DEFAULT '',
  piano VARCHAR(50) NOT NULL DEFAULT '',
  pareti VARCHAR(20) NOT NULL DEFAULT '',
  pavimento VARCHAR(20) NOT NULL DEFAULT '',
  finestre VARCHAR(2) NOT NULL DEFAULT '',
  aerazione VARCHAR(5) NOT NULL DEFAULT '',
  altezza_soffitto DECIMAL(5,2) DEFAULT NULL,
  concentrazione DECIMAL(10,2) DEFAULT NULL,
  incertezza DECIMAL(10,2) DEFAULT NULL,
  intervento_risanamento VARCHAR(2) NOT NULL DEFAULT '',
  note TEXT,
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY periodo_punto (periodo_id,numero_punto)
) $cc;");

        dbDelta("CREATE TABLE {$p}gst_documenti (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uuid CHAR(36) NOT NULL,
  rapporto_id BIGINT UNSIGNED NOT NULL,
  periodo_id BIGINT UNSIGNED DEFAULT NULL,
  categoria VARCHAR(30) NOT NULL,
  nome_originale VARCHAR(255) NOT NULL,
  nome_file CHAR(40) NOT NULL,
  estensione VARCHAR(10) NOT NULL,
  dimensione BIGINT UNSIGNED NOT NULL DEFAULT 0,
  creato_il DATETIME NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  KEY rapporto_categoria (rapporto_id,categoria)
) $cc;");

        update_option('gst_db_version', GST_VERSION);
    }

    /** @return bool true se ha aggiornato le tabelle (il chiamante può così rigenerare le regole degli indirizzi) */
    public static function aggiornaSeServe(): bool
    {
        if (get_option('gst_db_version') !== GST_VERSION) {
            self::esegui();
            return true;
        }
        return false;
    }
}
