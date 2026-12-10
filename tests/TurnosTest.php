<?php

class TurnosTest extends Base
{
    public function testCargaTurnosConLetraYDepartamento(): void
    {
        $s = uniqid();
        [$c, $a] = guardar_turnos($this->db, [["MAÑANA $s", 'm', '#f59e0b', '07:00', '15:00', '8:00', "AUX $s"], ["NOCHE $s", 'N', '#6d28d9', '23:00', '07:00', '8:00', "AUX $s"]]);
        $this->assertSame([2, 0], [$c, $a]);
        $h = array_values(array_filter(horarios($this->db), fn($x) => $x['nombre'] === "MAÑANA $s"))[0];
        $this->assertSame(['M', '#f59e0b'], [$h['abreviatura'], $h['color']]);
        $this->assertCount(5, $h['dias'], 'habitual de lunes a viernes');
        $this->assertSame(['07:00:00', '15:00:00', 480], [$h['dias'][3]['entrada'], $h['dias'][3]['salida'], (int)$h['dias'][3]['minutos']]);
        $this->assertSame("AUX $s", consulta($this->db, 'SELECT nombre FROM departamentos WHERE id = ?', [$h['departamento_id']])->fetchColumn());
        // Otra vez con otra hora: actualiza, no duplica.
        $this->assertSame([0, 1], guardar_turnos($this->db, [["mañana $s", 'M', '#f59e0b', '06:00', '14:00', '8:00', "AUX $s"]]));
        $this->assertSame('06:00:00', horarios($this->db)[$h['id']]['dias'][1]['entrada']);
        $this->assertSame(1, (int)consulta($this->db, 'SELECT COUNT(*) FROM departamentos WHERE nombre = ?', ["AUX $s"])->fetchColumn());
    }

    public function testHorasMalEscritasNoGuardanNada(): void
    {
        $s = uniqid();
        try {
            guardar_turnos($this->db, [["A $s", 'A', '', '07:00', '15:00', '8:00', ''], ["B $s", 'B', '', '07:00', '15:00', 'ocho', '']]);
            $this->fail('debía fallar');
        } catch (DomainException) {
        }
        $this->assertSame(0, (int)consulta($this->db, 'SELECT COUNT(*) FROM horarios WHERE nombre = ?', ["A $s"])->fetchColumn());
    }

    public function testCeldaDelCalendario(): void
    {
        $s = uniqid();
        guardar_turnos($this->db, [["TARDE $s", 'T', '#3b82f6', '15:00', '23:00', '8:00', '']]);
        $hid = (int)consulta($this->db, 'SELECT id FROM horarios WHERE nombre = ?', ["TARDE $s"])->fetchColumn();
        $u = $this->usuario(['horario_id' => $hid]);
        consulta($this->db, "INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, '2030-01-08', NULL)", [$u['id']]);
        $cal = calendario_teorico($this->db, $u, '2030-01-07', '2030-01-08');
        $h = horarios($this->db);
        $this->assertSame(['T', '#3b82f6'], array_slice(celda_turno($cal['2030-01-07'], $h, true), 0, 2));
        $this->assertSame('D', celda_turno($cal['2030-01-08'], $h, true)[0], 'libre planificado = descanso');
    }

    public function testMensajeDeAvisoPersonalizado(): void
    {
        $this->assertStringContainsString('aún no has fichado', texto_aviso($this->db, 'sin_entrada', ['nombre' => 'Ana', 'fecha' => '', 'hora' => '07:00', 'turno' => 'M', 'fichado' => '']));
        consulta($this->db, 'REPLACE INTO ajustes VALUES (?, ?)', ['plantillas_aviso', json_encode(['sin_entrada' => 'Ojo {nombre}: tu turno {turno} era a las {hora}.'])]);
        $this->assertSame('Ojo Ana: tu turno M era a las 07:00.', texto_aviso($this->db, 'sin_entrada', ['nombre' => 'Ana', 'fecha' => '', 'hora' => '07:00', 'turno' => 'M', 'fichado' => '']));
        // El cron usa el mensaje guardado.
        $u = $this->usuario(['horario_id' => $this->horario([1, 2, 3, 4, 5], '07:00', '15:00')]);
        revisar_avisos($this->db, a_utc('2030-01-07 08:00:00'));
        $txt = consulta($this->db, "SELECT texto FROM avisos WHERE usuario_id = ? AND clave = 'sin_entrada:2030-01-07'", [$u['id']])->fetchColumn();
        $this->assertStringStartsWith('Ojo Prueba: tu turno', $txt);
        $this->db->exec("DELETE FROM ajustes WHERE clave = 'plantillas_aviso'");
    }

