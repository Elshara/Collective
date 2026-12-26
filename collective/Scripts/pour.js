// Fills the fields of a form with what has already been written in another one, as far as they have the same names: whoever
// changes from a post to a photo need not write everything again.
//
//     pour(new FormData(old), fresh)
export default function pour(written, part) {
  for (const control of part.querySelectorAll('.field :is(input:not([type=hidden], [type=file], [type=checkbox], [type=radio]), textarea, select)[name]')) {
    const value = written.get(control.name);
    if (typeof value !== 'string' || !value.trim()) continue;
    if (control.localName === 'select' && ![...control.options].some(one => one.value === value)) continue;
    control.value = value;
    control.form?.classList.add('is-touched');
  }
}
