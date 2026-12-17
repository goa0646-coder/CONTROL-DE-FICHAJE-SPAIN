<?php
// Turnos de la residencia (plantilla editable) y mensajes de aviso por email personalizables.

// [nombre, letra, color, entrada, salida, horas, departamento]. Mañana y limpieza: según los fichajes de la residencia;
// tarde, noche y partido: horario habitual de residencias. Se revisan en pantalla antes de crearlos.
const TURNOS_RESIDENCIA = [
    ['AUXILIAR MAÑANA', 'M', '#f59e0b', '07:00', '15:00', '8:00', 'AUXILIAR / GEROCULTOR'],
    ['AUXILIAR TARDE', 'T', '#3b82f6', '15:00', '23:00', '8:00', 'AUXILIAR / GEROCULTOR'],
    ['AUXILIAR NOCHE', 'N', '#6d28d9', '23:00', '07:00', '8:00', 'AUXILIAR / GEROCULTOR'],
    ['COORDINACIÓN PARTIDO', 'P', '#0d9488', '09:00', '19:00', '8:00', 'COORDINACIÓN /AUXILIAR'],
    ['LIMPIEZA MAÑANA', 'M', '#f59e0b', '08:00', '15:30', '7:30', 'LIMPIEZA'],
    ['LIMPIEZA TARDE', 'T', '#3b82f6', '15:00', '21:30', '6:30', 'LIMPIEZA'],
];

// Crea o actualiza los turnos (por nombre). Como horario habitual valen de lunes a viernes; en Planificación
// se pueden poner cualquier día (fines de semana, rotaciones) y los descansos.
// $filas: [[nombre, letra, color, entrada, salida, horas, departamento, pausa (min, opcional)], …]. Devuelve [creados, actualizados].
function guardar_turnos(PDO $db, array $filas): array
{
    $hors = $deps = [];
    foreach ($db->query('SELECT id, nombre FROM horarios') as $h) $hors[normalizar($h['nombre'])] = (int)$h['id'];
    foreach ($db->query('SELECT id, nombre FROM departamentos') as $d) $deps[normalizar($d['nombre'])] = (int)$d['id'];
    $min = function (string $t): int {
        if (!preg_match('/^(\d{1,2}):([0-5]\d)$/', trim($t), $m)) throw new DomainException("Horas no válidas: $t");
        return $m[1] * 60 + $m[2];
    };
    $res = [0, 0];
    $db->beginTransaction();
    try {
        foreach ($filas as $fila) {
            [$nombre, $letra, $color, $e, $s, $horas, $dep] = $fila;
            $pausa = $fila[7] ?? null;   // minutos de pausa sin trabajar (partido); null = no tocar
            $nombre = trim($nombre);
            if ($nombre === '') continue;
            if (!preg_match('/^\d{2}:\d{2}$/', $e) || !preg_match('/^\d{2}:\d{2}$/', $s)) throw new DomainException("Pon entrada y salida en $nombre.");
            $did = null;
            if (trim($dep) !== '') {
                $did = $deps[normalizar($dep)] ?? null;
                if (!$did) {
                    consulta($db, 'INSERT INTO departamentos (nombre) VALUES (?)', [mb_substr(trim($dep), 0, 100)]);
                    $did = $deps[normalizar($dep)] = (int)$db->lastInsertId();
                }
            }
            $datos = [mb_substr(mb_strtoupper(trim($letra)), 0, 3), preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : color_turno($nombre, $e), $did];
            if ($id = $hors[normalizar($nombre)] ?? null) {
                // Departamento en blanco = se conserva el que ya tenía
                consulta($db, 'UPDATE horarios SET abreviatura = ?, color = ?, departamento_id = COALESCE(?, departamento_id), flexible = 0, activo = 1 WHERE id = ?', [...$datos, $id]);
                $res[1]++;
            } else {
                consulta($db, 'INSERT INTO horarios (nombre, flexible, margen_min, activo, abreviatura, color, departamento_id) VALUES (?, 0, 10, 1, ?, ?, ?)', [mb_substr($nombre, 0, 80), ...$datos]);
                $id = $hors[normalizar($nombre)] = (int)$db->lastInsertId();
                $res[0]++;
            }
            if ($pausa !== null) consulta($db, 'UPDATE horarios SET pausa_min = ? WHERE id = ?', [max(0, min(600, (int)$pausa)), $id]);
            consulta($db, 'DELETE FROM horario_dias WHERE horario_id = ?', [$id]);
            for ($d = 1; $d <= 5; $d++) consulta($db, 'INSERT INTO horario_dias (horario_id, dia, entrada, salida, minutos) VALUES (?, ?, ?, ?, ?)', [$id, $d, "$e:00", "$s:00", $min($horas)]);
        }
        $db->commit();
    } catch (Throwable $t) {
        $db->rollBack();
        throw $t;
    }
    return $res;
}

