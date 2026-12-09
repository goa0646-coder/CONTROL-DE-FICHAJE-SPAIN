<?php
// Errores de pantalla (JavaScript) del móvil: se guardan en el mismo registro que los de PHP y se ven en Diagnóstico.
// Solo con sesión iniciada y como mucho 10 por sesión, para que nadie llene el registro.
$u = usuario_actual();
if (!es_post() || !$u || ($_SESSION['errores_js'] = ($_SESSION['errores_js'] ?? 0) + 1) > 10) {
    http_response_code(204);
    exit;
}
$t = fn(string $k, int $n) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
registrar_error('JS: ' . $t('mensaje', 300), $t('donde', 200), (int)($_POST['linea'] ?? 0),
    'Usuario ' . $u['id'] . ' · ' . $t('ua', 200) . ' · pantalla ' . $t('ancho', 12) . ($t('pila', 800) ? "\n" . $t('pila', 800) : ''),
    'pantalla:' . preg_replace('/[^a-z]/', '', $t('pagina', 20)));
http_response_code(204);
