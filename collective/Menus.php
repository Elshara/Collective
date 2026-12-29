<?php
namespace Collective;

/**
 * The menus in the bar. The file of a word says what it is called, for whom it is, and which groups it holds; the function of the same name returns what stands in a
 * group: Menus/file/new.php makes "File, New". The first level holds nothing but groups.
 *
 *     Facts:  title, about, order    may    what somebody has to be allowed to see it: "shape"    who    whose it is    isInner    not in the bar
 *             doors    name of a group => [title, icon, what it is for], in their order; or a function that says it, for what stands deeper and depends on something
 *             isLocal  it is about the one thing that somebody is on
 */
final class Menus extends Words { }
