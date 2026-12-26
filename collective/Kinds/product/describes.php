<?php
namespace Collective;

/**
 * Adds the condition, all pictures and who sells it.
 *
 *     Thing::described(make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'state_of' => 'used'], ada()))['offers']['itemCondition']  →  'https://schema.org/UsedCondition'
 */
return function (Thing $offer, \Closure $full): array {
    $facts = ['author' => null, 'image' => array_map(static fn ($file) => $full((string) $file['url']), array_slice(File::list($offer->pictures), 0, 8)) ?: null];
    if (is_array($offer->price)) {
        $facts['offers'] = ['@type' => 'Offer', 'price' => $offer->price['amount'], 'priceCurrency' => $offer->price['currency'], 'url' => $offer->url(true), 'availability' => 'https://schema.org/' . ((string) $offer->stock === '0' ? 'SoldOut' : 'InStock'),
            'itemCondition' => 'https://schema.org/' . (['used' => 'UsedCondition', 'broken' => 'DamagedCondition'][$offer->state_of] ?? 'NewCondition'), 'seller' => ['@type' => 'Person', 'name' => $offer->author()->title, 'url' => $offer->author()->url(true)]];
    }
    return $facts;
};
