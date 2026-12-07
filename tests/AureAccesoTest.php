<?php
// El enlace a AURE solo existe si AURE está instalado en /aure/ (en las pruebas no lo está).
final class AureAccesoTest extends Base
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../public_html/app/vista.php';
        $this->dir = dirname(__DIR__) . '/public_html/aure';
    }

    protected function tearDown(): void
    {
        @unlink($this->dir . '/index.php');
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function instalarAure(): void
    {
        @mkdir($this->dir);
        file_put_contents($this->dir . '/index.php', '<?php');
    }

    public function testSinAureInstaladoNadieVeElEnlace(): void
    {
        $this->assertFalse(aure_acceso($this->db, $this->usuario(['rol' => 'admin'])));
        $this->assertFalse(aure_acceso($this->db, $this->usuario()));
    }

    public function testConAureTodasLasCuentasSalvoInspeccion(): void
    {
        $this->instalarAure();
        foreach (['empleado', 'responsable', 'admin'] as $rol) {
            $this->assertTrue(aure_acceso($this->db, $this->usuario(['rol' => $rol])), $rol);
        }
        $this->assertFalse(aure_acceso($this->db, $this->usuario(['rol' => 'inspeccion'])));
    }
}