// Lo que se pinta en una celda del calendario: [texto, color de fondo, título].
function celda_turno(array $c, array $hors, bool $detalle): array
{
    if ($c['ausencia']) {
        $ini = ($c['ausencia']['abrev'] ?? '') ?: implode('', array_map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_filter(explode(' ', $c['ausencia']['tipo']), fn($w) => mb_strlen($w) > 3 || $w === 'IT')));
        // Con el turno que tenía debajo: «M·V», y al pasar o pulsar «AUXILIAR MAÑANA (Vacaciones)».
        $h = !empty($c['horario_id']) ? ($hors[$c['horario_id']] ?? null) : null;
        $base = $h ? ($h['abreviatura'] !== '' ? $h['abreviatura'] : '') : '';
        // Con el turno teórico (el que tocaba) y sus horas, sin horas efectivas de trabajo.
        $teo = (int)($c['turno_teorico'] ?? 0);
        $titulo = ($h ? $h['nombre'] . ($c['entrada'] && !$c['flexible'] ? ' ' . franjas($c) : '') . ' ' : '') . '(' . $c['ausencia']['tipo'] . ')'
            . ($teo ? ' · turno teórico ' . horas($teo * 60) . ', 0 h efectivas' : '');
        return $detalle ? [($base !== '' ? "{$base}·" : '') . $ini, $c['ausencia']['color'], $titulo] : ['·', '#6b7280', 'Ausente'];
    }
    if ($c['festivo'] && !$c['turno']) return ['F', '', $c['festivo']];
    $h = $c['horario_id'] ? ($hors[$c['horario_id']] ?? null) : null;
    if (!$c['turno']) return [$c['laborable'] ? '' : 'D', '', $c['laborable'] ? '' : 'Descanso'];
    $titulo = ($c['horario'] ?? '') . ($c['entrada'] && !$c['flexible'] ? ' ' . franjas($c) : '');
    if ($h && $h['abreviatura'] !== '') return [$h['abreviatura'], $h['color'], $titulo];
    return [rtrim(rtrim(number_format($c['turno'] / 60, 1, ',', ''), '0'), ','), '', $titulo];
}

// ---------- Mensajes de aviso ----------

const PLANTILLAS_AVISO = [
    'sin_entrada' => ['A la persona, si no ha fichado la entrada a tiempo',
        "Hola {nombre}:\n\nHoy {fecha} tu turno ({turno}) empezaba a las {hora} y aún no has fichado la entrada.\nSi ya estás trabajando, ficha ahora desde INDA. Si no vas a venir, avisa a tu responsable cuanto antes."],
    'retraso' => ['Al responsable, si alguien ficha tarde',
        "{nombre} ha fichado la entrada a las {fichado} (su turno {turno} empezaba a las {hora})."],
    'recordar_salida' => ['A la persona, cuando termina su turno y sigue sin fichar la salida',
        "Hola {nombre}:\n\nTu turno ({turno}) terminaba a las {hora}. Ficha la salida en INDA: si no, se cerrará sola dentro de unos minutos."],
    'cierre_auto' => ['A la persona, cuando INDA le cierra la jornada',
        "Hola {nombre}:\n\nNo fichaste la salida. INDA ha cerrado tu jornada a las {fichado} (tu turno {turno} terminaba a las {hora}).\nSi seguiste trabajando, pide una corrección en INDA con la hora real."],
    'sin_salida' => ['A la persona, si se le olvida fichar la salida',
        "Hola {nombre}:\n\nTu jornada sigue abierta desde las {fichado} del {fecha}. ¿Olvidaste fichar la salida?\nSi fue un despiste, ficha ahora o pide una corrección en INDA."],
];

