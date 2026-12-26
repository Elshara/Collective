<?php
namespace Collective;

/**
 * Returns where somebody is led who has made a measure: to a list that is in this order.
 *
 *     Kinds::get('measure')->goes(Idea::make('measure', ['title' => 'Most helpful', 'weights' => ['replies' => 1]], olivia())->save())  →  '/discover?sort=most_helpful'
 */
return function (Idea $measure): string {
    return "/discover?sort=$measure->name";
};
