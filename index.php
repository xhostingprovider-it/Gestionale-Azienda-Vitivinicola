<?php
declare(strict_types=1);

require __DIR__.'/app/common.php';
require __DIR__.'/app/views.php';
require __DIR__.'/app/tasks.php';
require __DIR__.'/app/admin.php';
require __DIR__.'/app/dashboard.php';

date_default_timezone_set('Europe/Rome');
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
ini_set('session.gc_maxlifetime','28800');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
header('Cache-Control: no-store');
header('Permissions-Policy: geolocation=(self)');
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if ($path === '/index.php') {
    $path = '/';
}
$post = $_SERVER['REQUEST_METHOD']==='POST';
if ($post && (!isset($_SESSION['csrf']) || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))) {
    stop(403, 'Sessione scaduta o allegati troppo grandi. Ricarica la pagina e riprova.');
}
$me = null;
$company = COMPANY;
$images = [];
$configured = is_file(STORE.'/config.json');
set_exception_handler(function(Throwable $e) {
    error_log('Portale: '.get_class($e).' '.$e->getCode().' in '.basename($e->getFile()).':'.$e->getLine());
    stop(500, 'Operazione non riuscita. Controlla la configurazione e i log del server.');
});

if (!$configured) {
    require __DIR__.'/app/install.php';
    if ($path !== '/installa') {
        redirect('/installa');
    }
    if ($post) {
        try {
            install();
        } catch (FormError $e) {
            $error = $e->getMessage();
        }
    }
    installPage();
    exit('</body></html>');
}
if ($path==='/installa') {
    stop(404, 'Installazione già completata.');
}
$db = connect(json_decode(file_get_contents(STORE.'/config.json'), true, flags:JSON_THROW_ON_ERROR));
$db->exec("SET time_zone='+00:00'");
if (isset($_SESSION['id'])) {
    $me = one('SELECT * FROM users WHERE id=? AND active=1 AND session_version=?', [$_SESSION['id'],$_SESSION['version']]);
    if (!$me) {
        $_SESSION = [];
    }
}
if (preg_match('~^/foto/(\d+)$~D', $path, $match)) {
    session_write_close();
    servePhoto((int)$match[1]);
}
$company = one('SELECT * FROM company WHERE id=1');
foreach (query('SELECT id,slot FROM photos WHERE slot IS NOT NULL') as $image) {
    $images[$image['slot']] = '/foto/'.$image['id'];
}
foreach (IMAGES as $slot=>$name) {
    $images[$slot] ??= '/assets/'.$name.'.webp';
}
if ($path==='/') {
    landing();
    exit;
}
if ($path==='/login') {
    if ($me) {
        redirect('/dashboard');
    }
    if ($post) {
        try {
            login();
        } catch (FormError $e) {
            $error = $e->getMessage();
        }
    }
    loginPage();
    exit;
}
if (!$me) {
    redirect('/login');
}
if ($path==='/esci' && $post) {
    $_SESSION = [];
    session_destroy();
    redirect('/login');
}
if (in_array($path, ['/utenti','/sito','/risorse'], true)) {
    adminOnly();
}
$task = null;
if (preg_match('~^/lavoro/(\d+)$~D', $path,$match)) {
    $task = one('SELECT * FROM tasks WHERE id=?', [$match[1]]);
    if (!$task) {
        stop(404,'Lavoro non trovato.');
    }
    if (!$post && isset($_GET['csv'])) {
        exportHistory($task['id']);
    }
    $path = '/lavoro';
}
if ($post) {
    try {
        match ($path) {
            '/nuovo','/lavoro'=>saveTask($task),
            '/utenti'=>saveUser(),
            '/risorse'=>saveAsset(),
            '/sito'=>saveCompany(),
            '/profilo'=>changePassword(),
            default=>stop(405,'Operazione non disponibile.'),
        };
    } catch (FormError|PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null)!==1062) {
            throw $e;
        }
        $error = $e instanceof FormError ? $e->getMessage() : 'Nome o indirizzo email già in uso.';
    }
}
if ($path==='/csv') {
    exportTasks(taskList($_GET['f'] ?? '',$_GET['c'] ?? '',$_GET['q'] ?? ''));
}
$titles = ['/dashboard'=>'Panoramica','/lavori'=>'Lavori','/nuovo'=>'Nuovo lavoro','/lavoro'=>'Scheda lavoro',
    '/utenti'=>'Utenti','/risorse'=>'Vigneti e mezzi','/sito'=>'Sito pubblico','/profilo'=>'Profilo'];
if (!isset($titles[$path])) {
    stop(404, 'Pagina non trovata.');
}
shellStart($titles[$path]);
match ($path) {
    '/dashboard'=>overview(),
    '/lavori'=>workList(),
    '/nuovo','/lavoro'=>taskPage($task),
    '/utenti'=>userPage(),
    '/risorse'=>assetPage(),
    '/sito'=>sitePage(),
    '/profilo'=>profilePage(),
};
echo '</main></div></body></html>';
