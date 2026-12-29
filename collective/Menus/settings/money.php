<?php
namespace Collective;

/** In which currencies people pay here. */
return fn (Menu $menu): array => $menu->person->may('configure') ? array_values(Action::values(Actions::get('configure'), null, ['page' => 'money'])) : [];
