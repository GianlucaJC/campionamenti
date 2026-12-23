# Campionamenti

Applicazione Laravel per la gestione dei controlli microbiologici.

Le sezioni, i reparti e i punti di campionamento sono gestiti da database e non sono hardcoded nei form.

## Obiettivo

- Gestire piu sezioni di monitoraggio microbiologico.
- Gestire punti di campionamento dinamici per ogni sezione.
- Permettere aggiunte/riordino punti senza modificare il codice del form.
- Salvare controlli e risultati punto-per-punto.
- Tracciare firme, riaperture, eliminazioni e ripristini.

## Stato attuale demo

- Form dinamico per sezione disponibile sulla route principale.
- Archivio con filtri data e paginazione server-side.
- Gestione amministrativa di sezioni, reparti e punti di campionamento.
- Fasi di produzione con firme e tracciamento delle operazioni.
- L'archivio produzione consente di scaricare un PDF unico per sessione, ispirato al MOD 107/N: include i punti attualmente configurati anche quando non campionati e i punti disattivati già campionati. I controlli negativi sono riportati sopra le date di lettura; i punti con asterisco nel codice sono esclusi perché destinati al MOD 107/P, non ancora gestito.
- In amministrazione, `Template PDF produzione` permette di generare un modello vuoto con numero e data di revisione. Ogni numero è univoco e il PDF viene conservato nel database: le successive modifiche ai punti non alterano le revisioni archiviate. Le revisioni dei modelli vuoti non vengono automaticamente assegnate ai PDF delle sessioni. Per attivare la funzione eseguire le migrazioni (`php artisan migrate`).
- L'archivio operatori permette di scaricare un PDF per registrazione, anche storica, ispirato al MOD 107/I. Comprende i punti attivi del reparto e quelli disattivati già campionati.
- L'archivio Acque permette di scaricare il MOD 114/A per singola sezione salvata, anche storica. Il PDF originale Rev. 5 del 26.09.2022 e conservato in `resources/pdf/mod-114a-rev5.pdf`: FPDI lo importa senza ricostruirlo e sovrappone i dati tramite coordinate X,Y in punti. Ogni pagina contiene fino a dieci punti registrati, inclusi quelli successivamente disattivati; intestazione e dati della sezione si ripetono nelle pagine successive, senza numerazione delle pagine (anche quella prestampata sul template viene nascosta).
- In amministrazione, `Template PDF operatori` genera e archivia revisioni indipendenti del modello vuoto con i nove punti fissi del riferimento. Le revisioni archiviate non vengono automaticamente assegnate ai PDF dei campionamenti, che riportano Rev. 1 del 30.03.2018.
- Seeder iniziale con sezioni e punti principali derivati dal legacy.

## Ruoli

- `operatore`: compila e modifica i campionamenti e consulta l'archivio.
- `admin`: consulta l'archivio completo, gestisce la struttura e le anagrafiche, elimina le sessioni e ripristina i campionamenti eliminati.

## Punti di campionamento

Dal pannello admin, il parametro richiesto dipende dal tipo di campionamento:

| Tipo | Parametro disponibile |
| --- | --- |
| Aria passiva | Tempo di esposizione: 3 o 4 ore |
| Aria attiva | Volume libero in litri |
| Superficie contact plate | Nessun parametro volume/tempo |
| Superficie swab | Nessun parametro volume/tempo |

Il sistema salva solo il parametro compatibile con il tipo selezionato.

Nella fase di campionamento di Produzione, Clean room e Operatori, i valori dei punti salvati dopo l'attivazione sono bloccati per singolo campo. Chi li ha salvati puo indicare una motivazione e abilitare la correzione; le modifiche sono registrate e consultabili dall'admin nei tracciamenti. I valori preesistenti vengono protetti solo se modificati e salvati dopo l'attivazione; le letture non sono interessate. Le firme e riaperture delle fasi restano indipendenti. Per attivare la funzione eseguire le migrazioni (`php artisan migrate`).

