# Entregas (ZIP para public_html)

Cada ZIP es el contenido de `public_html` + `config.ejemplo.php` (sin pruebas, vendor ni datos). Se sube a Hostinger y se descomprime sobre `public_html`; las migraciones se aplican solas.

| Versión | Qué trae |
|---|---|
| ~~2026.11.27e~~ | 27/11/2026 | **RETIRADA, no subir**: rompe la web en MariaDB (migración 031) y falla en 60 pruebas. Sustituida por 2026.11.27f. |
| 2026.11.26g | Botón de mantenimiento (cerrar INDA a la plantilla) |
| 2026.11.26h | Borrar cuadrante entre fechas |
| 2026.11.26i | Recuperar contraseña por el SMTP |
| 2026.11.26j | Motivo real cuando falla el correo |
| 2026.11.27b | Cambios voluntarios aunque incumplan el convenio, una sola firma en anuncios, aviso sin tipos de ausencia |
| 2026.11.27c | Límite de intentos por conexión y 2FA por cuenta, display_errors off |
| 2026.11.27d | Vista previa de cambio mañana ⇄ tarde/noche |
| 2026.11.27f | Lo mismo que la 27d + los arreglos buenos de la 27e (correo, ausencias, intentos al firmar), corregidos y con las 180 pruebas en verde |
| 2026.11.30a | Turno partido: excepción de horas diarias por turno (los descansos se siguen exigiendo) y horas del turno descontando la pausa |
| 2026.12.06b | Como 06a + login sin delatar emails por el tiempo + enlace a AURE integrado en el repo (`aure_acceso` y `paginas/aure.php`, que solo estaban en Hostinger). El ZIP con la carpeta `aure/` se arma aparte (INDA + `aure/` tal como está en Hostinger). Migración 033 |
| 2026.12.07a | Como 06b + el enlace a AURE aparece a toda cuenta activa salvo Inspección (derivación hospitalaria para todo el personal). Se entrega junto con AURE (AVD + derivación, rama `avd-apunte-rapido`). Sin migraciones nuevas de INDA |
| 2026.12.09a | Se puede fichar la entrada hasta 1 hora antes del turno (antes 10 min); ese tiempo no cuenta: las horas empiezan en el horario, salvo a quien tiene horas extra preautorizadas o horario flexible. El fichaje original no se modifica. Sin migraciones nuevas |
| **2026.12.09b** | Como 09a + «Instalar la app» más fácil: caja también en Mi perfil y, en Android, instrucciones del menú ⋮ si Chrome no ofrece el botón. Sin migraciones nuevas |
| **2026.12.09c** | Como 09b + la hoja Turnos del libro acepta «Pausa (min)» (turnos partidos) y, con el departamento en blanco, conserva el que ya tiene el turno. Sin migraciones nuevas |
| **2026.12.09d** | Como 09c + en Importar, casilla «Sustituir lo anterior» (quita el cuadrante planificado de las personas del Excel desde hoy hasta fin de año y desactiva los turnos antiguos sin uso). Sin migraciones nuevas |
| **2026.12.09e** | Como 09d + «Pueden ver sus turnos hasta» admite 7 y 14 días (bloqueo semanal). Sin migraciones nuevas |
| **2026.12.09f** | Como 09e + en Administración, «Ocultar las fechas desde … hasta …» al trabajador (sin «hasta» = en adelante). Sin migraciones nuevas |
| **2026.12.09g** | Como 09f + de noche no se cierra la jornada hasta 10 h desde la entrada; en Ausencias cada tipo muestra cuántos días quedan; móvil: barras sin desenfoque ni rebote y sesión de 8 h sin actividad. Sin migraciones nuevas |
| **2026.12.09h** | Como 09g + móvil: fuentes e imágenes en caché 30 días y texto comprimido. Sin migraciones nuevas |
| **2026.12.09i** | Como 09h + «Asuntos propios» se desactiva y queda solo «Libre disposición» (6 días); el código AP del Excel pasa a Libre disposición. **Migración 034** (automática) |
| **2026.12.09j** | Como 09i + móvil/iPhone: barra superior fija (no se mueve con la imagen al abrir desde el icono de inicio). Sin migraciones nuevas |
| **2026.12.09k** | Como 09j + los errores de pantalla del móvil (JavaScript) se guardan en Administración → Diagnóstico con usuario, móvil y página; Diagnóstico enseña si OPcache está activo. Sin migraciones nuevas |
| **2026.12.09l** | Como 09k + si una pantalla de fichar lleva horas abierta y la sesión ha cambiado, ya no sale una página de texto en blanco: vuelve a la app con el aviso «no se ha guardado nada, vuelve a pulsar»; el botón dice «Fichando…» mientras espera el GPS (10 s máx.); caché de la app más robusta; el fichaje no falla si la base de datos corta la transacción. Sin migraciones nuevas |
| **2026.12.09l + AURE 8be3fa9** | (ZIP 37) INDA igual que 09l. AURE: la cuenta se bloquea 15 minutos tras 5 intentos fallidos (también emails que no existen); tope general de 30 fallos por IP. Sin migraciones |
| **2026.12.09l + AURE dfe73a3** | (ZIP 38) Como ZIP 37 + el límite de 5 intentos de AURE ya no se salta con peticiones simultáneas (20 a la vez → exactamente 5 fallos). Sin migraciones |
| **2026.12.09l + AURE 229896a** | (ZIP 39) Como ZIP 38 + el bloqueo de intentos de AURE usa la cuenta real (no el texto escrito del email). Sin migraciones |
| **2026.12.10g + AURE c869216** | ZIP 48. Horarios partidos: dos franjas por día (p. ej. 09:45–12:15 y 15:45–18:15); las horas se calculan solas y el calendario las enseña. Migración 037: reactiva RECEPCIÓN (letra R) con su descanso. |
| **2026.12.10h + AURE c869216** | ZIP 49. Letra propia y única para cada tipo de ausencia (V, LD, IT, AT, CF, EX, EO, FA, HF, MT, NM, PN, PP, PR, TD, VM), editable en Horarios → Tipos de ausencia; el calendario, el Excel de carga y la exportación la usan. Migración 038. |
| **2026.12.10i + AURE c869216** | ZIP 50. Una «F» del cuadrante es festivo de esa persona aunque el día no sea festivo del centro (ya no sale «D»). Migración 039: festivos 2027 (nacionales, Galicia y Pontedeume: 8 y 10 sept.). |
| **2026.12.10j + AURE c869216** | ZIP 51. Importar personas acepta la columna «Fichaje automático»; una casilla vacía de centro, departamento u horario ya no borra lo que tenía la persona. |
| **2026.12.10k + AURE c869216** | ZIP 52. La columna «Fichaje automático» de la importación solo se aplica a quien puede activarlo en la ficha. |
| **2026.12.10l + AURE c869216** | ZIP 53. Migración 040: el turno «HORARIO ENFERMERIA» (EN) se desactiva y lo que lo usaba pasa a «ENFERMERIA MAÑANA» (E). |
| 2026.12.10m + AURE c869216 | Nuevo tipo «Baja por maternidad» (BM, migración 041). Al pulsar un día con baja o ausencia se ve el turno teórico con sus horas y «0 h efectivas». |
| 2026.12.10n + AURE c869216 | Nueva página «Bajas y vacaciones» (Administración): tipo, fecha de inicio, fecha de fin y personas; lista de lo ya puesto con botón Anular. |
| 2026.12.10o + AURE c869216 | «Bajas y vacaciones»: bloque «Quitar baja o vacaciones de fecha a fecha» (anula, recorta o parte la baja). |
| 2026.12.10p + AURE c869216 | Nueva página «Descargar calendarios» (Administración): Excel del año o de un mes tal como se ve en el calendario, con hoja Leyenda. |
| 2026.12.10q + AURE c869216 | Nóminas y documentos con acuse de recibo como los anuncios: DNI, firma con el dedo, certificado PDF, se ven al firmar, lista de firmados/pendientes y recordatorio (migración 042). |
| **2026.12.10r + AURE c869216** | Igual que 10q; además «Recordar a los pendientes» solo para administración o para quien subió el documento (revisión de seguridad). |
| **2026.12.10f + AURE c869216** | Ausencias → Pedir: el tipo se elige con botones grandes en vez de desplegable (falla menos en móviles). |
| **2026.12.10e + AURE c869216** | Calendario: administración puede poner desde la ventana del día (con «Aplicar hasta») ausencias (IT, vacaciones, libre disposición, compensación de festivos, maternidad…) y festivos. Migración 036: tipo «Compensación de festivos» y cargos con el nombre bien escrito (Ayudante de cocina, Administrador, Limpieza, Recepcionista). |
| 2026.12.10d + AURE c869216 | Calendario agrupado por cargo (una banda por cargo con su color, y cada persona marcada con el de su cargo; «Sin cargo» al final). Importar desde Excel: casillas editables a mano antes de importar («Aplicar cambios» vuelve a revisar) y acceso directo «Importar desde Excel» en el menú, debajo de Empresa. |
| 2026.12.10c + AURE c869216 | Migración 035: se desactivan (no se borran) los turnos Recepción, Refuerzo 4 horas, Terapia ocupacional, Horario enfermería, Horario médico y «andrea to 2026»; los Auxiliar no se tocan. Rango de fechas del calendario: validación estricta (fechas reales, tope de 62 días). |
| 2026.12.10b + AURE c869216 | Calendario: el mismo turno en varios días seguidos (pulsa el primer día y elige «Aplicar hasta»; máx. 62 días, cada día pasa por las reglas del convenio y se avisa a la persona una sola vez). |
| 2026.12.10a + AURE c869216 | Calendario, cuadrante y planificación: al bajar con el ratón (o el dedo) la fila de los días y la columna de nombres se quedan fijas. Probado con 60 personas en escritorio y móvil. |
| 2026.12.09n + AURE c869216 | Velocidad: informes y calendario leen horarios, festivos, reglas, fichajes y ausencias una sola vez por pantalla (informes: de 1.367 a unas 580 consultas con 60 personas); iconos de la app de 235 KB a 24 KB. Medido en móvil simulado (iPhone, 3G lento): fichar carga en ~0,3 s, sin desbordes laterales. |
| 2026.12.09m + AURE c869216 | Seguridad: intentos de login, PIN y 2 pasos de INDA de uno en uno (sin carrera); comprobación semanal de la cadena de hashes con aviso por correo; contenido real de los archivos subidos; CSP en modo solo informe (se ve en Diagnóstico); pruebas de páginas sin permiso. AURE: **migración 034** (índices por fecha) y prueba de páginas públicas. INDA tiene migraciones nuevas: no |
| 2026.12.06a | Endurecimiento: redes permitidas con IP exacta, escapado en nóminas y calendario, avisos push solo a servicios de navegadores (máx. 10 por persona), comprobación del emisor en Google, sesión estricta, límite de tamaño al importar Excel. Sin migraciones nuevas; incluye lo de 05a |
| 2026.12.05a | Cierre automático a las 12 h sin turno o flexible; las horas contadas no pasan del turno salvo horas extra preautorizadas (Usuarios) o horario flexible; columna «Exceso sin autorizar» en informes. Migración 033 |

`inda-esquema.sql`: esquema completo de la base de datos (para instalar desde cero).
| **2026.12.10s + AURE c869216** | Ratios: el turno «AUXILIAR 4º» (4) cuenta como «AUXILIAR MAÑANA» (migración 043, columna `cuenta_como`); ya no sale «faltan» cuando hay auxiliares en el 4. |
| **2026.12.10t + AURE 5e75a41** | INDA: el contador de horas se para a la hora de fin del turno y sale «Turno terminado, falta fichar la salida». AURE: «Escanear informe» en el alta de residente (IA, con revisión, sin guardar el documento). |
| **2026.12.10u + AURE 5e75a41** | **Última (ZIP 62).** El turno de peluquería (PE) queda con «excepción de horas diarias» (migración 044): pasa de 9 h como aviso, no como bloqueo. |
