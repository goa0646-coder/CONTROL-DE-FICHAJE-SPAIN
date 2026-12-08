const { grabar } = require('./lib');
grabar('inda_5_anuncios', 27.9, [
  { t: 'Los avisos importantes del centro llegan por INDA.', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Más', { espera: 600 }); await h.tocar('a:has-text("Anuncios")', { espera: 1200 }); } },
  { t: 'Abres el anuncio y lo lees con calma.', a: async (p, h) => { await h.tocar('a.item >> nth=0', { espera: 1000 }); await h.bajar(150, 1500); } },
  { t: 'Al final, pulsas «Lo he leído».', a: async (p, h) => { await h.tocar('button:has-text("Lo he leído")', { espera: 1500 }); } },
  { t: 'Con eso queda registrado que lo has visto.' },
  { t: 'Solo tienes que confirmarlo una vez.' },
  { t: 'Si hay algo que no entiendas, pregunta a tu responsable.' },
]);
