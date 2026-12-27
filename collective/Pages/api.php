<?php
namespace Collective;

/** Describes the network for programs; see Api/serve.php, which answers everything below /api. */
return ['title' => 'For programs', 'isData' => true, 'open' => true, 'starts' => false, 'policy' => "default-src 'none'; sandbox; frame-ancestors 'none'", 'show' => static fn (Page $page): array|string => Api::describe($page)];
