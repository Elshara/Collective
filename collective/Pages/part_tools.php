<?php
namespace Collective;

/** All tools of the editor for the person who writes. */
return ['title' => 'Tools of the editor', 'opens' => static fn (): bool => Kind::isWelcoming(), 'isData' => true, 'starts' => false, 'show' => static fn (Page $page): array => ['groups' => Tool::groups(), 'tools' => Tool::list(), 'blocks' => array_values(array_filter(Elements::names(), static fn ($name) => Elements::get($name)->isBlock))]];
