<?php
namespace Collective;
return ['title' => 'Link', 'icon' => 'link', 'group' => 'insert', 'order' => 1, 'bar' => 1, 'keys' => 'Ctrl+K', 'about' => 'To a page, a place on this page, a mailbox or a phone number', 'words' => 'address url web mail telephone', 'is' => 'a[href]:not(.mention, .hashtag, .button, .card, .file)', 'wraps' => true, 'takes' => ['text'],
    'fields' => [
        'address' => ['title' => 'Address', 'required' => true, 'most' => 2000, 'control' => 'page', 'example' => 'https://', 'help' => 'Or a word from the title of a page of this network'],
        'text' => ['title' => 'Text', 'most' => 1000, 'help' => 'Say where it leads: “All roses” is better than “here”'],
        'note' => ['title' => 'Note', 'most' => 300, 'help' => 'Appears when somebody stays on it with the mouse', 'group' => 'More'],
        'window' => ['title' => 'Open it in a new window', 'type' => 'yes', 'group' => 'More'],
        'download' => ['title' => 'Save it instead of opening it', 'type' => 'yes', 'group' => 'More'],
        'relation' => ['title' => 'What does it mean for search engines?', 'type' => 'choice', 'options' => ['sponsored' => 'Somebody has paid for it', 'ugc' => 'Somebody else has written it', 'me' => 'It is me, somewhere else', 'license' => 'The licence of this text'], 'group' => 'More'],
    ],
    // A marked address is a link to itself
    'guess' => static fn (string $text): array => preg_match('@^(https?://|www\.)\S+$@i', $text) || preg_match('/^[^\s@]+@[^\s@]+\.\w{2,}$/', $text) ? ['address' => $text] : [],
    'make' => static function (array $values): Html {
        $address = Tool::address($values['address']);
        $text = trim((string) $values['text']);
        $inner = $text !== '' && $text === $values['selected'] && $values['selected_html'] !== '' ? Html::raw(preg_replace('@^<p>(.*)</p>$@s', '$1', $values['selected_html'])) : ($text !== '' ? $text : preg_replace('@^(https?://(www\.)?|mailto:|tel:)|/$@', '', $address));
        return Html::a(['href' => $address, 'title' => $values['note'], 'target' => $values['window'] ? '_blank' : null, 'download' => $values['download'] ? true : null, 'rel' => $values['relation']], $inner);
    },
    'read' => static fn (object $node): array => ['address' => $node->has['href'] ?? '', 'text' => Markup::says($node), 'note' => $node->has['title'] ?? null, 'window' => ($node->has['target'] ?? '') === '_blank', 'download' => isset($node->has['download']),
        'relation' => array_values(array_intersect(['sponsored', 'ugc', 'me', 'license'], explode(' ', $node->has['rel'] ?? '')))[0] ?? null]];
