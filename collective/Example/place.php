<?php
namespace Collective;

/**
 * Says where somebody is: in which example, and at which of its steps.
 *
 *     Person::current(olivia());
 *     Example::place(Example::at('about.page'))  →  'About us, step 1 of 2. Page: About us'
 */
return function (array $step): string {
    return t('{example}, step {n} of {all}. {title}', ['example' => t((string) Examples::get(strtok($step['code'], '.'))->title), 'n' => $step['n'], 'all' => $step['all'], 'title' => $step['title']]);
};
