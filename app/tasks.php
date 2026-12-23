<?php
declare(strict_types=1);

const LABELS = [
    'title'=>'Titolo','work_type'=>'Tipo di lavoro','category'=>'Categoria','status'=>'Stato',
    'urgent'=>'Urgente','due'=>'Scadenza','assigned_to'=>'Incaricato','vineyard_id'=>'Vigneto',
    'vehicle_id'=>'Mezzo','zone'=>'Filare o zona','latitude'=>'Latitudine','longitude'=>'Longitudine',
    'hours'=>'Ore','quantity'=>'Quantità','unit'=>'Unità','cost'=>'Costo totale (€)','notes'=>'Note',
    'checklist'=>'Checklist',
];

function numberField(string $key, int $max): string {
    $value = str_replace(',', '.', field($key, 16));
    if ($value === '') {
        return '0.00';
    }
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $value) || (float)$value >= $max) {
        throw new FormError(LABELS[$key].': usa un numero positivo con massimo due decimali.');
    }
    return number_format((float)$value, 2, '.', '');
}

function coord(string $key, int $limit): ?string {
    $value = str_replace(',', '.', field($key, 24));
    if ($value === '') {
        return null;
    }
    if (!is_numeric($value) || abs((float)$value) > $limit) {
        throw new FormError('Coordinate GPS non valide.');
    }
    return number_format((float)$value, 7, '.', '');
}

function reference(string $key, string $table, string $filter): ?int {
    $value = field($key, 10);
    if ($value === '') {
        return null;
    }
    if (!ctype_digit($value) || !one("SELECT id FROM $table WHERE id=? AND $filter", [$value])) {
        throw new FormError('Selezione non valida per '.LABELS[$key].'.');
    }
    return (int)$value;
}

function checklist(): string {
    $items = [];
    foreach ($_POST['items'] ?? [] as $i=>$text) {
        $text = trim($text);
        if ($text === '') {
            continue;
        }
        if (strlen($text)>500 || count($items)>=80) {
            throw new FormError('Usa fino a 80 voci brevi per la checklist.');
        }
        $items[] = ['text'=>$text, 'done'=>isset($_POST['done'][$i])];
    }
    return json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function displayValue(string $key, mixed $value): string {
    if ($value === null || $value === '') {
        return '—';
    }
    return match ($key) {
        'urgent'=>(int)$value ? 'Sì' : 'No',
        'assigned_to'=>one('SELECT name FROM users WHERE id=?', [$value])['name'],
        'vehicle_id','vineyard_id'=>one('SELECT name FROM assets WHERE id=?', [$value])['name'],
        'checklist'=>implode(' · ', array_map(fn($i)=>($i['done']?'☑ ':'☐ ').$i['text'], json_decode($value,true))) ?: '—',
        default=>(string)$value,
    };
}

function saveTask(?array $old): never {
    global $me, $db;
    $due = field('due', 10, true);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $due);
    if (!$date || $date->format('Y-m-d') !== $due || (int)$due < 1000) {
        throw new FormError('Data di scadenza non valida.');
    }
    $assigned = $old['assigned_to'] ?? null;
    if ($me['admin'] && (string)$assigned !== ($_POST['assigned_to'] ?? '')) {
        $assigned = reference('assigned_to','users','active=1');
    }
    $data = [
        'title'=>field('title',180,true), 'work_type'=>field('work_type',100),
        'category'=>choice('category',CATEGORIES), 'status'=>choice('status',STATES),
        'urgent'=>(int)isset($_POST['urgent']), 'due'=>$due, 'assigned_to'=>$assigned,
        'vineyard_id'=>reference('vineyard_id','assets',"kind='Vigneto'"),
        'vehicle_id'=>reference('vehicle_id','assets',"kind='Mezzo'"),
        'zone'=>field('zone',160), 'latitude'=>coord('latitude',90), 'longitude'=>coord('longitude',180),
        'hours'=>numberField('hours',1000000), 'cost'=>numberField('cost',10000000000),
        'quantity'=>numberField('quantity',100000000), 'unit'=>field('unit',25),
        'notes'=>field('notes',6000), 'checklist'=>checklist(),
    ];
    if (($data['latitude']===null) !== ($data['longitude']===null)) {
        throw new FormError('Indica entrambe le coordinate o lasciale vuote.');
    }
    $files = $_FILES['photos'] ?? [];
    $uploads = [];
    foreach ($files['error'] ?? [] as $i=>$error) {
        $uploads[] = imageUpload(['error'=>$error, 'tmp_name'=>$files['tmp_name'][$i], 'size'=>$files['size'][$i]]);
    }
    $uploads[] = imageUpload($_FILES['camera'] ?? []);
    $uploads = array_filter($uploads);
    if (count($uploads)>5) {
        throw new FormError('Puoi aggiungere fino a 5 foto alla volta.');
    }

    $db->beginTransaction();
    $changes = [];
    if ($old) {
        $id = $old['id'];
        $locked = one('SELECT version FROM tasks WHERE id=? FOR UPDATE', [$id]);
        if ($locked['version'] !== (int)($_POST['version'] ?? 0) || $old['version'] !== $locked['version']) {
            throw new FormError('Un collega ha già aggiornato il lavoro. Riapri la scheda prima di salvare.');
        }
        foreach ($data as $key=>$value) {
            if ((string)$old[$key] !== (string)$value) {
                $before = displayValue($key, $old[$key]);
                $after = displayValue($key, $value);
                if ($before !== $after) {
                    $changes[LABELS[$key]] = "$before → $after";
                }
            }
        }
        updateRow('tasks', $data+['version'=>$old['version']+1], $id);
    } else {
        $id = insertRow('tasks', $data+['created_by'=>$me['id']]);
        $changes['Nuovo lavoro'] = $data['title'];
    }
    foreach ($uploads as $file) {
        insertRow('photos', ['task_id'=>$id]+$file);
    }
    if ($uploads) {
        $changes['Foto aggiunte'] = count($uploads);
    }
    if ($me['admin']) {
        foreach ($_POST['remove'] ?? [] as $photo) {
            if (query('DELETE FROM photos WHERE id=? AND task_id=?', [(int)$photo,$id])->rowCount()) {
                $changes['Foto rimosse'] = 1+($changes['Foto rimosse'] ?? 0);
            }
        }
    }
    if ($changes) {
        insertRow('history', ['task_id'=>$id,'user_id'=>$me['id'],'changes'=>json_encode($changes,JSON_THROW_ON_ERROR)]);
    }
    $db->commit();
    saved('Lavoro salvato.', '/lavoro/'.$id);
}

