<?php
namespace Collective;

/**
 * Returns the address of an idea if whoever looks at the page can open it. Otherwise nothing: then its name is no link.
 *
 *     Person::current(Person::guest());
 *     ada()->leads()  →  '/@ada'
 *     ada()->audience = 'members'; ada()->save();
 *     [ada()->leads(), (string) Html::a('Ada', ['href' => ada()->leads()])]  →  [null, '<a>Ada</a>']
 *     Person::current(ben());
 *     ada()->leads()  →  '/@ada'
 */
return function (Idea $idea): ?string {
    return $idea->id && Person::current()->sees($idea) ? $idea->url() : null;
};
