<?php
namespace Collective;

/**
 * Functions that somebody has put together: a row below the menu, a menu of one's own, links at the end of every page, a row on one page, or the menu at the top
 * itself. A toolbar is an idea like others (see Kinds/toolbar), so it is made by answering questions, and can be changed, copied, taken along and taken back.
 *
 * What stands in it are the short names of entries, such as "page:search", "add:recipe", "deed:pin" or "menu:file/new" (see Entry). So each function is described
 * once, and is the same in a toolbar as in its menu: it goes by what is open, says how it is now, and is not there if it is not possible.
 */
final class Toolbar extends Folder { }
