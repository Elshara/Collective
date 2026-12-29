<?php
namespace Collective;

/**
 * Passes on what one is on: to others here, as an address, as a file, on paper.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ada());
 *     array_column(Menu::at($post->url())->holds('local/share'), 'title')  →  ['With others', 'Invite', 'Copy the address', 'In other networks', 'Export', 'Print']
 *     array_column(Menu::at('/photos')->holds('local/share'), 'title')  →  ['Copy the address', 'Print']
 */
return fn (Menu $menu): array => [$menu->entry('deed:share', ['title' => t('With others')]), 'deed:invite', 'run:copy', ($menu->part ?? $menu->idea)?->isOpen() ? $menu->entry('at:/share?about={idea}', ['title' => t('In other networks'), 'icon' => 'globe', 'asks' => true]) : null, $menu->person->id ? $menu->entry('at:/export?about={idea}', ['title' => t('Export')]) : null, $menu->part ? null : 'run:print'];
