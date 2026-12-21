<?php
namespace Gestionale\Presentazione;

/**
 * Motore di viste minimale: carica un file da templates/ e restituisce l'HTML.
 * Nei template usa $this->e($valore) per ogni testo dinamico (protegge da XSS).
 */
final class View
{
    public function __construct(private string $cartella)
    {
    }

    public function render(string $nome, array $variabili = []): string
    {
        $file = $this->cartella . '/' . $nome . '.php';
        if (!is_file($file)) {
            throw new \InvalidArgumentException("Template non trovato: $nome");
        }
        $esegui = function () use ($file, $variabili): string {
            extract($variabili, EXTR_SKIP);
            ob_start();
            include $file;
            return (string) ob_get_clean();
        };
        return $esegui->call($this);
    }

    public function e(?string $valore): string
    {
        return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
