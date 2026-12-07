# AVD «Apunte de bolsillo» y derivación para todo INDA · Plan de implementación

> **Para quien lo ejecute (sesión de AURE):** usa `superpowers:executing-plans` (una sola sesión, tarea a tarea). Los pasos usan casillas `- [ ]`. Cada repo lo cambia su propia sesión: las tareas 1 a 9 son de **AURE**, la tarea 10 es de **INDA**.

**Objetivo:** Sustituir el registro de tareas de Helpnex por un módulo AVD móvil en AURE y abrir el informe de derivación a todas las cuentas de INDA salvo Inspección.

**Arquitectura:** Páginas PHP en `public_html/app/paginas/avd.php` con la lógica en `app/avd.php` (guardado en lote, memoria) y `app/avd_def.php` (catálogo de actividades, funciones puras), y un único JS externo `assets/avd.js`. Tablas nuevas `avd_apuntes` y `residente_avd_ultimo`; `registros_cuidado` y `avd_registros` no se tocan. La derivación para INDA usa la sesión compartida (`sesion_inda_valida()`).

**Stack:** PHP 8 sin frameworks, MariaDB, JS sin dependencias, pruebas en `tests/prueba_reglas.sh` (bash + curl, funciones `espera`, `post`, `sql`, `codigo`).

**Spec:** `docs/superpowers/specs/2026-12-07-avd-derivacion-design.md` (repo INDA, rama `lote1-endurecimiento`). La maqueta aprobada está en https://claude.ai/artifact/DMFZ9e6KNvqYHCbPHDgLAr

## Restricciones globales
- CSP de AURE: `script-src 'self'`. **Nada de scripts ni manejadores `onclick` en línea**; todo el JS va en `assets/avd.js` y los datos por atributos `data-*`.
- Migraciones nuevas `NNN_*.sql` (la siguiente es la **031**), una sentencia por línea, repetibles. Nunca editar una publicada.
- Nada se borra: los apuntes se **anulan** (`anulado = 1`), con quién y cuándo.
- Todo POST con `verificar_csrf()`; toda acción auditada con `auditar()`.
- Sin datos reales en el repo (residentes inventados en las pruebas).
- Interfaz en español, botones táctiles ≥ 44 px, sin teclado ni desplegables nativos para elegir parámetros.
- «Módulo 100/200/300» sustituye a «planta»: se muestra `habitaciones.planta` como «Módulo N00» (planta `3` → «Módulo 300»; si ya vale `300`, tal cual).
- La foto del residente se muestra solo con el permiso `residentes` (la misma regla que `foto.php`); sin él, la inicial.
- ZIP final: INDA + carpeta `aure/` con la estructura de Hostinger (la arma la sesión de INDA).

## Foco de revisión
- Guardar sin ningún apunte marcado: debe rechazarse, nunca crear un lote vacío.
- Parámetro inventado o actividad inexistente en el POST: se rechaza (lista cerrada).
- Doble pulsación de «Guardar»: un solo lote (identificador de lote enviado por el cliente, único).
- Deshacer tras los 5 s o por otra persona sin permiso: se rechaza.
- Cambio postural: nunca repetir el mismo lado dos veces seguidas por defecto; sin historial previo no inventa un lado.
- Persona de INDA con cuenta desactivada, caducada o rol Inspección: 403 también en la derivación.
- Buscador de residentes de la derivación: máximo 10 resultados y solo con 2+ letras (no volcar la lista completa a quien no ve residentes).

---

