<?php
namespace Collective;

/**
 * Says where somebody goes who does not want to answer now, unless one of the questions has to be answered.
 *
 *     Person::current(ada());
 *     Actions::get('introduce')->later()  →  '/welcome?step=2'
 *     Action::run('shape_question', null, ['kind' => 'person', 'question' => 'city', 'needed' => 'must'], olivia()); $person = person_called('dora'); Person::current($person);
 *     Actions::get('introduce')->later()  →  ''
 */
return function (): string {
    return Person::current()->missing() ? '' : '/welcome?step=2';
};