function plantilla_aviso(PDO $db, string $clave): string
{
    $guardadas = json_decode(ajuste($db, 'plantillas_aviso') ?? '[]', true) ?: [];
    return trim($guardadas[$clave] ?? '') !== '' ? $guardadas[$clave] : PLANTILLAS_AVISO[$clave][1];
}

// Sustituye {nombre}, {fecha}, {hora}, {turno}, {fichado}.
function texto_aviso(PDO $db, string $clave, array $v): string
{
    return strtr(plantilla_aviso($db, $clave), array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($v)), array_values($v)));
}

// Minutos tras la hora de salida para cerrar la jornada sola (0 = no se cierra). Por defecto, 30.
function minutos_cierre(PDO $db): int
{
    $v = consulta($db, "SELECT valor FROM ajustes WHERE clave = 'cierre_auto_min'")->fetchColumn(); // ajuste() trata «0» como vacío
    return $v === false ? 30 : max(0, (int)$v);
}

// Cron: al acabar el turno, recordatorio; pasados los minutos de cierre (30), salida automática con la hora de fin del turno
// + 1 minuto y correo a la persona. A administración se le avisa a la hora del fin del turno (avisar_olvidos).
// La salida queda marcada como automática (origen) y con la hora real de registro (creado_utc), y se puede corregir.
// Olvidos de hoy: [['salida'|'entrada', persona, hora del turno, desde (Unix)], …]. Salida: cerrada automáticamente;
// entrada: turno empezado sin fichar. Para la pantalla principal y el aviso a administración.
function olvidos_fichaje(PDO $db, array $personas, ?string $ahora = null): array
{
    $ahora ??= ahora();
    $t = strtotime("$ahora UTC");
    $hoy = local($ahora, 'Y-m-d');
    $out = [];
    $ids = array_column($personas, null, 'id');
    foreach (consulta($db, "SELECT usuario_id, momento_utc FROM fichajes f WHERE origen = 'automatico' AND tipo = 'salida' AND momento_utc >= ? AND " . NO_ANULADO, [a_utc("$hoy 00:00:00")]) as $r) {
        if (isset($ids[$r['usuario_id']])) $out[] = ['salida', $ids[$r['usuario_id']], local($r['momento_utc'], 'H:i'), strtotime($r['momento_utc'] . ' UTC') - 60];
    }
    foreach ($personas as $p) {
        if (!empty($p['sin_fichaje']) || !empty($p['fichaje_auto'])) continue;
        $c = calendario_teorico($db, $p, $hoy, $hoy)[$hoy];
        if (!$c['turno'] || $c['ausencia'] || $c['flexible'] || !$c['entrada']) continue;
        $ini = ts_local($hoy, $c['entrada']);
        if ($t < $ini + 30 * 60) continue;
        $fichada = consulta($db, "SELECT 1 FROM fichajes f WHERE usuario_id = ? AND tipo = 'entrada' AND momento_utc >= ? AND " . NO_ANULADO, [$p['id'], gmdate('Y-m-d H:i:s', $ini - 4 * 3600)])->fetchColumn();
        if (!$fichada) $out[] = ['entrada', $p, substr($c['entrada'], 0, 5), $ini];
    }
    return $out;
}

