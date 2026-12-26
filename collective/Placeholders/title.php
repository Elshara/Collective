<?php
namespace Collective;
return ['title' => 'Title of this page', 'order' => 7, 'value' => static fn (?Idea $idea) => (string) ($idea->title ?? '')];
