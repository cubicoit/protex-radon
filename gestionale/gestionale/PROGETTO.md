# Gestionale – documento di progetto

Gestionale web su WordPress per **clienti → sedi → rapporti di prova (rilevazioni + documenti)**.
I clienti accedono a un’area riservata nel **frontend** del sito (non in wp-admin); lo staff gestisce tutto da wp-admin.
Questo file serve a chi lavora al progetto (anche Claude nelle iterazioni future): leggilo prima di scrivere codice.

## Stato

| Iterazione | Contenuto | Stato |
|---|---|---|
| 1 | Clienti + account di livello basso, area clienti di base, anteprima staff "Vedi come cliente", test automatici | **fatta** |
| 2 | Referenti del cliente (massimo 4) | **fatta** |
| 3 | Sedi (un cliente → più sedi; nominativo sede, tecnico addetto) | **fatta** |
| 4 | Rapporti di prova: sezione Documenti (rapporto I periodo, rapporto II periodo, planimetrie) + più Misurazioni | da fare |
| 5 | Avvisi di scadenza (20 giorni prima), soglia 300 Bq/m³ solo cliente, cambio password e invio credenziali via email | da fare |

## Principio guida

**WordPress solo ai bordi, il nostro codice al centro.** Le regole del gestionale non chiamano mai funzioni `wp_*` né `$wpdb`.
Le dipendenze vanno in una sola direzione: `Wp → Application → Domain`; `Infrastructure` implementa i contratti del Domain.

## Mappa delle cartelle

```
gestionale/
├─ gestionale.php            avvio del plugin (poche righe)
├─ src/
│  ├─ Domain/                oggetti (Cliente) e contratti (ClienteRepository). PHP puro.
│  ├─ Application/           casi d'uso (ClienteService, ClienteCorrente) e contratti verso l'esterno
│  │                         (AccountGateway, UtenteCorrente). PHP puro.
│  ├─ Infrastructure/        implementazioni con il database: Wpdb/ (SQL), Migrations/Installer.php (tabelle)
│  ├─ Presentazione/View.php piccolo motore di template, con escape dell'output
│  └─ Wp/                    UNICI file che conoscono WordPress: Plugin (assemblaggio), Auth (ruoli),
│                            AreaClienti (frontend), AdminClienti (staff), WpAccountGateway, WpUtenteCorrente
├─ templates/area|admin/     HTML delle pagine (nessuna logica, solo $this->e(...) per i testi)
├─ assets/area.css           stile dell'area clienti
└─ tests/                    test senza WordPress:  php tests/run.php
```

## Come aggiungere una funzionalità (schema da ripetere)

Esempio "Sedi" (stesso schema già usato per i Referenti): 1) oggetto `Domain/Sede.php` + contratto `Domain/Repository/SedeRepository.php`;
2) `Application/SedeService.php` (regole, validazioni, controllo che la sede appartenga al cliente);
3) `Infrastructure/Wpdb/WpdbSedeRepository.php` + nuova tabella in `Installer.php` (e aumento di `GST_VERSION`);
4) test in `tests/` con repository in memoria (prima di toccare WordPress);
5) solo alla fine: pagine in `Wp/AreaClienti.php` + `templates/area/`, e gestione staff in `Wp/AdminClienti.php`.

## Decisioni già prese

- Plugin dedicato (non il tema); nessun articolo/pagina WordPress per i dati: **tabelle custom** con prefisso `{prefisso_wp}gst_`.
- Account cliente = utente WordPress con ruolo `gst_cliente` (solo `read`), email = login. `gst_clienti.user_id` è univoco.
  Il ruolo non entra in wp-admin né vede la barra di amministrazione (vedi `Auth.php`).
- Staff = capability `gst_gestisci` (data agli amministratori all’attivazione).
- Area clienti su indirizzi virtuali `/area-clienti/...` (rewrite rules + `template_redirect`), layout proprio indipendente dal tema. Richiede permalink non "Semplici".
- **Anteprima staff**: l’id del cliente in anteprima sta nei meta dell’utente staff; non si cambia utente e non servono password.
  Solo chi ha `gst_gestisci` può attivarla (controllato in `WpUtenteCorrente` e testato).
