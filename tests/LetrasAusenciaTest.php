<?php

class LetrasAusenciaTest extends Base
{
    private function tipo(string $nombre, string $letra = ''): int
    {
        $this->db->prepare('INSERT INTO tipos_ausencia (nombre, abreviatura) VALUES (?, ?)')->execute([$nombre . uniqid(), $letra]);
        return (int)$this->db->lastInsertId();
    }

    public function testLaMigracionPoneLetrasPropias(): void
    {
        $v = (int)$this->db->query("SELECT COUNT(*) FROM tipos_ausencia WHERE nombre = 'Vacaciones' AND abreviatura <> 'V'")->fetchColumn();
        $this->assertSame(0, $v, 'Vacaciones = V');
        $letras = array_filter($this->db->query("SELECT abreviatura FROM tipos_ausencia WHERE abreviatura <> ''")->fetchAll(PDO::FETCH_COLUMN));
        $this->assertSame(count($letras), count(array_unique($letras)), 'ninguna letra repetida');
    }

    public function testLetraRepetidaOReservadaSeRechaza(): void
    {
        $a = $this->tipo('Uno', 'ZQ');
        $b = $this->tipo('Dos');
        $this->db->prepare("INSERT INTO horarios (nombre, flexible, margen_min, abreviatura) VALUES ('TURNOZ', 0, 10, 'ZT')")->execute();
        letra_ausencia_libre($this->db, 'ZQ', $a); // la suya: vale
        letra_ausencia_libre($this->db, '', $b);
        foreach ([['zq', $b, 'ya es de'], ['ZT', $b, 'del turno'], ['F', $b, 'reservada'], ['d', $b, 'reservada']] as [$l, $id, $msg]) {
            try {
                letra_ausencia_libre($this->db, $l, $id);
                $this->fail("debía rechazar $l");
            } catch (DomainException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
    }

    public function testElCalendarioYElExcelUsanLaLetra(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $t = $this->tipo('Baja rara', 'BQ');
        $u = $this->usuario();
        consulta($this->db, "INSERT INTO ausencias (usuario_id, tipo_id, desde, hasta, estado, pedida_utc, pedida_por) VALUES (?, ?, '2099-03-10', '2099-03-10', 'aprobada', ?, ?)", [$u['id'], $t, ahora(), $admin['id']]);
        $c = calendario_teorico($this->db, $u, '2099-03-10', '2099-03-10')['2099-03-10'];
        $this->assertSame('BQ', celda_turno($c, horarios($this->db), true)[0]);
        [$personas, $turnos, $tipos, $abrevs] = listas_cuadrante($this->db);
        $x = valor_cuadrante('bq', null, $turnos, $tipos, $abrevs);
        $this->assertSame('ausencia', $x[0]);
        $this->assertStringStartsWith('Baja rara', $x[1]);
        $this->assertSame('?', valor_cuadrante('bq', null, $turnos, $tipos)[0], 'sin la lista de letras no la conoce');
    }

    public function testUnaFEsFestivoDeEsaPersonaAunqueElDiaNoLoSea(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $u = $this->usuario();
        aplicar_cuadrante($this->db, $admin, ['asig' => [$u['email'] => ['2099-03-10' => ['libre', 'festivo'], '2099-03-11' => ['libre']]]]);
        $c = calendario_teorico($this->db, $u, '2099-03-10', '2099-03-11');
        $this->assertSame('F', celda_turno($c['2099-03-10'], horarios($this->db), true)[0]);
        $this->assertSame('D', celda_turno($c['2099-03-11'], horarios($this->db), true)[0]);
    }

    public function testLaMigracionCargaLosFestivos2027(): void
    {
        $n = fn($f) => (int)$this->db->query("SELECT COUNT(*) FROM festivos WHERE fecha = '$f' AND centro_id IS NULL")->fetchColumn();
        foreach (['2027-01-06', '2027-03-19', '2027-05-17', '2027-09-08', '2027-09-10', '2027-12-25'] as $f) $this->assertSame(1, $n($f), $f);
    }

    public function testBajaMuestraElTurnoTeoricoSinHorasEfectivas(): void
    {
        $admin = $this->usuario(['rol' => 'admin']);
        $h = $this->horario();
        $u = $this->usuario();
        $this->db->exec("INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES ({$u['id']}, '2099-03-10', $h)");
        $t = $this->tipo('Baja prueba', 'BP');
        consulta($this->db, "INSERT INTO ausencias (usuario_id, tipo_id, desde, hasta, estado, pedida_utc, pedida_por) VALUES (?, ?, '2099-03-10', '2099-03-10', 'aprobada', ?, ?)", [$u['id'], $t, ahora(), $admin['id']]);
        $c = calendario_teorico($this->db, $u, '2099-03-10', '2099-03-10')['2099-03-10'];
        $this->assertSame(0, $c['minutos']);
        $this->assertStringContainsString('turno teórico', celda_turno($c, horarios($this->db), true)[2]);
        $this->assertStringContainsString('0 h efectivas', celda_turno($c, horarios($this->db), true)[2]);
    }

    public function testMigracionCreaBajaPorMaternidad(): void
    {
        $this->db->exec("DELETE FROM tipos_ausencia WHERE nombre = 'Baja por maternidad'");
        $this->db->exec(file_get_contents(__DIR__ . '/../public_html/app/migraciones/041_baja_maternidad.sql'));
        $this->assertSame('BM', $this->db->query("SELECT abreviatura FROM tipos_ausencia WHERE nombre = 'Baja por maternidad'")->fetchColumn());
    }

    public function testBajasEntreFechasSeVenEnElCalendarioYSeAnulan(): void
    {
        $yo = $this->usuario(['rol' => 'admin']);
        $a = $this->usuario();
        $b = $this->usuario();
        $it = (int)$this->db->query("SELECT id FROM tipos_ausencia WHERE abreviatura = 'IT'")->fetchColumn();
        [$hechas, $saltadas] = marcar_ausencias($this->db, $yo, [$a, $b], $it, '2027-01-01', '2027-01-18');
        $this->assertCount(2, $hechas);
        [$hechas, $saltadas] = marcar_ausencias($this->db, $yo, [$a, $b], $it, '2027-01-10', '2027-01-20');
        $this->assertCount(0, $hechas);
        $this->assertCount(2, $saltadas, 'quien ya tiene ausencia se salta');
        $dias = ausencias_por_dia($this->db, (int)$a['id'], '2027-01-01', '2027-01-31');
        $this->assertCount(18, $dias);
        $this->assertSame('IT', $dias['2027-01-05']['abrev']);
        $id = (int)$this->db->query("SELECT id FROM ausencias WHERE usuario_id = {$a['id']}")->fetchColumn();
        anular_ausencia($this->db, $yo, $id);
        $this->assertSame('cancelada', $this->db->query("SELECT estado FROM ausencias WHERE id = $id")->fetchColumn());
    }

    public function testQuitarDiasRecortaParteOAnula(): void
    {
        $yo = $this->usuario(['rol' => 'admin']);
        $a = $this->usuario();
        $it = (int)$this->db->query("SELECT id FROM tipos_ausencia WHERE abreviatura = 'IT'")->fetchColumn();
        marcar_ausencia($this->db, $yo, $a, $it, '2027-01-01', '2027-01-31');
        $this->assertSame(1, quitar_ausencias($this->db, $yo, (int)$a['id'], '2027-01-10', '2027-01-12'));
        $d = ausencias_por_dia($this->db, (int)$a['id'], '2027-01-01', '2027-01-31');
        $this->assertCount(28, $d);
        $this->assertArrayNotHasKey('2027-01-11', $d);
        $this->assertArrayHasKey('2027-01-13', $d);
        quitar_ausencias($this->db, $yo, (int)$a['id'], '2026-12-01', '2027-01-05'); // recorta el principio
        $this->assertArrayNotHasKey('2027-01-05', ausencias_por_dia($this->db, (int)$a['id'], '2027-01-01', '2027-01-31'));
        quitar_ausencias($this->db, $yo, (int)$a['id'], '2027-01-01', '2027-12-31'); // todo
        $this->assertCount(0, ausencias_por_dia($this->db, (int)$a['id'], '2027-01-01', '2027-01-31'));
        $this->expectException(DomainException::class);
        quitar_ausencias($this->db, $yo, (int)$a['id'], '2027-01-01', '2027-01-02');
    }

    public function testDescargaDelCalendarioMuestraBajasFestivosYDescansos(): void
    {
        $yo = $this->usuario(['rol' => 'admin']);
        $h = $this->horario();
        $a = $this->usuario(['horario_id' => $h]);
        $it = (int)$this->db->query("SELECT id FROM tipos_ausencia WHERE abreviatura = 'IT'")->fetchColumn();
        marcar_ausencia($this->db, $yo, $a, $it, '2027-01-11', '2027-01-12');
        $hojas = hojas_calendario_visible($this->db, 2027, 1);
        $this->assertSame(['Enero 2027', 'Leyenda'], array_keys($hojas));
        $fila = array_values(array_filter($hojas['Enero 2027'], fn($f) => $f[1] === $a['email']))[0];
        $this->assertSame('IT', substr($fila[2 + 10], -2), 'día 11 = baja');
        $this->assertSame('F', $fila[2 + 0], '1 de enero = festivo');
        $this->assertSame('D', $fila[2 + 1], 'sábado = descanso');
        $this->assertCount(13, hojas_calendario_visible($this->db, 2027), '12 meses y la leyenda');
    }
}