### Tarea 1 · Migración, tablas y permiso `avd` (AURE)
**Files:** Create `public_html/app/migraciones/031_avd.sql`; Modify `public_html/app/inicio.php` (`COMPETENCIAS`); Test `tests/prueba_reglas.sh`.
**Produces:** tablas `avd_apuntes(id, residente_id, usuario_id, fecha_hora, lote_uuid CHAR(36), categoria, actividad, parametro, es_anomalo TINYINT, etiquetas VARCHAR(255), observaciones VARCHAR(255), anulado TINYINT, anulado_por INT NULL, anulado_utc DATETIME NULL)` con índices `(residente_id, actividad, fecha_hora)` y `(lote_uuid)`; `residente_avd_ultimo(residente_id, actividad, ultimo_parametro, es_anomalo, racha_anomala, fecha_hora)` con clave `(residente_id, actividad)`; columnas en `residentes`: `pauta_postural`, `usa_panal`, `control_diuresis`, `resopon_diabetico` (TINYINT, 0); competencia `avd` por defecto a `medico`, `enfermero`, `auxiliar`; entrada `'avd' => 'Apunte rápido AVD (módulo de tareas diarias)'` en `COMPETENCIAS`.
- [ ] Prueba `espera "avd: migración crea tablas y permiso"`: tras migrar, `sql "SELECT COUNT(*) FROM competencias WHERE permiso='avd'"` = 3, y `SHOW TABLES LIKE 'avd_apuntes'` devuelve fila; una segunda migración no falla.
- [ ] Ejecutar: falla. Implementar la migración y la constante; ejecutar: pasa.
- [ ] Commit.

### Tarea 2 · Catálogo y reglas de memoria (funciones puras) (AURE)
**Files:** Create `public_html/app/avd_def.php`; Test `tests/prueba_reglas.sh` (llamadas `php -r 'require ...; echo ...;'`).
**Produces:**
- `const AVD_ACTIVIDADES` con las 16 actividades del spec (clave, nombre, familia, turnos `M|T|N`, opciones, valor normal, `memoria` ∈ `pegajoso|normal|rotacion|ninguna`, `bandera` requerida o null, etiquetas permitidas). Valores exactos: ingestas y su hidratación `100%|75%|50%|25%|0%` (normal `100%`); micción `Normal|Anuria|Autónomo|Hematuria`; pañal `Sí|No (seco)`; deposición `Normal|Poca|Diarrea`; bocas `Autónomo|Auxiliar|Mixto`; postural `DLI|DLD|Sedestación|Supino`; ronda noche `Sin novedad|Despierto/Agitado`; revisión final y limpieza de ayudas con interruptores Sí/No.
- `avd_es_anomalo(string $actividad, string $parametro): bool` (cualquier valor distinto del normal en memoria `normal`; falso en `pegajoso` y `rotacion`).
- `avd_sugerir(string $actividad, ?array $ultimo): array{valor:string, candidato_anomalo:?string}`: `pegajoso` → último valor; `normal` → valor normal y, si `ultimo.es_anomalo`, `candidato_anomalo` = ese valor; `rotacion` → siguiente de `['DLI','DLD','Supino']` tras el último (sin último: `''`, sin sugerencia); `ninguna` → normal.
- `avd_actividades_del_turno(int $hora): array` (M 07–15, T 15–23, N 23–07; devuelve las claves destacadas, el resto va a «Otras tareas»).
- [ ] Pruebas: `avd_sugerir('postural',['ultimo_parametro'=>'DLI'])['valor']`=`DLD`; tras `DLD`→`Supino`; tras `Supino`→`DLI`; sin último → `''`. `avd_sugerir('miccion',['ultimo_parametro'=>'Anuria','es_anomalo'=>1])['candidato_anomalo']`=`Anuria` y `valor`=`Normal`. `avd_sugerir('bocas',['ultimo_parametro'=>'Mixto'])['valor']`=`Mixto`. `avd_es_anomalo('comida','50%')`=true, `('comida','100%')`=false. `avd_actividades_del_turno(9)` contiene `desayuno` y no `ronda_noche`; con 2 contiene `ronda_noche`.
- [ ] Falla; implementar; pasa; commit.

