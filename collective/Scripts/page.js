// A field for an address: offers pages of this network while somebody types words, and the headings of the text after "#".
import load from './load.js';
import suggest from './suggest.js';
import t from './t.js';

export default function page(input) {
  const { editor } = input.closest('dialog') ?? {};
  const isAddress = text => /^([a-z][a-z0-9+.-]*:|[/?]|www\.)/i.test(text) || /^\S+\.[a-z]{2,}([/?#]|$)/i.test(text) || text.includes('@');
  const places = async words => {
    const { default: headings } = await import('./Editor/headings.js');
    return headings(editor.page, true).filter(one => one.title.toLowerCase().includes(words)).slice(0, 12).map(one => ({ title: one.title, about: t('A heading in this text'), icon: 'hash', address: `#${one.element.id}` }));
  };
  suggest(input, {
    words: () => { const text = input.value.trim(); return isAddress(text) || (text.startsWith('#') && !editor) || text.startsWith('#t-') ? null : text; },
    from: async words => (words.startsWith('#') ? places(words.slice(1).toLowerCase()) : (words.length < 2 ? [] : (await load(`/part/suggest/all?words=${encodeURIComponent(words)}`, { isQuiet: true })).filter(one => one.address && one.id !== 'search'))),
    pick: one => {
      input.value = one.address;
      // The name of the page is a better text for the link than its address
      const text = input.form?.querySelector('[name=text]');
      if (text && !text.value) text.value = one.title;
      input.dispatchEvent(new Event('input', { bubbles: true }));
    },
    isFirstChosen: false,
  });
}
