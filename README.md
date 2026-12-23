# Gestionale Azienda Vitivinicola

Sito pubblico e area di lavoro per una squadra in vigna. PHP, MySQL e Nginx, con HTML, CSS e JavaScript locali. Non servono Composer, Node, framework, servizi cloud o chiavi API.

## Prima di installare

- Dominio dedicato con HTTPS attivo e Nginx.
- PHP 8.2 o successivo, CLI e PHP-FPM con PDO MySQL, sessioni e caricamenti abilitati.
- MySQL 8.0.16 o successivo sul server o su una rete privata di fiducia. Per un server remoto usa un collegamento protetto. L'installatore non configura TLS per MySQL.
- Accesso al server per configurare il sito e generare il codice iniziale.

Le istruzioni assumono un server Debian o Ubuntu con PHP-FPM eseguito da `www-data`. Usa il nome del tuo utente PHP-FPM, la versione di PHP e i percorsi effettivi. La pagina web prepara il portale e il database. Il dominio, il certificato e i servizi di sistema vanno predisposti sul server.

## 1. Copia il progetto

Esegui come utente con permessi di amministrazione sul server.

```sh
sudo git clone https://github.com/xhostingprovider-it/Gestionale-Azienda-Vitivinicola.git /var/www/vigna
cd /var/www/vigna
sudo chown www-data:www-data storage
sudo chmod 700 storage
php -v
php -m | grep pdo_mysql
```

Solo `storage/` deve essere scrivibile da PHP. Il codice deve essere leggibile da PHP e le risorse pubbliche da Nginx. Non concedere permessi di scrittura a tutti.

## 2. Collega Nginx a PHP-FPM

Usa [deploy/nginx.conf](deploy/nginx.conf) nel blocco `server` HTTPS del dominio. Adatta i due percorsi root e il socket alla versione di PHP-FPM installata, verificabile con `ls /run/php/`. Il file definisce già `root`, `index`, i limiti degli allegati e le regole `location`. Evita di duplicarli nello stesso blocco.

```nginx
include /var/www/vigna/deploy/nginx.conf;
```

**Il file `index.php` nella root del progetto dirige il traffico.** Prima della configurazione invia a `/installa`, poi gestisce la pagina pubblica, il login e le rotte del gestionale. Nginx serve direttamente solo le risorse di `public/assets/` tramite `/assets/`. Usa tutte le regole del file incluso. Non impostare la radice web sulla cartella del progetto con un generico `try_files $uri`, perché potrebbe esporre i dati privati in `storage/`.

Se il server usa già la configurazione precedente con radice `public/`, puoi mantenerla. Il file `public/index.php` inoltra le richieste allo stesso `index.php` principale. Dopo l'aggiornamento controlla che `/storage/config.json` e `/app/schema.sql` siano inaccessibili.

Usa il reindirizzamento da HTTP a HTTPS. Se usi un proxy, configura sul server HTTPS e IP reali tramite proxy fidati per cookie sicuri e limiti di accesso.

```sh
sudo nginx -t && sudo systemctl reload nginx
sudo -u www-data php bin/setup.php
```

L'ultimo comando genera un codice monouso valido un'ora. Eseguilo di nuovo se scade prima dell'installazione. Conserva il codice in privato. Questa protezione impedisce a un visitatore di scegliere l'amministratore del sito.

## 3. Completa la configurazione dal browser

Apri `https://tuo-dominio.it/installa`, sostituendo il dominio. Inserisci il codice e scegli una delle due modalità.

1. **Configurazione automatica**. Lascia selezionato «Crea un utente MySQL dedicato». Fornisci un account MySQL autorizzato a creare database, tabelle e utenti e a concedere i privilegi necessari. Il portale usa un nuovo utente con SELECT, INSERT, UPDATE e DELETE sul solo database indicato. Le credenziali iniziali di amministrazione MySQL non vengono salvate. L'utente viene associato all'host del client PHP visto da MySQL, che deve rimanere stabile.
2. **Account MySQL già predisposto**. Deseleziona la casella e usa un account dedicato al database vuoto con CREATE, REFERENCES, SELECT, INSERT, UPDATE e DELETE. Dopo l'installazione puoi togliere CREATE e REFERENCES. Se manca il database, l'account deve poterlo creare. Non usare root per l'accesso ordinario.

