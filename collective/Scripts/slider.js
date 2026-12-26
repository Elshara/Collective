// Shows the number that a slider stands for.
export default function slider(box) {
  const input = box.querySelector('input');
  const output = box.querySelector('output');
  input.addEventListener('input', () => { output.textContent = input.value; });
}
