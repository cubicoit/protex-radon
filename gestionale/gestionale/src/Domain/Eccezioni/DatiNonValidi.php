<?php
namespace Gestionale\Domain\Eccezioni;

/** I dati inseriti non sono corretti. $errori è nel formato ['campo' => 'messaggio']. */
final class DatiNonValidi extends \DomainException
{
    /** @param array<string,string> $errori */
    public function __construct(public array $errori)
    {
        parent::__construct(implode(' ', $errori));
    }
}
