// One of the four questions of a form: its line says how it is answered, also after something has been changed in it.
export default function question(details) {
  const says = details.querySelector('.question-answer');
  const tell = () => {
    const answers = [];
    for (const control of details.querySelectorAll('.question-body :is(input, select, textarea, [contenteditable])')) {
      if (control.type === 'hidden' || control.type === 'password' || control.type === 'search' || control.closest('[hidden], .is-off, template, .editor textarea')) continue;
      let text = '';
      if (control.localName === 'select') text = control.value === '' ? '' : [...control.selectedOptions].map(one => one.textContent.trim()).join(', ');
      else if (control.type === 'checkbox' || control.type === 'radio') text = control.checked && control.value !== '' ? (control.closest('label')?.innerText ?? '').split('\n')[0].trim() : '';
      else if (control.type === 'file') text = [...control.files].map(file => file.name).join(', ');
      else text = (control.isContentEditable ? control.innerText : control.value ?? '').trim();
      if (text) answers.push(text.length > 40 ? `${text.slice(0, 38)} …` : text);
    }
    says.textContent = answers.slice(0, 4).join(' · ') + (answers.length > 4 ? ' …' : '') || says.dataset.answer;
  };
  details.addEventListener('change', tell);
  details.addEventListener('input', tell);
}
