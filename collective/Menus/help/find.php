<?php
namespace Collective;

/** Where every function is, and which key takes it. */
return fn (Menu $menu): array => ['run:find', $menu->entry('page:menu', ['title' => t('All menus on one page'), 'icon' => 'list-tree']), 'run:keys'];
