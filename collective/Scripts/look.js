// A picture in a list or a post opens large; arrows or swiping lead to the next one.
import icon from './icon.js';
import make from './make.js';
import open from './open.js';
import t from './t.js';

export default function look(link) {
  link.addEventListener('click', event => {
    const picture = link.querySelector('img');
    if (!picture || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    const all = [...(link.closest('[data-items], .gallery, .pictures') ?? link.parentElement).querySelectorAll('[data-does~=look]')].filter(one => one.querySelector('img'));
    let at = all.indexOf(link);
    const image = make('img', { class: 'large-picture' });
    const caption = make('p', { class: 'large-caption' });
    const show = to => {
      at = (to + all.length) % all.length;
      const small = all[at].querySelector('img');
      const address = new URL(all[at].dataset.large || small.currentSrc || small.src, location.href);
      if (!all[at].dataset.large) { address.search = `width=${Math.min(2400, Math.ceil(innerWidth * devicePixelRatio / 400) * 400)}`; }
      image.src = address;
      image.alt = small.alt;
      caption.replaceChildren(all[at].dataset.large ? small.alt : make('a', { href: all[at].href }, all[at].getAttribute('aria-label') || small.alt || t('Have a look')), all.length > 1 ? ` · ${at + 1} / ${all.length}` : '');
      const near = all[(at + 1) % all.length].querySelector('img');
      if (near) new Image().src = near.src.replace(/\?.*/, address.search);
    };
    const button = (step, name, title) => make('button', { type: 'button', class: `round large-step ${name}`, 'aria-label': title, onclick: () => show(at + step) }, icon(name));
    const stage = make('div', { class: 'large' }, image, all.length > 1 ? [button(-1, 'chevron-left', t('Previous picture')), button(1, 'chevron-right', t('Next picture'))] : null, caption);
    show(at);
    const dialog = open(stage, { title: t('Pictures'), look: 'large-dialog', ended: () => all[at]?.focus() });
    dialog.addEventListener('keydown', press => { const step = { ArrowLeft: -1, ArrowRight: 1 }[press.key]; if (step && all.length > 1) { press.preventDefault(); show(at + step); } });
    let from = null;
    stage.addEventListener('pointerdown', down => { from = down.pointerType === 'mouse' ? null : down.clientX; });
    stage.addEventListener('pointerup', up => { if (from !== null && Math.abs(up.clientX - from) > 50 && all.length > 1) show(at + (up.clientX < from ? 1 : -1)); from = null; });
  });
}
