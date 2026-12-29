<?php
namespace Collective;

/**
 * What has been done: the last step to take back, everything of one's own, and for those who look after the network what everybody has done.
 *
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('file/past'), 'title')  →  ['What I have done']
 *     Action::run('pin', make('post', [], ada()), [], ada());
 *     array_column(Menu::at('/')->holds('file/past'), 'title')  →  ['Undo', 'What I have done']
 *     Person::current(olivia());
 *     array_column(Menu::at('/')->holds('file/past'), 'title')  →  ['What I have done', 'What everybody has done']
 */
return fn (Menu $menu): array => ['do:undo?step=last', 'page:me?tab=history', 'page:manage_history'];
