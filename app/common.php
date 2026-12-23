<?php
declare(strict_types=1);

const STORE = __DIR__ . '/../storage';
const CATEGORIES = ['Vigna','Mezzi','Acquisti','Sostituzioni','Riparazioni','Altro'];
const STATES = ['Da fare','In corso','Completato'];
const IMAGES = ['cover'=>'colline', 'grapes'=>'uva', 'rows'=>'filari'];
const COMPANY = [
    'name'=>'Gestionale Azienda Vitivinicola', 'email'=>'', 'phone'=>'', 'whatsapp'=>'', 'address'=>'',
    'about'=>'Siamo un’azienda vitivinicola. Il nostro lavoro comincia dalla terra, tra i filari, e continua giorno dopo giorno seguendo il ritmo delle stagioni.',
    'vineyard_text'=>'Dalla potatura invernale alla vendemmia, ogni stagione richiede gesti diversi. Osserviamo i germogli, accompagniamo la crescita della vite e aspettiamo il momento giusto per raccogliere i grappoli.',
];

class FormError extends RuntimeException {}

function h(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path, true, 303);
    exit;
}

function saved(string $message, string $url): never {
    $_SESSION['notice'] = $message;
    redirect($url);
}

function stop(int $status, string $text): never {
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($text);
}

function token(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}

function field(string $key, int $max, bool $required=false): string {
    $value = trim($_POST[$key] ?? '');
    if ($required && $value === '') {
        throw new FormError('Compila tutti i campi obbligatori.');
    }
    if (!preg_match('//u', $value) || preg_match_all('/./us', $value) > $max) {
        throw new FormError("Testo non valido o troppo lungo ($max caratteri al massimo).");
    }
    return $value;
}

function choice(string $key, array $allowed): string {
    $value = field($key, 100, true);
    if (!in_array($value, $allowed, true)) {
        throw new FormError('Scelta non valida.');
    }
    return $value;
}

function emailField(string $key, bool $required=true): string {
    $value = strtolower(field($key, 190, $required));
    if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        throw new FormError('Controlla l’indirizzo email.');
    }
    return $value;
}

function passwordHash(): string {
    $value = $_POST['password'] ?? '';
    if (strlen($value) < 10 || strlen($value) > 72 || str_contains($value, "\0")) {
        throw new FormError('La password deve essere lunga da 10 a 72 byte.');
    }
    return password_hash($value, PASSWORD_DEFAULT);
}

function companyFields(bool $first=false): array {
    $data = COMPANY;
    $data['name'] = field('name', 140, true);
    $data['email'] = emailField('email', false);
    $data['address'] = field('address', 255);
    foreach (['phone','whatsapp'] as $key) {
        $data[$key] = field($key, 32);
        if ($data[$key] && !preg_match('/^\+?[\d ().-]{5,32}$/D', $data[$key])) {
            throw new FormError('Controlla i numeri di telefono.');
        }
    }
    if (!$first) {
        foreach (['about','vineyard_text'] as $key) {
            $data[$key] = field($key, 3000, true);
        }
    }
    return $data;
}

function connect(array $config, bool $select=true): PDO {
    $dsn = "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4";
    if ($select) {
        $dsn .= ';dbname='.$config['database'];
    }
    return new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_TIMEOUT=>6,
    ]);
}

function query(string $sql, array $params=[]): PDOStatement {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function one(string $sql, array $params=[]): ?array {
    return query($sql, $params)->fetch() ?: null;
}

function insertRow(string $table, array $data): int {
    global $db;
    $cols = implode(',', array_keys($data));
    $marks = implode(',', array_fill(0, count($data), '?'));
    query("INSERT INTO $table ($cols) VALUES ($marks)", array_values($data));
    return (int)$db->lastInsertId();
}

function updateRow(string $table, array $data, int $id): void {
    $set = implode('=?, ', array_keys($data)).'=?';
    query("UPDATE $table SET $set WHERE id=?", [...array_values($data), $id]);
}

function adminOnly(): void {
    global $me;
    if (!$me['admin']) {
        stop(403, 'Accesso riservato all’amministratore.');
    }
}

function login(): never {
    $email = emailField('email');
    $ip = $_SERVER['REMOTE_ADDR'];
    query('DELETE FROM login_attempts WHERE since < NOW() - INTERVAL 15 MINUTE');
    query('INSERT INTO login_attempts VALUES (?,NOW(),1) ON DUPLICATE KEY UPDATE attempts=attempts+1', [$ip]);
    if (one('SELECT attempts FROM login_attempts WHERE ip=?', [$ip])['attempts'] > 12) {
        throw new FormError('Troppi tentativi. Riprova tra 15 minuti.');
    }
    $user = one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
    $valid = password_verify($_POST['password'] ?? '', $user['password_hash'] ?? '$2y$12$BxaH3eS6eWdGWFNYSxBML.EjoQyaqvLzHKjOpttQPU5XUBGvbzm5W');
    if (!$user || !$valid) {
        throw new FormError('Email o password non valide.');
    }
    query('DELETE FROM login_attempts WHERE ip=?', [$ip]);
    session_regenerate_id(true);
    $_SESSION = ['id'=>$user['id'], 'version'=>$user['session_version']];
    redirect('/dashboard');
}

function imageUpload(array $file): ?array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 6*1024*1024 || !is_uploaded_file($file['tmp_name'])) {
        throw new FormError('Caricamento non riuscito. Limite di 6 MB per immagine.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info['mime'], ['image/jpeg','image/webp','image/png'], true) || $info[0]*$info[1] > 60000000) {
        throw new FormError('Usa immagini JPEG, PNG o WebP fino a 60 megapixel.');
    }
    return ['mime'=>$info['mime'], 'content'=>file_get_contents($file['tmp_name'])];
}

function servePhoto(int $id): never {
    global $me;
    $photo = one('SELECT mime,content FROM photos WHERE id=? AND (slot IS NOT NULL OR ?=1)', [$id, $me ? 1 : 0]);
    if (!$photo) {
        stop(404, 'Foto non trovata.');
    }
    header('Content-Type: '.$photo['mime']);
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $photo['content'];
    exit;
}
