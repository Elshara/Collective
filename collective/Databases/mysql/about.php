<?php
return ['title' => 'In a database of the host', 'about' => 'MySQL 5.7 or MariaDB 10.3, or newer. For networks with many people at the same time.', 'order' => 2, 'part' => 'pdo_mysql', 'fields' => [
    'database' => ['title' => 'Name of the database', 'required' => true],
    'user' => ['title' => 'User name of the database', 'required' => true, 'fills' => 'off'],
    'secret' => ['title' => 'Password of the database', 'type' => 'password', 'fills' => 'off'],
    'host' => ['title' => 'Address of the database server', 'help' => 'Nearly always “localhost”. Some hosts show another address next to the database.', 'default' => 'localhost'],
    'prefix' => ['title' => 'How the names of the tables begin', 'help' => 'Only important if other programs use the same database.', 'default' => 'co_'],
]];
