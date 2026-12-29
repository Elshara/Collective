// Tells what is below a finger that rests. On iPhones and iPads browsers say nothing about it, so it is timed here, and then the same event happens as on every other device.
// A finger that has moved wants to scroll, two fingers want to enlarge, and what a finger does when it is lifted after that is no click.
export default function hold(part = document) {
  let timer = 0, from = null;
  const end = () => clearTimeout(timer);
  part.addEventListener('touchstart', event => {
    end();
    if (event.touches.length > 1) return;
    const { target, clientX, clientY } = from = event.touches[0];
    timer = setTimeout(() => {
      const isTaken = !target.dispatchEvent(new PointerEvent('contextmenu', { bubbles: true, cancelable: true, clientX, clientY, pointerType: 'touch' }));
      if (isTaken) part.addEventListener('touchend', lifted => lifted.preventDefault(), { once: true, passive: false });
    }, 500);
  }, { passive: true });
  part.addEventListener('touchmove', ({ touches: [now] }) => { if (Math.hypot(now.clientX - from.clientX, now.clientY - from.clientY) > 10) end(); }, { passive: true });
  for (const name of ['touchend', 'touchcancel', 'scroll']) part.addEventListener(name, end, { passive: true, capture: true });
}
