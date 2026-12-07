# Módulo AVD («Apunte de bolsillo») y derivación para todo el personal de INDA

Estado: **pendiente de aprobación del dueño**. Se construye en el repo de AURE (su sesión); INDA solo toca el enlace del menú. Sin datos reales en ningún repo.

## Intención
Sustituir el registro de tareas de Helpnex en planta: el auxiliar apunta por **visita a habitación**, desde el móvil, en pocos toques y sin dejar apuntes vacíos. Segundo encargo: que cualquier persona con cuenta en INDA (salvo Inspección) pueda hacer el informe de derivación hospitalaria.

Por qué: el análisis del informe de tareas (8.747 apuntes, 56 residentes, 22 trabajadores, 6,5 días) muestra que hoy `?p=avd` solo redirige a `?p=higiene`, que el 5,5 % de los apuntes quedan sin parámetro y que se guardan en lote (media 2,1 tareas en el mismo segundo).

## Entregas (una por sesión de AURE, cada una con sus pruebas y `/security-review`)
1. **AVD núcleo** (elegida por el dueño: opción A).
2. **Derivación para todo INDA** (toca INDA y AURE, se despliegan juntas).

## Entrega 1 · AVD núcleo
**Dentro:**
- Pantalla móvil `?p=avd`: lista por módulo (100, 200, 300) y habitación (habitación doble = pestañas de cama), filtro por turno según la hora, resto plegado en «Otras tareas».
- 16 actividades en 5 familias (Eliminación, Nutrición, Higiene, Movilidad, Rondas y cierre), con parámetros en botones grandes (sin desplegables nativos ni teclado) y micro-etiquetas que sustituyen el texto libre. Nunca se guarda un apunte sin parámetro.
- Combos de un toque (p. ej. comida + bocas + pañal) y guardado en lote con un identificador de visita.
- Memoria por residente: perfil fijo (bocas, aseo, revisión final, limpieza de ayudas) = último valor; ingestas, hidratación, micción, deposición, pañal = «normal» por defecto, y si el último fue anómalo se ofrece mantenerlo o pasar a normal; cambio postural = rotación automática mostrando el anterior y hace cuánto.
- Modo «Ronda de noche»: todas las camas del módulo con un solo botón «Todo OK» por fila.
- «Deshacer (5 s)» tras guardar; después, anulación (no se borra nada: el apunte queda marcado como anulado).
- 4 banderas en la ficha del residente (pauta postural, usa pañal, control de diuresis, resopón diabético) para no mostrar botones que no le tocan.
- Permiso nuevo `avd` («Apunte rápido AVD») en Competencias: por defecto médico, enfermero y auxiliar; el administrador siempre; el resto, persona a persona.

**Fuera (anti-alcance, entrega posterior si se pide):** recordatorios en vivo, alertas clínicas a enfermería (estreñimiento, deshidratación, diarrea, hematuria), QR por habitación, importar el histórico de Helpnex, duplicar curas / medicación PRN / parches (ya tienen módulos propios).

**Datos:** tablas nuevas `avd_apuntes` (residente, usuario, fecha_hora, `lote_uuid`, categoría, actividad, parámetro, `es_anomalo`, etiquetas, observaciones, anulado) y `residente_avd_ultimo` (último parámetro y racha anómala por residente y actividad, actualizada en cada guardado). Migración nueva, nunca se edita una publicada; `registros_cuidado` y `avd_registros` no se tocan.

## Entrega 2 · Derivación para todas las cuentas de INDA (salvo Inspección)
Decisión del dueño (opción B): toda cuenta activa de INDA, **menos el rol Inspección**, puede abrir y generar el informe de derivación. Consecuencias que acepta: más personas con acceso a diagnósticos y medicación.

- INDA: el botón AURE del menú (`aure_acceso`) se muestra a todas las cuentas activas excepto Inspección.
- AURE: quien entra por la sesión de INDA y está «sin acceso» solo ve la derivación (con selector de residente propio, porque no ve la lista de residentes); el resto de páginas siguen en 403. Inspección sigue sin entrar.
- Cada informe generado queda en auditoría con quién y qué residente.

## Restricciones
RGPD (salud, art. 9): mínimo necesario y trazabilidad. Contraseñas y datos reales fuera del repo. INDA y AURE se despliegan en sintonía y se entrega siempre el ZIP combinado con la estructura de Hostinger (`public_html` con `aure/`). Cada repo lo modifica su propia sesión; el contrato de INDA con AURE (tabla `usuarios`, `$_SESSION['uid']`, prefijo `aure_`) se mantiene.

## Enfoques considerados (datos del AVD)
1. Reusar `registros_cuidado`: sin tabla nueva, pero sin parámetros ni lotes, y se mezcla con higiene.
2. **Tablas nuevas** (elegida): encaja con lote, tendencia y consulta rápida.
3. Doble escritura en ambas: más fallos posibles, sin beneficio.

## Decisiones mías (revisables)
Filtro horario por turno incluido en la entrega 1; la «Ronda de noche» va en la entrega 1; el histórico de Helpnex no se importa; los umbrales (tiempo entre posturales) quedan fuera hasta que se pidan recordatorios.

## Para el constructor
Nombres exactos de actividades, textos de botones y orden de las pantallas; el mapa de habitaciones y camas se toma de lo que ya hay en AURE; pruebas con residentes inventados.
