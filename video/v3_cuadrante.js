const { grabar } = require('./lib');
grabar('inda_3_cuadrante_cambio', 43.5, [
  { t: 'Aquí ves tu cuadrante: los días que trabajas y en qué turno.', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Calendario', { espera: 1500 }); await h.mover(195, 500, 40); } },
  { t: '¿Necesitas cambiar un turno con una compañera?', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Más', { espera: 600 }); } },
  { t: 'Pulsas en cambio de turno, eliges el día y con quién.', a: async (p, h) => {
      await h.tocar('a:has-text("Cambios de turno")', { espera: 1200 });
      await h.tocar('[data-fecha="2026-12-17"]', { espera: 500 });
      await h.tocar('select[name=companero]', { espera: 300 }); await p.selectOption('select[name=companero]', { label: 'Andrea Souto Pena' }); await h.esperar(600); } },
  { t: 'Antes de enviarlo, INDA te enseña una vista previa de cómo quedaría tu cuadrante y el de tu compañera.', a: async (p, h) => { await p.locator('[data-previa-cambio]').scrollIntoViewIfNeeded(); await h.bajar(150, 1200); } },
  { t: 'Así compruebas que todo cuadra.' },
  { t: 'Si hay algo que no cumple el convenio, como los descansos entre jornadas, te lo avisa.', a: async (p, h) => { await h.bajar(150, 1500); } },
  { t: 'Cuando está todo bien, lo envías, y tu responsable lo aprueba.', a: async (p, h) => { await h.tocar('button:has-text("Enviar propuesta")', { espera: 1500 }); } },
  { t: 'Mira siempre la vista previa antes de enviar.' },
  { t: 'Te ahorra problemas.' },
]);
