<?php
namespace Collective;

/**
 * Checks everything: 'before' there is a network, 'quick' (slow checks give their last result) or 'all'. Returns
 * [name => [state, sentence, what to do, [address, title]]].
 *
 *     Checkup::all('before')['letters']  →  ['good', 'Names and texts in every language work.', '', []]
 *     isset(Checkup::all('before')['mail'])  →  false
 *     isset(Checkup::all()['mail'])  →  true
 */
return function (string $which = 'quick'): array {
    $words = Checkups::all();
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $last = $which === 'quick' ? Checkup::last() : [];
    $found = [];
    foreach ($words as $name => $word) {
        if ($which === 'before' && ! $word->before) { continue; }
        $result = $word->isSlow && $which === 'quick' ? ($last[$name] ?? null) : $word->do($word);
        if ($result) { $found[$name] = $result + ['good', '', '', []]; }
    }
    return $found;
};
