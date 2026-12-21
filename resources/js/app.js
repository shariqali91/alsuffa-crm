import Alpine from 'alpinejs';

window.Alpine = Alpine;

// ── Qirat sample on the teacher application: record in the browser, or upload a file. Both fill the same <input name="qirat">.
Alpine.data('qiratRecorder', (maxSeconds = 180, minSeconds = 20) => ({
  state: 'idle', // idle | recording | ready | denied | unsupported
  seconds: 0, url: null, name: '', error: '',
  rec: null, stream: null, timer: null,
  init() {
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) this.state = 'unsupported';
    // Optional, but a recording still in progress would be lost: ask to stop it first.
    this.$el.closest('form')?.addEventListener('submit', (e) => {
      if (this.state === 'recording') { e.preventDefault(); this.error = 'Stop the recording first.'; this.$el.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    });
  },
  get clock() { const s = this.seconds; return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); },
  async start() {
    this.error = '';
    try {
      this.stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: false, noiseSuppression: true } });
    } catch { this.state = 'denied'; return; }
    const type = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported(t)) || '';
    const chunks = [];
    this.rec = new MediaRecorder(this.stream, type ? { mimeType: type, audioBitsPerSecond: 64000 } : {});
    this.rec.ondataavailable = (e) => e.data.size && chunks.push(e.data);
    this.rec.onstop = () => {
      this.stream.getTracks().forEach((t) => t.stop());
      clearInterval(this.timer);
      if (this.seconds < minSeconds) { this.reset(); this.error = `That was only ${this.seconds} seconds. Please recite for at least ${minSeconds} seconds.`; return; }
      const mime = (this.rec.mimeType || 'audio/webm').split(';')[0];
      const ext = { 'audio/mp4': 'm4a', 'audio/ogg': 'ogg' }[mime] || 'webm';
      this.use(new File([new Blob(chunks, { type: mime })], `qirat-recording.${ext}`, { type: mime }), true);
    };
    this.seconds = 0;
    this.rec.start(1000);
    this.state = 'recording';
    this.timer = setInterval(() => { if (++this.seconds >= maxSeconds) this.stop(); }, 1000);
  },
  stop() { if (this.rec?.state === 'recording') this.rec.stop(); },
  picked() { const f = this.$refs.file.files[0]; if (f) this.use(f, false); },
  use(file, recorded) {
    if (recorded) { const dt = new DataTransfer(); dt.items.add(file); this.$refs.file.files = dt.files; }
    if (this.url) URL.revokeObjectURL(this.url);
    this.url = URL.createObjectURL(file);
    this.name = recorded ? `Recording · ${this.clock}` : file.name;
    this.state = 'ready'; this.error = '';
  },
  reset() {
    this.$refs.file.value = '';
    if (this.url) URL.revokeObjectURL(this.url);
    this.url = null; this.name = ''; this.seconds = 0;
    this.state = navigator.mediaDevices?.getUserMedia && window.MediaRecorder ? 'idle' : 'unsupported';
  },
}));

Alpine.start();

// ── Every password field gets an eye button to show or hide what was typed.
const EYE = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"h-4 w-4\" aria-hidden=\"true\"><path d=\"M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0\" /><circle cx=\"12\" cy=\"12\" r=\"3\" /></svg>";
const EYE_OFF = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\" class=\"h-4 w-4\" aria-hidden=\"true\"><path d=\"M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49\" /><path d=\"M14.084 14.158a3 3 0 0 1-4.242-4.242\" /><path d=\"M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143\" /><path d=\"m2 2 20 20\" /></svg>";
function addEye(input) {
  if (input.dataset.eye) return;
  input.dataset.eye = '1';
  const wrap = document.createElement('span');
  wrap.className = 'relative block';
  input.before(wrap);
  wrap.append(input);
  input.classList.add('pe-11');
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'absolute inset-y-0 end-0 flex w-11 items-center justify-center text-ink-400 hover:text-ink-700 disabled:opacity-40';
  const paint = () => {
    const shown = input.type === 'text';
    b.innerHTML = shown ? EYE_OFF : EYE;
    b.setAttribute('aria-label', shown ? 'Hide password' : 'Show password');
    b.setAttribute('aria-pressed', String(shown));
  };
  b.addEventListener('click', () => { input.type = input.type === 'password' ? 'text' : 'password'; paint(); input.focus(); });
  paint();
  wrap.append(b);
}
document.querySelectorAll('input[type=password]').forEach(addEye);
// Hide passwords again before a form is sent, so the browser's password manager still recognises them.
document.addEventListener('submit', (e) => e.target.querySelectorAll?.('input[data-eye]').forEach((i) => { i.type = 'password'; }), true);

