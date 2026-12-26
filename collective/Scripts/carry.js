// Carries on with long work while the page is open: one slice after the other, so that nobody has to wait for the next turn of
// the jobs. Each answer brings the state with a new form, which goes on in the same way until there is nothing left to do.
//
//     <form data-does="carry" action="/do/carry_import" method="post">…
import load from './load.js';
import put from './put.js';
import refresh from './refresh.js';

const rest = time => new Promise(resolve => { setTimeout(resolve, time); });

export default async function carry(form) {
  await rest(300);
  for (let failures = 0; form.isConnected && failures < 10;) {
    const began = Date.now();
    let answer = null;
    try { answer = await load(form.getAttribute('action'), { body: new FormData(form), isQuiet: true }); } catch { failures++; await rest(3000 * failures); continue; }
    if (!form.isConnected) return;
    if (answer.result !== 'running') { refresh(); return; }
    // Somebody else is at work at the moment, such as the jobs or another window
    if (Date.now() - began < 1000) await rest(1500);
    put(answer);
    return;
  }
}
