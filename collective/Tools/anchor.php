<?php
namespace Collective;
return ['title' => 'Place to link to', 'icon' => 'anchor', 'group' => 'insert', 'order' => 3, 'about' => 'A link to “#name” leads there', 'words' => 'anchor bookmark jump id', 'is' => 'span[id]:empty', 'takes' => ['name'],
    'fields' => ['name' => ['title' => 'Name', 'required' => true, 'most' => 60]],
    'make' => static fn (array $values): Html => Html::span(['id' => Text::slug($values['name'])]),
    'read' => static fn (object $node): array => ['name' => preg_replace('/^t-/', '', $node->has['id'] ?? '')]];
