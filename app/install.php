<?php
declare(strict_types=1);

function install(): never {
    global $db;
    $key = STORE.'/install.key';
    $lock = @fopen($key, 'r');
    if (!$lock || !flock($lock, LOCK_EX) || is_file(STORE.'/config.json') ||
        filemtime($key) < time()-3600 || !hash_equals(stream_get_contents($lock), hash('sha256', field('key', 48, true)))) {
        throw new FormError('Codice scaduto o errato. Generane uno dal server con bin/setup.php.');
    }
    if (!is_writable(STORE) || !extension_loaded('pdo_mysql')) {
        throw new FormError('Controlla i permessi di storage e l’estensione PHP pdo_mysql.');
    }
    $company = companyFields(true);
    $owner = ['name'=>field('owner',100,true), 'email'=>emailField('owner_email'), 'password_hash'=>passwordHash(), 'admin'=>1];
    if ($_POST['password'] !== ($_POST['confirm'] ?? '')) {
        throw new FormError('Le due password dell’amministratore non coincidono.');
    }
    $host = field('host', 253, true);
    $port = filter_var($_POST['port'] ?? '', FILTER_VALIDATE_INT);
    $database = field('database', 64, true);
    if (!preg_match('/^[a-zA-Z0-9.:-]+$/D', $host) || $port < 1 || $port > 65535 ||
        !preg_match('/^[a-zA-Z0-9_]+$/D', $database)) {
        throw new FormError('Controlla host, porta e nome del database.');
    }
    $config = compact('host','port','database') + ['user'=>field('dbuser', 32, true), 'password'=>$_POST['dbpass'] ?? ''];
    $provision = isset($_POST['provision']);
    if (!$provision && strtolower($config['user']) === 'root') {
        throw new FormError('Per usare root, attiva la creazione di un utente MySQL dedicato.');
    }
    $step = 'connessione a MySQL';
    try {
        $db = connect($config, false);
        try {
            $db->exec("USE `$database`");
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1049) {
                throw $e;
            }
            $step = 'creazione del database';
            $db->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $db->exec("USE `$database`");
        }
        if (query('SHOW TABLES')->fetch()) {
            throw new FormError('Scegli un database vuoto. Le tabelle esistenti sono state preservate.');
        }
        if ($provision) {
            $step = 'creazione dell’utente MySQL dedicato e dei suoi permessi';
            $config['user'] = 'vigna_'.bin2hex(random_bytes(6));
            $config['password'] = bin2hex(random_bytes(24)).'aA!';
            $client = query("SELECT SUBSTRING_INDEX(USER(), '@', -1)")->fetchColumn();
            if (!preg_match('/^[a-zA-Z0-9.:-]+$/D', $client)) {
                throw new FormError('Usa un account MySQL già predisposto per questo server.');
            }
            $account = $db->quote($config['user']).'@'.$db->quote($client);
            $db->exec("CREATE USER $account IDENTIFIED BY ".$db->quote($config['password']));
            $grantName = (int)query('SELECT @@global.partial_revokes')->fetchColumn() ? $database : str_replace('_', '\\_', $database);
            $db->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `$grantName`.* TO $account");
            $runtime = connect($config);
        }
        $step = 'creazione delle tabelle';
        foreach (explode(';', file_get_contents(__DIR__.'/schema.sql')) as $sql) {
            if (trim($sql) !== '') {
                $db->exec($sql);
            }
        }
        $db = $runtime ?? $db;
        $db->beginTransaction();
        $step = 'salvataggio del portale';
        insertRow('company', ['id'=>1]+$company);
        insertRow('users', $owner);
        $tmp = STORE.'/config-'.bin2hex(random_bytes(8)).'.tmp';
        umask(0077);
        $json = json_encode($config, JSON_THROW_ON_ERROR);
        if (file_put_contents($tmp, $json) !== strlen($json)) {
            throw new FormError('Impossibile scrivere la configurazione in storage.');
        }
        $db->commit();
        if (!rename($tmp, STORE.'/config.json')) {
            throw new FormError('Database inizializzato. Verifica la configurazione temporanea in storage.');
        }
        unlink($key);
        saved('Installazione completata. Accedi con il tuo account amministratore.', '/login');
    } catch (PDOException $e) {
        throw new FormError("Errore durante la $step. Verifica dati e permessi MySQL. Codice ".(int)($e->errorInfo[1] ?? 0).'.');
    }
}

function installPage(): void {
    headPage('Installazione');
    echo '<main class="setup wrap">'.brand().'
        <p class="eyebrow">Primo avvio</p><h1>Configura il portale</h1>';
    notice();
    if (!is_file(STORE.'/install.key') || filemtime(STORE.'/install.key') < time()-3600) {
        echo '<div class="panel">Genera il codice temporaneo dal server, nella cartella del progetto.
            <pre>sudo -u www-data php bin/setup.php</pre> Poi aggiorna la pagina.</div></main>';
        return;
    }
    echo '<form method="post">'.token().'<section class="panel grid"><h2 class="wide">01 · Database MySQL</h2>';
    inputBox('key','Codice temporaneo','','password',true,'wide');
    inputBox('host','Host','127.0.0.1','text',true);
    inputBox('port','Porta',3306,'number',true);
    inputBox('database','Database vuoto o da creare','gestione_vigna','text',true,'wide');
    inputBox('dbuser','Utente MySQL','','text',true);
    inputBox('dbpass','Password MySQL','','password');
    echo '<label class="check wide"><input type="checkbox" name="provision" '.(!$_POST || isset($_POST['provision'])?'checked':'').'> Crea un utente MySQL dedicato</label>
        <small class="wide">Richiede CREATE USER e GRANT. Deseleziona se hai già un utente dedicato con i permessi per creare le tabelle.</small>
        </section><section class="panel grid"><h2 class="wide">02 · Sito pubblico</h2>';
    contactFields(COMPANY);
    echo '</section><section class="panel grid"><h2 class="wide">03 · Amministratore</h2>';
    inputBox('owner','Nome e cognome','','text',true);
    inputBox('owner_email','Email di accesso','','email',true);
    inputBox('password','Password (minimo 10 caratteri)','','password',true);
    inputBox('confirm','Ripeti la password','','password',true);
    echo '</section><button class="btn">Installa e configura '.icon('right').'</button></form></main>';
}
