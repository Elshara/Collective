<?php
namespace Collective;

/**
 * What stands in a menu. Each function makes the entries of one sort, and gets what follows the colon: "add:recipe" is made by Entry/add.php. Without an entry,
 * the person may not do it, or there is nothing here with which it could be done. An entry is a list of facts:
 *
 *     title, icon     what it is called
 *     is, says        how it is now, and what it is good for; "also" are more words by which it is found
 *     address         where it leads; with "asks", it asks something there, in a window of its own
 *     sends           what is sent to the address: then it does something at once
 *     isNow, isOn     whether it is the one of several that is chosen, or whether it is switched on
 *     isHere          whether it is open now
 *     isOff           that it cannot be chosen at the moment; "says" is the reason
 *     holds           the entries inside of it; or "branch", the function that makes them
 *     group           instead of a title: what the entries that it holds have in common
 *     runs            a work of the browser, such as printing: see Scripts/run.js
 *     keys            the keys that do the same
 */
final class Entry extends Folder { }
