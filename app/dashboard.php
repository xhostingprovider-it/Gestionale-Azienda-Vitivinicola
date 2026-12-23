<?php
declare(strict_types=1);

function shellStart(string $title): void {
    global $me, $path, $company;
    headPage($title,'app');
    $links = ['/dashboard'=>['home','Panoramica'], '/lavori'=>['list','Lavori']];
    if ($me['admin']) {
        $links += ['/risorse'=>['leaf','Vigneti e mezzi'], '/utenti'=>['team','Utenti'], '/sito'=>['site','Sito pubblico']];
    }
    ?>
    <div class="workspace">
        <aside>
            <?=brand()?>
            <button type="button" class="menu" aria-label="Menu" aria-expanded="false" aria-controls="side"><?=icon('menu')?></button>
            <nav id="side">
                <small>Menu</small>
                <?php foreach ($links as $href=>[$icon,$label]): ?>
                    <a href="<?=$href?>" class="<?=$href===$path || ($href==='/lavori' && in_array($path,['/lavoro','/nuovo']))?'selected':''?>"><?=icon($icon)?><?=$label?></a>
                <?php endforeach ?>
                <div class="personal">
                    <a href="/profilo"><?=icon('user')?><span><?=h($me['name'])?><small><?=$me['admin']?'Amministratore':'Operatore'?></small></span></a>
                    <form method="post" action="/esci"><?=token()?><button><?=icon('out')?>Esci</button></form>
                </div>
            </nav>
        </aside>
        <main class="desk">
        <header class="pagehead">
            <div>
            <?php if ($path==='/dashboard'):
                $days = ['Domenica','Lunedì','Martedì','Mercoledì','Giovedì','Venerdì','Sabato'];
                $months = ['','gennaio','febbraio','marzo','aprile','maggio','giugno','luglio','agosto','settembre','ottobre','novembre','dicembre']; ?>
                <p class="eyebrow"><?=$days[date('w')].' '.date('j').' '.$months[date('n')].' '.date('Y')?></p>
                <h1>Ciao, <?=h(explode(' ',$me['name'])[0])?></h1>
            <?php else: ?>
                <a class="back" href="<?=in_array($path,['/lavoro','/nuovo'])?'/lavori':'/dashboard'?>"><?=icon('left')?> <?=in_array($path,['/lavoro','/nuovo'])?'Lavori':'Panoramica'?></a>
                <h1><?=h($title)?></h1>
            <?php endif ?>
            </div>
            <?php if (in_array($path,['/dashboard','/lavori'])): ?>
                <a class="btn" href="/nuovo"><?=icon('plus')?> Nuovo lavoro</a>
            <?php elseif ($path==='/sito'): ?>
                <a class="btn" href="/" target="_blank">Vedi il sito <?=icon('right')?></a>
            <?php endif ?>
        </header>
    <?php notice();
}

function overview(): void {
    $today = date('Y-m-d');
    $stats = one("SELECT SUM(due=?) AS oggi, SUM(due<?) AS scaduti, SUM(urgent) AS urgenti FROM tasks WHERE status!='Completato'",[$today,$today]);
    echo '<div class="stats">';
    foreach (['oggi'=>['calendar','Oggi'], 'scaduti'=>['clock','Scaduti'], 'urgenti'=>['urgent','Urgenti']] as $key=>[$icon,$label]) {
        echo '<a class="panel '.$key.'" href="/lavori?f='.$key.'"><span>'.icon($icon).$label.'</span><strong>'.(int)$stats[$key].'</strong></a>';
    }
    echo '</div><div class="row heading"><h2>In primo piano</h2><a href="/lavori">Tutti i lavori '.icon('right').'</a></div>';
    taskCards(taskList('priorita'),'Nessun lavoro urgente, scaduto o in programma per oggi.');
    echo '<h2 class="heading">Aggiungi per categoria</h2><div class="categories">';
    foreach (CATEGORIES as $category) {
        echo '<a class="panel" href="/nuovo?c='.$category.'">'.h($category).icon('plus').'</a>';
    }
    echo '</div>';
}