    public function testQuienLlegaAsuHoraNoSaleComoRetrasoNiSeAvisaAntesDeTiempo(): void
    {
        $u = $this->usuario(['horario_id' => $this->horario([1, 2, 3, 4, 5], '07:00', '15:00')]);
        // A las 07:20 de Madrid aún no toca el aviso de «no has fichado» (es a los 30 minutos).
        revisar_avisos($this->db, a_utc('2030-01-07 07:20:00'));
        $this->assertFalse(consulta($this->db, "SELECT 1 FROM avisos WHERE usuario_id = ? AND clave = 'sin_entrada:2030-01-07'", [$u['id']])->fetchColumn());
        // Ficha a las 07:02 (dentro del margen): no es un retraso.
        $this->fichar($u, 'entrada', '2030-01-08 07:02:00');
        revisar_avisos($this->db, a_utc('2030-01-08 09:00:00'));
        $this->assertFalse(consulta($this->db, "SELECT 1 FROM avisos WHERE clave = ?", ["retraso:{$u['id']}:2030-01-08"])->fetchColumn());
    }

    public function testTurnoPartidoConExcepcionDeHorasPeroSinSaltarseLosDescansos(): void
    {
        $partido = $this->horario([1, 2, 3, 4, 5, 6, 7], '09:00', '21:00', 600);
        $manana = $this->horario([1, 2, 3, 4, 5, 6, 7], '07:00', '15:00', 480);
        $u = $this->usuario();
        consulta($this->db, 'INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, ?, ?)', [$u['id'], '2099-03-02', $partido]);
        $r = ['superar_jornada_con_acuerdo' => 0] + reglas($this->db);
        $regla = fn() => array_values(array_filter(comprobar_plan($this->db, $u, '2099-03-02', '2099-03-02', $r), fn($m) => $m[1] === 'jornada_max_diaria_h'));
        $this->assertSame('bloqueo', $regla()[0][3], 'sin excepción, 10 h bloquean');
        consulta($this->db, 'UPDATE horarios SET excepcion_jornada = 1 WHERE id = ?', [$partido]);
        $this->assertSame('aviso', $regla()[0][3], 'con excepción solo avisa');
        // El descanso de 12 h se sigue exigiendo: sale a las 21:00 y entraría a las 07:00.
        consulta($this->db, 'INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, ?, ?)', [$u['id'], '2099-03-03', $manana]);
        $this->assertContains('descanso_entre_jornadas_h', array_column(bloqueos(comprobar_plan($this->db, $u, '2099-03-02', '2099-03-03', $r)), 1));
    }

    public function testCambiarUnDiaConElConvenio(): void
    {
        $s = uniqid();
        guardar_turnos($this->db, [["NOCHE $s", 'N', '#6d28d9', '23:00', '07:00', '8:00', ''], ["MAÑANA $s", 'M', '#f59e0b', '07:00', '15:00', '8:00', '']]);
        $ids = consulta($this->db, 'SELECT nombre, id FROM horarios WHERE nombre IN (?, ?)', ["NOCHE $s", "MAÑANA $s"])->fetchAll(PDO::FETCH_KEY_PAIR);
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario(['horario_id' => $ids["MAÑANA $s"]]);
        // Miércoles noche con jueves de mañana habitual: 0 h de descanso → bloquea.
        try {
            cambiar_dia($this->db, $admin, $u, '2030-01-09', (string)$ids["NOCHE $s"]);
            $this->fail('debía bloquear');
        } catch (DomainException $e) {
            $this->assertStringContainsString('descanso', $e->getMessage());
        }
        $this->assertFalse(consulta($this->db, "SELECT 1 FROM planificacion WHERE usuario_id = ? AND fecha = '2030-01-09'", [$u['id']])->fetchColumn(), 'no se guardó');
        cambiar_dia($this->db, $admin, $u, '2030-01-10', 'L');
        cambiar_dia($this->db, $admin, $u, '2030-01-09', (string)$ids["NOCHE $s"]);
        $this->assertSame('N', celda_turno(calendario_teorico($this->db, $u, '2030-01-09', '2030-01-09')['2030-01-09'], horarios($this->db), true)[0]);
        $this->assertSame('D', celda_turno(calendario_teorico($this->db, $u, '2030-01-10', '2030-01-10')['2030-01-10'], horarios($this->db), true)[0]);
        cambiar_dia($this->db, $admin, $u, '2030-01-07', 'L');
        cambiar_dia($this->db, $admin, $u, '2030-01-07', '');
        $this->assertFalse(consulta($this->db, "SELECT 1 FROM planificacion WHERE usuario_id = ? AND fecha = '2030-01-07'", [$u['id']])->fetchColumn(), 'habitual = sin planificación');
    }

