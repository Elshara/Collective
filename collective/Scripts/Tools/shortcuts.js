// Shows the keys of all tools, and the signs that become formatting while one types.
import buttons from '../Editor/button.js';
import make from '../make.js';
import open from '../open.js';
import t from '../t.js';

export default editor => {
  const { groups, tools } = editor;
  const list = rows => make('dl', { class: 'keys' }, rows.map(([keys, title]) => [make('dt', {}, make('kbd', {}, keys)), make('dd', {}, title)]));
  const signs = [['# ', tools.heading_1?.title], ['## ', tools.heading_2?.title], ['- ', tools.bullets?.title], ['1. ', tools.numbers?.title], ['[ ] ', tools.checks?.title], ['> ', tools.quote?.title], ['```', tools.code_block?.title], ['---', tools.line?.title], ['**…**', tools.bold?.title], ['*…*', tools.italic?.title], ['~~…~~', tools.strike?.title], ['==…==', tools.highlight?.title], ['`…`', tools.code?.title], ['||…||', tools.spoiler?.title], ['@', tools.mention?.title], ['#', tools.hashtag?.title], [':', tools.emoji?.title], ['/', t('All tools')]].filter(([, title]) => title);
  open(make('div', {}, make('h2', {}, t('Keys')), make('p', { class: 'quiet' }, t('Alt+F10 goes to the tools, the arrow keys go through them, Escape comes back. After Escape, Tab leaves the text.')),
    make('div', { class: 'editor-keys' }, make('section', {}, make('h3', {}, t('While you type')), list(signs)), Object.entries(groups).map(([id, title]) => { const rows = Object.values(tools).filter(tool => tool.group === id && tool.keys).map(tool => [buttons.keys(tool.keys), tool.title]); return rows.length ? make('section', {}, make('h3', {}, title), list(rows)) : null; }))), { look: 'dialog-wide', ended: () => editor.focus() });
};
