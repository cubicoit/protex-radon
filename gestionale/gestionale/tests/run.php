<?php
/**
 * Test senza WordPress:  php tests/run.php
 * Verificano le regole dei clienti e la logica "chi vede cosa" usando repository e account finti.
 */
require __DIR__ . '/../src/autoload.php';
require __DIR__ . '/Doppi.php';

use Gestionale\Application\ClienteCorrente;
use Gestionale\Application\ClienteService;
use Gestionale\Application\ReferenteService;
use Gestionale\Application\SedeService;
use Gestionale\Domain\Eccezioni\DatiNonValidi;
use Gestionale\Domain\Eccezioni\NonTrovato;
use Gestionale\Presentazione\View;
use Gestionale\Tests\{AccountFinto, MemoriaClienteRepository, MemoriaReferenteRepository, MemoriaSedeRepository, RepositoryRotto, UtenteFinto};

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
/** @return array{ReferenteService, MemoriaReferenteRepository, int, int} servizio, repo, id cliente A, id cliente B */
function nuovoServizioReferenti(): array
{
    [$clienti, $repoClienti] = nuovoServizio();
    $a = $clienti->crea(['nome' => 'Rossi Srl', 'email' => 'a@rossi.it'])['cliente'];
    $b = $clienti->crea(['nome' => 'Bianchi Spa', 'email' => 'b@bianchi.it'])['cliente'];
    $repo = new MemoriaReferenteRepository();
    return [new ReferenteService($repo, $repoClienti), $repo, (int) $a->id, (int) $b->id];
}
/** @return array{SedeService, MemoriaSedeRepository, int, int} servizio, repo, id cliente A, id cliente B */
function nuovoServizioSedi(): array
{
    [$clienti, $repoClienti] = nuovoServizio();
    $a = $clienti->crea(['nome' => 'Rossi Srl', 'email' => 'a@rossi.it'])['cliente'];
    $b = $clienti->crea(['nome' => 'Bianchi Spa', 'email' => 'b@bianchi.it'])['cliente'];
    $repo = new MemoriaSedeRepository();
    return [new SedeService($repo, $repoClienti), $repo, (int) $a->id, (int) $b->id];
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

echo "Referenti\n";
$persona = ['nome' => 'Mario Verdi', 'ruolo' => 'Responsabile sicurezza', 'email' => 'Mario@Rossi.it', 'telefono' => '333 1234567'];
prova('aggiunge un referente e normalizza l’email', function () use ($persona) {
    [$s, $repo, $a] = nuovoServizioReferenti();
    $r = $s->aggiungi($a, $persona);
    uguale('mario@rossi.it', $r->email);
    uguale($a, $r->clienteId);
    uguale(1, count($s->elenco($a)));
});
prova('nome obbligatorio, email facoltativa ma valida se presente', function () use ($persona) {
    [$s, , $a] = nuovoServizioReferenti();
    $e = lancia(DatiNonValidi::class, fn() => $s->aggiungi($a, ['nome' => ' '] + $persona));
    uguale(true, isset($e->errori['nome']));
    $e = lancia(DatiNonValidi::class, fn() => $s->aggiungi($a, ['email' => 'non-una-email'] + $persona));
    uguale(true, isset($e->errori['email']));
    $s->aggiungi($a, ['email' => '', 'telefono' => ''] + $persona); // solo nome e ruolo: va bene
    uguale(1, count($s->elenco($a)));
});
prova('massimo 4 referenti per cliente', function () use ($persona) {
    [$s, , $a, $b] = nuovoServizioReferenti();
    for ($i = 1; $i <= 4; $i++) { $s->aggiungi($a, ['nome' => "Persona $i"] + $persona); }
    uguale(false, $s->puoAggiungere($a));
    $e = lancia(DatiNonValidi::class, fn() => $s->aggiungi($a, ['nome' => 'Quinta'] + $persona));
    uguale(true, isset($e->errori['limite']));
    uguale(4, count($s->elenco($a)), 'il quinto non è stato salvato');
    $s->aggiungi($b, $persona); // il limite è per cliente, non globale
    uguale(1, count($s->elenco($b)));
});
prova('eliminando un referente si libera un posto', function () use ($persona) {
    [$s, , $a] = nuovoServizioReferenti();
    for ($i = 1; $i <= 4; $i++) { $r = $s->aggiungi($a, ['nome' => "P$i"] + $persona); }
    $s->elimina($a, (int) $r->id);
    uguale(true, $s->puoAggiungere($a));
    $s->aggiungi($a, ['nome' => 'Nuovo'] + $persona);
    uguale(4, count($s->elenco($a)));
});
prova('modifica un referente del proprio cliente', function () use ($persona) {
    [$s, , $a] = nuovoServizioReferenti();
    $r = $s->aggiungi($a, $persona);
    $m = $s->modifica($a, (int) $r->id, ['nome' => 'Mario Bianchi'] + $persona);
    uguale('Mario Bianchi', $m->nome);
    uguale(1, count($s->elenco($a)), 'modificato, non duplicato');
});
prova('un referente non si tocca passando da un altro cliente', function () use ($persona) {
    [$s, $repo, $a, $b] = nuovoServizioReferenti();
    $r = $s->aggiungi($a, $persona);
    lancia(NonTrovato::class, fn() => $s->trova($b, (int) $r->id));
    lancia(NonTrovato::class, fn() => $s->modifica($b, (int) $r->id, ['nome' => 'Intruso'] + $persona));
    lancia(NonTrovato::class, fn() => $s->elimina($b, (int) $r->id));
    uguale('Mario Verdi', $repo->trova((int) $r->id)->nome, 'dato invariato');
});
prova('cliente inesistente', function () use ($persona) {
    [$s] = nuovoServizioReferenti();
    lancia(NonTrovato::class, fn() => $s->aggiungi(999, $persona));
    lancia(NonTrovato::class, fn() => $s->elenco(999));
});

echo "Sedi\n";
$sede = ['nominativo' => 'Stabilimento di Verona', 'indirizzo' => 'Via Roma 1, Verona', 'tecnico' => 'Luca Neri'];
prova('aggiunge più sedi allo stesso cliente, in ordine alfabetico', function () use ($sede) {
    [$s, , $a] = nuovoServizioSedi();
    $s->aggiungi($a, $sede);
    $s->aggiungi($a, ['nominativo' => 'Magazzino di Brescia'] + $sede);
    $elenco = $s->elenco($a);
    uguale(2, count($elenco));
    uguale('Magazzino di Brescia', $elenco[0]->nominativo);
});
prova('la sede ha un uuid pubblico univoco e il tecnico come testo', function () use ($sede) {
    [$s, , $a] = nuovoServizioSedi();
    $x = $s->aggiungi($a, $sede);
    $y = $s->aggiungi($a, $sede);
    uguale(36, strlen($x->uuid));
    uguale(true, $x->uuid !== $y->uuid, 'uuid diversi');
    uguale('Luca Neri', $x->tecnico);
});
prova('nominativo obbligatorio; indirizzo e tecnico facoltativi', function () use ($sede) {
    [$s, , $a] = nuovoServizioSedi();
    $e = lancia(DatiNonValidi::class, fn() => $s->aggiungi($a, ['nominativo' => ' '] + $sede));
    uguale(true, isset($e->errori['nominativo']));
    $s->aggiungi($a, ['nominativo' => 'Solo nome']);
    uguale(1, count($s->elenco($a)));
});
prova('rifiuta testi troppo lunghi (anche con lettere accentate)', function () use ($sede) {
    [$s, , $a] = nuovoServizioSedi();
    $e = lancia(DatiNonValidi::class, fn() => $s->aggiungi($a, ['tecnico' => str_repeat('à', 191)] + $sede));
    uguale(true, isset($e->errori['tecnico']));
    $s->aggiungi($a, ['tecnico' => str_repeat('à', 190)] + $sede); // 190 caratteri = 380 byte: va bene
    uguale(1, count($s->elenco($a)));
});
prova('modifica una sede del proprio cliente', function () use ($sede) {
    [$s, , $a] = nuovoServizioSedi();
    $x = $s->aggiungi($a, $sede);
    $m = $s->modifica($a, (int) $x->id, ['tecnico' => 'Anna Gialli'] + $sede);
    uguale('Anna Gialli', $m->tecnico);
    uguale($x->uuid, $m->uuid, 'uuid invariato');
    uguale(1, count($s->elenco($a)), 'modificata, non duplicata');
});
prova('una sede non si tocca passando da un altro cliente', function () use ($sede) {
    [$s, $repo, $a, $b] = nuovoServizioSedi();
    $x = $s->aggiungi($a, $sede);
    lancia(NonTrovato::class, fn() => $s->trova($b, (int) $x->id));
    lancia(NonTrovato::class, fn() => $s->modifica($b, (int) $x->id, ['nominativo' => 'Intruso'] + $sede));
    uguale('Stabilimento di Verona', $repo->trova((int) $x->id)->nominativo, 'dato invariato');
    uguale(0, count($s->elenco($b)), 'l’altro cliente non vede la sede');
});
prova('cliente inesistente', function () use ($sede) {
    [$s] = nuovoServizioSedi();
    lancia(NonTrovato::class, fn() => $s->aggiungi(999, $sede));
    lancia(NonTrovato::class, fn() => $s->elenco(999));
});

echo "Viste\n";
prova('le viste escapano i testi (XSS)', function () use ($validi) {
    $v = new View(__DIR__ . '/../templates');
    $c = new Gestionale\Domain\Cliente();
    $c->nome = '<script>alert(1)</script>'; $c->email = 'a@b.it';
    $x = new Gestionale\Domain\Referente(); $x->nome = '<b onmouseover=1>Ref</b>'; $x->email = '"><i>@x.it';
    $html = $v->render('area/profilo', ['cliente' => $c, 'referenti' => [$x]]);
    uguale(false, str_contains($html, '<script>'), 'script non deve passare');
    uguale(true, str_contains($html, '&lt;script&gt;'));
    uguale(false, str_contains($html, '<b onmouseover') || str_contains($html, '"><i>'), 'referente non escapato');
});
prova('il profilo mostra i referenti, o dice che non ce ne sono', function () {
    $v = new View(__DIR__ . '/../templates');
    $c = new Gestionale\Domain\Cliente(); $c->nome = 'Rossi';
    uguale(true, str_contains($v->render('area/profilo', ['cliente' => $c, 'referenti' => []]), 'Nessun referente'));
    $x = new Gestionale\Domain\Referente(); $x->nome = 'Mario Verdi'; $x->ruolo = 'RSPP';
    $html = $v->render('area/profilo', ['cliente' => $c, 'referenti' => [$x]]);
    uguale(true, str_contains($html, 'Mario Verdi') && str_contains($html, 'RSPP'));
});
prova('le viste delle sedi escapano i testi e gestiscono l’elenco vuoto', function () {
    $v = new View(__DIR__ . '/../templates');
    $c = new Gestionale\Domain\Cliente(); $c->nome = 'Rossi';
    foreach (['area/sedi', 'area/panoramica'] as $vista) {
        uguale(true, str_contains($v->render($vista, ['cliente' => $c, 'sedi' => []]), 'sedi'), "$vista vuota");
    }
    $x = new Gestionale\Domain\Sede();
    $x->nominativo = '<script>alert(1)</script>'; $x->indirizzo = '"><i>x</i>'; $x->tecnico = '<b>Luca</b>';
    foreach (['area/sedi', 'area/panoramica'] as $vista) {
        $html = $v->render($vista, ['cliente' => $c, 'sedi' => [$x]]);
        uguale(false, str_contains($html, '<script>') || str_contains($html, '<i>x') || str_contains($html, '<b>Luca'), "$vista non escapata");
        uguale(true, str_contains($html, '&lt;script&gt;'), "$vista mostra il testo");
    }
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