Usa `127.0.0.1` per TCP locale o `localhost` per il socket MySQL predefinito. Scegli un nome di database con lettere, numeri e trattini bassi. Le tabelle devono essere assenti. Se MySQL interrompe la creazione, alcune tabelle o l'utente dedicato possono essere già presenti. Controlla il database prima di riprovare, preserva i dati esistenti e usa un database vuoto.

Inserisci il nome pubblico, i recapiti facoltativi e i dati del primo amministratore. Usa una password unica e lunga. Premi **Installa e configura**. Al termine vengono creati le tabelle, la configurazione privata `storage/config.json` e l'account amministratore. Il codice temporaneo viene eliminato e la pagina di installazione viene disattivata.

## Primo utilizzo

1. Accedi con l'email dell'amministratore da `/login`.
2. In **Sito pubblico** personalizza i testi, il nome, le tre fotografie e i contatti. Le immagini iniziali sono illustrazioni fotografiche generate con IA. Sostituiscile con fotografie autentiche prima di presentare l'azienda. Rimuovi i metadati privati dalle foto pubbliche. Per WhatsApp inserisci il prefisso internazionale, ad esempio +39. I recapiti vuoti restano nascosti.
3. In **Vigneti e mezzi** registra gli appezzamenti e i mezzi. In **Utenti** crea gli operatori, comunica le credenziali iniziali privatamente e chiedi a ciascuno di cambiarle dal profilo. L'amministratore può reimpostare le password degli operatori o disattivare un account.
4. In **Nuovo lavoro** scegli categoria, tipo, scadenza, urgenza, eventuale incaricato e luogo. Tutti gli utenti attivi possono vedere, creare e aggiornare i lavori condivisi. Solo l'amministratore assegna i lavori, rimuove foto, modifica le anagrafiche e gestisce il sito.
5. Registra la checklist, le ore, la quantità con unità e il costo totale. I valori sono cumulativi per scheda. Se un collega salva nel frattempo, riapri la scheda prima di integrare le tue modifiche. I lavori completati restano consultabili in **Lavori**.
6. La panoramica mostra i lavori aperti di oggi, scaduti e urgenti. Un lavoro può contribuire a più contatori. Usa i filtri di **Lavori** per esportare il riepilogo CSV e la sezione **Storico** della scheda per scaricare le singole modifiche. I file usano UTF-8, separatore punto e virgola e orari UTC. Il sito mostra gli orari italiani.

## Telefono e fotografie

Il GPS viene richiesto solo premendo **Usa il GPS**. Richiede HTTPS e il consenso del dispositivo. Puoi anche inserire le coordinate manualmente. Il collegamento alla mappa apre OpenStreetMap con le coordinate salvate. Telefonate, email e WhatsApp vengono aperti solo quando selezionati.

Usa **Scatta foto** o **Dalla galleria**. La fotocamera dipende dal dispositivo e dal browser. Sono ammessi fino a cinque file per salvataggio, JPEG, PNG o WebP, massimo 6 MB e 60 megapixel ciascuno. I browser compatibili provano a ridurre le immagini grandi prima dell'invio. Per HEIC scegli l'esportazione JPEG. Le immagini sono nel database e quelle dei lavori richiedono l'accesso. Prevedi spazio per i backup e un limite MySQL `max_allowed_packet` di almeno 16 MB. La configurazione Nginx inclusa imposta 32 MB per richiesta e 6 MB per file in PHP-FPM.

## Manutenzione e verifiche

- Conserva copie protette del database, comprese le foto, e di `storage/config.json`. Per MySQL puoi usare `mysqldump --single-transaction --hex-blob` con un account di backup. Verifica periodicamente il ripristino su un ambiente separato. Non caricare credenziali o backup su GitHub.
- Il portale limita i tentativi di accesso per IP e richiede un token per ogni invio di modulo. Gestisci i permessi di accesso, i tempi di conservazione e le informative per dati degli operatori, posizioni, foto e dati pubblici prima della messa in servizio.
- Esegui `php tests/check.php` per i controlli locali su numeri, GPS, checklist, password, recapiti, HTML e CSV. Verifica la sintassi con `find index.php app bin public tests -name '*.php' -exec php -l {} \;`.
- Su un'installazione di prova controlla l'accesso con i due ruoli, l'aggiornamento della stessa scheda, l'esportazione e il blocco delle foto private dopo il logout. Verifica anche GPS e fotocamera sul telefono effettivo in HTTPS.
