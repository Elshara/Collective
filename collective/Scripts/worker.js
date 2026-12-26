// Asks the browser to keep the script that works in the background: for members, and wherever the network is installed.
export default async function worker() {
  if (!navigator.serviceWorker) return null;
  if (!document.body.dataset.person && !matchMedia('(display-mode: standalone)').matches && !navigator.serviceWorker.controller) return null;
  const registration = await navigator.serviceWorker.register('/worker.js').catch(() => null);
  // Whoever is not signed in any more leaves no pages behind
  if (!document.body.dataset.person) navigator.serviceWorker.controller?.postMessage('forget');
  return registration;
}
