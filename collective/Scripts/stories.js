// Stories fill the screen one after the other, each for some seconds. Hold to stop, tap at the side to go on.
import icon from './icon.js';
import make from './make.js';
import open from './open.js';
import t from './t.js';

export default function stories(row) {
  const people = [...row.querySelectorAll('[data-stories]')];
  row.addEventListener('click', event => {
    const link = event.target.closest('[data-stories]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    let person = people.indexOf(link);
    let at = 0;
    let clock;
    let isStill = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const bars = make('div', { class: 'story-bars', 'aria-hidden': 'true' });
    const scene = make('div', { class: 'story-scene' });
    const about = make('p', { class: 'story-about' });
    const list = () => JSON.parse(people[person].dataset.stories);
    const go = step => {
      at += step;
      if (at < 0) { person = Math.max(0, person - 1); at = 0; }
      if (at >= list().length) { people[person].classList.add('seen'); person++; at = 0; if (person >= people.length) { dialog.close(); return; } }
      show();
    };
    const show = () => {
      clearTimeout(clock);
      const story = list()[at];
      const seconds = story.video ? 0 : 6;
      const film = story.video ? make('video', { src: story.video, playsinline: true, controls: true, onended: () => go(1) }) : null;
      scene.style.background = story.colour || '';
      scene.replaceChildren(film ?? (story.picture ? make('img', { src: story.picture, alt: story.alt || '' }) : ''), story.text ? make('p', { class: 'story-text' }, story.text) : '');
      about.replaceChildren(make('a', { href: story.address }, people[person].textContent), ` · ${story.when}`);
      bars.replaceChildren(...list().map((one, n) => make('i', { class: n < at ? 'is-past' : (n === at ? 'is-now' : null), style: `--seconds:${seconds || 1}s` })));
      bars.classList.toggle('is-still', isStill);
      film?.play().catch(() => {});
      if (seconds && !isStill) clock = setTimeout(() => go(1), seconds * 1000);
    };
    const hold = make('button', { type: 'button', class: 'round plain story-hold', 'aria-label': t('Stop'), 'aria-pressed': isStill ? 'true' : 'false', onclick: () => { isStill = !isStill; hold.setAttribute('aria-pressed', isStill ? 'true' : 'false'); hold.replaceChildren(icon(isStill ? 'play' : 'pause')); show(); } }, icon(isStill ? 'play' : 'pause'));
    const dialog = open(make('div', { class: 'story' }, bars, scene, about, hold, make('button', { type: 'button', class: 'story-back', 'aria-label': t('Back'), onclick: () => go(-1) }), make('button', { type: 'button', class: 'story-on', 'aria-label': t('Next'), onclick: () => go(1) })), { title: t('Stories'), look: 'story-dialog', ended: () => clearTimeout(clock) });
    dialog.addEventListener('keydown', press => { const step = { ArrowLeft: -1, ArrowRight: 1 }[press.key]; if (step) { press.preventDefault(); go(step); } });
    show();
  });
}