function taskList(string $filter, string $category='', string $search=''): array {
    global $me;
    $today = date('Y-m-d');
    $open = "t.status!='Completato'";
    $where = match ($filter) {
        'oggi'=>"$open AND t.due='$today'",
        'scaduti'=>"$open AND t.due<'$today'",
        'urgenti'=>"$open AND t.urgent=1",
        'aperti'=>$open,
        'miei'=>"$open AND t.assigned_to=".(int)$me['id'],
        'completati'=>"t.status='Completato'",
        'priorita'=>"$open AND (t.due<='$today' OR t.urgent=1)",
        default=>'1=1',
    };
    $params = [];
    if ($category !== '') {
        $where .= ' AND t.category=?';
        $params[] = $category;
    }
    if ($search !== '') {
        $where .= " AND CONCAT_WS(' ',t.title,t.work_type,t.zone,t.notes,v.name,m.name,u.name) LIKE ?";
        $params[] = '%'.$search.'%';
    }
    return query("SELECT t.*,v.name AS vineyard,m.name AS vehicle,u.name AS assignee
        FROM tasks t LEFT JOIN assets v ON v.id=t.vineyard_id LEFT JOIN assets m ON m.id=t.vehicle_id
        LEFT JOIN users u ON u.id=t.assigned_to WHERE $where
        ORDER BY t.status='Completato', t.urgent DESC, t.due, t.id DESC", $params)->fetchAll();
}

function csvRow($stream, array $row): void {
    foreach ($row as &$cell) {
        if (is_string($cell) && preg_match('/^[\x00-\x20]*[=+@-]/', $cell) && !is_numeric($cell)) {
            $cell = "'".$cell;
        }
    }
    fputcsv($stream, $row, ';', '"', '');
}

function csvStream(string $name) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$name.'-'.date('Y-m-d').'.csv"');
    $stream = fopen('php://output','wb');
    fwrite($stream,"\xEF\xBB\xBF");
    return $stream;
}

function taskHistory(int $id): PDOStatement {
    return query('SELECT h.*,u.name FROM history h JOIN users u ON h.user_id=u.id WHERE task_id=? ORDER BY h.id DESC',[$id]);
}

function exportHistory(int $id): never {
    $stream = csvStream('storico-'.$id);
    csvRow($stream, ['ID lavoro', 'Data (UTC)', 'Utente', 'Campo', 'Modifica']);
    foreach (taskHistory($id) as $entry) {
        foreach (json_decode($entry['changes'],true) as $key=>$value) {
            csvRow($stream, [$id,$entry['logged_at'],$entry['name'],$key,$value]);
        }
    }
    exit;
}

function exportTasks(array $rows): never {
    $stream = csvStream('lavori');
    csvRow($stream, ['ID', ...array_values(LABELS), 'Ultima modifica (UTC)']);
    foreach ($rows as $item) {
        $line = [$item['id']];
        foreach (LABELS as $key=>$label) {
            $line[] = match ($key) {
                'assigned_to'=>$item['assignee'], 'vineyard_id'=>$item['vineyard'], 'vehicle_id'=>$item['vehicle'],
                'cost','quantity','hours'=>str_replace('.',',',$item[$key]),
                default=>displayValue($key,$item[$key]),
            };
        }
        csvRow($stream, [...$line,$item['updated_at']]);
    }
    exit;
}
