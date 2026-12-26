// Takes an element away and keeps its contents.
//
//     unwrap(text.querySelector('strong'))
export default function unwrap(element) {
  const contents = [...element.childNodes];
  element.replaceWith(...contents);
  return contents;
}
