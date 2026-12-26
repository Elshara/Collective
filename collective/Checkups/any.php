<?php
namespace Collective;

return ['title' => 'Check', 'icon' => 'circle-check', 'order' => 50, 'group' => 'network', 'isWatched' => true, 'do' => static fn (Word $word): array => Checkup::parts($word)];