// Cron: a la hora del inicio o del fin del turno, aviso a administración de las entradas y salidas olvidadas (una vez cada una).
function avisar_olvidos(PDO $db, ?string $ahora = null): int
{
    $ahora ??= ahora();
    $t = strtotime("$ahora UTC");
    $hoy = local($ahora, 'Y-m-d');
    $gente = $db->query("SELECT * FROM usuarios WHERE activo = 1 AND rol IN ('empleado','responsable','admin')")->fetchAll();
    $admins = array_map('intval', $db->query("SELECT id FROM usuarios WHERE rol = 'admin' AND activo = 1")->fetchAll(PDO::FETCH_COLUMN));
    $lineas = [];
    foreach (olvidos_fichaje($db, $gente, $ahora) as [$que, $p, $hora, $desde]) {
        if ($t < $desde + 3600) continue;
        $txt = nombre($p) . ($que === 'salida' ? " no fichó la salida: se cerró sola a las $hora." : " no ha fichado la entrada (su turno empezaba a las $hora).");
        $nuevo = false;
        foreach ($admins as $a) $nuevo = notificar($db, $a, "olvido:$que:{$p['id']}:$hoy", $txt, 'panel') || $nuevo;
        if ($nuevo) $lineas[] = $txt;
    }
    if ($lineas) avisar_administracion('INDA: ' . count($lineas) . ' fichajes olvidados hoy', implode("\n", $lineas) . "\n\n" . rtrim(config()['url'] ?? '', '/') . '/?p=panel');
    return count($lineas);
}

function cerrar_jornadas(PDO $db, ?string $ahora = null): int
{
    $margen = minutos_cierre($db);
    if (!$margen) return 0;
    $ahora ??= ahora();
    $t = strtotime("$ahora UTC");
    $n = 0;
    $lineas = [];
    foreach ($db->query("SELECT * FROM usuarios WHERE activo = 1 AND rol IN ('empleado','responsable','admin')")->fetchAll() as $u) {
        if (!empty($u['sin_fichaje']) || !empty($u['fichaje_auto']) || estado_actual($db, (int)$u['id']) === 'fuera') continue;
        $e = consulta($db, "SELECT id, momento_utc FROM fichajes f WHERE usuario_id = ? AND tipo = 'entrada' AND " . NO_ANULADO . ' ORDER BY momento_utc DESC, id DESC LIMIT 1', [$u['id']])->fetch();
        if (!$e) continue;
        $te = strtotime("{$e['momento_utc']} UTC");
        // El turno es el del día en que entró (o el del día anterior si es una noche que empezó ayer).
        $fin = null;
        foreach ([local($e['momento_utc'], 'Y-m-d'), date('Y-m-d', strtotime(local($e['momento_utc'], 'Y-m-d') . ' -1 day'))] as $dia) {
            $c = calendario_teorico($db, $u, $dia, $dia)[$dia];
            if ($c['flexible'] || !$c['entrada'] || !$c['salida'] || !$c['turno']) continue;
            $ini = ts_local($dia, $c['entrada']);
            $f = ts_local($dia, $c['salida']);
            if ($f <= $ini) $f += 86400;
            if ($te >= $ini - 4 * 3600 && $te < $f) { $fin = $f; break; } // entró para este turno
        }
        // Sin turno que cuadre (flexible, sin horario, entrada fuera de turno): se cierra a las 12 h de la entrada.
        $sin_turno = !$fin;
        if ($sin_turno) $fin = $te + 12 * 3600;
        // Turno de noche: puede seguir fichado hasta 10 h desde su entrada sin que se cierre solo (la salida automática se anota igualmente a la hora del turno + 1 min).
        $limite = !$sin_turno && ($c['salida'] ?? '') <= ($c['entrada'] ?? '') ? max($fin, $te + 10 * 3600) : $fin;
        if ($t < $limite) continue;
        $v = ['nombre' => $u['nombre'], 'fecha' => date('d/m', $fin), 'hora' => (new DateTime("@$fin"))->setTimezone(new DateTimeZone(ZONA))->format('H:i'), 'turno' => $sin_turno ? '' : ($c['horario'] ?? ''), 'fichado' => ''];
        if (!$sin_turno && $t < $limite + 60 * $margen) {
            $n += notificar($db, (int)$u['id'], "recordar_salida:{$e['id']}", texto_aviso($db, 'recordar_salida', $v), 'fichar');
            continue;
        }
        $ultimo = (int)strtotime(consulta($db, 'SELECT MAX(momento_utc) FROM fichajes WHERE usuario_id = ?', [$u['id']])->fetchColumn() . ' UTC');
        $momento = gmdate('Y-m-d H:i:s', max($fin + ($sin_turno ? 0 : 60), $ultimo + 1)); // como mucho, su jornada + 1 minuto (o 12 h sin turno)
        try {
            $id = registrar_fichaje($db, $u, 'salida', 'automatico', [], $momento);
        } catch (DomainException) {
            continue;
        }
        $v['fichado'] = local($momento, 'H:i');
        notificar($db, (int)$u['id'], "cierre_auto:$id", texto_aviso($db, 'cierre_auto', $v), 'correcciones');
        auditar($db, null, 'salida_automatica', "usuario={$u['id']} fichaje=$id");
        $n++;
    }
    return $n;
}

