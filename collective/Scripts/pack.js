// Puts the fields of a long form into one, because PHP drops whatever comes after the first thousand. See Input/whole.php.
//
//     pack(new FormData(form))
export default function pack(data) {
  const all = [...data];
  if (all.length < 500) return data;
  const packed = new FormData();
  packed.set('_all', JSON.stringify(all.filter(([, value]) => typeof value === 'string')));
  for (const [name, value] of all) if (typeof value !== 'string') packed.append(name, value);
  return packed;
}
