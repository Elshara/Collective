// Takes back what somebody has just done, without looking for the button.
import load from './load.js';
import refresh from './refresh.js';
import tell from './tell.js';

export default async function undo() {
  const body = new FormData();
  body.append('step', 'last');
  const answer = await load('/do/undo', { body });
  if (answer.moves) { location.href = answer.go; return; }
  tell(answer.message ?? answer.error, { bad: !answer.ok, ways: answer.ways });
  if (answer.ok) refresh();
}
