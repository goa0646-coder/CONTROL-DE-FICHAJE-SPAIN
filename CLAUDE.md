# Reglas del proyecto INDA

> Trabajamos en paralelo con otros agentes (Antigravity). Lee también [AGENTS.md](AGENTS.md), [docs/EXPERIENCIA.md](docs/EXPERIENCIA.md) y [docs/ESTADO.md](docs/ESTADO.md). El repo es la única fuente de verdad; cada ZIP se guarda en `entregas/`.

- **Nombre**: el sistema se llama **INDA**. Nada de "Fichaje", "Control horario" ni nombres de terceros (Woffu, etc.) como marca. Diseño, nombres y textos propios.
- **Registro de jornada (art. 34.9 ET)**: inicio y fin diario por persona; hora del servidor (UTC, se muestra en Europe/Madrid); conservación **4 años**; acceso del trabajador, representantes e Inspección.
- **Fichajes inmutables**: la tabla `fichajes` solo admite INSERT (triggers + cadena de hashes). Nunca UPDATE/DELETE. Los errores se arreglan con una `correccion` trazable; el original se sigue viendo.
- **Nada se borra**: bajas = `activo=0`. Excepción: coordenadas GPS a los 12 meses (RGPD).
- **Contraseñas y secretos nunca en el repo**: `config-inda.php` vive fuera de `public_html` y está en `.gitignore`. Ni datos reales de empleados.
- **Esquema**: solo con migraciones nuevas `public_html/app/migraciones/NNN_*.sql`. Nunca editar una ya publicada.
- **Pruebas antes de cada ZIP**: `vendor/bin/phpunit` en verde (MySQL real) antes de `bin/empaquetar.sh`. Cada función nueva lleva su prueba.
- **ZIP limpio para public_html**: `bin/empaquetar.sh` → `dist/inda.zip` (contenido de `public_html` + `config.ejemplo.php`, sin tests, vendor, .git ni docs) y `dist/inda.sql`.
- **Hosting**: Hostinger compartido, PHP 8 + MySQL, sin Node, con cron. Sin frameworks ni dependencias en producción.
- **Respuestas cortas y en español.**

## Forma de trabajar

- Una tarea por sesión.
- Ejecuta `/security-review` antes de cada ZIP y corrige lo grave.
- Al final de cada respuesta, indica en una línea qué skills usaste.
- No revises lo ya hecho salvo que `/security-review` encuentre algo.
- Usa `superpowers:verification-before-completion` antes de decir que algo funciona o de entregar un ZIP.
- Usa `superpowers:systematic-debugging` ante cualquier fallo.
- Usa `superpowers:brainstorming` solo para funciones nuevas grandes.
- Modelo: al empezar cada sesión y si la tarea cambia, di en una frase cuál conviene: Sonnet si es sencilla; Opus si es difícil (dinero, seguridad, fallos raros o decisiones grandes). Yo no puedo cambiarlo: lo cambia el dueño con `/model`.
- Ahorro de tokens: la ejecución mecánica larga (muchos archivos, cambios repetitivos, búsquedas amplias) va a un subagente `model: haiku` con instrucciones cerradas. Lo trivial (1-2 comandos) se hace directo: lanzar un agente cuesta más.

## Skills
- Las skills (`ponytail`, `prompt-master`, `find-skills`) están dentro del repo (`.claude/skills/`).

## Complementos y candados
- En tu **primera respuesta** de cada sesión, carga la skill `ponytail` (nivel full) y aplícala a todo el trabajo, no solo al código. Si `ponytail` no aparece entre tus skills, avisa al dueño antes de seguir. Sus otras funciones están disponibles: `/ponytail-review` antes de cada entrega, `/ponytail-audit` cuando el dueño pida revisar el proyecto entero y `/ponytail-debt` para ver atajos pendientes.
- La sesión se compacta sola al llegar a ~395.000 tokens (`.claude/settings.json`).
- Dentro del repo (funcionan en la nube y en el PC): skills de superpowers (`brainstorming`, `writing-plans`, `systematic-debugging`, `test-driven-development`, `verification-before-completion`, `requesting-code-review`…; donde ponga `superpowers:X` usa la skill `X`), `frontend-design` para pantallas, y Context7 (`.mcp.json`): consúltalo antes de usar una función o librería que no conozcas bien.
- Complementos del PC: security-guidance, php-lsp y hookify (la revisión de seguridad automática también ha corrido en la nube).
- Agentes en `.claude/agents/`: seguridad, diseño y comprobación final.
- **Revisión antes de entregar: preguntar SIEMPRE al dueño.** Antes de cada entrega pregunta si quiere correr `/code-review`, `/simplify` y `/ponytail-review` (gastan tokens) y recomienda cuáles según el riesgo (dinero, datos o seguridad: las tres). No las ejecutes sin su «sí». Si dice que no, entrega y dilo en el resumen.
- `.claude/hooks/guardia.sh` bloquea editar contraseñas y migraciones ya publicadas, y revisa la sintaxis de cada `.php`. Si bloquea algo, no lo esquives: avisa al dueño.

## Ahorro de tokens (trabajo por código)
- Con mucho volumen (ZIP, listados, informes, hojas): explorar con un script y traer solo conteos, excepciones y las líneas a decidir. No volcar archivos ni listados enteros en la conversación.
- Todo resultado lleva su conteo (hecho/total/pendiente) y el comando que lo produjo, para poder repetirlo.
- Un script puede leer y contar; **nunca modifica datos** sin el «sí» del dueño.
- Lo ambiguo va a «por clasificar»; no se adivina. Entidades y negocios no se mezclan.
- Leer con búsqueda o por rangos (no archivos enteros), no releer lo ya leído, y empezar por `docs/TRASPASO.md`.
- Tarea pequeña (1-2 llamadas): hacerla directa, sin script.
- **Auditorías:** revisar `docs/AUDITORIA_COMUN.md` (errores ya vistos) en cada cambio de dinero, datos o seguridad, y añadir allí cada error nuevo.
