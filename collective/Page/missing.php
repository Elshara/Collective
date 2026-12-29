<?php
namespace Collective;

/**
 * Returns what is said when there is no page, or none for this person. Members read the same words in both cases: a refusal does not tell that something exists.
 *
 *     [Page::missing(ada())->getMessage(), Page::missing(Person::guest())->getMessage(), Page::missing(ada())->getCode()]  →  ['This page does not exist, or you are not allowed to see it.', 'This page does not exist.', 404]
 */
return static fn (Person $person): Problem => new Problem($person->id ? t('This page does not exist, or you are not allowed to see it.') : t('This page does not exist.'), '', 404);
