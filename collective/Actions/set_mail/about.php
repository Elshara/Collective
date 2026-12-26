<?php
return ['title' => 'Settings for e-mail', 'button' => 'Keep', 'icon' => 'mail', 'group' => 'network', 'on' => 'nothing', 'who' => ['owner'], 'inner' => true, 'isNetwork' => true, 'silent' => true,
    'about' => 'The network sends letters: to confirm an address, for a new password, and with news for those who want it. After you have chosen, you get one to see whether it arrives.',
    'fields' => [
        'way' => ['type' => 'pick', 'title' => 'Who sends them?', 'options' => ['account' => 'An e-mail account', 'server' => 'The server itself'], 'icons' => ['account' => 'at-sign', 'server' => 'server'], 'explains' => ['account' => 'Best, because they arrive more reliably. You need an address, such as hello@example.com, and its password.', 'server' => 'Nothing to enter. At many hosts, such e-mails end up among the unwanted ones.'], 'default' => 'account', 'required' => true, 'steers' => true],
        'from' => ['type' => 'email', 'title' => 'E-mail address', 'help' => 'You can create one in the panel of your host. All letters come from it.', 'required' => true, 'when' => [['way', 'is', 'account']]],
        'secret' => ['type' => 'password', 'title' => 'Password of this address', 'help' => 'It stays on this server and is never shown. Leave it empty to keep the present one.', 'fills' => 'off', 'when' => [['way', 'is', 'account']]],
        'host' => ['title' => 'Mail server', 'help' => 'If you leave it empty, the network finds it by itself.', 'group' => 'More', 'when' => [['way', 'is', 'account']]],
        'port' => ['type' => 'number', 'title' => 'Port', 'least' => 1, 'most' => 65535, 'group' => 'More', 'when' => [['way', 'is', 'account']]],
        'secure' => ['type' => 'choice', 'title' => 'How the connection is secured', 'options' => ['ssl' => 'From the start (SSL/TLS, port 465)', 'tls' => 'After the greeting (STARTTLS, port 587)', 'none' => 'Not at all'], 'group' => 'More', 'when' => [['way', 'is', 'account']]],
        'user' => ['title' => 'User name', 'help' => 'Only if it is not the address.', 'fills' => 'off', 'group' => 'More', 'when' => [['way', 'is', 'account']]],
        'per_hour' => ['type' => 'number', 'title' => 'How many e-mails in an hour at most?', 'help' => 'Most hosts have a limit. What is more waits for the next hour.', 'least' => 1, 'most' => 100000, 'default' => 200, 'group' => 'More'],
    ]];
