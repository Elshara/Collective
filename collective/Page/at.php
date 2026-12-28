<?php
namespace Collective;

/**
 * Returns the address of a page of the program, by its name.
 *
 *     [Page::at('home'), Page::at('sign_up'), Page::at('manage_people'), Page::at('settings_notices')]  →  ['/', '/sign-up', '/manage/people', '/settings/notices']
 *     Page::find(Page::at('manage_people'))->word->name  →  'manage_people'
 */
return function (string $name): string {
    return $name === 'home' ? '/' : '/' . strtr((string) preg_replace('/^(manage|settings)_/', '$1/', $name), '_', '-');
};
