<?php
namespace Collective;
return ['title' => 'Reading aid', 'icon' => 'superscript', 'group' => 'text', 'order' => 28, 'about' => 'Small characters above others, for Chinese and Japanese', 'words' => 'ruby furigana pinyin', 'is' => 'ruby', 'takes' => ['text'],
    'fields' => ['text' => ['title' => 'Text', 'required' => true, 'most' => 100], 'above' => ['title' => 'Above it', 'required' => true, 'most' => 100]],
    'make' => static fn (array $values): Html => Html::ruby($values['text'], Html::rt($values['above'])),
    'read' => static fn (object $node): array => ['above' => $above = Markup::says(Markup::find([$node], 'rt')), 'text' => str_replace($above, '', Markup::says($node))]];
