// Helps on the page that sets up a network: finds out what only a browser can, shows the answers in the picture next to
// them, and shows each step while the network is being made. Without it, the page works as well.
const form = document.getElementById('found');
const field = name => form.elements[name];
const typed = () => ['name', 'owner', 'email', 'password'].some(name => field(name).value !== field(name).defaultValue);

export default async function found() {
  if (!form) return;
  watch('name', 'called', value => { document.getElementById('letter').textContent = [...value][0]?.toUpperCase() ?? 'N'; });
  watch('owner', 'owner-called');
  showPassword();
  chooseZone();
  if (form.dataset.plain === undefined) form.addEventListener('submit', send); // the original of 2008 answers with its first page
  if (await goSecure()) return;
  const answer = await fetch('/collective-rewrite-test', { cache: 'no-store' }).then(reply => reply.text()).catch(() => '');
  document.getElementById('rules').hidden = answer === 'rewriting works';
}

// The picture gets what people type
function watch(name, id, also) {
  const shown = document.getElementById(id);
  const usual = shown?.textContent;
  if (!shown) return;
  const show = () => { const value = field(name).value.trim(); shown.textContent = value || usual; also?.(value); };
  field(name).addEventListener('input', show);
  if (field(name).value) show();
}

// Many websites can be reached with https as well: then this page goes on there, before anybody has typed anything
async function goSecure() {
  if (location.protocol === 'https:' || /^(localhost|127\.|\[::1\]|192\.168\.|10\.)/.test(location.hostname) || typed()) return false;
  const address = `https://${location.host}`;
  const works = await Promise.race([fetch(`${address}/collective-rewrite-test`, { mode: 'no-cors', cache: 'no-store' }).then(() => true, () => false), new Promise(resolve => setTimeout(resolve, 5000, false))]);
  if (!works || typed()) return false;
  location.replace(`${address}/install.php${location.search}`);
  return true;
}

function showPassword() {
  const password = field('password');
  const row = document.createElement('div');
  const button = document.createElement('button');
  row.className = 'password-row';
  Object.assign(button, { type: 'button', textContent: 'Show' });
  button.setAttribute('aria-pressed', 'false');
  button.setAttribute('aria-label', 'Show the password');
  password.replaceWith(row);
  row.append(password, button);
  button.addEventListener('click', () => {
    const isShown = password.type === 'password';
    password.type = isShown ? 'text' : 'password';
    button.textContent = isShown ? 'Hide' : 'Show';
    button.setAttribute('aria-pressed', String(isShown));
    password.focus();
  });
}

function chooseZone() {
  const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
  const choice = field('time_zone');
  if (choice && choice.value === 'UTC' && [...choice.options].some(option => option.value === zone)) choice.value = zone;
}

// Sends the answers, and shows each step as the server reports it
async function send(event) {
  event.preventDefault();
  const progress = document.getElementById('progress');
  const steps = progress.querySelector('ol');
  steps.replaceChildren();
  mark({});
  form.hidden = true;
  progress.hidden = false;
  progress.querySelector('h2').focus();
  let last = null;
  try {
    const reply = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/x-ndjson' } });
    const reader = reply.body.pipeThrough(new TextDecoderStream()).getReader();
    for (let text = '', part = await reader.read(); ; part = await reader.read()) {
      text += part.value ?? '';
      const lines = text.split('\n');
      text = lines.pop();
      for (const line of lines) {
        last = JSON.parse(line);
        if (last.step) steps.append(Object.assign(document.createElement('li'), { textContent: last.step }));
      }
      if (part.done) break;
    }
  } catch (error) { console.error(error); }
  if (last?.key) { steps.classList.add('is-done'); enter(last.key); return; }
  progress.hidden = true;
  form.hidden = false;
  mark(last?.problems ?? { '': 'The connection was interrupted. Please open this page again to see whether the network is there.' });
}

function mark(problems) {
  for (const row of form.querySelectorAll('.has-problem')) { row.classList.remove('has-problem'); row.querySelector('.problem')?.remove(); }
  for (const control of form.querySelectorAll('[aria-invalid]')) control.removeAttribute('aria-invalid');
  const failed = document.getElementById('failed');
  failed.textContent = [problems[''], problems.url].filter(Boolean).join(' ');
  let first = null;
  for (const [name, text] of Object.entries(problems)) {
    const control = field(name)?.[0] ?? field(name);
    const row = control?.closest('.field');
    if (!row) { if (name && name !== 'url') failed.textContent += ` ${text}`; continue; }
    row.classList.add('has-problem');
    row.append(Object.assign(document.createElement('p'), { className: 'problem', id: `${name}-problem`, textContent: text }));
    control.setAttribute('aria-invalid', 'true');
    control.setAttribute('aria-describedby', `${name}-problem`);
    row.closest('details')?.setAttribute('open', '');
    first ??= control;
  }
  if (first) first.focus(); else if (failed.textContent) failed.scrollIntoView({ block: 'center' });
}

// The first way into the network: a form, because a mere address must not change anything
function enter(key) {
  const way = Object.assign(document.createElement('form'), { method: 'post', action: '/do/come_in' });
  way.append(Object.assign(document.createElement('input'), { type: 'hidden', name: 'key', value: key }));
  document.body.append(way);
  way.submit();
}

found();
