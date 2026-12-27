// The one line at the bottom of a page: it grows with what is written, and Enter sends it.
export default function line(form) {
  const area = form.querySelector('textarea');
  const fit = () => { area.style.blockSize = 'auto'; area.style.blockSize = `${Math.min(area.scrollHeight + 2, innerHeight * .4)}px`; };
  area.addEventListener('input', fit);
  area.addEventListener('keydown', event => {
    if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
    event.preventDefault();
    if (area.value.trim()) form.requestSubmit();
  });
  // What has been sent is gone from the line, which is ready for the next one
  form.addEventListener('reset', () => setTimeout(() => { fit(); area.focus({ preventScroll: true }); }));
}
