<?php
return ['title' => 'Format', 'icon' => 'file', 'order' => 100, 'ending' => 'txt', 'type' => 'text/plain; charset=utf-8', 'for' => [],
    'begin' => static fn (array $about): string => '',
    'item' => static fn (\Collective\Idea $idea, array $about): string => '',
    'end' => static fn (array $about): string => ''];
