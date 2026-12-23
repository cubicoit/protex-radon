<?php
namespace Gestionale\Infrastructure\File;

use Gestionale\Application\ArchivioFile;

/**
 * Conserva i file in una cartella privata, fuori dalla libreria media di WordPress.
 *  - nome casuale su disco (40 caratteri esadecimali, senza estensione): non indovinabile;
 *  - la cartella ha un .htaccess "nega tutto" e un index.php vuoto (su Nginx serve una regola equivalente:
 *    meglio ancora spostarla fuori dalla cartella pubblica con la costante GST_ARCHIVIO_PATH in wp-config.php);
 *  - i file escono solo dal download autenticato (vedi Wp/DownloadDocumenti).
 */
final class ArchivioFileDisco implements ArchivioFile
{
    private ?string $cartella = null;

    /** @param callable():string $cartella restituisce il percorso della cartella (calcolato solo al primo uso) */
    public function __construct(private $cartellaFn)
    {
    }

    public function salva(string $percorsoTemporaneo): string
    {
        $nome = bin2hex(random_bytes(20));
        $dest = $this->cartella() . '/' . $nome;
        $spostato = is_uploaded_file($percorsoTemporaneo)
            ? move_uploaded_file($percorsoTemporaneo, $dest)
            : @rename($percorsoTemporaneo, $dest);
        if (!$spostato && !@copy($percorsoTemporaneo, $dest)) {
            throw new \RuntimeException('Impossibile salvare il file nella cartella privata.');
        }
        @chmod($dest, 0640);
        return $nome;
    }

    public function elimina(string $nome): void
    {
        $p = $this->percorso($nome);
        if ($p !== null) {
            @unlink($p);
        }
    }

    public function percorso(string $nome): ?string
    {
        if (!preg_match('/^[0-9a-f]{40}$/', $nome)) { // niente "../" né altri percorsi
            return null;
        }
        $p = $this->cartella() . '/' . $nome;
        return is_file($p) ? $p : null;
    }

    private function cartella(): string
    {
        if ($this->cartella === null) {
            $c = rtrim((string) ($this->cartellaFn)(), '/\\');
            if (!is_dir($c) && !@mkdir($c, 0750, true) && !is_dir($c)) {
                throw new \RuntimeException('Impossibile creare la cartella privata dei documenti.');
            }
            if (!is_file($c . '/.htaccess')) {
                @file_put_contents($c . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            }
            if (!is_file($c . '/index.php')) {
                @file_put_contents($c . '/index.php', "<?php // Silence is golden.\n");
            }
            $this->cartella = $c;
        }
        return $this->cartella;
    }
}
