<?php
declare(strict_types=1);

require __DIR__.'/../app/common.php';
require __DIR__.'/../app/tasks.php';

$count = 0;
function verify(bool $ok, string $label): void {
    global $count;
    if (!$ok) {
        throw new RuntimeException("Verifica fallita: $label");
    }
    ++$count;
}

function rejects(callable $fn): bool {
    try {
        $fn();
    } catch (FormError) {
        return true;
    }
    return false;
}

$_POST = ['cost'=>'14,80', 'hours'=>'-5', 'quantity'=>'1.345', 'latitude'=>'90.01', 'longitude'=>'-174,53'];
verify(numberField('cost',100) === '14.80', 'virgola decimale');
verify(rejects(fn()=>numberField('hours',100)), 'ore negative');
verify(rejects(fn()=>numberField('quantity',100)), 'precisione quantità');
verify(rejects(fn()=>coord('latitude',90)), 'latitudine fuori intervallo');
verify(coord('longitude',180) === '-174.5300000', 'longitudine negativa');
verify(coord('missing',90) === null, 'posizione facoltativa');

$_POST = ['items'=>[0=>'Forbici',2=>'Guanti',3=>' '], 'done'=>[2=>'on']];
verify(displayValue('checklist',checklist()) === '☐ Forbici · ☑ Guanti', 'spunte dopo rimozione di una voce');
$_POST = ['password'=>'breve'];
verify(rejects(fn()=>passwordHash()),'password breve');
$_POST = ['email'=>'a@b.invalid','phone'=>'<script>','name'=>'Vigna'];
verify(rejects(fn()=>companyFields(true)), 'recapito non valido');
verify(h('<script>') === '&lt;script&gt;', 'escape HTML');
$stream = fopen('php://memory','w+');
csvRow($stream,["=formula", "a;b", "-14.00"]);
rewind($stream);
verify(fgetcsv($stream,0,';','"','') === ["'=formula","a;b","-14.00"], 'CSV sicuro e decimali');
echo "$count verifiche superate.\n";
