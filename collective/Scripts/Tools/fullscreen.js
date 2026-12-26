// The editor fills the window, or goes back to its place. Escape leaves it as well.
export default (editor, button) => {
  const { box } = editor;
  const is = box.classList.toggle('is-full');
  button?.setAttribute('aria-pressed', is);
  document.documentElement.classList.toggle('has-full-editor', is);
  const leave = event => {
    if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector('dialog[open], [popover]:popover-open')) return;
    event.preventDefault();
    if (box.classList.contains('is-full')) editor.tools.fullscreen && import('./fullscreen.js').then(script => script.default(editor, button));
  };
  if (editor.leave) { removeEventListener('keydown', editor.leave); editor.leave = null; }
  if (is) addEventListener('keydown', editor.leave = leave);
  editor.focus();
};
