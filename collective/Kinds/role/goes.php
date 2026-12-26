<?php
namespace Collective;

/**
 * Returns where somebody is led who has made a role: to what its people may do.
 *
 *     Kinds::get('role')->goes(Idea::make('role', ['title' => 'Gardener'], olivia())->save())  →  '/manage/rules/gardener'
 */
return function (Idea $role): string {
    return "/manage/rules/$role->name";
};
