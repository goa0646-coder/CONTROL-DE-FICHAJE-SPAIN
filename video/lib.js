// Ayudas de grabación: cursor/toques visibles, escenas con reloj y exportación a mp4.
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path'), { execSync } = require('child_process');
const URL = process.env.INDA_URL || 'http://localhost:8080';
const SALIDA = process.env.VIDEO_SALIDA || path.join(__dirname, 'salida'); // fuera de git (ver .gitignore)
const CURSOR = `(() => {
  const c = document.createElement('div');
  c.style.cssText = 'position:fixed;z-index:2147483647;width:30px;height:30px;margin:-15px 0 0 -15px;border-radius:50%;background:rgba(15,23,42,.35);border:2px solid #fff;box-shadow:0 0 0 1px rgba(15,23,42,.5);pointer-events:none;left:-50px;top:-50px;transition:transform .12s';
  const poner = () => document.documentElement.appendChild(c);
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', poner) : poner();
  addEventListener('mousemove', e => { c.style.left = e.clientX + 'px'; c.style.top = e.clientY + 'px'; }, true);
  addEventListener('mousedown', e => { c.style.transform = 'scale(.7)'; const r = document.createElement('div');
    r.style.cssText = 'position:fixed;z-index:2147483646;pointer-events:none;border-radius:50%;border:3px solid #2563eb;width:20px;height:20px;margin:-10px 0 0 -10px;left:' + e.clientX + 'px;top:' + e.clientY + 'px;transition:all .5s;opacity:.9';
    document.documentElement.appendChild(r); requestAnimationFrame(() => { r.style.transform = 'scale(3.5)'; r.style.opacity = '0'; }); setTimeout(() => r.remove(), 600); }, true);
  addEventListener('mouseup', () => { c.style.transform = ''; }, true);
})();`;
const esperar = ms => new Promise(r => setTimeout(r, ms));

// Frases = trozos del guion cortados en . ? ! (así se unieron los audios, con 0,45 s de silencio).
// escenas: [{ t: 'frase', a: async (p) => {...} }]; cada frase dura según sus palabras.
function tiempos(escenas, audio) {
  const pal = escenas.map(e => e.t.trim().split(/\s+/).length), W = pal.reduce((a, b) => a + b, 0);
  const util = audio - 0.45 * (escenas.length - 1);
  let t = 0;
  return escenas.map((e, i) => { const ini = t; t += pal[i] / W * util + 0.45; return ini; });
}

async function login(p, email) {
  await p.goto(URL + '/');
  await p.fill('input[type=email]', email); await p.fill('input[type=password]', 'Prueba2026!');
  await p.click('button:has-text("Entrar")'); await p.waitForURL(/p=/);
}

async function sesion(email) { // sin grabar: guarda la sesión para empezar ya dentro
  const b = await chromium.launch(), c = await b.newContext({ viewport: { width: 390, height: 844 }, locale: 'es-ES', timezoneId: 'Europe/Madrid' });
  const p = await c.newPage(); await login(p, email);
  const s = await c.storageState(); await b.close(); return s;
}

const ayudas = p => ({
  async mover(x, y, pasos = 25) { await p.mouse.move(x, y, { steps: pasos }); },
  async tocar(sel, opts = {}) {
    const l = typeof sel === 'string' ? p.locator(sel).first() : sel;
    await l.scrollIntoViewIfNeeded(); await esperar(700);
    const b = await l.boundingBox(); await this.mover(b.x + b.width / 2, b.y + b.height / 2); await esperar(200);
    await p.mouse.down(); await esperar(90); await p.mouse.up(); await esperar(opts.espera ?? 500);
  },
  async escribir(sel, txt) { await this.tocar(sel, { espera: 150 }); await p.keyboard.type(txt, { delay: 45 }); await esperar(300); },
  async bajar(px, ms = 900) { // desplazamiento suave
    const n = 20; for (let i = 0; i < n; i++) { await p.mouse.wheel(0, px / n); await esperar(ms / n); } },
  async subir(px, ms = 900) { await this.bajar(-px, ms); },
  esperar,
});

// Graba un vídeo. escenas: ver arriba. audio: segundos del audio. Escribe salida/<nombre>.webm|mp4 y <nombre>_escenas.txt
async function grabar(nombre, audio, escenas, { email = 'lucia@ejemplo.test', conSesion = true } = {}) {
  fs.rmSync(SALIDA + '/tmp_' + nombre, { recursive: true, force: true }); fs.mkdirSync(SALIDA, { recursive: true });
  const total = audio + 1, ini = tiempos(escenas, audio);
  const b = await chromium.launch();
  const c = await b.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, locale: 'es-ES', timezoneId: 'Europe/Madrid',
    hasTouch: false, storageState: conSesion ? await sesion(email) : undefined, recordVideo: { dir: SALIDA + '/tmp_' + nombre, size: { width: 780, height: 1688 } } });
  await c.addInitScript(CURSOR);
  const p = await c.newPage(); if (conSesion) await p.goto(URL + '/?p=fichar'); const h = ayudas(p), t0 = Date.now(), seg = () => (Date.now() - t0) / 1000;
  const lista = [];
  for (let i = 0; i < escenas.length; i++) {
    const falta = ini[i] - seg(); if (falta > 0) await esperar(falta * 1000); else if (falta < -0.5) console.log(`  ⚠ escena ${i + 1} llega ${(-falta).toFixed(1)} s tarde`);
    lista.push(`${seg().toFixed(1)}\t${escenas[i].t}`);
    await escenas[i].a?.(p, h);
  }
  const resto = total - seg(); if (resto > 0) await esperar(resto * 1000);
  fs.writeFileSync(`${SALIDA}/${nombre}_escenas.txt`, lista.join('\n') + `\n${seg().toFixed(1)}\t(fin)\n`);
  await c.close(); await b.close();
  const w = fs.readdirSync(`${SALIDA}/tmp_${nombre}`)[0];
  execSync(`ffmpeg -y -loglevel error -i ${SALIDA}/tmp_${nombre}/${w} -t ${total.toFixed(2)} -r 25 -c:v libx264 -pix_fmt yuv420p -an ${SALIDA}/${nombre}.mp4`);
  fs.rmSync(`${SALIDA}/tmp_${nombre}`, { recursive: true });
  console.log(`${nombre}.mp4 listo (${total.toFixed(1)} s)`);
}
module.exports = { grabar, login, URL, esperar };
