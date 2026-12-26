<?php
namespace Collective;

return ['title' => 'Connections', 'icon' => 'globe', 'group' => 'host', 'order' => 6, 'before' => true, 'parts' => ['curl'], 'gives' => 'The network can talk to others: previews of links, feeds, other networks.', 'without' => 'The network cannot talk to others yet: no previews of links, no feeds, no other networks.',
    'do' => static fn (Word $word): array => ini_get('allow_url_fopen') ? ['good', t((string) $word->gives)] : Checkup::parts($word)];
