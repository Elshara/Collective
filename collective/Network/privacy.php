<?php
namespace Collective;

/**
 * Suggests a text about privacy: what this program does with what people enter. Whoever looks after the network adds who is responsible.
 *
 *     str_contains(Network::privacy(), 'delete your account')  →  true
 */
return function (): string {
    return '<p>' . implode('</p><p>', [t('This network runs on its own server. It keeps what you enter: your name, your e-mail address, what you post, and when you were here. It does not sell anything of it, and it does not load anything from advertisers.'),
        t('You can take all your data with you, and delete your account with everything in it, by yourself and at any time.'), t('What is posted for everyone can be seen by everyone on the internet, and people in other networks can get copies.'),
        t('The owner of the network should add who is responsible and how to reach them.')]) . '</p>';
};
