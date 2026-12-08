<?php
// Semilla de PRUEBA para grabar los vídeos: datos inventados, BD local y desechable.
// Uso: php video/semilla.php   (necesita config-inda.php local con claves de prueba)
$c = (require __DIR__ . '/../config-inda.php')['bd'];
if (!in_array($c['host'], ['127.0.0.1', 'localhost'], true)) exit("Solo BD local\n");
$db = new PDO("mysql:host={$c['host']};dbname={$c['nombre']};charset=utf8mb4", $c['usuario'], $c['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0) exit("La BD ya tiene datos: usa una vacía\n");
$q = fn($s, $p = []) => $db->prepare($s)->execute($p);
$id = fn() => (int)$db->lastInsertId();
$q("INSERT INTO empresa (id, nombre, cif, horas_anuales) VALUES (1, 'Residencia Mar de Plata (ejemplo)', 'B00000000', 1792)");
$q("INSERT INTO centros (nombre, direccion) VALUES ('Residencia Mar de Plata', 'Calle Inventada 1')"); $centro = $id();
$q("INSERT INTO departamentos (nombre) VALUES ('Gerocultores')"); $dep = $id();
$H = [];
foreach ([['Mañana', 'M', '#f59e0b', '07:00', '15:00'], ['Tarde', 'T', '#2563eb', '15:00', '23:00'], ['Noche', 'N', '#6d28d9', '23:00', '07:00']] as [$n, $a, $col, $e, $s]) {
    $q('INSERT INTO horarios (nombre, abreviatura, color, departamento_id, margen_min) VALUES (?, ?, ?, ?, 10)', [$n, $a, $col, $dep]); $H[$a] = $id();
    for ($d = 1; $d <= 7; $d++) $q('INSERT INTO horario_dias VALUES (?, ?, ?, ?, 480)', [$H[$a], $d, $e, $s]);
}
$hash = password_hash('Prueba2026!', PASSWORD_DEFAULT);
$u = function ($n, $ap, $mail, $rol, $resp = null, $h = null) use ($q, $id, $hash, $centro, $dep) {
    $q("INSERT INTO usuarios (nombre, apellidos, email, password_hash, rol, centro_id, responsable_id, departamento_id, horario_id, alta_utc) VALUES (?,?,?,?,?,?,?,?,?, '2026-12-01 00:00:00')", [$n, $ap, $mail, $hash, $rol, $centro, $resp, $dep, $h]);
    return $id();
};
$admin = $u('Marta', 'Ejemplo Admin', 'admin@ejemplo.test', 'admin');
$resp = $u('Carlos', 'Responsable Ficticio', 'responsable@ejemplo.test', 'responsable', $admin);
$nombres = [['Lucía', 'Prado Vidal', 'M'], ['Andrea', 'Souto Pena', 'M'], ['Iván', 'Rey Campos', 'T'], ['Noelia', 'Varela Lago', 'T'], ['Pablo', 'Núñez Ferro', 'N'], ['Sara', 'Lage Mira', 'N'], ['Rosa', 'Gil Otero', 'M']];
$w = [];
foreach ($nombres as $i => [$n, $ap, $t]) $w[] = $u($n, $ap, strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $n)) . '@ejemplo.test', 'empleado', $resp, $H[$t]);
// Cuadrante: rota mañana/tarde/noche por semana, con 2 libres por semana. Dic 2026 completo.
$rot = ['M', 'T', 'N'];
foreach ($w as $k => $uid) {
    for ($d = new DateTime('2026-11-23'); $d <= new DateTime('2027-01-10'); $d->modify('+1 day')) {
        $sem = (int)floor(((int)$d->format('z') + 365 * ((int)$d->format('Y') - 2026)) / 7);
        if ((($d->format('N') + $k) % 7) < 2) continue; // libres
        $q('INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES (?,?,?)', [$uid, $d->format('Y-m-d'), $H[$rot[($sem + $k) % 3]]]);
    }
    $q('INSERT INTO saldos_ausencia VALUES (?, 1, 2026, 22.0)', [$uid]);
    $q('INSERT INTO saldos_ausencia VALUES (?, 2, 2026, 2.0)', [$uid]);
}
$q('INSERT INTO comunicados (titulo, texto, centro_id, autor_id, creado_utc) VALUES (?,?,?,?, UTC_TIMESTAMP())', ['Cambio en el protocolo de higiene de manos', "A partir del lunes, el lavado de manos se hará siempre antes y después de cada cambio postural.\n\nLa guía rápida estará en el office de cada planta. Cualquier duda, pregunta a tu responsable.", $centro, $resp]);
echo "Semilla lista. Trabajadora: lucia@ejemplo.test / Prueba2026!  (compañera para cambio: andrea@ejemplo.test)\n";
