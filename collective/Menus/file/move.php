<?php
namespace Collective;

/** What comes in from elsewhere, and what is taken along. One idea or one list alone is taken along from the local menu. */
return fn (Menu $menu): array => $menu->person->id ? ['page:import', 'page:export'] : [];
