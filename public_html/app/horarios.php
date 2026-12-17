<?php
// Horario teórico de cada día, horas trabajadas, extra, nocturnas y bolsa de horas. Fechas locales (Y-m-d).

const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
const MESES = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

function horarios(PDO $db): array
{
    return memo('horarios', function () use ($db) {
        $h = [];
        foreach ($db->query('SELECT * FROM horarios ORDER BY nombre') as $x) $h[$x['id']] = $x + ['dias' => []];
        foreach ($db->query('SELECT * FROM horario_dias') as $d) $h[$d['horario_id']]['dias'][$d['dia']] = $d;
        return $h;
    });
}

// «09:45–12:15 · 15:45–18:15» (partido) o «09:45–18:15».
function franjas(array $c): string
{
    $h = fn($t) => substr((string)$t, 0, 5);
    if (empty($c['entrada'])) return '';
    return !empty($c['corte_desde']) && !empty($c['corte_hasta'])
        ? $h($c['entrada']) . '–' . $h($c['corte_desde']) . ' · ' . $h($c['corte_hasta']) . '–' . $h($c['salida'])
        : $h($c['entrada']) . '–' . $h($c['salida']);
}

// Un día de un horario a partir de lo escrito en el formulario: [entrada, salida, minutos, corte_desde, corte_hasta] o null si es libre.
// Partido = franja 1 (entrada–$c1) y franja 2 ($c2–salida); sin horas escritas suma las dos franjas, si no va de entrada a salida menos la pausa del turno.
function dia_de_horario(string $e, string $s, string $c1, string $c2, ?int $min, int $pausa): ?array
{
    $m = fn(string $t) => preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $t, $x) ? $x[1] * 60 + $x[2] : null;
    $partido = $c1 !== '' || $c2 !== '';
    if ($partido) {
        [$a, $b, $c, $d] = [$m($e), $m($c1), $m($c2), $m($s)];
        if ($a === null || $b === null || $c === null || $d === null || !($a < $b && $b < $c && $c < $d)) throw new DomainException('Un horario partido necesita las cuatro horas en orden: entrada, fin de la 1.ª franja, inicio de la 2.ª y salida.');
        $min ??= ($b - $a) + ($d - $c);
    } elseif ($min === null && $e !== '' && $s !== '') {
        $min = max(0, intdiv((strtotime("2000-01-01 $s") - strtotime("2000-01-01 $e") + 86400) % 86400, 60) - $pausa);
    }
    return $min ? [$e ?: null, $s ?: null, $min, $partido ? $c1 : null, $partido ? $c2 : null] : null;
}

function rango_fechas(string $desde, string $hasta): array
{
    $out = [];
    for ($d = new DateTime($desde); $d->format('Y-m-d') <= $hasta; $d->modify('+1 day')) $out[] = $d->format('Y-m-d');
    return $out;
}

// Por fecha: horario que toca, minutos teóricos, festivo y ausencia. Orden: planificación > festivo > horario de la persona.
function calendario_teorico(PDO $db, array $u, string $desde, string $hasta): array
{
    return memo("cal|{$u['id']}|$desde|$hasta", fn() => calendario_teorico_calcular($db, $u, $desde, $hasta));
}