### Tarea 3 · Guardado en lote, memoria y anulación (AURE)
**Files:** Create `public_html/app/avd.php`; Test `tests/prueba_reglas.sh`.
**Interfaces:** consume `AVD_ACTIVIDADES`, `avd_es_anomalo`. **Produces:**
- `avd_guardar(PDO $db, array $u, int $residenteId, array $items, array $etiquetas, string $obs, string $loteUuid): int` — `$items` = lista de `['actividad'=>…, 'parametro'=>…]`; valida con la lista cerrada, rechaza vacío, rechaza lote repetido (`lote_uuid` ya usado devuelve el mismo resultado sin duplicar), transacción, inserta en `avd_apuntes` y actualiza `residente_avd_ultimo` (racha anómala +1 si anómalo, 0 si no); devuelve nº de apuntes; lanza `InvalidArgumentException` con mensaje en español.
- `avd_anular_lote(PDO $db, array $u, string $loteUuid): int` — marca `anulado`; permitido al autor durante 10 min, o a quien tenga `avd` con rol `medico|enfermero|admin` en cualquier momento; recalcula `residente_avd_ultimo` desde el último apunte no anulado; audita `avd_anular`.
- `avd_ultimos(PDO $db, array $residenteIds): array` (una sola consulta; mapa residente → actividad → fila).
- [ ] Pruebas SQL/HTTP: guardar 3 apuntes → 3 filas con el mismo `lote_uuid` y 3 filas en `residente_avd_ultimo`; segundo envío con el mismo uuid → siguen 3; envío vacío → rechazado; parámetro `Marciano` → rechazado; anular lote → `anulado=1` y `ultimo` vuelve al apunte anterior; auxiliar ajeno anulando a los 11 min → rechazado.
- [ ] Falla; implementar; pasa; commit.

### Tarea 4 · Página `?p=avd`: pestaña Residentes (AURE)
**Files:** Modify `public_html/app/paginas/avd.php` (hoy solo redirige a `higiene`); Create `public_html/assets/avd.js`, `public_html/assets/avd.css`; Test.
**Produces:** `requiere_permiso('avd')`; vista por defecto **Residentes**: rejilla de dos columnas con foto (solo con permiso `residentes`, ruta `?p=foto&id=`), nombre y «Hab. 311 A» pequeño, buscador por nombre o habitación y filtro «Todas / Módulo 100 / 200 / 300»; cada tarjeta enlaza a `?p=avd&v=ficha&id=N`. Pestañas superiores: Residentes · Habitaciones · Noche.
- [ ] Prueba: auxiliar con `avd` → 200 y contiene el nombre de un residente inventado; sin permiso → 403; la respuesta no contiene `<script>` en línea ni `onclick=`.
- [ ] Falla; implementar; pasa; commit.

### Tarea 5 · Vista Habitaciones (AURE)
**Files:** Modify `avd.php`, `avd.js`.
**Produces:** `?p=avd&v=habitaciones`: agrupada por módulo y habitación; habitación doble muestra las dos camas; entrada a la ficha con pestañas de cama; las tareas del turno destacadas arriba según `avd_actividades_del_turno(hora)`, el resto plegado en «Otras tareas».
- [ ] Prueba: habitación doble inventada con dos residentes → la respuesta lista ambas camas; módulo mostrado «Módulo 300» para planta `3`.
- [ ] Falla; implementar; pasa; commit.

### Tarea 6 · Ficha «Apunte de bolsillo» (AURE)
**Files:** Modify `avd.php`, `avd.js`, `avd.css`.
**Interfaces:** consume `avd_sugerir`, `avd_ultimos`, `avd_guardar`. **Produces:** `?p=avd&v=ficha&id=N`: filas por actividad con marca, valor sugerido y fila de botones grandes al tocar el valor; píldora ámbar «⚠ Última: {valor} · {hora}» con «Mantener» y «Pasar a Normal» cuando hay `candidato_anomalo`; postural con «anterior: {valor} hace {X}»; combos «Comida + bocas + pañal» y «Aseo de mañana»; etiquetas rápidas; solo filas aplicables según las 4 banderas del residente; botón «Guardar N apuntes y siguiente cama» que envía `lote_uuid` generado en el cliente; barra «Deshacer (5 s)» que llama a anular. POST `accion=guardar_avd` y `accion=anular_avd`.
- [ ] Pruebas HTTP: POST guardar con 2 actividades → 200 y 2 apuntes; POST sin ninguna → mensaje de error y 0 filas; la ficha de un residente con `pauta_postural=0` no contiene la fila de cambio postural.
- [ ] Falla; implementar; pasa; commit.

