<?php
// Documentos (nóminas, contratos…) con firma, y comunicados a la plantilla.

function documento(PDO $db, int $id): ?array
{
    return consulta($db, 'SELECT * FROM documentos WHERE id = ? AND activo = 1', [$id])->fetch() ?: null;
}

// Personal: la persona, el admin o quien tenga permiso de documentos. usuario_id NULL = toda la plantilla.
function puede_ver_documento(array $yo, array $d): bool
{
    if ($d['usuario_id'] === null) return $yo['rol'] !== 'inspeccion';
    if ($d['usuario_id'] == $yo['id'] || $yo['rol'] === 'admin') return true;
    // Un responsable con permiso de documentos solo ve los de su equipo.
    return puede($yo, 'documentos') && ($dueno = usuario(db(), (int)$d['usuario_id'])) && $dueno['responsable_id'] == $yo['id'];
}

function documentos_de(PDO $db, int $uid): array
{
    return consulta($db, 'SELECT d.*, COALESCE(f.firmado_utc, a.firmado_utc) AS firmado_utc, a.certificado_id FROM documentos d LEFT JOIN documentos_firmas f ON f.documento_id = d.id AND f.usuario_id = ?
        LEFT JOIN acuses_documento a ON a.documento_id = d.id AND a.usuario_id = ?
        WHERE d.activo = 1 AND (d.usuario_id = ? OR d.usuario_id IS NULL) ORDER BY d.subido_utc DESC', [$uid, $uid, $uid])->fetchAll();
}

function firmar_documento(PDO $db, array $u, int $id, string $clave): string
{
    $d = documento($db, $id);
    if (!$d || !puede_ver_documento($u, $d) || !$d['requiere_firma']) throw new DomainException('Documento no disponible.');
    if (bloqueado($db, 'f:' . $u['id']) || bloqueado($db, 'ip:' . ip(), 30)) throw new DomainException('Demasiados intentos.');
    if (!password_verify($clave, $u['password_hash'])) {
        fallo($db, 'f:' . $u['id']);
        fallo($db, 'ip:' . ip());
        throw new DomainException('La contraseña no es correcta.');
    }
    $hash = hash_file('sha256', carpeta_archivos() . '/' . $d['archivo']) ?: throw new DomainException('No se encuentra el archivo.');
    consulta($db, 'INSERT IGNORE INTO documentos_firmas VALUES (?, ?, ?, ?, ?)', [$id, $u['id'], $hash, ahora(), ip()]);
    return $hash;
}

// --- Acuse de recibo de documentos y nóminas (firma dibujada + DNI + certificado PDF), como en los anuncios ---

function acuse_documento(PDO $db, int $did, int $uid): ?array
{
    return consulta($db, 'SELECT * FROM acuses_documento WHERE documento_id = ? AND usuario_id = ?', [$did, $uid])->fetch() ?: null;
}

// ¿Es $u quien tiene que firmar este documento? (no quien lo subió ni un administrador que lo ve)
function debe_acusar(array $d, array $u): bool
{
    if (empty($d['acuse']) || $u['rol'] === 'inspeccion') return false;
    return $d['usuario_id'] === null ? ($u['rol'] !== 'admin' && $d['subido_por'] != $u['id']) : $d['usuario_id'] == $u['id'];
}

// Con acuse pedido, quien lo recibe solo ve el archivo después de firmar.
function documento_visible(PDO $db, array $d, array $u): bool
{
    return !debe_acusar($d, $u) || (bool)acuse_documento($db, (int)$d['id'], (int)$u['id']);
}

// Firma el acuse y devuelve el id del documento con el certificado. $x: dni, recibido, firma, lat, lng, precision.
function acusar_documento(PDO $db, array $d, array $u, array $x): int
{
    if (!debe_acusar($d, $u)) throw new DomainException('Este documento no necesita tu firma.');
    if ($ya = acuse_documento($db, (int)$d['id'], (int)$u['id'])) return (int)$ya['certificado_id'];
    if (empty($x['recibido'])) throw new DomainException('Marca la casilla «He recibido este documento».');
    $dni = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string)($x['dni'] ?? '')));
    $mio = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string)descifrar($u['dni'] ?? '')));
    if ($mio !== '' ? !hash_equals($mio, $dni) : !preg_match('/^[0-9A-Z]{5,20}$/', $dni)) throw new DomainException('El documento de identidad no coincide con el de tu ficha.');
    $jpeg = firma_jpeg((string)($x['firma'] ?? ''));
    $hash_archivo = hash_file('sha256', carpeta_archivos() . '/' . basename($d['archivo'])) ?: throw new DomainException('No se encuentra el archivo.');
    [$t, $ip, $ag, $se, $la, $ln, $pr] = evidencias($x);
    $geo = $la !== null ? "$la, $ln (precisión aprox. $pr m, con permiso de la persona)" : 'no facilitada';
    $hash_firma = hash('sha256', $jpeg);
    $bloques = [
        ['t' => 'CERTIFICADO DE ACUSE DE RECIBO', 's' => 15, 'b' => true],
        ['t' => (function_exists('nombre_empresa') ? nombre_empresa() : '') ?: 'INDA', 's' => 10],
        ['t' => 'Documento', 's' => 12, 'b' => true],
        ['t' => $d['titulo'], 's' => 11, 'b' => true],
        ['t' => 'Enviado el ' . local($d['subido_utc'], 'd/m/Y H:i') . ' (hora de Madrid)', 's' => 9],
        ['t' => 'Huella SHA-256 del archivo: ' . $hash_archivo, 's' => 8],
        ['t' => 'Destinatario: ' . nombre($u) . ' · Documento: ' . $dni . ' · Cuenta ' . $u['id'] . ' (' . $u['email'] . ')', 's' => 10, 'b' => true],
        ['t' => 'Declara: «He recibido este documento».', 's' => 11, 'b' => true],
        ['t' => 'Fecha y hora (UTC): ' . $t . ' · Madrid: ' . local($t, 'd/m/Y H:i:s'), 's' => 9],
        ['t' => 'Dirección IP: ' . ($ip ?: 'no disponible') . ' · Ubicación del dispositivo: ' . $geo, 's' => 9],
        ['t' => 'Dispositivo / navegador: ' . ($ag ?: 'no disponible'), 's' => 9],
        ['t' => 'Huella SHA-256 de la firma: ' . $hash_firma, 's' => 8],
        ['img' => 0],
        ['t' => 'Sesión (huella): ' . substr($se, 0, 16) . '. Firma electrónica simple (Reglamento UE 910/2014, eIDAS).', 's' => 8],
    ];
    $pdf = pdf_documento($bloques, [$jpeg]);
    $archivo = bin2hex(random_bytes(16)) . '.pdf';
    if (file_put_contents(carpeta_archivos() . "/$archivo", $pdf) === false) throw new DomainException('No se pudo guardar el certificado. Inténtalo de nuevo.');
    $db->beginTransaction();
    try {
        consulta($db, 'INSERT INTO documentos (usuario_id, titulo, archivo, nombre_original, requiere_firma, subido_por, subido_utc) VALUES (?, ?, ?, ?, 0, ?, ?)',
            [$u['id'], mb_substr('Acuse de recibo · ' . $d['titulo'], 0, 150), $archivo, "acuse-{$d['id']}-{$u['id']}.pdf", $u['id'], $t]);
        $cert = (int)$db->lastInsertId();
        consulta($db, 'INSERT INTO acuses_documento (documento_id, usuario_id, firmado_utc, dni, ip, agente, sesion, lat, lng, precision_m, hash_archivo, hash_firma, certificado_id, hash_pdf) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['id'], $u['id'], $t, cifrado_activo($db) ? cifrar($dni) : $dni, $ip, $ag, $se, $la, $ln, $pr, $hash_archivo, $hash_firma, $cert, hash('sha256', $pdf)]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    auditar($db, (int)$u['id'], 'documento_acuse', "documento={$d['id']} certificado=$cert");
    return $cert;
}

// Quién tiene que firmar este documento y aún no lo ha hecho.
function acuses_pendientes(PDO $db, array $d): array
{
    $ids = $d['usuario_id'] === null ? array_map('intval', destinatarios($db, null)) : [(int)$d['usuario_id']];
    $out = [];
    foreach ($ids as $id) if (($p = usuario($db, $id)) && $p['activo'] && debe_acusar($d, $p) && !acuse_documento($db, (int)$d['id'], $id)) $out[] = $p;
    return $out;
}

// Un recordatorio al día a quien aún no ha firmado. Devuelve a cuántas personas avisó.
function recordar_acuse(PDO $db, array $d): int
{
    $n = 0;
    foreach (acuses_pendientes($db, $d) as $p) $n += (int)notificar($db, (int)$p['id'], "recordar_acuse:{$d['id']}:" . local(ahora(), 'Y-m-d'), 'Te falta firmar el acuse de recibo: ' . $d['titulo'] . '.', 'documentos');
    return $n;
}

// ¿De quién es esta nómina? Primero por DNI (exacto) y, si no, por nombre completo (mismas palabras, en cualquier orden).
function emparejar_nomina(array $d, array $personas): ?array
{
    if ($d['dni'] !== '') foreach ($personas as $p) if (strtoupper((string)descifrar($p['dni'])) === $d['dni']) return ['uid' => (int)$p['id'], 'por' => 'dni'];
    $palabras = fn($s) => array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', normalizar($s))), fn($w) => strlen($w) > 2); // «NÚÑEZ, JOSÉ» también vale
    $leido = $palabras($d['nombre']);
    if (!$leido) return null;
    $hay = [];
    foreach ($personas as $p) {
        $suyo = $palabras(nombre($p));
        if ($suyo && !array_diff($suyo, $leido)) $hay[] = (int)$p['id'];
    }
    return count($hay) === 1 ? ['uid' => $hay[0], 'por' => 'nombre'] : null; // dos posibles = que elija el admin
}

// Destinatarios activos de un comunicado (todo el centro o toda la plantilla).
function destinatarios(PDO $db, ?int $centro): array
{
    return consulta($db, "SELECT id FROM usuarios WHERE activo = 1 AND rol <> 'inspeccion' AND (? IS NULL OR centro_id = ?)", [$centro, $centro])->fetchAll(PDO::FETCH_COLUMN);
}