function calendario_teorico_calcular(PDO $db, array $u, string $desde, string $hasta): array
{
    $h = horarios($db);
    $plan = consulta($db, 'SELECT fecha, horario_id, extra, fuerza_mayor, puesto_id, festivo FROM planificacion WHERE usuario_id = ? AND fecha BETWEEN ? AND ?', [$u['id'], $desde, $hasta])->fetchAll(PDO::FETCH_UNIQUE);
    $fest = memo("fest|{$u['centro_id']}|$desde|$hasta", fn() => consulta($db, 'SELECT fecha, nombre FROM festivos WHERE (centro_id IS NULL OR centro_id = ?) AND fecha BETWEEN ? AND ?', [$u['centro_id'], $desde, $hasta])->fetchAll(PDO::FETCH_KEY_PAIR));
    $aus = ausencias_por_dia($db, (int)$u['id'], $desde, $hasta);
    $alta = local($u['alta_utc'], 'Y-m-d');
    $baja = $u['baja_utc'] ? local($u['baja_utc'], 'Y-m-d') : '9999-12-31';
    $out = [];
    foreach (rango_fechas($desde, $hasta) as $f) {
        $p = $plan[$f] ?? null;
        $hid = $p ? $p['horario_id'] : (isset($fest[$f]) ? null : $u['horario_id']);
        // Un turno planificado vale cualquier día: si su horario no define ese día, se usa su primer día definido.
        $dia = $hid ? ($h[$hid]['dias'][(int)date('N', strtotime($f))] ?? ($p && $h[$hid]['dias'] ? reset($h[$hid]['dias']) : null)) : null;
        $turno = ($dia && $f >= $alta && $f <= $baja) ? (int)$dia['minutos'] : 0;
        $a = $aus[$f] ?? null;
        $min = $a ? ($a['minutos'] === null ? 0 : max(0, $turno - $a['minutos'])) : $turno;
        $extra = $p && $p['extra'] && !$a;
        $out[$f] = [
            'horario' => $hid ? $h[$hid]['nombre'] : null, 'horario_id' => $hid, 'puesto_id' => $p['puesto_id'] ?? null,
            // minutos = teóricos (no incluyen turnos aceptados como horas extra); turno = duración del turno que toca.
            'minutos' => $extra ? 0 : $min, 'turno' => $a && $a['minutos'] === null ? 0 : $turno,
            'turno_teorico' => $turno, // lo que tocaba trabajar aunque haya ausencia (para enseñarlo en el calendario)
            'extra' => $extra, 'fuerza_mayor' => $extra && $p['fuerza_mayor'],
            'entrada' => $dia['entrada'] ?? null, 'salida' => $dia['salida'] ?? null,
            'corte_desde' => $dia['corte_desde'] ?? null, 'corte_hasta' => $dia['corte_hasta'] ?? null,
            'flexible' => $hid ? (bool)$h[$hid]['flexible'] : true, 'margen' => $hid ? (int)$h[$hid]['margen_min'] : 0,
            'festivo' => $fest[$f] ?? ($p && $p['festivo'] && !$hid ? 'Festivo' : null), 'ausencia' => $a,
            // Un descanso planificado nunca es laborable; sin horario ni planificación, de lunes a viernes sí.
            'laborable' => $dia !== null || (!$p && !$hid && !$u['horario_id'] && !isset($fest[$f]) && date('N', strtotime($f)) < 6),
        ];
    }
    return $out;
}

// Segundos de los tramos que caen en horario nocturno (hora de Madrid). ET art. 36: 22:00–6:00; el convenio puede ampliarlo.
function segundos_nocturnos(array $tramos, int $desde_h = 22, int $hasta_h = 6): int
{
    $n = 0;
    $z = new DateTimeZone(ZONA);
    foreach ($tramos as [$a, $b]) {
        $d = (new DateTime('@' . $a))->setTimezone($z)->modify('-1 day')->setTime($desde_h, 0);
        while ($d->getTimestamp() < $b) {
            $ini = $d->getTimestamp();
            $fin = (clone $d)->modify('+1 day')->setTime($hasta_h, 0)->getTimestamp();
            $n += max(0, min($b, $fin) - max($a, $ini));
            $d->modify('+1 day');
        }
    }
    return $n;
}