### Tarea 7 · Ronda de noche (AURE)
**Files:** Modify `avd.php`, `avd.js`.
**Produces:** `?p=avd&v=noche`: todas las camas del módulo elegido, un botón «Todo OK» por cama (apunte `ronda_noche` = `Sin novedad`) y «Marcar módulo revisado» (un lote con todas las camas pendientes; se puede deshacer 5 s). POST `accion=guardar_ronda` con lista de `residente_id`.
- [ ] Prueba: POST ronda con 3 residentes → 3 apuntes `ronda_noche` con el mismo lote; repetir el mismo `lote_uuid` no duplica.
- [ ] Falla; implementar; pasa; commit.

### Tarea 8 · Banderas en la ficha del residente y acceso rápido (AURE)
**Files:** Modify `public_html/app/paginas/residentes.php`, `vista.php` (menú).
**Produces:** cuatro casillas «Cambio postural pautado», «Usa pañal», «Control de diuresis», «Resopón (diabético)» al editar un residente (con el permiso `residentes_editar`); botón «📋 Apunte rápido AVD» en la barra superior móvil cuando el rol es `auxiliar` y tiene `avd`; en el menú, el permiso `avd` abre `?p=avd`.
- [ ] Prueba: guardar residente con `usa_panal=1` → columna a 1; el auxiliar ve el botón; el médico sin `avd` (quitado por persona) no lo ve.
- [ ] Falla; implementar; pasa; commit.

### Tarea 9 · Derivación para todas las cuentas de INDA salvo Inspección (AURE)
**Files:** Modify `public_html/app/inicio.php`, `public_html/app/paginas/derivacion.php`; Test.
**Produces:** `puede_derivacion_inda(): bool` — verdadero si la sesión llegó por INDA (`via_inda`), `sesion_inda_valida()` devuelve una persona activa y vigente y su `rol` ≠ `inspeccion`; `puede('derivacion')` y `requiere_permiso('derivacion')` la aceptan **solo para `derivacion`**, incluso con rol AURE `sin_acceso`; el resto de páginas siguen en 403. En `derivacion.php`, si la persona no tiene `residentes`, un buscador por nombre o habitación (mínimo 2 letras, máximo 10 resultados, solo nombre y habitación). Cada informe audita `consultar_derivacion` (ya existe).
- [ ] Pruebas con `_sim_inda.php`: empleado de INDA (rol `empleado`) → `?p=derivacion` 200 y `?p=residentes` 403; rol `inspeccion` → 403; cuenta desactivada → 403; buscar con 1 letra → sin resultados; buscar con 2 letras → ≤ 10.
- [ ] Falla; implementar; pasa; commit.

### Tarea 10 · Menú de INDA (INDA, otra sesión)
**Files (repo INDA):** Modify `public_html/app/vista.php` (`aure_acceso`); Test `tests/AureAccesoTest.php`.
**Produces:** `aure_acceso(PDO $db, array $u): bool` devuelve verdadero para toda cuenta activa y vigente con rol distinto de `inspeccion` si existe `aure/index.php`; conserva la rama de administración. Se despliega junto con la tarea 9 (ZIP combinado).
- [ ] Pruebas: con `aure/` simulada, `empleado`, `responsable`, `admin` → true; `inspeccion` → false; sin `aure/index.php` → false para todos. Pasar `vendor/bin/phpunit`.
- [ ] Commit y ZIP combinado `public_html_inda-con-aure_N.zip`.

---

## Revisión del plan contra el spec
- Cubre: pestaña de residentes con foto y habitación (T4), vista por habitación (T5), ficha con combos, memoria, tendencia, rotación y deshacer (T2, T3, T6), ronda de noche (T7), banderas y permiso (T1, T8), derivación (T9, T10), módulos 100/200/300 (restricciones globales).
- Fuera de este plan: recordatorios, alertas a enfermería, QR, histórico de Helpnex, informe diario de turno (diseño aparte, pendiente de aprobación).