// Cambia el turno de una persona un día: '' = su horario habitual, 'L' = descanso, número = turno.
// Comprueba el convenio: si algo bloquea, no se guarda y lanza el motivo. Devuelve los avisos (no bloquean).
function cambiar_dia(PDO $db, array $yo, array $u, string $fecha, string $v, bool $avisar = true): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) throw new DomainException('Fecha no válida.');
    if ($v !== '' && $v !== 'L' && !isset(horarios($db)[(int)$v])) throw new DomainException('Turno no válido.');
    $hasta = date('Y-m-d', strtotime("$fecha +1 day")); // también el descanso hasta el día siguiente
    $clave = fn($m) => "$m[0]|$m[1]";
    // Solo bloquea lo que provoca este cambio: un incumplimiento que ya estaba (p. ej. de un cuadrante importado) no impide corregir el día.
    $antes = array_map($clave, array_filter(comprobar_plan($db, $u, $fecha, $hasta), fn($m) => $m[3] === 'bloqueo'));
    $db->beginTransaction();
    try {
        if ($v === '') consulta($db, 'DELETE FROM planificacion WHERE usuario_id = ? AND fecha = ?', [$u['id'], $fecha]);
        else consulta($db, 'REPLACE INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, ?, ?)', [$u['id'], $fecha, $v === 'L' ? null : (int)$v]);
        $mal = comprobar_plan($db, $u, $fecha, $hasta);
        $nuevos = array_values(array_filter($mal, fn($m) => $m[3] === 'bloqueo' && !in_array($clave($m), $antes, true)));
        if ($nuevos) throw new DomainException('No se puede: ' . $nuevos[0][2]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    if ($avisar) notificar($db, (int)$u['id'], 'horario:' . ahora() . ":{$u['id']}:$fecha", 'Tu turno del ' . date('d/m', strtotime($fecha)) . ' ha cambiado. Revísalo en el calendario.', 'calendario');
    auditar($db, (int)$yo['id'], 'planificacion', "usuario={$u['id']} fecha=$fecha valor=" . ($v === '' ? 'habitual' : $v));
    return array_column($mal, 2);
}

// Fechas reales (no 2030-02-31 ni 9999-99-99) y no más de $max días seguidos: el tope se mide sobre las fechas ya interpretadas.
function validar_rango(string $desde, string $hasta, int $max): void
{
    $d1 = DateTime::createFromFormat('!Y-m-d', $desde);
    $d2 = DateTime::createFromFormat('!Y-m-d', $hasta);
    if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $desde || $d2->format('Y-m-d') !== $hasta || $d2 < $d1) throw new DomainException('Fechas no válidas.');
    if ($d1->diff($d2)->days >= $max) throw new DomainException("Como máximo $max días seguidos.");
}

