<?php
namespace Collective;

/**
 * A page that somebody looks at. A word in Pages/ makes what is in it; the page itself knows its address, its title, what else can be
 * seen there and what belongs to it, which the menu shows, and what search engines are told.
 */
final class Page extends Folder {

    /** Names in forms that are for the page itself, not for a field: what it is about, a list that stands for many, where to go then */
    const WORDS = ['_form', '_shows', 'about', 'action', 'all', 'begun', 'go', 'kind', 'part'];

    /** Tabs that every person and every space has, or can have: no kind of content can have its list there */
    const TABS = ['about', 'feed', 'followers', 'following', 'manage', 'members', 'replies', 'rules', 'shelf', 'spaces'];

    public string $title = '';
    /** A sentence below the title */
    public string $about = '';
    /** What search engines and other networks show; without it, $about */
    public string $description = '';
    public string $picture = '';
    /** The address that search engines should use, if several lead to this page */
    public string $address = '';
    public bool $isIndexed = true;
    public int $status = 200;
    /** Where the person is sent instead, see Page/go.php */
    public string $goes = '';
    /** What is around the contents: "full", "alone" for a single form, "bare" for nothing at all */
    public string $frame = 'full';
    /** Whether visitors can join or sign in on the page itself: then the menu does not offer it once more */
    public bool $isDoor = false;
    /** Whether the title is shown above the contents. If not, the contents have a heading of their own. */
    public bool $hasHeading = true;
    /** Pages above this one, and what else can be seen here: address => title, or [title, icon, count, whole title]. The menu shows them under "View". */
    public array $trail = [], $views = [];
    /** The entries of the menu that lead to this page, or to the function that it asks for, see Menu/path.php: they stand above the title */
    public array $way = [];
    /** Buttons next to the title, and what is related to the page; that stands under "View" as well */
    public array $buttons = [], $beside = [];
    /** Descriptions for search engines, as in schema.org; and feeds: address => title */
    public array $facts = [], $feeds = [];
    /** What the page is about, if it is about one idea */
    public ?Idea $idea = null;
    /** The page that this one shows in another form: as a feed, as a file, as a part of another website */
    public ?Page $of = null;
    /** How programs call the contents, if the word does not know it, and more that is sent before them: name => value */
    public string $type = '';
    public array $headers = [];

    private static ?Page $current = null;

    /**
     * @param Word $word  what makes the contents
     * @param string $path  the address, without parameters
     * @param array $rest  parts of the address that the word can use: ['ada', 'photos']
     * @param array $query  parameters of the address
     */
    public function __construct(public readonly Word $word, public readonly string $path = '/', public readonly array $rest = [], public readonly array $query = []) {
        $this->frame = (string) ($word->frame ?? 'full');
        $this->title = t((string) $word->title);
        $this->about = $word->about ? t((string) $word->about) : '';
    }

    /** Returns the page that is being made, or remembers it. false: there is none any more. */
    public static function current(Page|false|null $page = null): ?Page {
        if ($page !== null) { self::$current = $page ?: null; }
        return self::$current;
    }
}
