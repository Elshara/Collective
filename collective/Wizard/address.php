<?php
namespace Collective;

/**
 * Returns the address of a question, or of what has been said so far.
 *
 *     Wizard::of(Actions::get('choose'), [], ['page' => 'reading'])->address('tone')  →  '/do/choose?page=reading&step=tone'
 *     Wizard::of(Actions::get('choose'), [], ['page' => 'reading'], ['here' => '/settings/reading'])->address()  →  '/settings/reading'
 *     Wizard::of(Actions::get('share'), [$post = make('post')])->address() === "/do/share?about=$post->id"  →  true
 */
return function (Wizard $wizard, string $step = ''): string {
    if ($step === '' && isset($wizard->look['here'])) { return $wizard->look['here']; }
    // What is very long would not fit into an address
    $known = array_filter($wizard->known() + ['step' => $step], static fn ($value) => (string) $value !== '' && strlen((string) $value) < 4000);
    return '/do/' . $wizard->action->name . ($known ? '?' . http_build_query($known, '', '&', PHP_QUERY_RFC3986) : '');
};
