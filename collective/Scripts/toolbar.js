// A toolbar, worked like that of a program: it is one stop for the Tab key, the arrows go from one function to the next, Home and End to the first and the last one,
// and Escape goes back to where somebody was before. What holds something opens with the arrow down as well (see pull.js).
import where from './Menu/where.js';

export default function toolbar(box) {
  const isTurned = document.documentElement.dir === 'rtl';
  const all = () => [...box.querySelectorAll('.tool')].filter(one => !one.closest('[hidden]'));
  const hold = now => { for (const one of all()) one.tabIndex = one === now ? 0 : -1; };
  if (!all().length) return;
  hold(all().find(one => one.getAttribute('aria-current') === 'page') ?? all()[0]);
  box.addEventListener('focusin', event => { const tool = event.target.closest('.tool'); if (tool) { hold(tool); tool.scrollIntoView({ block: 'nearest', inline: 'nearest' }); } });
  box.addEventListener('keydown', event => {
    const tool = event.target.closest('.tool');
    if (!tool || event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    const tools = all();
    const at = tools.indexOf(tool);
    const [on, before] = isTurned ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
    const to = { [on]: at + 1, [before]: at - 1, Home: 0, End: -1 }[event.key];
    if (to !== undefined) tools[(to + tools.length) % tools.length].focus();
    else if (event.key === 'Escape' && box.closest('.menu-bar')) where()();
    else return;
    event.preventDefault();
  });
}
