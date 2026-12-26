<?php
namespace Collective;

/**
 * Other networks and programs to which people can pass something on, without any script of theirs in our pages: a link with
 * the address and a few words. Facts: title, icon, order, "pattern" (the address, with {url}, {title}, {text}, {words} =
 * text and address, {picture}, {server}), "asks" (an example of the server for which people are asked), "needs".
 */
final class Outlets extends Words { const MADE = 'outlet'; }
