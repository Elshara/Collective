// Marks the whole text of a field as soon as somebody goes into it, so that it can be copied at once.
export default function select(field) {
  field.addEventListener('focus', () => field.select());
}