function workList(): void {
    $filter = $_GET['f'] ?? '';
    $category = $_GET['c'] ?? '';
    $search = $_GET['q'] ?? '';
    $rows = taskList($filter,$category,$search);
    echo '<form method="get" class="filters panel">';
    inputBox('q','Cerca',$search,'search',false,'','placeholder="Titolo, mezzo, zona…"');
    selectBox('f','Mostra',['aperti'=>'Aperti','oggi'=>'Oggi','scaduti'=>'Scaduti','urgenti'=>'Urgenti','miei'=>'Assegnati a me · aperti','completati'=>'Completati'],$filter,'Tutti i lavori');
    selectBox('c','Categoria',array_combine(CATEGORIES,CATEGORIES),$category,'Tutte');
    echo '<button class="btn">Filtra</button></form>';
    $csv = http_build_query(['f'=>$filter,'c'=>$category,'q'=>$search]);
    $hours = number_format(array_sum(array_column($rows,'hours')),2,',','.');
    $cost = number_format(array_sum(array_column($rows,'cost')),2,',','.');
    echo '<div class="row totals"><span>'.count($rows).' lavori · '.$hours.' h · '.$cost.' €</span><a href="/csv?'.h($csv).'">'.icon('down').' Esporta CSV</a></div>';
    taskCards($rows,'Nessun lavoro trovato.');
}

function taskCards(array $rows, string $empty): void {
    if (!$rows) {
        echo '<div class="empty panel">'.logo().'<p>'.h($empty).'</p><a class="back" href="/nuovo">'.icon('plus').' Aggiungi un lavoro</a></div>';
        return;
    }
    echo '<div class="cards">';
    foreach ($rows as $item) {
        $items = json_decode($item['checklist'], true);
        $place = implode(' · ', array_filter([$item['vineyard'],$item['zone'],$item['vehicle']]));
        $due = $item['due'];
        $late = $due < date('Y-m-d') && $item['status']!=='Completato';
        $date = $due===date('Y-m-d')?'Oggi':date('d/m/Y',strtotime($due));
        ?>
        <a class="task panel" href="/lavoro/<?=$item['id']?>">
            <div class="task-info"><div class="tags"><span><?=h($item['category'])?></span>
                <?php if ($item['urgent'] && $item['status']!=='Completato'): ?><span class="red">Urgente</span><?php endif ?>
                <span class="state"><?=h($item['status'])?></span></div>
                <h3><?=h($item['title'])?></h3>
                <div class="meta">
                    <?php if ($place): ?><span><?=icon('pin')?><?=h($place)?></span><?php endif ?>
                    <span><?=icon('user')?><?=h($item['assignee'] ?? 'Da assegnare')?></span>
                    <?php if ($items): ?><span><?=icon('list')?><?=count(array_filter(array_column($items,'done')))?>/<?=count($items)?></span><?php endif ?>
                </div>
            </div>
            <span class="date <?=$late?'red':''?>"><?=icon('calendar')?><?=$date?></span><?=icon('next')?>
        </a>
        <?php
    }
    echo '</div>';
}

