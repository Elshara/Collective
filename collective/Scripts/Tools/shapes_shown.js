// Shows frames and names around the parts of the text, or hides them.
export default (editor, button) => { const is = editor.page.classList.toggle('shows-parts'); button?.setAttribute('aria-pressed', is); };
