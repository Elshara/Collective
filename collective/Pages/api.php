<?php
namespace Collective;

/** Describes the network for programs; see Api/serve.php, which answers everything below /api. */
return ['title' => 'For programs', 'about' => 'What a program can ask for here, and how', 'menu' => 'help/learn', 'icon' => 'code', 'order' => 90, 'isData' => true, 'open' => true, 'starts' => false, 'policy' => "default-src 'none'; sandbox; frame-ancestors 'none'", 'show' => static fn (Page $page): array|string => Api::describe($page)];