function taskPage(?array $task): void {
    global $me, $post;
    $vineyards = $vehicles = $users = [];
    foreach (query('SELECT * FROM assets ORDER BY name') as $asset) {
        if ($asset['kind']==='Vigneto') {
            $vineyards[$asset['id']] = $asset['name'];
        } else {
            $vehicles[$asset['id']] = $asset['name'];
        }
    }
    foreach (query('SELECT id,name,active FROM users ORDER BY name') as $user) {
        if ($user['active'] || $user['id']===($task['assigned_to'] ?? null)) {
            $users[$user['id']] = $user['name'].($user['active']?'':' (disattivato)');
        }
    }
    $id = $task['id'] ?? null;
    $category = $task['category'] ?? $_GET['c'] ?? 'Vigna';
    ?>
    <form class="editor" method="post" enctype="multipart/form-data">
    <?=token()?>
    <input type="hidden" name="version" value="<?=h($_POST['version'] ?? $task['version'] ?? 0)?>">
    <section class="grid panel">
        <h2 class="wide">Attività</h2>
        <?php
        inputBox('title','Titolo',$task['title'] ?? '','text',true,'wide','placeholder="Es. Potare il filare 12" maxlength="180"');
        selectBox('category','Categoria',array_combine(CATEGORIES,CATEGORIES),$category);
        inputBox('work_type','Tipo di lavoro',$task['work_type'] ?? '','text',false,'','list="types" placeholder="Scegli o scrivi…"');
        ?>
        <datalist id="types"><?php foreach (['Potatura','Legatura','Sfalcio','Trattamento','Vendemmia','Manutenzione','Tagliando','Acquisto materiale','Sostituzione','Riparazione'] as $type): ?><option><?=h($type)?></option><?php endforeach ?></datalist>
        <?php
        inputBox('due','Scadenza',$task['due'] ?? date('Y-m-d'),'date',true);
        selectBox('status','Stato',array_combine(STATES,STATES),$task['status'] ?? STATES[0]);
        if ($me['admin']) {
            selectBox('assigned_to','Assegna a',$users,$task['assigned_to'] ?? '','Da assegnare');
        } else {
            echo '<p>Incaricato · '.h($users[$task['assigned_to'] ?? ''] ?? 'Da assegnare').'</p>';
        } ?>
        <label class="check"><input type="checkbox" name="urgent" <?=($post?isset($_POST['urgent']):!empty($task['urgent']))?'checked':''?>>Urgente</label>
        <?php memo('notes','Note e materiali',$task['notes'] ?? ''); ?>
    </section>
    <section class="grid panel">
        <h2 class="wide">Luogo e mezzo</h2>
        <?php selectBox('vineyard_id','Vigneto',$vineyards,$task['vineyard_id'] ?? '','Nessuno');
        selectBox('vehicle_id','Mezzo',$vehicles,$task['vehicle_id'] ?? '','Nessuno');
        if (!$vineyards || !$vehicles) {
            echo '<small class="wide">'.($me['admin']?'<a class="textlink" target="_blank" href="/risorse">Gestisci vigneti e mezzi</a> · Ricarica la scheda per aggiornare gli elenchi.':'L’amministratore può aggiungere vigneti e mezzi.').'</small>';
        }
        inputBox('zone','Filare o zona',$task['zone'] ?? '','text',false,'wide');
        foreach (['latitude','longitude'] as $key) {
            inputBox($key,LABELS[$key],$task[$key] ?? '','text',false,'','inputmode="decimal"');
        } ?>
        <div class="wide actions">
            <button type="button" class="secondary" id="gps"><?=icon('pin')?>Usa il GPS</button>
            <?php if (isset($task['latitude'])): ?>
                <a class="back" target="_blank" rel="noreferrer" href="https://www.openstreetmap.org/?mlat=<?=h($task['latitude'])?>&amp;mlon=<?=h($task['longitude'])?>">Apri mappa <?=icon('right')?></a>
            <?php endif ?>
            <small id="gps-msg" role="status">Facoltativo · richiede HTTPS e il tuo consenso.</small>
        </div>
    </section>
    <section class="panel">
        <h2>Checklist</h2>
        <div id="items">
        <?php
        $items = json_decode($task['checklist'] ?? '[]', true);
        if ($post) {
            $items = [];
            foreach ($_POST['items'] ?? [] as $i=>$text) {
                $items[] = ['text'=>$text,'done'=>isset($_POST['done'][$i])];
            }
        }
        $items[] = ['text'=>'','done'=>false];
        foreach ($items as $i=>$item): ?>
            <div class="item"><input type="checkbox" aria-label="Completato" name="done[<?=$i?>]" <?=$item['done']?'checked':''?>>
                <input aria-label="Voce checklist" name="items[<?=$i?>]" value="<?=h($item['text'])?>" placeholder="Aggiungi una voce…">
                <button type="button" aria-label="Rimuovi voce" class="remove"><?=icon('close')?></button></div>
        <?php endforeach ?>
        </div>
        <button type="button" class="back" id="add-item"><?=icon('plus')?>Altra voce</button>
    </section>
    <section class="grid panel">
        <h2 class="wide">Ore, materiali e costi</h2>
        <?php foreach (['hours','cost','quantity','unit'] as $key) {
            inputBox($key,LABELS[$key],$task[$key] ?? '','text',false,'',$key==='unit'?'placeholder="kg, litri, pezzi…"':'inputmode="decimal" placeholder="0,00"');
        } ?>
        <small class="wide">Indica i totali del lavoro. Gli aggiornamenti sostituiscono i valori precedenti.</small>
    </section>
    <section class="grid panel">
        <h2 class="wide">Fotografie</h2>
        <label class="upload"><?=icon('camera')?> Scatta foto<input type="file" name="camera" accept="image/*" capture="environment"></label>
        <label class="upload"><?=icon('plus')?> Dalla galleria<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
        <small class="wide">Fino a 5 foto alla volta · JPEG, PNG o WebP · 6 MB ciascuna. Visibili al gruppo.</small>
        <div class="wide gallery">
        <?php if ($id): foreach (query('SELECT id FROM photos WHERE task_id=? ORDER BY id',[$id]) as $photo): ?>
            <div><a target="_blank" href="/foto/<?=$photo['id']?>"><img loading="lazy" src="/foto/<?=$photo['id']?>" alt="Foto del lavoro"></a>
            <?php if ($me['admin']): ?><label class="check"><input type="checkbox" name="remove[]" value="<?=$photo['id']?>"> Rimuovi</label><?php endif ?></div>
        <?php endforeach; endif ?>
        </div>
    </section>
    <div class="savebar"><a href="/lavori">Annulla</a><button class="btn"><?=icon('check')?> Salva lavoro</button></div>
    </form>
    <?php if ($id): ?>
        <section class="history panel">
        <div class="row"><h2>Storico</h2><a href="/lavoro/<?=$id?>?csv=1"><?=icon('down')?> Esporta storico CSV</a></div>
        <?php foreach (taskHistory($id) as $entry): ?>
            <article><strong><?=h($entry['name'])?></strong> · <?=date('d/m/Y H:i', strtotime($entry['logged_at'].' UTC'))?>
            <?php foreach (json_decode($entry['changes'],true) as $key=>$value): ?>
                <p><?=h($key)?> · <?=h($value)?></p>
            <?php endforeach ?></article>
        <?php endforeach ?>
        </section>
    <?php endif;
}

