// Mejoras en el navegador: copiar, listas de nombres, confirmaciones y recordar páginas abiertas.
{
const $ = id => document.getElementById(id);
const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };
const KEY = 'webtools.abiertos';
const load = () => { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } };
const store = l => { try { localStorage.setItem(KEY, JSON.stringify(l.slice(0, 20))); } catch {} };

let timer;
const toast = t => { $('toast').textContent = t; $('toast').classList.add('on'); clearTimeout(timer); timer = setTimeout(() => $('toast').classList.remove('on'), 2500); };
async function copy(t) {
  try { await navigator.clipboard.writeText(t); }
  catch { // sin https el navegador no da acceso al portapapeles moderno
    const a = el('textarea', { value: t }); document.body.append(a); a.select();
    const ok = document.execCommand('copy'); a.remove();
    if (!ok) return toast('No se ha podido copiar');
  }
  toast('Copiado');
}

document.addEventListener('click', e => {
  const c = e.target.closest('[data-copy]'), s = e.target.closest('[data-sure]');
  if (c) copy(c.dataset.copy);
  if (s) { e.preventDefault(); s.textContent = s.dataset.sure; delete s.dataset.sure; s.removeAttribute('data-sure'); }
});

// Listas que dependen de los nombres escritos.
if ($('names')) {
  const names = () => {
    const seen = new Set();
    return $('names').value.split(/[\n,;]+/).map(n => n.trim().replace(/\s+/g, ' ')).filter(n => n && !seen.has(n.toLowerCase()) && seen.add(n.toLowerCase()));
  };
  const sync = () => {
    const l = names();
    $('count').textContent = l.length === 1 ? '1 persona' : `${l.length} personas`;
    document.querySelectorAll('select[data-names]').forEach(s => {
      const v = s.value || s.dataset.value || '';
      s.replaceChildren(new Option(s.dataset.names, ''), ...l.map(n => new Option(n, n)));
      s.value = l.includes(v) ? v : '';
    });
    document.querySelectorAll('#pairs li').forEach(li => { li.hidden = !li.dataset.pair.split('|').every(n => l.includes(n)); });
  };
  const fill = li => {
    const off = el('button', { type: 'button', className: 'btn sm alt', textContent: 'Quitar' });
    off.onclick = () => li.remove();
    li.replaceChildren(el('b', { textContent: li.dataset.pair.split('|').join(' y ') }), el('input', { type: 'hidden', name: 'pairs[]', value: li.dataset.pair }), off);
  };
  document.querySelectorAll('#pairs li').forEach(fill);
  if ($('addpair')) $('addpair').onclick = () => {
    const a = $('pa').value, b = $('pb').value;
    if (!a || !b || a === b) return toast('Elige dos personas distintas');
    if (![...document.querySelectorAll('#pairs li')].some(l => { const p = l.dataset.pair.split('|'); return p.includes(a) && p.includes(b); })) {
      const li = el('li'); li.dataset.pair = `${a}|${b}`; fill(li); $('pairs').append(li);
    }
    $('pa').value = $('pb').value = '';
  };
  $('names').addEventListener('input', sync);
  sync();
}

if ($('remember')) {
  const url = location.href.split('#')[0];
  store([{ url, label: $('remember').dataset.label }, ...load().filter(x => x.url !== url)]);
}
if ($('mine')) {
  const draw = () => {
    const l = load().filter(x => String(x.url).startsWith(location.origin + '/'));
    $('mine').hidden = !l.length;
    $('mine').querySelector('ul').replaceChildren(...l.map(x => {
      const off = el('button', { type: 'button', className: 'btn sm alt', textContent: 'Quitar' });
      off.setAttribute('aria-label', `Quitar ${x.label}`);
      off.onclick = () => { store(load().filter(y => y.url !== x.url)); draw(); };
      return el('li', {}, el('b', { textContent: x.label }), el('a', { className: 'btn sm', href: x.url, textContent: 'Abrir' }), off);
    }));
  };
  draw();
}

// La página de quien se ha olvidado se recarga cuando llega una respuesta.
if ($('poll')) setInterval(async () => {
  if (document.hidden) return;
  try {
    const r = await fetch(location.href.split('#')[0] + '&estado=1');
    if (r.ok && (await r.text()) !== $('poll').dataset.stamp) location.reload();
  } catch {}
}, 10000);
}
