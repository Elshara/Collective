// Splits an element so that it contains nothing but one node: what stands before and after it moves into copies.
//
//     isolate(text, text.parentNode.closest('strong'))
export default function isolate(node, element) {
  for (let one = node; one !== element; one = one.parentNode) {
    const parent = one.parentNode;
    if (one.previousSibling) {
      const before = parent.cloneNode(false);
      while (parent.firstChild !== one) before.append(parent.firstChild);
      parent.before(before);
      parent.removeAttribute('id');
    }
    if (one.nextSibling) {
      const after = parent.cloneNode(false);
      after.removeAttribute('id');
      while (one.nextSibling) after.append(one.nextSibling);
      parent.after(after);
    }
  }
  return element;
}
