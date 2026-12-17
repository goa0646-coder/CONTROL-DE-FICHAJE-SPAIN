<?php
// Descargar los calendarios (lo que se ve en pantalla) en Excel, para revisarlos o archivarlos.
$yo = requiere('admin');
if (isset($_GET['anio'])) {
    $anio = max(2020, min(2100, (int)$_GET['anio']));
    $mes = max(0, min(12, (int)($_GET['mes'] ?? 0)));
    auditar(db(), (int)$yo['id'], 'calendario_descargado', "$anio-$mes");
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="INDA-calendario-' . $anio . ($mes ? sprintf('-%02d', $mes) : '') . '.xlsx"');
    exit(escribir_xlsx(hojas_calendario_visible(db(), $anio, $mes)));
}
cabecera('Descargar calendarios', $yo);
$anio = (int)local(ahora(), 'Y');
?>
<form method="get" class="tarjeta">
  <input type="hidden" name="p" value="descargas">
  <h2>Descargar calendarios en Excel</h2>
  <p class="nota">Con turnos, bajas, vacaciones, festivos (F) y descansos (D) tal como se ven en el calendario, una hoja por mes y una hoja «Leyenda».</p>
  <div class="filtros">
    <label>Año <input type="number" name="anio" value="<?= $anio ?>" min="2020" max="2100" required></label>
    <label>Mes <select name="mes"><option value="0">Todo el año</option><?php foreach (MESES as $n => $m): ?><option value="<?= $n ?>"><?= e(ucfirst($m)) ?></option><?php endforeach ?></select></label>
  </div>
  <button>Descargar Excel</button>
</form>
<?php pie();
