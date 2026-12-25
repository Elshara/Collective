<?php
namespace Collective;

return ['title' => 'PHP', 'icon' => 'server', 'order' => 1, 'do' => static fn (): array => PHP_VERSION_ID < 80200 ? ['warn', t('PHP {version} no longer gets security updates. Your host probably offers a newer one.', ['version' => PHP_VERSION])] : ['good', PHP_VERSION]];
