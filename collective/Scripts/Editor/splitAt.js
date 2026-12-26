// Splits a block where the caret is, and returns the second half.
//
//     const rest = splitAt(paragraph, range)
export default function splitAt(block, range) {
  const tail = document.createRange();
  tail.setStart(range.endContainer, range.endOffset);
  tail.setEnd(block, block.childNodes.length);
  const rest = block.cloneNode(false);
  rest.removeAttribute('id');
  rest.append(tail.extractContents());
  block.after(rest);
  return rest;
}
