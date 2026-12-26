// Songs and videos one after the other: when one has ended, the next one starts; never two at once.
export default function playlist(list) {
  const all = () => [...list.querySelectorAll('audio, video')];
  list.addEventListener('play', event => { for (const one of document.querySelectorAll('audio, video')) if (one !== event.target) one.pause(); event.target.closest('li')?.setAttribute('aria-current', 'true'); }, true);
  list.addEventListener('pause', event => event.target.closest('li')?.removeAttribute('aria-current'), true);
  list.addEventListener('ended', event => { const tracks = all(); tracks[tracks.indexOf(event.target) + 1]?.play(); }, true);
}