// Administración, desde el calendario: ausencia (IT, vacaciones, libre disposición, maternidad…) o festivo en varios días seguidos.
// $v = «A<tipo>» o «F». Devuelve [fechas guardadas, avisos, error].
function marcar_dias(PDO $db, array $yo, array $u, string $v, string $desde, string $hasta): array
{
    if ($yo['rol'] !== 'admin') throw new DomainException('Solo administración puede poner ausencias y festivos desde aquí.');
    validar_rango($desde, $hasta, 400);
    $dias = rango_fechas($desde, $hasta);
    if ($v === 'F') {
        $n = 0;
        foreach (array_slice($dias, 0, 62) as $f) {
            if (consulta($db, 'SELECT 1 FROM festivos WHERE fecha = ? AND centro_id <=> ?', [$f, $u['centro_id']])->fetchColumn()) continue;
            consulta($db, 'INSERT INTO festivos (centro_id, fecha, nombre) VALUES (?, ?, ?)', [$u['centro_id'], $f, 'Festivo']);
            $n++;
        }
        auditar($db, (int)$yo['id'], 'festivo_desde_calendario', "centro=" . ($u['centro_id'] ?? 'todos') . " $desde $hasta nuevos=$n");
        return [array_slice($dias, 0, 62), [], count($dias) > 62 ? 'Como máximo 62 días de festivo seguidos.' : null];
    }
    if (!preg_match('/^A(\d+)$/', $v, $m)) throw new DomainException('Opción no válida.');
    marcar_ausencia($db, $yo, $u, (int)$m[1], $desde, $hasta);
    return [$dias, [], null];
}

// Mismo turno varios días seguidos (máx. 62). Cada día pasa por las reglas del convenio; si uno no se puede, se para ahí.
// Devuelve [fechas guardadas, avisos, error o null]. Un solo aviso a la persona, no uno por día.
function cambiar_dias(PDO $db, array $yo, array $u, string $desde, string $hasta, string $v): array
{
    validar_rango($desde, $hasta, 62);
    $hechas = $avisos = [];
    $error = null;
    foreach (rango_fechas($desde, $hasta) as $f) {
        try {
            $avisos = array_merge($avisos, cambiar_dia($db, $yo, $u, $f, $v, false));
            $hechas[] = $f;
        } catch (DomainException $e) {
            $error = date('d/m', strtotime($f)) . ': ' . $e->getMessage();
            break;
        }
    }
    if ($hechas) notificar($db, (int)$u['id'], 'horario:' . ahora() . ":{$u['id']}:$desde", $desde === end($hechas) ? 'Tu turno del ' . date('d/m', strtotime($desde)) . ' ha cambiado. Revísalo en el calendario.'
        : 'Tus turnos del ' . date('d/m', strtotime($desde)) . ' al ' . date('d/m', strtotime(end($hechas))) . ' han cambiado. Revísalos en el calendario.', 'calendario');
    return [$hechas, array_values(array_unique($avisos)), $error];
}

// Opciones de turno para una persona: primero los de su departamento, luego el resto. [grupo => [id => texto]].
function opciones_turno(array $hors, array $u): array
{
    $suyos = $otros = [];
    foreach ($hors as $id => $h) {
        if (!$h['activo']) continue;
        $d1 = $h['dias'] ? reset($h['dias']) : null;
        $txt = ($h['abreviatura'] !== '' ? $h['abreviatura'] . ' · ' : '') . $h['nombre'] . ($d1 && $d1['entrada'] && !$h['flexible'] ? ' (' . substr($d1['entrada'], 0, 5) . '–' . substr($d1['salida'], 0, 5) . ')' : '');
        if ($h['departamento_id'] && $u['departamento_id'] && $h['departamento_id'] == $u['departamento_id']) $suyos[$id] = $txt;
        else $otros[$id] = $txt;
    }
    return array_filter(['Su departamento' => $suyos, $suyos ? 'Otros turnos' : 'Turnos' => $otros]);
}