// Quita de una jornada lo trabajado antes de que empiece su turno (fichar pronto no suma horas). $inicio = inicio del turno (segundos Unix).
function sin_antes_del_turno(array $j, int $inicio): array
{
    $tramos = [];
    $quitado = 0;
    foreach ($j['tramos'] as [$a, $b]) {
        if ($a < $inicio) {
            $quitado += min($b, $inicio) - $a;
            $a = $inicio;
        }
        if ($b > $a) $tramos[] = [$a, $b];
    }
    $j['tramos'] = $tramos;
    $j['trabajado'] -= $quitado;
    $j['antes_turno'] = $quitado;
    return $j;
}

// Resumen por día y total. Las diferencias (bolsa) solo cuentan días ya pasados.
function resumen(PDO $db, array $u, string $desde, string $hasta): array
{
    return memo("res|{$u['id']}|$desde|$hasta", fn() => resumen_calcular($db, $u, $desde, $hasta));
}

function resumen_calcular(PDO $db, array $u, string $desde, string $hasta): array
{
    $cal = calendario_teorico($db, $u, $desde, $hasta);
    $hoy = local(ahora(), 'Y-m-d');
    $dias = [];
    foreach ($cal as $f => $c) $dias[$f] = $c + ['trabajado' => 0, 'nocturno' => 0, 'jornadas' => []];
    $todos = fichajes_de($db, (int)$u['id'], a_utc("$desde -1 day"), a_utc("$hasta +2 day"));
    $r = reglas($db);
    foreach (con_pausa_auto(jornadas($todos), $u) as $j) {
        $f = local($j['entrada'], 'Y-m-d');
        if (!isset($dias[$f])) continue;
        // Sin horas extra preautorizadas (y sin horario flexible) no cuenta lo anterior al inicio del turno.
        if ($dias[$f]['entrada'] && !$dias[$f]['flexible'] && empty($u['extras_autorizadas'])) $j = sin_antes_del_turno($j, ts_local($f, $dias[$f]['entrada']));
        $dias[$f]['trabajado'] += $j['trabajado'];
        $dias[$f]['nocturno'] += segundos_nocturnos($j['tramos'], (int)$r['noche_desde_h'], (int)$r['noche_hasta_h']);
        $dias[$f]['jornadas'][] = $j;
    }
    $t = ['teorico' => 0, 'trabajado' => 0, 'extra' => 0, 'nocturno' => 0, 'festivo' => 0, 'diferencia' => 0, 'exceso' => 0];
    foreach ($dias as $f => &$d) {
        $teo = $d['minutos'] * 60;
        // No tiene que fichar: si ese día no fichó, su registro es su horario.
        if (!empty($u['sin_fichaje']) && !$d['jornadas'] && $f < $hoy) $d['trabajado'] = $teo;
        // Sin horas extra autorizadas (y sin horario flexible), cuenta solo su turno: lo de más (salida olvidada) queda como exceso.
        $d['exceso'] = 0;
        if ($teo > 0 && $d['trabajado'] > $teo && empty($u['extras_autorizadas']) && !$d['flexible']) {
            $d['nocturno'] = intdiv($d['nocturno'] * $teo, $d['trabajado']);
            $d['exceso'] = $d['trabajado'] - $teo;
            $d['trabajado'] = $teo;
        }
        $d['extra'] = max(0, $d['trabajado'] - $teo);
        $d['diferencia'] = $f < $hoy ? $d['trabajado'] - $teo : 0;
        $t['teorico'] += $teo;
        $t['trabajado'] += $d['trabajado'];
        $t['extra'] += $d['extra'];
        $t['exceso'] += $d['exceso'];
        $t['nocturno'] += $d['nocturno'];
        if ($d['festivo'] || !$d['laborable']) $t['festivo'] += $d['trabajado'];
        $t['diferencia'] += $d['diferencia'];
    }
    return ['dias' => $dias, 'total' => $t];
}

