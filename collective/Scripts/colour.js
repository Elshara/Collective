// The field with all colours and the field with the value change each other.
export default function colour(box) {
  const [value, picker] = box.querySelectorAll('input');
  picker.tabIndex = 0;
  picker.addEventListener('input', () => {
    value.value = picker.value;
    picker.classList.remove('is-empty');
    value.dispatchEvent(new Event('input', { bubbles: true }));
  });
  value.addEventListener('input', () => {
    const isColour = /^#[0-9a-f]{6}$/i.test(value.value);
    if (isColour) picker.value = value.value;
    picker.classList.toggle('is-empty', !isColour);
  });
}
