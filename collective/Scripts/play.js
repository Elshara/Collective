// Something from another website, or a program: is loaded into a frame when somebody clicks on it.
import make from './make.js';

export default function play(link) {
  link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    const isProgram = !!link.closest('.program');
    const frame = make('iframe', {
      src: link.dataset.frame + (isProgram ? '' : (link.dataset.frame.includes('?') ? '&' : '?') + 'autoplay=1'), title: link.dataset.title, allowfullscreen: true, allow: 'autoplay; fullscreen; picture-in-picture; encrypted-media; clipboard-write', referrerpolicy: 'strict-origin-when-cross-origin',
      sandbox: isProgram ? 'allow-scripts allow-forms allow-pointer-lock allow-downloads' : 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation allow-forms',
    });
    link.replaceWith(frame);
    frame.focus();
  });
}
