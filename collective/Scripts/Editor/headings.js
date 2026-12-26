// Returns the headings of the text with their level, and gives each a name that links can lead to.
//
//     headings(editor.page).map(one => one.title)
export default function headings(page, isNamed = false) {
  const names = new Set([...page.querySelectorAll('[id]')].map(one => one.id));
  return [...page.querySelectorAll('h1, h2, h3, h4, h5, h6')].filter(one => !one.closest('[data-keeps], .contents')).map(element => {
    const title = element.textContent.replace(/\u200b/g, '').trim();
    if (isNamed && !element.id && title) {
      const name = `t-${title.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '').slice(0, 50) || 'part'}`;
      let free = name;
      for (let n = 2; names.has(free); n++) free = `${name}-${n}`;
      names.add(element.id = free);
    }
    return { element, title, level: Number(element.localName[1]) };
  });
}
