// Sends a file in parts, goes on after a break of the connection, and has it checked. Returns what the server knows about it.
//
//     const file = await upload(picker.files[0], { largest: 5e8, part: 4e6, progress: part => bar.value = part })
import glance from './glance.js';
import load from './load.js';
import t from './t.js';

const send = (address, part, progress) => new Promise((resolve, reject) => {
  const request = new XMLHttpRequest();
  request.open('POST', address);
  request.responseType = 'json';
  request.upload.onprogress = event => progress(event.loaded);
  request.onload = () => resolve({ status: request.status, answer: request.response ?? {} });
  request.onerror = request.ontimeout = () => reject(new Error('connection'));
  request.send(part);
});

// Sends all parts of a file. Returns the key under which the server keeps them.
async function deliver(file, { part, progress = () => {}, isWanted }) {
  let key = '';
  let at = 0;
  let failures = 0;
  while (at < file.size || !key) {
    if (!isWanted()) throw new Error('');
    let reply;
    try { reply = await send(`/xn/upload?upload=${key}&offset=${at}&total=${file.size}`, file.slice(at, at + part), loaded => progress((at + loaded) / Math.max(1, file.size))); } catch {
      if (++failures > 6) throw new Error(t('The connection broke off. Please try again.'));
      await new Promise(resolve => setTimeout(resolve, 800 * 2 ** failures));
      continue;
    }
    const { status, answer } = reply;
    if (status === 401) throw new Error(t('Please sign in again.'));
    if (status === 413 && !answer.error) { part = Math.max(65536, Math.floor(part / 2)); if (++failures > 8) throw new Error(t('The server does not accept this file.')); continue; }
    if (status !== 200 && status !== 409) { if (++failures > 4) throw new Error(answer.error === 'disk-full' ? t('There is no room left on the server.') : t('The server does not accept this file.')); await new Promise(resolve => setTimeout(resolve, 1000)); continue; }
    key = answer.upload;
    at = answer.size;
    failures = 0;
    if (!file.size) break;
  }
  progress(1);
  return key;
}

export default async function upload(file, { largest = Infinity, part = 1048576, progress = () => {}, isWanted = () => true } = {}) {
  if (file.size > largest) throw new Error(t('“{name}” is too large. {most} MB are possible.', { name: file.name, most: Math.floor(largest / 1048576) }));
  const seen = glance(file);
  const body = new FormData();
  body.append('upload', await deliver(file, { part, progress, isWanted }));
  body.append('name', file.name);
  const { picture, ...facts } = await seen;
  for (const [name, value] of Object.entries(facts)) body.append(name, value);
  // The video is fine without its picture
  if (picture) try { body.append('picture', await deliver(picture, { part, isWanted })); } catch { /* it is only a preview */ }
  const answer = await load('/do/add_file', { body });
  if (!answer.ok || !answer.result) throw new Error(answer.error ?? answer.message ?? t('The server does not accept this file.'));
  return answer.result;
}
