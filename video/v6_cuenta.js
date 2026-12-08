const { grabar, URL } = require('./lib');
grabar('inda_6_cuenta', 43.0, [
  { t: 'Tu cuenta tiene tus datos personales.', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Más', { espera: 600 }); await h.tocar('text=Lucía Prado Vidal', { espera: 1500 }); } },
  { t: 'Vamos a protegerla.', a: async (p, h) => { await h.bajar(900, 1500); } },
  { t: 'Activa la verificación en dos pasos.' },
  { t: 'Cada vez que entres, además de tu contraseña, pedirá un código.', a: async (p, h) => { await h.bajar(300, 1500); } },
  { t: 'Así, aunque alguien conozca tu contraseña, no puede entrar.' },
  { t: '¿Te has olvidado de la contraseña?', a: async (p, h) => { await p.evaluate(() => scrollTo(0, 0)); await h.tocar('nav.pestanas >> text=Más', { espera: 600 }); await h.tocar('text=Salir', { espera: 1500 }); } },
  { t: 'Pulsa «recuperar contraseña» y te llegará un correo para elegir otra.', a: async (p, h) => { await h.tocar('a:has-text("olvidado")', { espera: 1200 }); await h.escribir('input[type=email]', 'lucia@ejemplo.test'); await h.tocar('form button >> nth=0', { espera: 1500 }); } },
  { t: 'Y una cosa importante: nunca compartas tu contraseña, ni con tus compañeros ni con tu responsable.' },
  { t: 'Nadie del equipo te la va a pedir.' },
]);
