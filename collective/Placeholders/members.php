<?php
namespace Collective;
return ['title' => 'Number of members', 'order' => 6, 'value' => static fn (?Idea $idea) => Text::number((int) Db::value("SELECT COUNT(*) FROM {idea} WHERE kind = 'person' AND state = 'public' AND origin = ''"))];
