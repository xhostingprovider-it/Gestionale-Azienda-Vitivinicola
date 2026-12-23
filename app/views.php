<?php
declare(strict_types=1);

function icon(string $name): string {
    $path = match ($name) {
        'lock'=>'M5 10h14v11H5z M8 10V7a4 4 0 018 0v3M12 14v3',
        'right'=>'M4 12h16m-7-7 7 7-7 7',
        'left'=>'M20 12H4m7-7-7 7 7 7',
        'down'=>'M12 4v16m-7-7 7 7 7-7',
        'up'=>'M12 20V4m-7 7 7-7 7 7',
        'next'=>'M9 5l7 7-7 7',
        'user'=>'M16 7a4 4 0 11-8 0 4 4 0 018 0M4 21a8 7 0 0116 0',
        'team'=>'M13 8a4 4 0 11-8 0 4 4 0 018 0M2 21a7 6 0 0114 0M16 4a4 4 0 010 8M18 15q4 1 4 6',
        'list'=>'M9 6h12M9 12h12M9 18h12M2 6l1 1 2-3M2 12l1 1 2-3M2 18l1 1 2-3',
        'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'leaf'=>'M4 20 15 9M6 18C-2 2 16 6 21 3q0 21-15 15',
        'site'=>'M22 12a10 10 0 11-20 0 10 10 0 0120 0M2 12h20M12 2q-9 10 0 20 9-10 0-20',
        'out'=>'M10 3H4v18h6M9 12h12m-5-5 5 5-5 5',
        'plus'=>'M12 5v14M5 12h14',
        'calendar'=>'M3 5h18v16H3zM3 10h18M8 3v4M16 3v4',
        'clock'=>'M22 12a10 10 0 11-20 0 10 10 0 0120 0M12 6v6l4 2',
        'urgent'=>'M12 3 2 21h20ZM12 10v4m0 3v.2',
        'pin'=>'M20 10q0 5-8 12-8-7-8-12a8 8 0 1116 0M15 10a3 3 0 11-6 0 3 3 0 016 0',
        'camera'=>'M3 7h5l2-3h4l2 3h5v13H3zM16 13a4 4 0 11-8 0 4 4 0 018 0',
        'mail'=>'M2 5h20v14H2zM2 5l10 8L22 5',
        'phone'=>'M7 3H3c0 10 8 18 18 18v-5l-5-2-2 2a16 16 0 01-6-6l2-2z',
        'chat'=>'M5 18a10 10 0 113 2l-6 2zM8 9q1 6 7 6',
        'menu'=>'M3 6h18M3 12h18M3 18h18',
        'close'=>'M5 5l14 14M5 19 19 5',
        default=>'M4 12l5 5L20 6',
    };
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="'.$path.'"/></svg>';
}

function logo(): string {
    return '<img src="/assets/logo.svg" alt="" width="44" height="50">';
}

function brand(): string {
    global $company;
    $label = $company['name'] === COMPANY['name']
        ? 'Gestionale <small>Azienda Vitivinicola</small>'
        : h($company['name']);
    return '<a class="brand" href="/">'.logo().'<span>'.$label.'</span></a>';
}

function headPage(string $title, string $class=''): void {
    global $company;
    ?><!doctype html>
<html lang="it"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=h($title)?> · <?=h($company['name'])?></title>
<link rel="icon" href="/assets/logo.svg">
<link rel="stylesheet" href="/assets/style.css">
<script src="/assets/app.js" defer></script>
</head><body class="<?=h($class)?>">
<?php }

function notice(): void {
    global $error;
    if (isset($error)) {
        echo '<p role="alert" class="notice error">'.h($error).'</p>';
    } elseif (isset($_SESSION['notice'])) {
        echo '<p role="status" class="notice">'.h($_SESSION['notice']).'</p>';
        unset($_SESSION['notice']);
    }
}

function inputBox(string $key, string $label, mixed $value='', string $type='text', bool $required=false, string $class='', string $extra=''): void {
    $value = $type==='password' ? '' : ($_POST[$key] ?? $value);
    echo '<label class="'.$class.'">'.h($label).($required?' *':'').'<input type="'.$type.'" name="'.$key.'" value="'.h($value).'" '.($required?'required ':'').$extra.'></label>';
}

function selectBox(string $key, string $label, array $options, mixed $value, string $empty=''): void {
    $value = $_POST[$key] ?? $value;
    echo '<label>'.h($label).'<select name="'.$key.'">';
    if ($empty!=='') {
        echo '<option value="">'.h($empty).'</option>';
    }
    foreach ($options as $id=>$option) {
        echo '<option value="'.h($id).'" '.((string)$value===(string)$id?'selected':'').'>'.h($option).'</option>';
    }
    echo '</select></label>';
}

function memo(string $name, string $label, string $text='', int $rows=4): void {
    echo '<label class="wide">'.h($label).'<textarea rows="'.$rows.'" name="'.$name.'">'.h($_POST[$name] ?? $text).'</textarea></label>';
}

function contactFields(array $data): void {
    inputBox('name','Nome del sito e del gestionale',$data['name'],'text',true,'wide');
    inputBox('phone','Telefono',$data['phone'],'tel');
    inputBox('whatsapp','WhatsApp con prefisso +39',$data['whatsapp'],'tel');
    inputBox('email','Email pubblica',$data['email'],'email');
    inputBox('address','Indirizzo o località',$data['address']);
}

