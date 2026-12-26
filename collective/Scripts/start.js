// The first script of every page. It wakes up what the page contains; everything else is loaded when it is needed.
import wake from './wake.js';
import shortcuts from './shortcuts.js';

wake(document);
shortcuts();
