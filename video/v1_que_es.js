const { grabar, esperar } = require('./lib');
const login = async (p, h) => { await h.escribir('input[type=email]', 'lucia@ejemplo.test'); await h.escribir('input[type=password]', 'Prueba2026!'); await h.tocar('button:has-text("Entrar")', { espera: 1200 }); };
grabar('inda_1_que_es', 49.2, [
  { t: 'Hola.', a: async p => { await p.goto(require('./lib').URL + '/'); } },
  { t: 'Te cuento rápido qué es INDA.' },
  { t: 'Es la herramienta donde registramos la jornada de todo el equipo.' },
  { t: 'La ley nos obliga a anotar, cada día, a qué hora empieza y a qué hora termina cada persona.', a: login },
  { t: 'Y INDA lo hace por nosotros.', a: async (p, h) => { await h.mover(195, 300); } },
  { t: 'Desde aquí fichas, ves tu cuadrante, pides cambios de turno y consultas tus ausencias.', a: async (p, h) => { await h.bajar(380, 2500); } },
  { t: 'Todo en el mismo sitio, y también desde el móvil.', a: async (p, h) => { await h.subir(380, 800); await h.tocar('nav.pestanas >> text=Calendario', { espera: 1500 }); } },
  { t: 'Tus fichajes no se pueden borrar.', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Mi registro', { espera: 800 }); } },
  { t: 'Si te equivocas, se corrige y queda constancia de lo que pasó.', a: async (p, h) => { await h.bajar(250, 1500); } },
  { t: 'Así estamos todos protegidos.' },
  { t: 'En los siguientes vídeos te enseño cada cosa.', a: async (p, h) => { await h.subir(250, 600); await h.tocar('nav.pestanas >> text=Fichar', { espera: 500 }); } },
  { t: 'Es más fácil de lo que parece.' },
], { conSesion: false });
