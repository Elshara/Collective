<?php
namespace Collective;

/**
 * Every value of the network, page by page. What has been set already with other words, such as its name, is among them.
 *
 *     Person::current(olivia());
 *     $pages = array_column(Menu::at('/')->holds('settings/all'), 'branch', 'title');
 *     [$pages['Safety'], isset(array_column(Menu::at('/')->holds('settings/page/money'), 'title')[0])]  →  ['settings/page/safety', true]
 */
return fn (Menu $menu): array => $menu->person->may('configure') ? array_map(static fn ($page, $title) => ['title' => (string) $title, 'icon' => 'list', 'branch' => "settings/page/$page"], array_keys(Setting::pages()), Setting::pages()) : [];
