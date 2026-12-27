// The field for a new post on top of a feed: opens with a click, keeps what has been written until it is sent.
export default function composer(details) {
  const form = details.querySelector('form');
  const key = `draft ${location.pathname}`;
  const area = form.querySelector('textarea');
  const write = text => { area.value = text; area.dispatchEvent(new Event('written')); area.dispatchEvent(new Event('input', { bubbles: true })); };
  let kept = '';
  try { kept = localStorage.getItem(key) ?? ''; } catch { /* private window */ }
  details.addEventListener('toggle', () => {
    if (!details.open) return;
    if (kept && !area.value) write(kept);
    kept = '';
    setTimeout(() => (form.querySelector('.editor [contenteditable]') ?? area).focus(), 60);
  });
  form.addEventListener('input', () => { try { if (area.value.trim()) localStorage.setItem(key, area.value); else localStorage.removeItem(key); } catch { /* private window */ } });
  form.addEventListener('done', () => {
    try { localStorage.removeItem(key); } catch { /* private window */ }
    form.reset();
    write('');
    form.classList.remove('is-touched');
    const hadFocus = details.contains(document.activeElement);
    details.open = false;
    if (hadFocus) details.querySelector('summary').focus({ preventScroll: true });
  });
}
