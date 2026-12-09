<?php

// Red de seguridad: toda página nueva tiene que pedir permiso (requiere) o estar aquí, con su razón, como pública a propósito.
class PaginasTest extends Base
{
    private const PUBLICAS = [
        'login' => 'formulario de entrada', 'recuperar' => 'pedir y usar el enlace de nueva contraseña', 'dospasos' => 'segundo paso, con la contraseña ya validada',
        'acceso' => 'enlace de Inspección (token)', 'sso' => 'entrada con Google/Microsoft', 'salir' => 'cerrar sesión', 'version' => 'solo el número de versión',
        'logo' => 'logotipo de la empresa', 'instalar' => 'asistente: solo funciona sin configuración', 'quiosco' => 'cookie de quiosco activada por administración',
        'csp' => 'avisos del navegador (solo informe, con tope)', 'api' => 'token Bearer propio', 'chat' => 'firma de Slack/Teams', 'errorjs' => 'exige sesión dentro: solo anota errores',
    ];

    public function testTodaPaginaPideLoginOEstaEnLaListaDePublicas(): void
    {
        $sinPermiso = [];
        foreach (glob(__DIR__ . '/../public_html/app/paginas/*.php') as $f) {
            $n = basename($f, '.php');
            if (!str_contains(file_get_contents($f), 'requiere(') && !isset(self::PUBLICAS[$n])) $sinPermiso[] = $n;
        }
        $this->assertSame([], $sinPermiso, 'Estas páginas no piden sesión ni permiso: añade requiere(...) o justifícalas en PUBLICAS');
    }

    public function testLasPaginasDeAdministracionSoloAdmiten(): void
    {
        $abiertas = [];
        foreach (['admin', 'usuarios', 'importar', 'diagnostico', 'auditoria', 'quioscos', 'nominas', 'horarios'] as $n) {
            $c = file_get_contents(__DIR__ . "/../public_html/app/paginas/$n.php");
            preg_match("/requiere\\(([^)]*)\\)/", $c, $m);
            if (!$m || str_contains($m[1], "'empleado'")) $abiertas[] = $n;
        }
        $this->assertSame([], $abiertas);
    }

    public function testLaMemoriaSoloGuardaSiLaPantallaLaActiva(): void
    {
        $n = 0;
        $f = function () use (&$n) { return ++$n; };
        $this->assertSame([1, 2], [memo('k', $f), memo('k', $f)]);
        memo('', fn() => null, true);
        $this->assertSame([3, 3], [memo('k2', $f), memo('k2', $f)]);
        memo('', fn() => null, false);
        $this->assertSame(4, memo('k2', $f));
    }
}
