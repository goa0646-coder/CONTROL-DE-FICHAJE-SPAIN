# Libro diario por turno · Plan de implementación

> **Para quien lo ejecute (sesión de AURE):** `superpowers:executing-plans`, tarea a tarea. Tareas L1–L4 de **AURE**; L5 de **INDA**.

**Objetivo:** hoja imprimible por turno (mañana, tarde, noche) con quién trabajó, datos del turno, lo no habitual, lo que hay que preparar para el turno siguiente y las aportaciones firmadas del personal. Se ve, se imprime y se guarda como PDF desde el navegador. **Sin Google Drive.**

**Arquitectura:** `app/libro.php` (funciones que reúnen datos, solo lectura) + `paginas/libro.php` (vista, aportaciones, cierre) + CSS de impresión. Reutiliza `relevos_guardia`, `notas_enfermeria`, `incidencias`, `citas_externas`, `controles_medicos` y `avd_apuntes`. «Quién trabajó» sale de `fichajes` y `usuarios` de INDA (misma base de datos).

**Spec:** `docs/superpowers/specs/2026-12-07-avd-derivacion-design.md` (sección «Libro diario por turno»).

## Restricciones globales
- CSP `script-src 'self'`; nada en línea. Migración nueva **032**, repetible. POST con `verificar_csrf()` y `auditar()`.
- **Autoría:** el autor de cada aportación es `$u['id']` de la sesión; nunca un campo del formulario. Se muestra nombre, rol, fecha y hora del servidor (Europe/Madrid).
- **Inmutable:** `libro_aportaciones` solo admite INSERT (triggers como `fichajes`). Corregir = nueva aportación que cita la anterior (`corrige_id`).
- Turnos: los del centro en `relevo.php` (mañana 07–15, tarde 15–22, noche 22–07; la noche pertenece al día en que empieza). **El plan de AVD usó tarde 15–23 y noche 23–07: unificar a los del centro y avisar al dueño.**
- Datos de residentes en el libro solo con el permiso de cada fuente (igual que `relevo.php`: cada bloque sale si la persona puede ver esa pantalla).
- Conservación 4 años; nada se borra. Sin datos reales en pruebas.
- Sin dependencias: PDF = `window.print()` desde un botón (JS externo) + `@media print`.

## Foco de revisión
- Turno de noche que cruza medianoche: quien entra a las 21:50 y sale a las 07:05 aparece en la noche de ese día, no en la siguiente.
- Persona que ficha entrada y no salida (turno abierto) o con salida corregida: aparece, con «sin salida registrada».
- Aportación con texto vacío o > 1000 caracteres: rechazada. Mismo envío repetido: una sola fila.
- Intento de enviar `usuario_id` en el POST: ignorado.
- Cuenta de INDA sin vínculo en `aure_usuarios` (email distinto): sigue apareciendo como trabajadora en turno por su nombre de INDA.
- Turno sin ningún dato: la hoja sale con «Sin novedades» y no da error.

### L1 · Migración 032 y permiso `libro` (AURE)
**Files:** Create `public_html/app/migraciones/032_libro_diario.sql`; Modify `inicio.php` (`COMPETENCIAS`); Test `tests/prueba_reglas.sh`.
**Produces:** `libro_aportaciones(id, fecha DATE, turno ENUM('mañana','tarde','noche'), usuario_id, texto VARCHAR(1000), corrige_id INT NULL, lote_uuid CHAR(36), creado_utc)` con UNIQUE `(lote_uuid)` y triggers que impiden UPDATE/DELETE; `libro_cierres(id, fecha, turno, cerrado_por, cerrado_utc, instantanea MEDIUMTEXT)` UNIQUE `(fecha, turno)` (solo INSERT); competencia `libro` por defecto a todos los roles con acceso salvo `sin_acceso`.
- [ ] Prueba: tras migrar existen las tablas; `UPDATE` y `DELETE` sobre `libro_aportaciones` fallan; segunda migración no falla.

### L2 · Datos del turno (AURE)
**Files:** Create `public_html/app/libro.php`; Test.
**Produces:**
- `libro_rango(string $fecha, string $turno): array{desde:string,hasta:string}` (UTC, convierte desde Europe/Madrid).
- `libro_en_turno(PDO $db, string $fecha, string $turno): array` → `[['nombre','apellidos','rol','entrada','salida'|null]]` leyendo `fichajes` (`entrada`/`salida`) y `usuarios` de INDA: trabajó en el turno quien tiene una entrada que cae en el rango; salida = la primera `salida` posterior.
- `libro_resumen(PDO $db, array $u, string $fecha, string $turno): array` (AVD por familia con nº de apuntes, curas), `libro_anomalo(...)` (apuntes AVD `es_anomalo`, incidencias abiertas o del turno, caídas, notas de enfermería), `libro_proximo(...)` (citas externas y controles del turno siguiente y del día siguiente, pendientes del relevo); cada bloque devuelve `null` si la persona no puede verlo.
- [ ] Pruebas con fichajes inventados: entrada 21:50 / salida 07:05 → en «noche» del día D, no en «mañana» de D+1; entrada sin salida → `salida` null; sin datos → arrays vacíos.

### L3 · Página `?p=libro`, aportaciones y cierre (AURE)
**Files:** Create `public_html/app/paginas/libro.php`, `public_html/assets/libro.js`, `libro.css`; Modify `vista.php` (menú «Libro diario»); Test.
**Produces:** `requiere_permiso('libro')`; selector de fecha y turno (por defecto el turno en curso); cinco bloques en este orden: Quién trabajó · Datos del turno · Lo no habitual · Para el turno siguiente · Aportaciones del personal (nombre, rol, hora, texto; las correcciones muestran «corrige a …»). POST `accion=aportar` (texto, `corrige_id` opcional, `lote_uuid` generado en el servidor al pintar el formulario) y `accion=cerrar` (solo `enfermero|medico|admin`: guarda `instantanea` del texto de la hoja, tras lo cual el turno queda solo en lectura). Botón «Imprimir / Guardar PDF» (`data-imprimir`) y hoja limpia en `@media print` (sin menú ni botones, título «Libro diario · {fecha} · {turno}», pie con la hora de impresión).
- [ ] Pruebas HTTP: aportar → fila con `usuario_id` de la sesión aunque el POST traiga otro; texto vacío rechazado; mismo `lote_uuid` no duplica; tras cerrar, aportar da error; auxiliar no puede cerrar; sin `libro` → 403; sin `<script>` ni `onclick` en línea.

### L4 · Acceso desde INDA y auditoría (AURE)
**Produces:** el libro **no** se abre a las cuentas de INDA sin AURE (solo derivación). `auditar` en `consultar_libro` y `aportar_libro`.
- [ ] Prueba: empleado de INDA vía `_sim_inda.php` → `?p=libro` 403.

### L5 · Contrato INDA ↔ AURE (INDA, otra sesión)
**Files (repo INDA):** Test `tests/ContratoAureTest.php`.
**Produces:** prueba que falla si `fichajes` pierde `usuario_id`, `tipo`, `momento_utc` o `usuarios` pierde `id`, `nombre`, `apellidos`, `email`, `activo`, `rol`, porque el libro de AURE los lee. Se despliega con el ZIP combinado.
- [ ] `vendor/bin/phpunit` en verde; commit.

## Revisión contra el spec
Cubre: quién trabajó (L2), datos relevantes y no habitual (L2), turno siguiente (L2), aportaciones con autoría fiable e inmutables (L1, L3), imprimir/PDF sin Drive (L3), cierre y conservación (L1, L3). Fuera: envío por correo, firma electrónica cualificada, alertas.