// ── Page-change progress bar: starts on link clicks and form submits, finishes when the new page loads.
const bar = document.getElementById('nav-progress');
let timer;
function startProgress() {
  if (!bar) return;
  clearInterval(timer);
  let w = 8;
  bar.classList.add('on');
  bar.style.width = w + '%';
  timer = setInterval(() => { w = Math.min(90, w + (90 - w) * 0.12); bar.style.width = w + '%'; }, 200);
}
document.addEventListener('click', (e) => {
  const a = e.target.closest('a[href]');
  if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  if (a.target === '_blank' || a.hasAttribute('download')) return;
  const url = new URL(a.href, location.href);
  if (url.origin !== location.origin || url.pathname.startsWith('/api/') || /\/(pdf|export|files|receipt)\//.test(url.pathname)) return;
  if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
  startProgress();
}, true);
window.addEventListener('pageshow', () => { clearInterval(timer); if (bar) { bar.style.width = '100%'; setTimeout(() => bar.classList.remove('on'), 200); } });

// ── Forms: confirm when asked, show "Working…" on the submit button and block double submits.
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { e.preventDefault(); return; }
  if (form.dataset.busy) { e.preventDefault(); return; }
  if (form.target === '_blank' || (form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
  form.dataset.busy = '1';
  const btn = e.submitter || form.querySelector('button[type=submit], button:not([type])');
  // Disable only after the browser has collected the form data, so the clicked button's own name/value is still sent.
  if (btn) setTimeout(() => { btn.dataset.label = btn.innerHTML; btn.disabled = true; btn.innerHTML = 'Working…'; }, 0);
  startProgress();
});

// ── Toasts disappear after a few seconds.
document.querySelectorAll('[data-toast]').forEach((t) => setTimeout(() => t.remove(), 6000));

// ── Charts (Chart.js is only downloaded on pages that have a chart).
const charts = document.querySelectorAll('canvas[data-chart]');
if (charts.length) {
  import('./charts.js').then((m) => charts.forEach((c) => m.draw(c)));
}

// ── "Join class" buttons unlock 10 minutes before the start.
document.querySelectorAll('[data-join]').forEach((el) => {
  const start = Date.parse(el.dataset.start);
  const end = start + Number(el.dataset.duration) * 60000;
  const tick = () => {
    const now = Date.now();
    const open = now >= start - 10 * 60000 && now <= end;
    el.querySelector('[data-open]')?.classList.toggle('hidden', !open);
    el.querySelector('[data-locked]')?.classList.toggle('hidden', open || now > end);
  };
  tick();
  setInterval(tick, 20000);
});

// ── Copy buttons
document.addEventListener('click', async (e) => {
  const b = e.target.closest('[data-copy]');
  if (!b) return;
  try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Copied'; } catch { /* ignore */ }
});

// ── Files over 4 MB are stopped before uploading, with a clear message.
document.addEventListener('change', (e) => {
  const input = e.target;
  if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
  const max = Number(input.dataset.max || 4 * 1024 * 1024);
  const tooBig = [...(input.files || [])].some((f) => f.size > max);
  const msg = `This file is larger than ${Math.round(max / 1048576)} MB. Please choose a smaller file.`;
  input.setCustomValidity(tooBig ? msg : '');
  let note = input.parentElement.querySelector('[data-file-note]');
  if (tooBig && !note) { note = document.createElement('p'); note.dataset.fileNote = '1'; note.setAttribute('role', 'alert'); note.className = 'mt-1 text-sm text-red-700'; input.after(note); }
  if (note) note.textContent = tooBig ? msg : '';
});
