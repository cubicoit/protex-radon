<?php
namespace Gestionale\Infrastructure\Wpdb;

use Gestionale\Domain\Cliente;
use Gestionale\Domain\Repository\ClienteRepository;

/** Legge e scrive i clienti nella tabella {prefisso}gst_clienti. L'SQL vive solo qui. */
final class WpdbClienteRepository implements ClienteRepository
{
    private string $tabella;

    public function __construct(private \wpdb $db)
    {
        $this->tabella = $db->prefix . 'gst_clienti';
    }

    public function trova(int $id): ?Cliente
    {
        return $this->uno($this->db->prepare("SELECT * FROM {$this->tabella} WHERE id = %d", $id));
    }

    public function trovaPerUtente(int $userId): ?Cliente
    {
        return $this->uno($this->db->prepare("SELECT * FROM {$this->tabella} WHERE user_id = %d", $userId));
    }

    public function tutti(): array
    {
        $righe = $this->db->get_results("SELECT * FROM {$this->tabella} ORDER BY nome ASC", ARRAY_A) ?: [];
        return array_map([Cliente::class, 'daRiga'], $righe);
    }

    public function salva(Cliente $cliente): Cliente
    {
        if ($cliente->id === null) {
            $esito = $this->db->insert($this->tabella, $cliente->inRiga());
            if ($esito === false) {
                throw new \RuntimeException('Salvataggio cliente non riuscito: ' . $this->db->last_error);
            }
            $cliente->id = (int) $this->db->insert_id;
        } else {
            $esito = $this->db->update($this->tabella, $cliente->inRiga(), ['id' => $cliente->id]);
            if ($esito === false) {
                throw new \RuntimeException('Aggiornamento cliente non riuscito: ' . $this->db->last_error);
            }
        }
        return $cliente;
    }

    private function uno(string $sql): ?Cliente
    {
        $riga = $this->db->get_row($sql, ARRAY_A);
        return $riga ? Cliente::daRiga($riga) : null;
    }
}
