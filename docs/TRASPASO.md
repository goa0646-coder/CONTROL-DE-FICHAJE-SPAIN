# Traspaso — INDA (30/11/2026)

## Versiones
- **master: 2026.11.30a** (migración más alta 032, 181 pruebas en verde en GitHub). ZIP en `entregas/inda-2026.11.30a.zip`.
- **Hostinger**: sin confirmar qué versión hay subida. Comprobarlo abajo en el menú de INDA. La **2026.11.27e está retirada** (rompe la web en MariaDB): si está subida, subir la 30a encima.
- Uso real desde el 1/12/2026, en paralelo con el sistema anterior.

## Módulos hechos
Fichar (web, móvil instalable, quiosco con PIN, GPS por centro, pausas y pausa automática, fichaje automático), correcciones trazables, registro inmutable con cadena de hashes, equipo en tiempo real, horarios y turnos (excepción de horas diarias por turno, p. ej. el partido), planificación y generador de cuadrantes con convenio (VI Convenio residencias Galicia), ratios, sobrantes y presencia de enfermería, cambios de turno entre compañeros (vista previa; voluntarios aunque incumplan si los dos marcan la casilla), ausencias y vacaciones con saldos, borrar cuadrante por fechas, calendario del trabajador con días visibles limitados, bolsa de horas, informes e Inspección (cuenta sin contraseña, protocolo, descargables), anuncios con acuse de recibo (una firma + PDF + «Lo he leído»), documentos y nóminas, contratos, cifrado de DNI/NSS/nacimiento y 2FA (activables), valoraciones ocultas solo para el dueño, IA (Gemini) solo para el dueño, importación desde Excel, avisos (app, correo, push), mantenimiento (cerrar INDA a la plantilla), diagnóstico, cron cada 15 min.

## Ramas pendientes
- `ag-backlog-tareas` (PR #71, Antigravity): solo añade a `docs/ESTADO.md` la lista de tareas de Antigravity (móvil, pruebas, textos, rendimiento, accesibilidad). **Sin fusionar**: sus pruebas fallaron porque salió del master roto del 27/11. Rehacer sobre el master actual o cerrar.
- Todas las demás ramas ya están fusionadas (squash) y se pueden borrar.

## Documentos (Claude Docs)
- Dossier RGPD y hosting: https://claude.ai/artifact/6bPEohSdYe5xMfezWYpofT
- Memoria técnica y declaración responsable: https://claude.ai/artifact/2y32na9nm5r2ieZKB7nGCt
- Guía de la plantilla: https://claude.ai/artifact/SRfjda3ZsBM4eGQGsaP5Nq
- Normas de uso y protección de datos: https://claude.ai/artifact/WvAhk8gDQL4bQ9gSCGT4fg
- En el repo: `AGENTS.md` (normas para todos los agentes), `docs/EXPERIENCIA.md`, `docs/ESTADO.md`, `docs/HOSTINGER.md`, `entregas/README.md`.

## Decisiones importantes
- El repo es la única fuente de verdad; nunca editar el servidor a mano. Una rama y un PR por tarea; Antigravity trabaja igual.
- Funciones ocultas (valoraciones, apuntes, IA/OCR) solo para la cuenta del dueño; nadie puede tocar esa cuenta.
- Anuncios: una sola firma de acuse de recibo; la lectura se marca aparte.
- Cambios que incumplen el convenio: solo si los dos lo aceptan por su voluntad; la empresa decide (aviso: el descanso de 12 h es derecho necesario).
- Turno partido: puede pasar de las horas diarias (aviso); descansos y resto del convenio se exigen.
- Los trabajadores no descargan registros. Se rechazó usar criterios encubiertos en las valoraciones.

## Siguientes pasos (por prioridad)
1. Subir **2026.11.30a** a Hostinger y comprobar la versión en el menú; copia de la BD en hPanel antes.
2. Dejar activa la regla «master protegido» en GitHub (Settings → Rules): debe poner «targeting 1 branch» (solo `master`). El 30/11 aún no frenaba.
3. Correo: «Enviar correo de prueba» en Empresa → Correo; si falla, el motivo sale en pantalla y en Diagnóstico.
4. Revisar en producción los tipos de ausencia activos y el turno partido en el calendario.
5. Pendiente del dueño: dos administradores más (nombre y email), formato de Nominasol, nombre oficial del convenio.
6. Antigravity: rehacer el backlog (PR #71) y empezar por la revisión en móvil.
