<?php
namespace Collective;

return ['title' => 'Blank', 'icon' => 'text-cursor-input', 'group' => 'insert', 'order' => 7, 'about' => 'Somebody else fills it in. Or type ___', 'words' => 'fill in gap form question placeholder input survey', 'everywhere' => true,
    'fields' => ['asks' => ['title' => 'What does it ask?', 'type' => 'pick', 'required' => true, 'default' => 'what', 'options' => static fn () => array_map(static fn ($one) => t((string) $one->title), Questions::all())],
        'name' => ['title' => 'What exactly?', 'most' => 60, 'help' => 'Such as “flower”, “my teacher”, “km”. Can stay empty.'],
        'options' => ['title' => 'Answers to choose from', 'type' => 'lines', 'when' => [['asks', 'is', 'which']]], 'open' => ['title' => 'Other answers as well', 'type' => 'yes', 'default' => true, 'when' => [['asks', 'is', 'which']]],
        'needed' => ['title' => 'Has to be filled in', 'type' => 'yes']],
    'make' => static function (array $values): string {
        $clean = static fn (?string $text) => trim(preg_replace('/[{}<>|:=*\s]+/u', ' ', (string) $text) ?? '');
        [$asks, $name, $options] = [(string) ($values['asks'] ?: 'what'), $clean($values['name'] ?? ''), array_filter(array_map($clean, (array) ($values['options'] ?? [])), 'strlen')];
        $word = explode(',', (string) Questions::get($asks)?->says)[0];
        if ($asks === 'which' && $options) { $inside = ($name === '' ? '' : "$name: ") . implode(' | ', [...$options, ...(empty($values['open']) ? [] : ['…'])]); }
        elseif ($asks === 'what' || $asks === 'which') { $inside = $name; }
        else { $inside = $word . ($name === '' ? '' : ": $name"); }
        return $inside === '' && empty($values['needed']) ? '___' : '{{' . htmlspecialchars($inside ?: $word) . (empty($values['needed']) ? '' : '*') . '}}';
    }];