Per ogni punto l'admin puo impostare limiti di allerta e azione come testo facoltativo. I PDF produzione e operatori riportano i limiti attualmente configurati, anche per sessioni precedenti; le revisioni dei modelli già archiviate restano invariate. Per abilitare i campi eseguire le migrazioni (`php artisan migrate`).

Per i punti Acque l'admin puo indicare il locale e selezionare Aspetto, pH, R2A, Coliformi, Pseudomonas ed Enterococchi. Le analisi sono tutte selezionate per i nuovi punti e per quelli preesistenti senza configurazione; e possibile deselezionarle anche tutte. L'operatore vede solo le analisi abilitate: il risultato UFC/ml e calcolato dividendo per 100 le UFC/piastra per R2A o le UFC confermate per le altre analisi. Le date di fine incubazione sono registrate per punto e analisi. I risultati storici UFC/100 ml rimangono separati.

Nell'intestazione della sessione Acque si impostano i lotti di membrana e sterilizzazione e i lotti e le scadenze dei quattro terreni. Questi dati sono condivisi tra le sezioni; gli altri dati della scheda di campionamento rimangono specifici della sezione.

Accanto a `Inizio incubazione`, l'intestazione Acque include anche `Fine incubazione`: la data e facoltativa, condivisa da tutte le sezioni e modificabile finche l'intestazione non viene bloccata. Viene salvata nell'intestazione della sessione e nel campo `incubation_finished_on` dei controlli, senza sostituire le date delle singole analisi o quelle riportate nel PDF. Per abilitare il campo eseguire `php artisan migrate`; i campionamenti esistenti mantengono il valore vuoto.

### Corrispondenze PDF Acque (MOD 114/A)

- Stabilimento viene ricavato dalla sezione: `Acque PW S1` → `S1`, `Acque PW S1b` → `S1b`, `Acque PW S2 - S3 - S5` → `S2-S3-S5`, `Acque PW S4` → `S4`. Sono riconosciuti anche i nomi brevi senza prefisso (`S1`, `S1b`, `S2 - S3 - S5`, `S4`), ignorando maiuscole e spazi, inclusi quelli non separabili. Per sezioni diverse viene mantenuto il valore di stabilimento salvato nel campionamento.
- Data/ora, membrana, sterilizzazione, campionatore, eventuale firma di campionamento, lotti/scadenze dei terreni, incubatori, date e firme di incubazione provengono dai campi omonimi della sezione salvata.
- La tabella riporta il codice del punto (o il titolo se manca il codice), UFC/piastra, UFC confermate, pH e le crocette per Aspetto/Risultato finale. Le analisi storiche restano visibili anche se successivamente disabilitate.
- Aerobi UFC/ml usa il risultato R2A attuale, con ripiego sui campi storici `aerobic_cfu_per_ml` e `cfu_count`. Per le altre analisi, UFC/100 ml usa il valore storico se presente; altrimenti converte il valore attuale UFC/ml moltiplicandolo per 100.
- Commento usa le note della sezione; Controllo Qualita usa l'operatore CQ indicato. Data usa la chiusura della sessione o, per i campionamenti senza sessione, la firma del responsabile ancora valida. I campi senza dati rimangono vuoti: il nome del campionatore non viene duplicato come firma.
- Le date di fine incubazione specifiche per punto/analisi e le note dei singoli punti non hanno celle dedicate nel template e non vengono accorpate alle date o al commento di sezione. Non vengono calcolati automaticamente giudizi di conformita.
- I testi si adattano allo spazio disponibile riducendo il carattere e andando a capo; se non entrano neppure alla dimensione minima, la generazione segnala un errore invece di tagliare dati o sovrapporli alle altre celle.

Nella vista admin `Anagrafiche operatori` si possono aggiungere ed eliminare divise, operatori campionati e reparti. I nuovi reparti copiano punti e configurazione da un reparto scelto. Le voci gia utilizzate in registrazioni o intestazioni non possono essere eliminate.

## Archivio e audit

