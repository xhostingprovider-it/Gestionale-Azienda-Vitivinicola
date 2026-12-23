<?php
declare(strict_types=1);

function saveUser(): never {
    global $me, $db;
    $id = (int)($_POST['id'] ?? 0);
    $data = ['name'=>field('name',100,true),'email'=>emailField('email')];
    if (!$id || ($_POST['password'] ?? '') !== '') {
        $data['password_hash'] = passwordHash();
    }
    $db->beginTransaction();
    if ($id) {
        $user = one('SELECT * FROM users WHERE id=? FOR UPDATE', [$id]);
        if (!$user) {
            throw new FormError('Utente inesistente.');
        }
        if ($id !== $me['id']) {
            $data['active'] = (int)isset($_POST['active']);
        }
        $data['session_version'] = $user['session_version']+1;
        updateRow('users',$data,$id);
    } else {
        insertRow('users',$data);
    }
    $db->commit();
    if ($id === $me['id']) {
        $_SESSION['version'] = $data['session_version'];
    }
    saved('Utente salvato.', '/utenti');
}

function saveAsset(): never {
    $id = (int)($_POST['id'] ?? 0);
    $data = ['name'=>field('name',120,true),'notes'=>field('notes',2000)];
    if ($id) {
        updateRow('assets',$data,$id);
    } else {
        insertRow('assets', $data+['kind'=>choice('kind',['Mezzo','Vigneto'])]);
    }
    saved('Scheda salvata.', '/risorse');
}

function saveCompany(): never {
    global $db;
    $db->beginTransaction();
    updateRow('company',companyFields(),1);
    foreach (IMAGES as $slot=>$name) {
        $file = imageUpload($_FILES[$slot] ?? []);
        if ($file || isset($_POST['default_'.$slot])) {
            query('DELETE FROM photos WHERE slot=?', [$slot]);
        }
        if ($file) {
            insertRow('photos',['slot'=>$slot]+$file);
        }
    }
    $db->commit();
    saved('Sito aggiornato.', '/sito');
}

function changePassword(): never {
    global $me;
    if (!password_verify($_POST['current'] ?? '', $me['password_hash'])) {
        throw new FormError('Password attuale errata.');
    }
    query('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?',[passwordHash(),$me['id']]);
    session_regenerate_id(true);
    $_SESSION['version']++;
    saved('Password modificata.', '/profilo');
}
