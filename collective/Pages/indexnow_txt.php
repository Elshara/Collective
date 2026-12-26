<?php
namespace Collective;

/** Proves to search engines that messages about new pages really come from this network (indexnow.org). */
return ['title' => 'Key for search engines', 'at' => 'indexnow.txt', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 86400, 'show' => static fn (Page $page): string => Network::indexKey()];
