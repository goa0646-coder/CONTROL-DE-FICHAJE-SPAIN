const { grabar } = require('./lib');
grabar('inda_4_ausencia', 32.6, [
  { t: 'Si necesitas ausentarte, vacaciones, un asunto personal o una cita médica, lo pides desde INDA.', a: async (p, h) => { await h.tocar('nav.pestanas >> text=Ausencias', { espera: 1500 }); } },
  { t: 'Pulsas en nueva ausencia, eliges el tipo y los días.', a: async (p, h) => {
      await h.bajar(200, 800);
      await h.tocar('[data-fecha="2026-12-22"]', { espera: 300 }); await h.tocar('[data-fecha="2026-12-24"]', { espera: 300 });
      await h.tocar('select[name=tipo_id]', { espera: 300 }); await p.selectOption('select[name=tipo_id]', { label: 'Vacaciones' }); await h.esperar(500); } },
  { t: 'En el calendario ves lo que ya tienes pedido y los días que te quedan disponibles.', a: async (p, h) => { await h.tocar('form[data-ausencia] button:has-text("Pedir"), form[data-ausencia] button >> nth=-1', { espera: 1500 }); await p.evaluate(() => scrollTo({ top: 0, behavior: 'smooth' })); await h.esperar(1200); } },
  { t: 'Tu responsable recibe la solicitud y te contesta.', a: async (p, h) => { await h.bajar(500, 1500); } },
  { t: 'Te llegará un aviso con la respuesta.', a: async (p, h) => { await p.evaluate(() => scrollTo({ top: 0, behavior: 'smooth' })); await h.esperar(600); await h.tocar('a.campana >> visible=true', { espera: 1200 }); } },
  { t: 'Pídelo con tiempo, y así lo organizamos mejor entre todos.' },
]);
