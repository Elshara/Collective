<?php
namespace Collective;

/**
 * A list as people see it: with a bar for searching, filtering, sorting and grouping, in the form that they like, page by
 * page. All lists of the network are views, so all of them work in the same way.
 *
 * The facts say what the list is about and what can be chosen; what somebody has chosen is in the address:
 *
 *     kinds, where, place, person, states ...  as in Find
 *     sort, display, size, group               how the list begins
 *     sorts, displays                          what people can choose between; empty: nothing
 *     filters                                  fields for filtering; without it, those of the kinds
 *     words                                    false: no search
 *     bulk                                     true: ideas can be marked, and something done with all of them
 *     empty                                    what is said when there is nothing
 *     adds                                     the button for something new: above the list, or in it as long as it is empty
 *     all                                      the address of a page with the whole list; this one shows only its beginning
 *     heading                                  true: the title stands above the list
 *     menus                                    false: no button for what can be done with each idea
 *     moves                                    number of the idea in which the order of the list can be changed by hand
 *     grows                                    true: below the list there is a line for the next one, see Kind/quick.php
 *     leaf                                     name of the page number in the address, if there are several lists on a page
 */
final class View extends Folder {

    public Find $find;
    public int $page = 1;
    private ?int $count = null;

    /**
     * @param array $facts  what the list is about
     * @param array $chosen  what somebody has chosen: words, sort, turn, group, display, where, kinds, page
     * @param string $path  the address of the page on which the list is
     */
    public function __construct(public array $facts, public array $chosen = [], public string $path = '', public ?Person $person = null) {
        $this->person ??= Person::current();
        $this->page = max(1, (int) ($chosen['page'] ?? 1));
        $this->find = new Find(Reader::find('View', 'merged')($facts, $chosen), $this->person);
    }

    /** Returns how many ideas are in the whole list. */
    public function count(): int {
        return $this->count ??= $this->find->count();
    }

    /** Returns how many ideas are on one page. */
    public function size(): int {
        return max(1, min(200, (int) ($this->find->view['size'] ?? 20)));
    }
}
