<?php
namespace Collective;
return ['title' => 'Program code', 'icon' => 'code-block', 'group' => 'paragraph', 'order' => 10, 'bar' => 2, 'keys' => 'Ctrl+Alt+E', 'about' => 'Several lines, with colours for the language', 'words' => 'source snippet pre programming', 'is' => 'pre', 'takes' => ['code'],
    'fields' => ['code' => ['title' => 'Code', 'type' => 'code', 'required' => true, 'size' => 'large'], 'language' => ['title' => 'Language', 'type' => 'choice', 'grows' => true, 'options' => array_combine($names = ['bash', 'c', 'cpp', 'csharp', 'css', 'diff', 'go', 'html', 'java', 'javascript', 'json', 'kotlin', 'lua', 'markdown', 'perl', 'php', 'python', 'r', 'ruby', 'rust', 'scss', 'shell', 'sql', 'swift', 'typescript', 'xml', 'yaml'], $names)]],
    'make' => static fn (array $values): Html => Html::pre(Html::code(['class' => $values['language'] ? 'language-' . preg_replace('/[^\w+#-]/', '', strtolower($values['language'])) : null], $values['code'])),
    'read' => static fn (object $node): array => ['code' => Markup::says($node), 'language' => preg_match('/language-(\S+)/', Markup::find([$node], 'code')->has['class'] ?? '', $match) ? $match[1] : null]];
