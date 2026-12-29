<?php
namespace Collective;

/**
 * What one says about oneself, and how one likes to read: each value with how it is now.
 *
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('settings/you'), 'is', 'title')['Your name']  →  'Ada'
 */
return fn (Menu $menu): array => $menu->person->id ? [...array_values(Action::values(Actions::get('shape_me'))), '-', $menu->entry('do:shape_me', ['title' => t('All of it')])] : [];
