<?php
/**
 * Test senza WordPress:  php tests/run.php
 * Verificano le regole dei clienti e la logica "chi vede cosa" usando repository e account finti.
 */
require __DIR__ . '/../src/autoload.php';
require __DIR__ . '/Doppi.php';

use Gestionale\Application\ClienteCorrente;
use Gestionale\Application\ClienteService;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Presentazione\View;
use Gestionale\Tests\{AccountFinto, MemoriaClienteRepository, RepositoryRotto, UtenteFinto};

$ok = 0; $ko = 0;
function prova(string $nome, callable $f): void
{
    global $ok, $ko;
    try { $f(); echo "  ✔ $nome\n"; $ok++; }
    catch (Throwable $e) { echo "  ✘ $nome → " . $e->getMessage() . "\n"; $ko++; }
}
function uguale($atteso, $reale, string $msg = ''): void
{
    if ($atteso !== $reale) {
        throw new Exception(trim("$msg atteso " . var_export($atteso, true) . ', ottenuto ' . var_export($reale, true)));
    }
}
function lancia(string $classe, callable $f): Throwable
{
    try { $f(); } catch (Throwable $e) {
        if ($e instanceof $classe) { return $e; }
        throw new Exception("eccezione diversa da $classe: " . get_class($e));
    }
    throw new Exception("nessuna eccezione $classe");
}
function nuovoServizio(?MemoriaClienteRepository $repo = null, ?AccountFinto $acc = null): array
{
    $repo ??= new MemoriaClienteRepository();
    $acc  ??= new AccountFinto();
    return [new ClienteService($repo, $acc), $repo, $acc];
}
$validi = ['nome' => 'Rossi Srl', 'indirizzo' => 'Via Roma 1, Verona', 'email' => 'Info@Rossi.it', 'telefono' => '045 123456'];

echo "Creazione cliente\n";
prova('crea cliente e account insieme', function () use ($validi) {
    [$s, $repo, $acc] = nuovoServizio();
    $r = $s->crea($validi);
    uguale('info@rossi.it', $r['cliente']->email, 'email normalizzata');
    uguale(1, count($repo->clienti), 'clienti salvati');
    uguale(1, count($acc->creati), 'account creati');
    uguale($r['cliente']->userId, array_key_first($acc->creati), 'collegamento cliente-account');
    uguale(true, $r['password'] !== '', 'password temporanea restituita');
    uguale(36, strlen($r['cliente']->uuid), 'uuid pubblico');
});
prova('rifiuta nome vuoto', function () use ($validi) {
    [$s, , $acc] = nuovoServizio();
    $e = lancia(DatiNonValidi::class, fn() => $s->crea(['nome' => ' '] + $validi));
    uguale(true, isset($e->errori['nome']), 'errore sul nome');
    uguale(0, count($acc->creati), 'nessun account creato');
});
prova('rifiuta email non valida', function () use ($validi) {
    [$s] = nuovoServizio();
    $e = lancia(DatiNonValidi::class, fn() => $s->crea(['email' => 'non-una-email'] + $validi));
    uguale(true, isset($e->errori['email']));
});
prova('rifiuta email già usata', function () use ($validi) {
    $acc = new AccountFinto();
    $acc->emailUsate[] = 'info@rossi.it';
    [$s] = nuovoServizio(null, $acc);
    $e = lancia(DatiNonValidi::class, fn() => $s->crea($validi));
    uguale(true, isset($e->errori['email']));
});
prova('se il salvataggio fallisce l’account viene rimosso', function () use ($validi) {
    $acc = new AccountFinto();
    [$s] = nuovoServizio(new RepositoryRotto(), $acc);
    lancia(RuntimeException::class, fn() => $s->crea($validi));
    uguale(0, count($acc->creati), 'nessun account orfano');
    uguale(1, count($acc->eliminati), 'account eliminato');
});

