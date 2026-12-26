// The first script of every page. It wakes up what the page contains; everything else is loaded when it is needed.
import wake from './wake.js';
import shortcuts from './shortcuts.js';
import worker from './worker.js';

wake(document);
shortcuts();
if (new URLSearchParams(location.search).has('taken')) import('./taken.js').then(script => script.default(document.querySelector('form[action="/do/publish"]')));
addEventListener('load', () => setTimeout(worker, 1500), { once: true });
