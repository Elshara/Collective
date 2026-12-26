<?php /* A blog as Jekyll keeps it, notes of Obsidian and Notion, a web page, and what this network writes itself */
$parts['_posts/2019-05-01-red-roses.md'] = "---\ntitle: \"Red: roses\"\ntags: [garden, may]\ncategories: plants\nimage: /img/a.jpg\nauthor: Ada\n---\n\nThey are ![red](../img/a.jpg), see [ivy](../notes/Ivy.md).\n";
$parts['_drafts/later.md'] = "# Later\n\nNot yet.";
$parts['notes/Ivy.md'] = "See [[Red-roses|the other]] and ![[a.jpg|200]] and [[Nothing]].";
$parts['notes/My page 0123456789abcdef0123456789abcdef.md'] = "# My page\n\nText";
$parts['img/a.jpg'] = 'x';
$parts['about.html'] = '<html><head><title>About us</title><meta name="description" content="Who we are"></head><body><nav>Menu</nav><main><h1>About us</h1><p>We are.</p></main></body></html>';
$parts['.obsidian/x.md'] = 'no';
$records = array_column(iterator_to_array(Formats::get('documents')->read(archive($parts)), false), null, 'id');
$one = $records['_posts/2019-05-01-red-roses.md'];
[$one['title'], $one['tags'], $one['cover'], $one['person'], gmdate('Y-m-d', $one['published']), $one['base'], trim($one['text'])]  →  ['Red: roses', ['garden', 'may', 'plants'], '/img/a.jpg', ['title' => 'Ada'], '2019-05-01', '_posts', 'They are ![red](../img/a.jpg), see [ivy](../notes/Ivy.md).']
[$records['_drafts/later.md']['state'], $records['_drafts/later.md']['title'], $records['_drafts/later.md']['text']]  →  ['draft', 'Later', "\nNot yet."]
[$records['notes/Ivy.md']['title'], $records['notes/Ivy.md']['text']]  →  ['Ivy', 'See the other and ![](</img/a.jpg>) and Nothing.']
[$records['notes/My page 0123456789abcdef0123456789abcdef.md']['title'], count($records)]  →  ['My page', 5]
[$records['about.html']['title'], $records['about.html']['text'], $records['about.html']['summary'], $records['about.html']['format']]  →  ['About us', '<p>We are.</p>', 'Who we are', 'html']
$own = Format::write(Formats::get('markdown'), [make('article', ['title' => 'One', 'text' => '<p>First</p>', 'tags' => ['a']], ada()), make('recipe' === '' ? '' : 'note', ['title' => 'Two', 'text' => '<p>Second</p>'], ada())], ['title' => 'x']);
$records = iterator_to_array(Formats::get('documents')->read(file_called($own, 'all.md')), false);
array_map(fn ($one) => [$one['kind'], $one['title'], trim($one['text']), $one['tags'] ?? []], $records)  →  [['article', 'One', 'First', ['a']], ['note', 'Two', 'Second', []]]