function assetPage(): void {
    $edit = one('SELECT * FROM assets WHERE id=?',[(int)($_GET['id'] ?? 0)]);
    echo '<form class="panel grid" method="post">'.token().'<h2 class="wide">'.($edit?'Modifica scheda':'Aggiungi una scheda').'</h2>';
    if ($edit) {
        echo '<input type="hidden" name="id" value="'.$edit['id'].'">';
    } else {
        selectBox('kind','Tipo',['Vigneto'=>'Vigneto','Mezzo'=>'Mezzo'],'Vigneto');
    }
    inputBox('name','Nome',$edit['name'] ?? '','text',true);
    memo('notes','Note, superficie, targa o modello',$edit['notes'] ?? '',2);
    echo '<div class="wide actions"><button class="btn">Salva scheda</button>'.($edit?'<a href="/risorse">Annulla</a>':'').'</div></form>';
    foreach (['Vigneto'=>'Vigneti','Mezzo'=>'Mezzi'] as $kind=>$title) {
        echo '<h2 class="heading">'.$title.'</h2>';
        foreach (query('SELECT * FROM assets WHERE kind=? ORDER BY name',[$kind]) as $item) {
            echo '<a class="row panel" href="/risorse?id='.$item['id'].'"><div><strong>'.h($item['name']).'</strong><small>'.h($item['notes']).'</small></div>'.icon('next').'</a>';
        }
    }
}

