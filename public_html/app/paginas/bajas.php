<?php
// Bajas y vacaciones entre dos fechas, para una o varias personas (solo administración). Quedan aprobadas.
$yo = requiere('admin');
$personas = db()->query('SELECT * FROM usuarios WHERE activo = 1 ORDER BY apellidos, nombre')->fetchAll();
if (es_post()) {
    try {
        if (($_POST['que'] ?? '') === 'quitar') {
            $uid = (int)($_POST['persona'] ?? 0);
            if (!in_array($uid, array_map('intval', array_column($personas, 'id')), true)) throw new DomainException('Elige a la persona.');
            quitar_ausencias(db(), $yo, $uid, $_POST['desde'] ?? '', $_POST['hasta'] ?? '');
            aviso('Listo: días quitados.');
        } elseif ($id = (int)($_POST['anular'] ?? 0)) {
            anular_ausencia(db(), $yo, $id);
            aviso('Ausencia anulada.');
        } else {
            $sel = array_map('intval', (array)($_POST['usuarios'] ?? []));
            $gente = array_values(array_filter($personas, fn($p) => in_array((int)$p['id'], $sel, true)));
            [$hechas, $saltadas] = marcar_ausencias(db(), $yo, $gente, (int)($_POST['tipo'] ?? 0), $_POST['desde'] ?? '', $_POST['hasta'] ?? '', $_POST['motivo'] ?? '');
            aviso(count($hechas) . ' guardadas.' . ($saltadas ? ' No se han puesto: ' . implode(' ', $saltadas) : ''), $saltadas ? 'error' : 'ok');
        }
    } catch (DomainException $e) {
        aviso($e->getMessage(), 'error');
    }
    redirigir('bajas');
}
$lista = db()->query("SELECT a.id, a.desde, a.hasta, a.estado, a.motivo, t.nombre AS tipo, t.abreviatura, u.nombre, u.apellidos
    FROM ausencias a JOIN tipos_ausencia t ON t.id = a.tipo_id JOIN usuarios u ON u.id = a.usuario_id
    WHERE a.estado IN ('pendiente','aprobada') AND a.hasta >= " . db()->quote(date('Y-01-01', strtotime(local(ahora(), 'Y-m-d')))) . ' ORDER BY a.desde DESC, u.apellidos LIMIT 500')->fetchAll();
cabecera('Bajas y vacaciones', $yo);
?>
<form method="post" class="tarjeta">
  <?= csrf_campo() ?>
  <h2>Poner baja o vacaciones</h2>
  <p class="nota">Elige tipo, fecha de inicio y fecha de fin, y marca las personas. Queda aprobada y se ve al momento en el calendario.</p>
  <div class="filtros">
    <label>Tipo <select name="tipo" required><?php foreach (tipos_ausencia(db()) as $id => $t): if ($t['por_horas']) continue; ?><option value="<?= e($id) ?>"><?= e($t['nombre']) ?> (<?= e($t['abreviatura']) ?>)</option><?php endforeach ?></select></label>
    <label>Fecha de inicio <input type="date" name="desde" required></label>
    <label>Fecha de fin <input type="date" name="hasta" required></label>
    <label>Comentario <input name="motivo" maxlength="500"></label>
  </div>
  <details open><summary>Personas (una o varias)</summary><div class="lista-personas"><?php foreach ($personas as $p): ?><label><input type="checkbox" name="usuarios[]" value="<?= e($p['id']) ?>"> <?= e(nombre($p)) ?></label><?php endforeach ?></div></details>
  <button>Guardar</button>
</form>
<form method="post" class="tarjeta">
  <?= csrf_campo() ?>
  <h2>Quitar baja o vacaciones de fecha a fecha</h2>
  <p class="nota">Quita solo esos días de lo que tenga la persona; el resto de su baja se mantiene.</p>
  <div class="filtros">
    <label>Persona <select name="persona" required><option value="">Elige…</option><?php foreach ($personas as $p): ?><option value="<?= e($p['id']) ?>"><?= e(nombre($p)) ?></option><?php endforeach ?></select></label>
    <label>Fecha de inicio <input type="date" name="desde" required></label>
    <label>Fecha de fin <input type="date" name="hasta" required></label>
  </div>
  <button name="que" value="quitar">Quitar esos días</button>
</form>
<h2>Ya puestas (desde el 1 de enero)</h2>
<?php if (!$lista): ?><p class="nota">Ninguna todavía.</p><?php else: ?>
<form method="post"><?= csrf_campo() ?>
<table>
  <tr><th>Persona</th><th>Tipo</th><th>Desde</th><th>Hasta</th><th>Estado</th><th></th></tr>
  <?php foreach ($lista as $a): ?>
  <tr><td><?= e(nombre($a)) ?></td><td><?= e($a['tipo']) ?> (<?= e($a['abreviatura']) ?>)</td><td><?= e(date('d/m/Y', strtotime($a['desde']))) ?></td><td><?= e(date('d/m/Y', strtotime($a['hasta']))) ?></td><td><?= e(ESTADOS_AUSENCIA[$a['estado']]) ?></td>
    <td><button name="anular" value="<?= e($a['id']) ?>" onclick="return confirm('¿Anular esta ausencia?')">Anular</button></td></tr>
  <?php endforeach ?>
</table>
</form>
<?php endif ?>
<?php pie();
