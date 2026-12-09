<?php
// Avisos de la política CSP en modo solo informe: el navegador manda aquí lo que bloquearía.
// Sin sesión (lo manda el navegador), con tope por conexión. Se agrupan por motivo en csp.json (aparte del registro de errores) y se ven en Diagnóstico.
http_response_code(204);
if (!es_post() || bloqueado(db(), 'csp:' . ip(), 20)) exit;
fallo(db(), 'csp:' . ip());
$d = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true)['csp-report'] ?? [];
$t = fn(string $k) => mb_substr(is_string($d[$k] ?? null) ? $d[$k] : '', 0, 120);
$pagina = parse_url($t('document-uri'), PHP_URL_QUERY) ? preg_replace('/[^a-z]/', '', explode('&', str_replace('p=', '', (string)parse_url($t('document-uri'), PHP_URL_QUERY)))[0]) : 'inicio';
$clave = $t('effective-directive') . ' | ' . $t('blocked-uri') . ' | ' . $pagina;
$f = fopen(carpeta_archivos() . '/csp.json', 'c+');
if ($f && flock($f, LOCK_EX)) {
    $lista = json_decode((string)stream_get_contents($f), true) ?: [];
    $lista[$clave] = ['n' => ($lista[$clave]['n'] ?? 0) + 1, 'ultima' => ahora()];
    if (count($lista) > 100) $lista = array_slice($lista, -100, null, true);
    ftruncate($f, 0);
    rewind($f);
    fwrite($f, json_encode($lista, JSON_UNESCAPED_UNICODE));
    flock($f, LOCK_UN);
}
