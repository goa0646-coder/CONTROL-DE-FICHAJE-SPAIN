<?php
require_once __DIR__ . '/../public_html/app/errores.php';

class ErroresTest extends Base
{
    public function testRegistraYDevuelveLosUltimos(): void
    {
        $GLOBALS['CONFIG']['archivos'] = sys_get_temp_dir() . '/inda-prueba-errores-' . uniqid();
        mkdir($GLOBALS['CONFIG']['archivos']);
        $c = registrar_error('Algo falló', __FILE__, 10, 'traza');
        $this->assertMatchesRegularExpression('/^[0-9A-F]{6}$/', $c);
        $e = errores_recientes();
        $this->assertSame($c, $e[0]['codigo']);
        $this->assertSame('Algo falló', $e[0]['mensaje']);
        unset($GLOBALS['CONFIG']['archivos']);
    }

    public function testErrorDePantallaGuardaLaPaginaIndicada(): void
    {
        $GLOBALS['CONFIG']['archivos'] = sys_get_temp_dir() . '/inda-prueba-errores-' . uniqid();
        mkdir($GLOBALS['CONFIG']['archivos']);
        registrar_error('JS: x is not defined', 'app.js', 12, 'Usuario 5 · iPhone', 'pantalla:fichar');
        $e = errores_recientes();
        $this->assertSame('pantalla:fichar', $e[0]['pagina']);
        $this->assertStringContainsString('Usuario 5', $e[0]['traza']);
        unset($GLOBALS['CONFIG']['archivos']);
    }
}
