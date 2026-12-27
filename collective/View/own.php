<?php
namespace Collective;

/**
 * Returns how somebody sees things: what comes first, the shortcuts, and lists that are shown in another way than usual. Each can be
 * taken away again: [address, title, what it is, what "forget_view" needs to know].
 *
 *     ada()->starts = '/photos'; ada()->usual = ['/posts' => ['display' => 'table']];
 *     View::own(ada())  →  [['/photos', 'Photos', 'What I see first', ['what' => 'start', 'address' => '']], ['/posts', 'Posts', 'Shown as I like it', ['what' => 'usual', 'address' => '/posts']]]
 *     View::own(ben())  →  []
 */
return function (Person $person): array {
    $name = static fn (string $address) => (string) (View::at($address)?->facts['title'] ?? $address);
    $own = $person->starts ? [[(string) $person->starts, $name((string) $person->starts), t('What I see first'), ['what' => 'start', 'address' => '']]] : [];
    foreach ((array) $person->shortcuts as $one) { $own[] = [$one['address'], $one['title'], t('A shortcut'), ['what' => 'shortcut', 'address' => $one['address']]]; }
    foreach (array_keys((array) $person->usual) as $path) { $own[] = [$path, $name($path), t('Shown as I like it'), ['what' => 'usual', 'address' => $path]]; }
    return $own;
};