function userPage(): void {
    global $me;
    $edit = one('SELECT id,name,email,active FROM users WHERE id=?',[(int)($_GET['id'] ?? 0)]);
    echo '<form class="grid panel" method="post">'.token().'<h2 class="wide">'.($edit?'Modifica utente':'Nuovo operatore').'</h2>';
    inputBox('name','Nome e cognome',$edit['name'] ?? '','text',true);
    inputBox('email','Email',$edit['email'] ?? '','email',true);
    inputBox('password',$edit?'Nuova password (facoltativa)':'Password (minimo 10 caratteri)','','password',!$edit,'','autocomplete="new-password" minlength="10"');
    if ($edit) {
        echo '<input type="hidden" name="id" value="'.$edit['id'].'">';
        if ($edit['id']!==$me['id']) {
            echo '<label class="check"><input type="checkbox" name="active" '.($edit['active']?'checked':'').'>Accesso attivo</label>';
        }
    }
    echo '<div class="wide actions"><button class="btn">'.($edit?'Salva utente':'Crea operatore').'</button>'.($edit?'<a href="/utenti">Annulla</a>':'').'</div></form>';
    echo '<h2 class="heading">Squadra</h2>';
    foreach (query('SELECT id,name,email,active,admin FROM users ORDER BY admin DESC,name') as $user) {
        $role = $user['admin']?'Amministratore':($user['active']?'Operatore':'Disattivato');
        echo '<a class="panel row" href="/utenti?id='.$user['id'].'"><div><strong>'.h($user['name']).'</strong><small>'.h($user['email']).' · '.$role.'</small></div>'.icon('next').'</a>';
    }
}

function sitePage(): void {
    global $images, $company;
    echo '<form class="editor" enctype="multipart/form-data" method="post">'.token().'<section class="panel grid"><h2 class="wide">Dati pubblici</h2>';
    contactFields($company);
    memo('about','L’azienda',$company['about']);
    memo('vineyard_text','I vigneti',$company['vineyard_text']);
    echo '</section><section class="panel"><h2>Immagini del sito</h2><p>Le immagini caricate qui sono pubbliche. Usa file senza dati privati o coordinate GPS.</p>';
    foreach (['cover'=>'Copertina orizzontale','grapes'=>'L’azienda · verticale','rows'=>'I vigneti · orizzontale'] as $slot=>$title) {
        echo '<div class="photo-edit"><img src="'.h($images[$slot]).'" alt=""><div><label>'.h($title).'<input type="file" name="'.$slot.'" accept="image/jpeg,image/png,image/webp"></label>
        <label class="check"><input type="checkbox" name="default_'.$slot.'">Ripristina immagine iniziale</label></div></div>';
    }
    echo '</section><div class="savebar"><button class="btn">Pubblica modifiche</button></div></form>';
}

function profilePage(): void {
    global $me;
    echo '<form class="panel grid" method="post">'.token().'<h2 class="wide">'.h($me['name']).'</h2><p class="wide">'.h($me['email']).'</p>';
    inputBox('current','Password attuale','','password',true,'','autocomplete="current-password"');
    inputBox('password','Nuova password (minimo 10 caratteri)','','password',true,'','minlength="10" autocomplete="new-password"');
    echo '<div class="wide"><button class="btn">Cambia password</button></div></form>';
}
