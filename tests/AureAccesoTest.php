<?php
// El enlace a AURE solo existe si AURE está instalado en /aure/ (en las pruebas no lo está).
final class AureAccesoTest extends Base
{
    public function testSinAureInstaladoNadieVeElEnlace(): void
    {
        require_once __DIR__ . '/../public_html/app/vista.php';
        $this->assertFalse(aure_acceso($this->db, $this->usuario(['rol' => 'admin'])));
        $this->assertFalse(aure_acceso($this->db, $this->usuario()));
    }
}