// Marca (y desmarca al resto) quién tiene las horas extra preautorizadas. Devuelve cuántas personas quedan marcadas.
function autorizar_extras(PDO $db, array $yo, array $ids): int
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $db->beginTransaction();
    try {
        // La cuenta protegida del dueño no la toca otro administrador: ni se marca ni se desmarca.
        $libres = array_filter(array_map('intval', $db->query('SELECT id FROM usuarios')->fetchAll(PDO::FETCH_COLUMN)), fn($i) => !protegida($db, $yo, $i));
        $db->exec('UPDATE usuarios SET extras_autorizadas = 0 WHERE id IN (' . (implode(',', $libres) ?: '0') . ')');
        $ids = array_values(array_intersect($ids, $libres));
        if ($ids) consulta($db, 'UPDATE usuarios SET extras_autorizadas = 1 WHERE activo = 1 AND rol <> \'inspeccion\' AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    auditar($db, (int)$yo['id'], 'extras_autorizadas', 'ids=' . implode(',', $ids));
    return (int)$db->query('SELECT COUNT(*) FROM usuarios WHERE extras_autorizadas = 1')->fetchColumn();
}

// Bolsa de horas en segundos: días pasados desde el alta + ajustes manuales.
function saldo_bolsa(PDO $db, array $u): int
{
    // Siempre desde el alta: una corrección o ausencia de un mes pasado tiene que cambiar el saldo.
    $ayer = local(gmdate('Y-m-d H:i:s', time() - 86400), 'Y-m-d');
    $alta = local($u['alta_utc'], 'Y-m-d');
    $dif = $alta <= $ayer ? resumen($db, $u, $alta, $ayer)['total']['diferencia'] : 0;
    return $dif + 60 * (int)consulta($db, 'SELECT COALESCE(SUM(minutos), 0) FROM ajustes_saldo WHERE usuario_id = ?', [$u['id']])->fetchColumn();
}

// Signo incluido: -1:30, +2:05.
function horas_signo(int $s): string
{
    return ($s < 0 ? '-' : '+') . horas(abs($s));
}

// Festivos desde un archivo: calendario .ics (Google, Outlook…) o CSV/Excel con "fecha;nombre"
// (fecha dd/mm/aaaa o aaaa-mm-dd). Devuelve [[fecha Y-m-d, nombre], …].
function leer_festivos(string $txt): array
{
    $out = [];
    $txt = preg_replace("/\r?\n[ \t]/", '', str_replace("\xEF\xBB\xBF", '', $txt)); // ICS: líneas partidas
    if (str_contains($txt, 'BEGIN:VEVENT')) {
        preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $txt, $ev);
        foreach ($ev[1] as $e) {
            if (!preg_match('/^DTSTART[^:\n]*:(\d{8})/m', $e, $d)) continue;
            $nombre = preg_match('/^SUMMARY[^:\n]*:(.*)$/m', $e, $s) ? trim(str_replace(['\\,', '\\;', '\\n'], [',', ';', ' '], $s[1])) : 'Festivo';
            $ini = DateTime::createFromFormat('!Ymd', $d[1]);
            $fin = preg_match('/^DTEND[^:\n]*:(\d{8})/m', $e, $h) ? DateTime::createFromFormat('!Ymd', $h[1]) : (clone $ini)->modify('+1 day');
            for ($f = clone $ini; $f < $fin && count($out) < 1000; $f->modify('+1 day')) $out[] = [$f->format('Y-m-d'), mb_substr($nombre, 0, 100)];
        }
        return $out;
    }
    foreach (preg_split('/\r?\n/', $txt) as $linea) {
        $c = str_getcsv($linea, str_contains($linea, ';') ? ';' : ',');
        $f = trim($c[0] ?? '');
        $fecha = preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $f, $m) ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1])
            : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) ? $f : null);
        if ($fecha && checkdate((int)substr($fecha, 5, 2), (int)substr($fecha, 8, 2), (int)substr($fecha, 0, 4))) {
            $out[] = [$fecha, mb_substr(trim($c[1] ?? '') ?: 'Festivo', 0, 100)];
        }
    }
    return $out;
}
