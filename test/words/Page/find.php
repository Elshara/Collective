<?php /* Addresses that scripts and texts use lead to a page of their own */
$found = static fn ($address) => Page::find($address)?->word->name;
array_map($found, ['/part/tools', '/part/tool/link', '/part/markup', '/program/abc', '/embed/picture/abc', '/do/like', '/manage/people'])  →  ['part_tools', 'part_tool', 'part_markup', 'program', 'embed_picture', 'do', 'manage_people']
array_map($found, ['/idea', '/person', '/space', '/kind'])  →  [null, null, null, null]
