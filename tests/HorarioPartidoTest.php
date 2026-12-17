<?php

class HorarioPartidoTest extends Base
{
    public function testDiaPartidoSumaLasDosFranjas(): void
    {
        $this->assertSame(['09:45', '18:15', 300, '12:15', '15:45'], dia_de_horario('09:45', '18:15', '12:15', '15:45', null, 0));
    }

    public function testDiaContinuoNoCambia(): void
    {
        $this->assertSame(['08:00', '16:00', 420, null, null], dia_de_horario('08:00', '16:00', '', '', null, 60), 'resta la pausa del turno');
        $this->assertSame(['08:00', '16:00', 480, null, null], dia_de_horario('08:00', '16:00', '', '', 480, 60), 'con horas escritas, esas');
        $this->assertNull(dia_de_horario('', '', '', '', null, 0), 'día libre');
    }

    public function testPartidoFueraDeOrdenOIncompletoSeRechaza(): void
    {
        foreach ([['09:45', '18:15', '15:45', '12:15'], ['09:45', '18:15', '12:15', ''], ['09:45', '18:15', '', '15:45'], ['09:45', '12:15', '12:15', '18:15'], ['', '18:15', '12:15', '15:45']] as [$e, $s, $c1, $c2]) {
            try {
                dia_de_horario($e, $s, $c1, $c2, null, 0);
                $this->fail("debía rechazar $e $c1 $c2 $s");
            } catch (DomainException $x) {
                $this->assertStringContainsString('cuatro horas', $x->getMessage());
            }
        }
    }

    public function testFranjasSeEnsenanYElCalendarioLasLleva(): void
    {
        $this->assertSame('09:45–12:15 · 15:45–18:15', franjas(['entrada' => '09:45:00', 'salida' => '18:15:00', 'corte_desde' => '12:15:00', 'corte_hasta' => '15:45:00']));
        $this->assertSame('08:00–16:00', franjas(['entrada' => '08:00:00', 'salida' => '16:00:00', 'corte_desde' => null, 'corte_hasta' => null]));
        $h = $this->horario([1], '09:45', '18:15', 300);
        $this->db->exec("UPDATE horario_dias SET corte_desde = '12:15:00', corte_hasta = '15:45:00' WHERE horario_id = $h");
        $u = $this->usuario(['horario_id' => $h]);
        $c = calendario_teorico($this->db, $u, '2030-01-07', '2030-01-07')['2030-01-07'];
        $this->assertSame(['12:15:00', '15:45:00', 300], [$c['corte_desde'], $c['corte_hasta'], $c['turno']]);
        $hors = horarios($this->db);
        $this->assertStringContainsString('09:45–12:15 · 15:45–18:15', celda_turno($c, $hors, true)[2]);
    }

    public function testMigracionReactivaRecepcionYPoneElDescanso(): void
    {
        $this->db->exec("INSERT INTO horarios (nombre, flexible, margen_min, activo, abreviatura) VALUES ('RECEPCIÓN', 0, 10, 0, 'R')");
        $id = (int)$this->db->lastInsertId();
        foreach ([6, 7] as $d) $this->db->exec("INSERT INTO horario_dias (horario_id, dia, entrada, salida, minutos) VALUES ($id, $d, '09:45:00', '18:15:00', 300)");
        $sql = file_get_contents(__DIR__ . '/../public_html/app/migraciones/037_turno_partido.sql');
        $this->db->exec(substr($sql, strpos($sql, 'UPDATE horarios')));
        $this->assertSame([1, '12:15:00', '15:45:00'], [(int)$this->db->query("SELECT activo FROM horarios WHERE id = $id")->fetchColumn(), ...$this->db->query("SELECT corte_desde, corte_hasta FROM horario_dias WHERE horario_id = $id AND dia = 7")->fetch(PDO::FETCH_NUM)]);
    }

    public function testMigracionPasaENaEnfermeriaManana(): void
    {
        $u = $this->usuario();
        $this->db->exec("INSERT INTO horarios (nombre, flexible, margen_min, activo, abreviatura) VALUES ('HORARIO ENFERMERIA', 0, 10, 1, 'EN'), ('ENFERMERIA MAÑANA', 0, 10, 1, 'E')");
        $en = (int)$this->db->query("SELECT id FROM horarios WHERE abreviatura = 'EN'")->fetchColumn();
        $e = (int)$this->db->query("SELECT id FROM horarios WHERE abreviatura = 'E'")->fetchColumn();
        $this->db->exec("INSERT INTO planificacion (usuario_id, fecha, horario_id) VALUES ({$u['id']}, '2099-01-05', $en)");
        $this->db->exec(file_get_contents(__DIR__ . '/../public_html/app/migraciones/040_enfermeria_sin_en.sql'));
        $this->assertSame([$e, 0], [(int)$this->db->query("SELECT horario_id FROM planificacion WHERE usuario_id = {$u['id']}")->fetchColumn(), (int)$this->db->query("SELECT activo FROM horarios WHERE id = $en")->fetchColumn()]);
    }
}