echo "Modifica e password\n";
prova('modifica nome e indirizzo ma non l’email', function () use ($validi) {
    [$s] = nuovoServizio();
    $c = $s->crea($validi)['cliente'];
    $m = $s->modifica($c->id, ['nome' => 'Rossi SpA', 'indirizzo' => 'Via Po 2', 'telefono' => '', 'email' => 'altra@x.it']);
    uguale('Rossi SpA', $m->nome);
    uguale('info@rossi.it', $m->email, 'email invariata');
});
prova('modifica di un cliente inesistente', function () {
    [$s] = nuovoServizio();
    lancia(NonTrovato::class, fn() => $s->modifica(999, ['nome' => 'X']));
});
prova('reimposta la password del cliente giusto', function () use ($validi) {
    [$s] = nuovoServizio();
    $c = $s->crea($validi)['cliente'];
    uguale('nuova-' . $c->userId, $s->reimpostaPassword($c->id));
});
prova('elenco in ordine alfabetico', function () use ($validi) {
    [$s] = nuovoServizio();
    $s->crea(['nome' => 'Zeta', 'email' => 'z@x.it'] + $validi);
    $s->crea(['nome' => 'Alfa', 'email' => 'a@x.it'] + $validi);
    uguale(['Alfa', 'Zeta'], array_map(fn($c) => $c->nome, $s->elenco()));
});

echo "Chi vede quale cliente\n";
prova('il cliente vede solo se stesso', function () use ($validi) {
    [$s, $repo] = nuovoServizio();
    $a = $s->crea($validi)['cliente'];
    $b = $s->crea(['email' => 'b@x.it', 'nome' => 'Bianchi'] + $validi)['cliente'];
    $corrente = new ClienteCorrente($repo, new UtenteFinto($b->userId));
    uguale($b->id, $corrente->cliente()?->id);
    uguale(false, $corrente->inAnteprima());
});
prova('visitatore non autenticato: nessun cliente', function () {
    [, $repo] = nuovoServizio();
    uguale(null, (new ClienteCorrente($repo, new UtenteFinto(0)))->cliente());
});
prova('utente senza cliente collegato: nessun cliente', function () {
    [, $repo] = nuovoServizio();
    uguale(null, (new ClienteCorrente($repo, new UtenteFinto(555)))->cliente());
});
prova('staff senza anteprima: nessun cliente', function () {
    [, $repo] = nuovoServizio();
    uguale(null, (new ClienteCorrente($repo, new UtenteFinto(1, true)))->cliente());
});
prova('staff con anteprima: vede il cliente scelto', function () use ($validi) {
    [$s, $repo] = nuovoServizio();
    $c = $s->crea($validi)['cliente'];
    $staff = new UtenteFinto(1, true);
    $staff->impostaAnteprima($c->id);
    $corrente = new ClienteCorrente($repo, $staff);
    uguale($c->id, $corrente->cliente()?->id);
    uguale(true, $corrente->inAnteprima());
});
prova('un cliente non può attivare l’anteprima', function () use ($validi) {
    [$s, $repo] = nuovoServizio();
    $a = $s->crea($validi)['cliente'];
    $b = $s->crea(['email' => 'b@x.it', 'nome' => 'Bianchi'] + $validi)['cliente'];
    $utente = new UtenteFinto($a->userId, false, $b->id); // anteprima impostata ma non è staff
    uguale($a->id, (new ClienteCorrente($repo, $utente))->cliente()?->id, 'vede solo se stesso');
});

echo "Viste\n";
prova('le viste escapano i testi (XSS)', function () use ($validi) {
    $v = new View(__DIR__ . '/../templates');
    $c = new Gestionale\Domain\Cliente();
    $c->nome = '<script>alert(1)</script>'; $c->email = 'a@b.it';
    $html = $v->render('area/profilo', ['cliente' => $c]);
    uguale(false, str_contains($html, '<script>'), 'script non deve passare');
    uguale(true, str_contains($html, '&lt;script&gt;'));
});
prova('il layout si disegna con e senza cliente', function () use ($validi) {
    $v = new View(__DIR__ . '/../templates');
    $c = new Gestionale\Domain\Cliente(); $c->nome = 'Rossi';
    $base = ['titolo' => 'T', 'contenuto' => '<p>x</p>', 'nomeSito' => 'Sito', 'urlCss' => '/a.css', 'vistaAttiva' => 'profilo',
        'menu' => ['panoramica' => 'Panoramica', 'profilo' => 'Profilo'], 'urlMenu' => fn($x) => "/$x",
        'urlEsci' => '/esci', 'urlFineAnteprima' => '/fine'];
    $con = $v->render('area/layout', $base + ['cliente' => $c, 'anteprima' => true]);
    uguale(true, str_contains($con, 'Anteprima staff') && str_contains($con, 'aria-current="page"'));
    $senza = $v->render('area/layout', $base + ['cliente' => null, 'anteprima' => false]);
    uguale(false, str_contains($senza, 'Anteprima staff') || str_contains($senza, 'Esci'));
});

echo "\n$ok superati, $ko falliti\n";
exit($ko > 0 ? 1 : 0);
