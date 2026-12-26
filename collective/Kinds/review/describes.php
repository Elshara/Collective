<?php
namespace Collective;

/**
 * Adds what the review is about, and the stars.
 *
 *     $offer = make('product', ['title' => 'Spade']);
 *     $facts = Thing::described(make('review', ['about_thing' => $offer->id, 'stars' => 4]));
 *     [$facts['itemReviewed']['name'], $facts['reviewRating']['ratingValue']]  →  ['Spade', 4]
 */
return function (Thing $review, \Closure $full): array {
    $about = $review->about_thing ? Thing::get((int) $review->about_thing) : null;
    return ['itemReviewed' => $about ? ['@type' => (string) $about->word()->schema, 'name' => $about->headline(), 'url' => $about->url(true)] : null, 'reviewRating' => $review->stars ? ['@type' => 'Rating', 'ratingValue' => (float) $review->stars == (int) $review->stars ? (int) $review->stars : (float) $review->stars, 'bestRating' => 5] : null, 'reviewBody' => Text::excerpt($review->text, 3000)];
};
