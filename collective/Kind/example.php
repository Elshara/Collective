<?php
namespace Collective;

/**
 * Returns the format that stands in examples, as in the help of the terminal: the first one of this network, or a page as long as there is
 * none. Nobody should read of posts where there are none.
 *
 *     Kind::example()->name  →  'post'
 *     Kind::blank();
 *     Kind::example()->name  →  'page'
 */
return fn (): Word => current(Kind::used()) ?: Kinds::get('page');
