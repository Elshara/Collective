<?php
namespace Collective;

/**
 * Makes the small links below something: what else leads on from here. Those that ask something open above the page.
 *
 *     (string) Talk::besides(['Import' => '/import', '' => null])  →  '<ul class="besides"><li><a href="/import">Import</a></li></ul>'
 *     str_contains(Talk::besides(['Throw it away' => '/do/delete?about=1']), 'data-does="ask"')  →  true
 *     (string) Talk::besides([])  →  ''
 */
return function (array $ways): Html {
    $ways = array_filter($ways);
    return $ways ? Html::ul(['class' => 'besides'], array_map(static fn ($title, $address) => Html::li(Html::a((string) $title, ['href' => $address, 'data-does' => str_starts_with($address, '/do/') ? 'ask' : null])), array_keys($ways), $ways)) : Html::raw('');
};