// Calendario mensual de una persona (el de «Calendario» para la plantilla), con flechas de mes y la leyenda solo de los
// turnos que tiene ese mes. $pagina: a dónde llevan las flechas. $clic: los días de hoy en adelante se pueden tocar
// (data-fecha) para rellenar un formulario. $detalle false: sin el tipo de ausencia (calendario de un compañero).
function mes_trabajador(PDO $db, array $u, string $mes, string $pagina, bool $clic = false, bool $detalle = true, array $extra = []): string
{
    $desde = "$mes-01";
    $hasta = (new DateTime($desde))->modify('last day of this month')->format('Y-m-d');
    $hors = horarios($db);
    $hoy = local(ahora(), 'Y-m-d');
    $cal = calendario_teorico($db, $u, $desde, $hasta);
    $lim = limite_vision($db, function_exists('usuario_actual') ? usuario_actual() : null);
    $pend = [];
    if ($detalle) foreach (consulta($db, "SELECT desde, hasta FROM ausencias WHERE usuario_id = ? AND estado = 'pendiente' AND desde <= ? AND hasta >= ?", [$u['id'], $hasta, $desde]) as $a) {
        foreach (rango_fechas(max($desde, $a['desde']), min($hasta, $a['hasta'])) as $f) $pend[$f] = true;
    }
    $url = fn(string $m) => '?' . http_build_query(['p' => $pagina, 'mes' => $m] + $extra);
    $ant = (new DateTime($desde))->modify('-1 month')->format('Y-m');
    $sig = (new DateTime($desde))->modify('+1 month')->format('Y-m');
    $h = '<div class="mes-trabajador"' . ($clic ? ' data-mes-clic' : '') . '>' . ($pagina === '' ? '<p><strong class="mes-nombre">' . e(ucfirst(MESES[(int)substr($mes, 5)]) . ' ' . substr($mes, 0, 4)) . '</strong></p><div class="mes-personal">' : '<div class="filtros navegar-mes"><span class="mes-flechas"><a class="boton secundario" href="' . e($url($ant)) . '" aria-label="Mes anterior">‹</a>'
        . '<strong class="mes-nombre">' . e(ucfirst(MESES[(int)substr($mes, 5)]) . ' ' . substr($mes, 0, 4)) . '</strong>'
        . '<a class="boton secundario" href="' . e($url($sig)) . '" aria-label="Mes siguiente">›</a></span></div><div class="mes-personal">');
    foreach (['L', 'M', 'X', 'J', 'V', 'S', 'D'] as $d) $h .= '<span class="cab">' . $d . '</span>';
    $h .= str_repeat('<span class="vacio"></span>', (int)date('N', strtotime($desde)) - 1);
    $usados = [];
    foreach ($cal as $f => $c) {
        // Más allá del límite de visión: el día existe (se puede pedir una ausencia) pero sin turno.
        if (fecha_oculta($db, function_exists('usuario_actual') ? usuario_actual() : null, $f)) {
            $toca = $clic && $pagina === 'ausencias';
            $h .= '<div class="dia oculto' . ($toca ? ' tocable' : '') . '" title="Aún no publicado"' . ($toca ? ' data-fecha="' . $f . '" role="button" tabindex="0"' : '') . '><span class="num">' . (int)substr($f, 8) . '</span><b></b><small>Aún no publicado</small></div>';
            continue;
        }
        [$txt, $fondo, $titulo] = celda_turno($c, $hors, $detalle);
        if (!$c['ausencia'] && !empty($c['horario_id']) && $c['turno']) $usados[$c['horario_id']] = true;
        $p = !$c['ausencia'] && isset($pend[$f]);
        $toca = $clic && $f >= $hoy;
        $h .= '<div class="dia' . ($f === $hoy ? ' hoy' : '') . ($fondo ? ' con-turno' : '') . ($txt === 'D' ? ' libre' : '') . ($toca ? ' tocable' : '') . '"'
            . ($fondo ? ' style="--c:' . e($fondo) . '"' : '') . ' title="' . e($p ? 'Ausencia pendiente de aprobar' : $titulo) . '"'
            . ($toca ? ' data-fecha="' . $f . '" role="button" tabindex="0"' : '') . '>'
            . '<span class="num">' . (int)substr($f, 8) . '</span><b>' . e($p ? '?' : $txt) . '</b><small>'
            . ($c['turno'] && !$c['ausencia'] && $c['entrada'] && !$c['flexible'] ? substr($c['entrada'], 0, 5) . '–' . substr((string)$c['salida'], 0, 5)
                : ($c['ausencia'] ? ($detalle ? e($c['ausencia']['tipo']) : 'No disponible') : ($c['festivo'] ? e($c['festivo']) : ''))) . '</small></div>';
    }
    $h .= '</div>' . leyenda_turnos($hors, array_keys($usados)) . '</div>';
    return $h;
}

