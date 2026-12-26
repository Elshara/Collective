<?php
namespace Collective;

/** The icon of the network for browsers, phones and other networks: /icon?size=192; "whole=1" without round corners, "badge=1" only the sign in white, as phones show it at the top of the screen. */
return ['title' => 'Icon', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 86400, 'type' => 'image/png', 'show' => static fn (Page $page): string => ! empty($page->query['badge']) ? Picture::badge((string) Setting::get('name'), 96) : Picture::icon((int) ($page->query['size'] ?? 64), ! empty($page->query['whole']) || ($page->query['size'] ?? '') === '180')];
