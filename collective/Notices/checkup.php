<?php
namespace Collective;

return ['title' => 'Something on the server has changed', 'icon' => 'activity', 'order' => 64, 'group' => 'Network', 'for' => 'administrator', 'mail' => 'now', 'opens' => '/manage/system', 'text' => '{what}',
    'values' => static fn (array $row): array => ['what' => ($row['data']['message'] ?? '') === '' ? t('{title} works again.', ['title' => t((string) ($row['data']['title'] ?? ''))]) : t((string) ($row['data']['title'] ?? '')) . ': ' . $row['data']['message']]];
