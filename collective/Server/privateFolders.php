<?php
namespace Collective;

/**
 * Returns the folders of which nobody may open anything from outside.
 *
 *     in_array('private', Server::privateFolders(), true)  →  true
 */
return function (): array {
    return ['private', 'runtime', 'lib', 'widgets', 'instances', 'xn_private', 'xn', 'test', 'tests', 'build', 'tmp', 'docs', 'OpenSocial'];
};
