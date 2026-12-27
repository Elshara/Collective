// After an action that has led to another page, the keyboard and the screen reader begin at what is said about it. If the
// address leads to a part of the page, such as a comment, the message stands before that.
export default function said(message) {
  const main = message.closest('main');
  const there = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1)));
  if (there && there !== main && main?.contains(there)) there.before(message);
  message.focus();
  message.addEventListener('end', () => { message.remove(); main?.focus({ preventScroll: true }); });
}
