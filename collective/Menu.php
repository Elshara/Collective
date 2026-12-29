<?php
namespace Collective;

/**
 * The menus of the network: File, Local, View and so on, on every page in the same place, as in a program on one's own computer. The first level says where, the second what, a
 * third how, and what is needed after that who and when; each function stands in one place only, and below its name nothing else. Each menu is a word in the folder "Menus". What it holds are entries, and an entry says what it does in the same way as a button: "add:recipe", "page:search", "do:invite_friends", "deed:pin"
 * (see Entry). The menu that is pulled down, the page with everything, and the search for a function are made from the same entries: each is described once.
 *
 * An object of this class is what the menus go by: who looks at them, and what is open.
 *
 *     Menu::at('/recipes/25-apple-pie')->holds('local/edit')
 */
final class Menu extends Folder {

    /** The page that is open, the idea that it shows, the part of it that is meant, and its list */
    public ?Page $page = null;
    public ?Idea $idea = null, $part = null;
    public ?View $list = null;
    /** The number of the album, the page or the list in which that part stands: only there can it be moved up and down, or taken out */
    public int $in = 0;
    /** The function that is meant, where a menu is about one: which toolbar it goes into (see Menus/own) */
    public string $what = '';
    /** What somebody has built, by the place of the menus in which it stands; see Menu/built.php */
    public ?array $built = null;
    /** The toolbars that stand on every page for this person, and those of them that they have put away; see Toolbar/at.php */
    public ?array $toolbars = null, $away = null;

    /** What has been found out already: the titles of the menus, see Menu/titles.php, and what can be done with whatever is meant, see Menu/deeds.php */
    public array $titles = [], $offers = [];

    public function __construct(public readonly string $of, public readonly Person $person) { }
}
