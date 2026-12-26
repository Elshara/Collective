<?php
namespace Collective;
return ['title' => 'Number of members', 'order' => 6, 'value' => static fn (?Thing $thing) => Text::number((int) Db::value("SELECT COUNT(*) FROM {thing} WHERE kind = 'person' AND state = 'public' AND origin = ''"))];
