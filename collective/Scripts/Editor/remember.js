// Remembers how the text looks now, so that it can be undone. What is typed in one go becomes one step.
//
//     remember(editor)    remember(editor, 'type')
const most = 200;

export default function remember(editor, kind = '') {
  const { page, past } = editor;
  if (editor.mode !== 'rich') return;
  page.normalize();
  const path = (node, at) => {
    const steps = [at];
    for (let one = node; one !== page; one = one.parentNode) steps.unshift([...one.parentNode.childNodes].indexOf(one));
    return steps;
  };
  const chosen = getSelection();
  const now = chosen.rangeCount && page.contains(chosen.anchorNode) && page.contains(chosen.focusNode) ? chosen.getRangeAt(0) : null;
  const place = now ? [path(now.startContainer, now.startOffset), path(now.endContainer, now.endOffset)] : null;
  const html = [...page.childNodes].map(node => node.outerHTML ?? node.data);
  const last = past.states[past.at];
  if (last && last.html.length === html.length && last.html.every((one, n) => one === html[n])) { if (place) last.place = place; return; }
  const goesOn = kind && kind === past.kind && Date.now() - past.time < 1500 && past.at > 0 && past.at === past.states.length - 1;
  if (goesOn) past.states[past.at] = { html, place };
  else {
    past.states.length = past.at + 1;
    past.states.push({ html, place });
    if (past.states.length > most) past.states.shift();
    past.at = past.states.length - 1;
  }
  past.kind = kind;
  past.time = Date.now();
}
