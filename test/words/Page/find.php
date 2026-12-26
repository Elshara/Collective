<?php /* Addresses that scripts and texts use lead to a page of their own */
$found = static fn ($address) => Page::find($address)?->word->name;
array_map($found, ['/api/tools', '/api/tool/link', '/api/markup', '/program/abc', '/embed/picture/abc', '/do/like', '/manage/people'])  →  ['api_tools', 'api_tool', 'api_markup', 'program', 'embed_picture', 'do', 'manage_people']
array_map($found, ['/thing', '/person', '/space', '/kind'])  →  [null, null, null, null]
