<?php
namespace Collective;

/**
 * The sentences about the network.
 *
 *     array_keys((Actions::get('shape_network')->part('sentences'))([], []))  →  ['what', 'how', 'why', 'who']
 */
return function (array $ideas = [], array $values = []): array {
    return ['what' => t('This network is called {name}.'), 'how' => t('It looks like {theme} and speaks {language}.'), 'why' => t('It is for {description}.'), 'who' => t('{privacy} can see what is here. {joining} can join.')];
};
