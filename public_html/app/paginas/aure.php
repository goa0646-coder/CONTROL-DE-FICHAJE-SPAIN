<?php
// Pasa de INDA a AURE (que está en /aure/, mismo dominio): AURE reconoce la sesión de INDA y entra solo.
// Solo para administradores y para quien tenga acceso a AURE (se concede en AURE > Competencias).
$u = requiere('empleado', 'responsable', 'admin', 'inspeccion');
if (!aure_acceso(db(), $u)) {
    http_response_code(403);
    exit('No tienes acceso a AURE. Pídeselo al administrador.');
}
header('Cache-Control: no-store');
header('Location: aure/?p=login&inda=1'); // AURE reconoce la sesión de INDA y entra
exit;
