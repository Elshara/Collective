// Shows a field of a form only while its conditions are met, as the server does it (see Conditions/). What is hidden is not sent.
//
//     <div class="field" data-field="spot" data-when='[["where","in",["spot","both"]]]'>
const list = value => (Array.isArray(value) ? value : String(value ?? '').split(',')).map(one => String(one).trim());
const amount = value => { const date = Date.parse(value); return value !== '' && !Number.isNaN(Number(value)) ? Number(value) : (Number.isNaN(date) ? NaN : date / 1000); };
const meets = {
  is: (has, wants) => has.some(one => list(wants).includes(one)) || (!has.length && String(wants ?? '') === ''),
  isnt: (has, wants) => !meets.is(has, wants),
  in: (has, wants) => has.some(one => list(wants).includes(one)),
  out: (has, wants) => !meets.in(has, wants),
  contains: (has, wants) => has.join(' ').toLowerCase().includes(String(wants).toLowerCase()),
  lacks: (has, wants) => !meets.contains(has, wants),
  starts: (has, wants) => has.join(' ').toLowerCase().startsWith(String(wants).toLowerCase()),
  more: (has, wants) => amount(has[0] ?? '') > amount(wants),
  less: (has, wants) => amount(has[0] ?? '') < amount(wants),
  before: (has, wants) => amount(has[0] ?? '') < amount(wants),
  after: (has, wants) => amount(has[0] ?? '') > amount(wants),
  between: (has, wants) => amount(has[0] ?? '') >= amount(list(wants)[0]) && amount(has[0] ?? '') <= amount(list(wants)[1]),
  filled: has => has.length > 0,
  empty: has => has.length === 0,
  yes: has => has.length > 0 && has[0] !== '0',
  no: has => !meets.yes(has),
};

export default function when(form) {
  if (form.followsConditions) return;
  form.followsConditions = true;
  const values = name => [...new FormData(form)].filter(([key]) => key === name || (key.startsWith(`${name}[`) && key !== `${name}[sent]`)).map(([, value]) => (value instanceof File ? value.name : value)).filter(value => value !== '');
  const isMet = conditions => conditions.every(condition => {
    if (condition[0] === 'any' || condition[0] === 'all') return condition[0] === 'any' ? condition[1].some(one => isMet([one])) : isMet(condition[1]);
    const [name, how, wants] = condition;
    return meets[how] ? meets[how](values(name), wants) : true;
  });
  const show = () => {
    // One field can depend on another that depends on a third, so go through them until nothing changes any more
    for (let round = 0; round < 6; round++) {
      let hasChanged = false;
      for (const row of form.querySelectorAll('[data-when]')) {
        const isShown = isMet(JSON.parse(row.dataset.when));
        if (row.hidden === !isShown) continue;
        row.hidden = !isShown;
        for (const control of row.querySelectorAll('input, select, textarea, button')) control.disabled = !isShown;
        hasChanged = true;
      }
      if (!hasChanged) break;
    }
  };
  form.addEventListener('input', show);
  form.addEventListener('change', show);
  form.addEventListener('reset', () => setTimeout(show));
  show();
}
