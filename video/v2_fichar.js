const { grabar, URL } = require('./lib');
grabar('inda_2_fichar', 49.4, [
  { t: 'Vamos a fichar.', a: async p => { await p.goto(URL + '/'); } },
  { t: 'Entras en INDA con tu usuario y tu contraseña.', a: async (p, h) => { await h.escribir('input[type=email]', 'lucia@ejemplo.test'); await h.escribir('input[type=password]', 'Prueba2026!'); await h.tocar('button:has-text("Entrar")', { espera: 1000 }); } },
  { t: 'Cuando llegues al trabajo, pulsas el botón de entrada.', a: async (p, h) => { await h.mover(300, 200); } },
  { t: 'Verás una confirmación con la hora.', a: async (p, h) => { await h.tocar('button:has-text("Entrar")', { espera: 800 }); } },
  { t: 'Y al terminar tu turno, pulsas salida.', a: async (p, h) => { await h.tocar('button:has-text("Salir"), button:has-text("Salida")', { espera: 800 }); } },
  { t: 'Ya está.' },
  { t: 'No te preocupes por la hora: la pone el sistema, no tu teléfono.', a: async (p, h) => { await h.mover(195, 300); await h.bajar(200, 1200); } },
  { t: 'Si se te olvida fichar, o lo haces mal, no pasa nada.', a: async (p, h) => { await h.subir(200, 500); await h.tocar('nav.pestanas >> text=Más', { espera: 600 }); } },
  { t: 'Avisa a tu responsable y se corrige.', a: async (p, h) => { await h.tocar('a:has-text("Correcciones")', { espera: 1200 }); } },
  { t: 'El fichaje original se sigue viendo, y la corrección queda anotada.', a: async (p, h) => { await h.bajar(250, 1500); } },
  { t: 'Recuerda: ficha al llegar y al irte.', a: async (p, h) => { await h.subir(250, 500); await h.tocar('nav.pestanas >> text=Fichar', { espera: 500 }); } },
  { t: 'Nada más.' },
], { conSesion: false });
