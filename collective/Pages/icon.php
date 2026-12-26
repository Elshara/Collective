<?php
namespace Collective;

/** The icon of the network for browsers, phones and other networks: /icon?size=192; "whole=1" without round corners. */
return ['title' => 'Icon', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 86400, 'type' => 'image/png', 'show' => static fn (Page $page): string => Picture::icon((int) ($page->query['size'] ?? 64), ! empty($page->query['whole']) || ($page->query['size'] ?? '') === '180')];
