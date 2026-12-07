<?php
// AURE (libro diario) lee estas columnas de INDA: si cambian, esta prueba avisa antes de romper AURE.
final class ContratoAureTest extends Base
{
    public function testColumnasQueAureLee(): void
    {
        $necesarias = [
            'fichajes' => ['usuario_id', 'tipo', 'momento_utc'],
            'usuarios' => ['id', 'nombre', 'apellidos', 'email', 'activo', 'rol', 'acceso_hasta'],
        ];
        foreach ($necesarias as $tabla => $cols) {
            $hay = $this->db->query("SHOW COLUMNS FROM $tabla")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($cols as $c) $this->assertContains($c, $hay, "$tabla.$c lo lee AURE");
        }
    }
}