// Leyenda solo con los turnos que aparecen (y D/F siempre).
function leyenda_turnos(array $hors, array $ids): string
{
    $l = array_filter($hors, fn($x) => in_array($x['id'], $ids) && $x['abreviatura'] !== '');
    $h = '<p class="nota leyenda-turnos">';
    foreach ($l as $x) $h .= '<span class="letra-turno" style="background:' . e($x['color'] ?: '#6b7280') . '">' . e($x['abreviatura']) . '</span> ' . e($x['nombre']) . ' ';
    return $h . '<span class="letra-turno descanso">D</span> Descanso · F Festivo</p>';
}

// Borra el cuadrante de esas personas entre dos fechas (desde hoy en adelante): vuelven a su horario habitual. Devuelve cuántos días se han quitado.
function borrar_cuadrante(PDO $db, array $uids, string $desde, string $hasta): int
{
    $f = '/^\d{4}-\d{2}-\d{2}$/';
    if (!preg_match($f, $desde) || !preg_match($f, $hasta) || $hasta < $desde) throw new DomainException('Fechas no válidas.');
    if ($desde < local(ahora(), 'Y-m-d')) throw new DomainException('Solo se puede borrar desde hoy en adelante: lo pasado se queda como estaba.');
    $uids = array_values(array_unique(array_map('intval', $uids))) ?: throw new DomainException('Elige al menos una persona.');
    return consulta($db, 'DELETE FROM planificacion WHERE fecha BETWEEN ? AND ? AND usuario_id IN (' . implode(',', array_fill(0, count($uids), '?')) . ')', [$desde, $hasta, ...$uids])->rowCount();
}

const VISION_DIAS = [0 => 'Sin límite', 7 => '7 días (una semana)', 14 => '14 días', 30 => '30 días', 60 => '60 días', 120 => '120 días', 365 => '365 días'];

// Último día que un empleado puede ver de su planificación (o null si no hay límite o no es empleado).
// Cuenta los «días por delante» y también «ocultar desde» cuando no tiene fecha final (de ahí en adelante, oculto).
function limite_vision(PDO $db, ?array $quien): ?string
{
    if (!$quien || $quien['rol'] !== 'empleado') return null;
    $lim = null;
    if ($n = (int)ajuste($db, 'vision_dias')) $lim = date('Y-m-d', strtotime(local(ahora(), 'Y-m-d') . " +$n days"));
    [$d, $h] = [(string)ajuste($db, 'oculto_desde'), (string)ajuste($db, 'oculto_hasta')];
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $h === '') {
        $antes = date('Y-m-d', strtotime("$d -1 day"));
        $lim = $lim === null ? $antes : min($lim, $antes);
    }
    return $lim;
}

// ¿Esa fecha está oculta para este empleado? (más allá del límite, o dentro del tramo «ocultar desde … hasta …»)
function fecha_oculta(PDO $db, ?array $quien, string $f): bool
{
    if (!$quien || $quien['rol'] !== 'empleado') return false;
    $lim = limite_vision($db, $quien);
    if ($lim !== null && $f > $lim) return true;
    [$d, $h] = [(string)ajuste($db, 'oculto_desde'), (string)ajuste($db, 'oculto_hasta')];
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $f >= $d && ($h === '' || $f <= $h);
}