    public function testMismoTurnoVariosDiasSeguidos(): void
    {
        $s = uniqid();
        guardar_turnos($this->db, [["NOCHE $s", 'N', '#6d28d9', '23:00', '07:00', '8:00', ''], ["TARDE $s", 'T', '#f59e0b', '15:00', '23:00', '8:00', '']]);
        $ids = consulta($this->db, 'SELECT nombre, id FROM horarios WHERE nombre IN (?, ?)', ["NOCHE $s", "TARDE $s"])->fetchAll(PDO::FETCH_KEY_PAIR);
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        [$hechas, , $error] = cambiar_dias($this->db, $admin, $u, '2030-01-01', '2030-01-05', (string)$ids["TARDE $s"]);
        $this->assertSame(['2030-01-01', '2030-01-02', '2030-01-03', '2030-01-04', '2030-01-05'], $hechas);
        $this->assertNull($error);
        $this->assertSame(5, (int)consulta($this->db, "SELECT COUNT(*) FROM planificacion WHERE usuario_id = ? AND fecha BETWEEN '2030-01-01' AND '2030-01-05' AND horario_id = ?", [$u['id'], $ids["TARDE $s"]])->fetchColumn());
        // Otro rango con otro turno: se guardan los tres días.
        [$hechas, , $error] = cambiar_dias($this->db, $admin, $u, '2030-01-06', '2030-01-08', (string)$ids["NOCHE $s"]);
        $this->assertCount(3, $hechas);
        $this->assertNull($error);
        foreach ([['2030-01-01', '2030-06-30'], ['2030-01-01', '9999-99-99'], ['2030-02-30', '2030-03-02'], ['2030-01-05', '2030-01-01']] as [$a, $b]) {
            try {
                cambiar_dias($this->db, $admin, $u, $a, $b, 'L');
                $this->fail("debía rechazar $a–$b");
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testOpcionesPrimeroSuDepartamento(): void
    {
        $h = [1 => ['activo' => 1, 'abreviatura' => 'M', 'nombre' => 'AUX M', 'departamento_id' => 5, 'flexible' => 0, 'dias' => [1 => ['entrada' => '07:00:00', 'salida' => '15:00:00']]],
            2 => ['activo' => 1, 'abreviatura' => 'M', 'nombre' => 'LIMP M', 'departamento_id' => 6, 'flexible' => 0, 'dias' => []],
            3 => ['activo' => 0, 'abreviatura' => '', 'nombre' => 'Viejo', 'departamento_id' => null, 'flexible' => 0, 'dias' => []]];
        $this->assertSame(['Su departamento' => [1 => 'M · AUX M (07:00–15:00)'], 'Otros turnos' => [2 => 'M · LIMP M']], opciones_turno($h, ['departamento_id' => 5]));
        $this->assertSame(['Turnos' => [1 => 'M · AUX M (07:00–15:00)', 2 => 'M · LIMP M']], opciones_turno($h, ['departamento_id' => null]));
    }

    public function testUnIncumplimientoHeredadoNoBloqueaElDia(): void
    {
        $s = uniqid();
        guardar_turnos($this->db, [["T $s", 'T', '#3b82f6', '15:00', '23:00', '8:00', ''], ["M $s", 'M', '#f59e0b', '07:00', '15:00', '8:00', ''], ["N $s", 'N', '#6d28d9', '23:00', '07:00', '8:00', '']]);
        $id = consulta($this->db, 'SELECT nombre, id FROM horarios WHERE nombre IN (?, ?, ?)', ["T $s", "M $s", "N $s"])->fetchAll(PDO::FETCH_KEY_PAIR);
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        // Como un cuadrante importado: tarde el lunes y mañana el martes (8 h de descanso).
        consulta($this->db, "REPLACE INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, '2030-01-07', ?), (?, '2030-01-08', ?)", [$u['id'], $id["T $s"], $u['id'], $id["M $s"]]);
        $this->assertNotEmpty(array_filter(comprobar_plan($this->db, $u, '2030-01-08', '2030-01-08'), fn($m) => $m[3] === 'bloqueo'));
        // El miércoles se puede tocar aunque el martes ya incumpla.
        cambiar_dia($this->db, $admin, $u, '2030-01-09', (string)$id["T $s"]);
        // Y el propio martes se puede arreglar poniéndolo de tarde.
        cambiar_dia($this->db, $admin, $u, '2030-01-08', (string)$id["T $s"]);
        $this->assertSame([], array_filter(comprobar_plan($this->db, $u, '2030-01-07', '2030-01-09'), fn($m) => $m[3] === 'bloqueo'));
        // Un cambio que crea un incumplimiento nuevo sí se impide: noche el miércoles y mañana el jueves.
        cambiar_dia($this->db, $admin, $u, '2030-01-09', (string)$id["N $s"]);
        $this->expectException(DomainException::class);
        cambiar_dia($this->db, $admin, $u, '2030-01-10', (string)$id["M $s"]);
    }

    public function testPartidoGuardaPausa_YDepartamentoEnBlancoSeConserva(): void
    {
        $s = uniqid();
        guardar_turnos($this->db, [["PARTIDO $s", 'P', '#0d9488', '07:30', '20:00', '10:45', "COORD $s", 105]]);
        $h = array_values(array_filter(horarios($this->db), fn($x) => $x['nombre'] === "PARTIDO $s"))[0];
        $this->assertSame(105, (int)$h['pausa_min']);
        $this->assertSame(645, (int)$h['dias'][1]['minutos']);
        // Se vuelve a cargar sin departamento ni pausa: se conservan los de antes.
        guardar_turnos($this->db, [["partido $s", 'P', '#0d9488', '07:30', '20:00', '10:45', '']]);
        $h2 = horarios($this->db)[$h['id']];
        $this->assertSame([105, (int)$h['departamento_id']], [(int)$h2['pausa_min'], (int)$h2['departamento_id']]);
    }

    public function testSustituirQuitaElPlanificadoYDesactivaTurnosSinUso(): void
    {
        $s = uniqid();
        $viejo = $this->horario();                                       // turno antiguo sin uso
        $this->db->prepare('UPDATE horarios SET nombre = ? WHERE id = ?')->execute(["VIEJO $s", $viejo]);
        $enUso = $this->horario();
        $a = $this->usuario(['horario_id' => $enUso]);                   // este lo usa una persona: no se toca
        $this->db->prepare('REPLACE INTO planificacion (usuario_id, fecha, horario_id) VALUES (?, ?, ?)')->execute([$a['id'], '2099-03-02', $enUso]);
        $r = ['asig' => [mb_strtolower($a['email']) => ['2099-03-01' => ['libre'], '2099-03-05' => ['libre']]]];
        $this->assertSame(1, sustituir_previo($this->db, $r, '2026-12-09'));
        $this->assertSame(0, (int)consulta($this->db, 'SELECT COUNT(*) FROM planificacion WHERE usuario_id = ?', [$a['id']])->fetchColumn());
        desactivar_turnos_sin_uso($this->db, [], '2026-12-09');
        $act = fn(int $id) => (int)consulta($this->db, 'SELECT activo FROM horarios WHERE id = ?', [$id])->fetchColumn();
        $this->assertSame([0, 1], [$act($viejo), $act($enUso)]);
    }

    public function testAdministracionPoneAusenciaYFestivoDesdeElCalendario(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        $tipo = (int)consulta($this->db, "SELECT id FROM tipos_ausencia WHERE nombre = 'Baja por IT'")->fetchColumn();
        [$hechas, , $error] = marcar_dias($this->db, $admin, $u, "A$tipo", '2031-01-01', '2031-01-31');
        $this->assertCount(31, $hechas);
        $this->assertNull($error);
        $c = calendario_teorico($this->db, $u, '2031-01-15', '2031-01-15')['2031-01-15'];
        $this->assertSame('Baja por IT', $c['ausencia']['tipo']);
        // Ya tiene una ausencia esos días: no se pisa.
        $this->expectException(DomainException::class);
        marcar_dias($this->db, $admin, $u, "A$tipo", '2031-01-10', '2031-01-12');
    }

    public function testFestivoDesdeElCalendarioYSoloAdministracion(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        marcar_dias($this->db, $admin, $u, 'F', '2031-02-03', '2031-02-04');
        marcar_dias($this->db, $admin, $u, 'F', '2031-02-04', '2031-02-04'); // repetir no duplica
        $this->assertSame(2, (int)consulta($this->db, "SELECT COUNT(*) FROM festivos WHERE fecha IN ('2031-02-03','2031-02-04') AND centro_id <=> ?", [$u['centro_id']])->fetchColumn());
        $resp = $this->usuario(['rol' => 'responsable']);
        $this->expectException(DomainException::class);
        marcar_dias($this->db, $resp, $u, 'F', '2031-02-05', '2031-02-05');
    }
}