- L'archivio mantiene la paginazione per data. In Produzione, Clean room e Operatori, ogni sessione della stessa data ha una scheda distinta con reparti, punti, stato delle firme e link di modifica propri.
- La sessione e gialla, in attesa di chiusura, quando tutte le sezioni salvate hanno le fasi richieste firmate. Per le Acque ogni sezione salvata e pronta senza ulteriori controlli sui risultati.
- L'admin chiude l'intera sessione con un'unica firma (verde) e puo riaprirla indicando una motivazione. Chiusura e riapertura sono tracciate; quando la sessione e chiusa nessuna sezione o intestazione puo essere modificata. I campionamenti storici senza sessione sono gestiti singolarmente.
- La migrazione conserva le firme precedenti: una sessione firmata solo in parte rimane aperta e la conversione e registrata nei tracciamenti.
- I tracciamenti sono raccolti in un pannello compatto, chiuso inizialmente, accessibile all'admin dal pulsante con icona `Tracciamenti`.
- Nell'archivio Acque le tabelle dei risultati sono chiuse inizialmente e si aprono dal pulsante con icona `Visualizza analisi`.
- I campionamenti storici senza identificativo di sessione sono mostrati separatamente, senza unirli ad altri campionamenti della stessa data.
- L'admin puo eliminare logicamente un'intera sessione da `Gestione amministrativa`; se almeno una sezione e firmata la motivazione e obbligatoria.
- Le eliminazioni logiche e i ripristini sono registrati in `microbiological_check_phase_logs`. Le sezioni eliminate si possono ripristinare dal filtro `Eliminati`.
- Nel filtro `Eliminati`, l'admin puo anche eliminare definitivamente un'intera sessione dopo conferma: risultati, letture, firme e tracciamenti vengono rimossi senza possibilita di ripristino. La cancellazione definitiva e bloccata se la sessione contiene sezioni ancora attive.

## Trend

Nel pannello admin, la vista `Trend` consente di selezionare una o piu macro sezioni (`Produzione`, `Clean room`, `Acque`, `Operatori`), i relativi punti di campionamento e un intervallo date.

- Il grafico riporta i valori nel tempo con asse X sulle date di campionamento e asse Y sui valori rilevati.
- Le letture e i parametri disponibili sono mostrati come serie separate, selezionabili dalla legenda.
- Il grafico corrente puo essere esportato in PDF dal browser.

## Avvio rapido

Prerequisiti:

- PHP 8.1+
- Composer
- Node.js (solo per asset frontend)
- Database configurato nel file .env

Comandi principali:

1. composer install
2. cp .env.example .env
3. php artisan key:generate
4. php artisan migrate
5. php artisan db:seed --class=MonitoringTemplateSeeder
6. php artisan storage:link
7. npm install
8. npm run dev
9. php artisan serve

Per aggiornare un'installazione esistente dopo il pull delle modifiche:

```bash
php artisan migrate
php artisan storage:link
php artisan optimize:clear
```

## Foto dei reparti di Produzione

In `Gestione reparti`, l'admin puo caricare una foto JPEG, PNG o WebP (massimo 5 MB) per ogni reparto di Produzione. La foto viene mostrata agli operatori nella relativa scheda durante il nuovo campionamento.

## Struttura dati (core)

- monitoring_sections: anagrafica sezioni
- monitoring_departments: reparti associati alle sezioni
- sampling_points: anagrafica punti campionamento (ordinabili)
- microbiological_checks: testata controllo per sezione/data
- microbiological_check_points: risultati per singolo punto
- microbiological_check_phase_states: stato delle firme delle fasi
- microbiological_check_phase_logs: tracciamento delle fasi e delle operazioni di archivio

## Note

- Per aggiungere punti prima/dopo altri, aggiornare sort_order in sampling_points.
- Le sezioni/punti attivi sono filtrati con il flag is_active.
- Il seeder non rimuove dati gia presenti: per eliminare sezioni non piu previste, usare la gestione admin oppure una migrazione dedicata.