- Referenti (iterazione 2): tabella `gst_referenti` (nome obbligatorio; ruolo, email e telefono facoltativi), massimo 4 per cliente (`ReferenteService::MASSIMO`).
  Per ora **non hanno un account di accesso**. Si gestiscono solo dallo staff (pagina *Referenti* dalla lista clienti, `AdminReferenti`);
  il cliente li vede in sola lettura nel Profilo. Ogni accesso a un referente passa dal cliente (`ReferenteService::trova($clienteId, $id)`).
  Il limite è controllato nel service con un conteggio: con due salvataggi simultanei potrebbe superarsi di uno (accettato, usano solo lo staff).
- Sedi (iterazione 3): tabella `gst_sedi` (nominativo obbligatorio; indirizzo e tecnico addetto facoltativi), nessun limite per cliente.
  Il **tecnico addetto è un testo libero** (non un utente WordPress): se servirà filtrare per tecnico o avvisarlo, andrà collegato a un utente staff.
  Si gestiscono solo dallo staff (pagina *Sedi* dalla lista clienti, `AdminSedi`); il cliente le vede in sola lettura (menu *Sedi* e Panoramica).
  **Nessuna eliminazione di sedi** (da decidere con l'iterazione 4: i rapporti di prova collegati non devono restare orfani). Ogni accesso passa da `SedeService::trova($clienteId, $id)`.
  La sede ha già un `uuid` pubblico, pronto per una futura pagina di dettaglio (es. `/area-clienti/sedi/<uuid>/`, da fare con i rapporti); oggi non è usato negli URL.
- Negli URL pubblici si usa `uuid`, non l’id numerico. Ogni accesso a un dato passa da un controllo "è del cliente corrente?" nel service.
- File dei documenti (iterazione 4): cartella privata fuori dalla libreria media, nome casuale su disco, download tramite endpoint autenticato.
- Le chiavi esterne non sono create da dbDelta: i vincoli si applicano nel codice (indici sì).
- Nuove password temporanee mostrate una sola volta nel pannello staff (transient da 120 s).

## Regole di codice

- Niente `global $wpdb`, `wp_*`, `$_GET/$_POST` fuori da `Wp/` e `Infrastructure/`.
- Dipendenze dal costruttore, niente singleton né classi statiche (tranne helper di URL e installer).
- Ogni azione in scrittura: controllo permesso + nonce. Ogni query: `$wpdb->prepare`. Ogni testo in vista: `$this->e()`.
- Ogni regola nuova nel Domain/Application ha un test in `tests/run.php`.
- Nomi del dominio in italiano (Cliente, Sede, RapportoProva, Misurazione), commenti brevi in italiano.

## Installazione e prove

1. Comprimi la cartella `gestionale/` in uno zip (o usa quello fornito) e caricalo in *Plugin → Aggiungi nuovo → Carica plugin*, poi attiva.
2. Controlla che *Impostazioni → Permalink* non sia su "Semplice" (all’attivazione le regole vengono rigenerate).
3. In wp-admin compare il menu **Gestionale** → *Aggiungi cliente*: al termine vedi login e password temporanea.
4. **Vedi come cliente** apre l’area con i dati di quel cliente (anteprima dello staff, con banner per terminarla).
5. Prova reale: finestra privata del browser → `/area-clienti/` → accedi con le credenziali del cliente.
6. Test automatici (senza WordPress, serve PHP 8.0+): `php tests/run.php`.

## Cose note da sistemare più avanti

- Il cliente non può ancora cambiare la password né riceverla via email (iterazione 5).
- L’email di login non è modificabile.
- Nessuna eliminazione di clienti (volutamente: va decisa con le regole su sedi e rapporti collegati).
- Font di sistema nell’area clienti; se si vuole un carattere dedicato, ospitarlo in locale (privacy).
- Pagina di login di WordPress (`wp-login.php`) ancora raggiungibile: si può nascondere quando il flusso password è completo.

## Istruzioni per Claude nelle iterazioni future

Prima di modificare: leggi questo file e lo zip/cartella più recente del plugin. Mantieni la struttura a strati e la regola
"WordPress solo in `Wp/` e `Infrastructure/`". Ad ogni iterazione: aggiorna la tabella *Stato*, aggiungi i test,
esegui `php -l` su tutti i file e `php tests/run.php`, e consegna di nuovo lo zip. Spiega le scelte in modo semplice:
l’utente conosce WordPress ma vuole capire la struttura. Non anticipare le iterazioni successive.