function landing(): void {
    global $me, $company, $images;
    headPage('Home', 'landing');
    $name = $company['name'] === COMPANY['name'] ? ['Gestionale Azienda', 'Vitivinicola'] : explode(' ', $company['name'], 2);
    $contacts = [
        ['phone','Chiamaci','tel:'.preg_replace('/[^0-9+]/','',$company['phone']),$company['phone']],
        ['mail','Scrivici','mailto:'.$company['email'],$company['email']],
        ['chat','WhatsApp','https://wa.me/'.preg_replace('/\D/','',$company['whatsapp']),$company['whatsapp']],
    ];
    ?>
    <main>
    <section class="hero" id="inizio">
        <div class="slides" aria-hidden="true">
            <?php foreach (['cover','rows','grapes'] as $i=>$slot): ?>
            <img class="<?=$i?'':'active'?>" src="<?=h($images[$slot])?>" alt="" <?=$i?'loading="lazy"':'fetchpriority="high"'?>>
            <?php endforeach ?>
        </div>
        <header class="topbar wrap">
            <?=brand()?>
            <nav id="links"><a href="#azienda">L’azienda</a><a href="#vigneti">I vigneti</a><a href="#contatti">Contatti</a></nav>
            <a class="access" href="<?=$me?'/dashboard':'/login'?>"><?=icon('lock')?><?=$me?'Dashboard':'Area riservata'?></a>
            <button type="button" class="menu" aria-label="Menu" aria-expanded="false" aria-controls="links"><?=icon('menu')?></button>
        </header>
        <div class="intro wrap">
            <p class="eyebrow">Terra e tradizione</p>
            <h1 class="<?=$company['name']===COMPANY['name']?'default-title':''?>"><?=h($name[0])?> <?php if (isset($name[1])): ?><br><em><?=h($name[1])?></em><?php endif ?></h1>
            <p class="tagline">La terra, la vite, il ritmo delle stagioni.</p>
            <a class="discover" href="#azienda">Scopri l’azienda <?=icon('down')?></a>
        </div>
        <div class="hero-foot wrap">
            <div class="location"><?=$company['address'] ? icon('pin').' '.h($company['address']) : ''?></div>
            <div class="controls"><span id="slide-count" aria-live="polite">01</span><span class="line"></span><span>03</span>
                <button aria-label="Foto precedente" data-move="-1"><?=icon('left')?></button>
                <button aria-label="Foto successiva" data-move="1"><?=icon('right')?></button>
            </div>
        </div>
    </section>
    <section id="azienda" class="story wrap">
        <div><p class="eyebrow">L’azienda</p><h2>Il lavoro<br><em>delle nostre mani.</em></h2>
            <p><?=nl2br(h($company['about']))?></p>
            <a class="textlink" href="#vigneti">I nostri vigneti <?=icon('right')?></a>
        </div>
        <img src="<?=h($images['grapes'])?>" alt="La cura dell’uva" loading="lazy">
    </section>
    <section id="vigneti" class="vineyards">
        <img src="<?=h($images['rows'])?>" alt="Tra i filari" loading="lazy">
        <div><p class="eyebrow">I vigneti</p><h2>Tra i <em>filari.</em></h2>
            <p><?=nl2br(h($company['vineyard_text']))?></p>
        </div>
    </section>
    <section id="contatti" class="contact wrap">
        <p class="eyebrow">Contatti</p><h2>Restiamo <em>in contatto.</em></h2>
        <?php if ($company['address']): ?><p><?=icon('pin')?> <?=h($company['address'])?></p><?php endif ?>
        <div class="contacts">
            <?php foreach ($contacts as [$symbol,$label,$link,$value]): if (!$value) continue; ?>
            <a href="<?=h($link)?>"><?=icon($symbol)?><span><?=h($label)?><small><?=h($value)?></small></span><?=icon('right')?></a>
            <?php endforeach ?>
        </div>
        <?php if (!$company['phone'] && !$company['email'] && !$company['whatsapp'] && !$company['address']): ?>
            <p>I recapiti dell’azienda saranno disponibili a breve.</p>
        <?php endif ?>
    </section>
    </main>
    <footer><div class="wrap"><?=brand()?><span>© <?=date('Y')?> <?=h($company['name'])?></span>
        <a href="#inizio">Torna su <?=icon('up')?></a></div></footer>
    </body></html>
<?php }

function loginPage(): void {
    global $images;
    headPage('Accesso','login');
    ?><main class="split">
        <div class="scenic"><img src="<?=h($images['rows'])?>" alt=""><?=brand()?></div>
        <div class="sign-in"><a class="back" href="/"><?=icon('left')?> Torna al sito</a>
        <form method="post"><?=token()?><?=logo()?>
            <p class="eyebrow">Area riservata</p><h1>Accedi</h1>
            <?php notice(); inputBox('email','Email','','email',true,'','autocomplete="username"');
            inputBox('password','Password','','password',true,'','autocomplete="current-password"'); ?>
            <button class="btn">Entra nella dashboard <?=icon('right')?></button>
            <small>Per ricevere l’accesso o recuperare la password rivolgiti all’amministratore.</small>
        </form></div>
    </main></body></html>
<?php }
