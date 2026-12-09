<?php
require __DIR__ . '/app/errores.php';
activar_registro_errores();
require __DIR__ . '/app/inicio.php';
require __DIR__ . '/app/vista.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
// Prueba de CSP: de momento solo avisa (no bloquea nada). Los avisos salen en Administración → Diagnóstico.
header("Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; report-uri ?p=csp");
iniciar_sesion();
config(); // Sin configuración todavía: muestra el asistente de instalación.
require_once __DIR__ . '/app/migrar.php';
migrar_si_hace_falta(db());

$p = $_GET['p'] ?? '';
if (!preg_match('/^[a-z]+$/', $p) || !is_file(__DIR__ . "/app/paginas/$p.php")) {
    $u = usuario_actual();
    $p = $u ? inicio_de($u) : 'login';
    $_GET['p'] = $p;
}
// api y chat se autentican con token o firma, no con sesión.
if (es_post() && !in_array($p, ['api', 'chat', 'csp'], true) && !csrf_ok()) {
    // Pantalla abierta mucho tiempo (la sesión se renovó): no se guarda nada y se vuelve con un aviso claro, no una página en blanco.
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')) {
        aviso('La pantalla llevaba mucho tiempo abierta y no se ha guardado nada. Vuelve a pulsar.', 'error');
        redirigir($p !== 'login' && usuario_actual() ? $p : 'login');
    }
    http_response_code(400);
    exit('El formulario ha caducado. Vuelve atrás y recarga la página.');
}
require __DIR__ . "/app/paginas/$p.php";
