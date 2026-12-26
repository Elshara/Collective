// Returns where to put something that has to be above everything: in the dialog that is open, or in the page.
export default function room() {
  return [...document.querySelectorAll('dialog[open]')].pop() ?? document.body;
}
