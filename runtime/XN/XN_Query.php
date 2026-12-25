<?php
/**
 * Finds content, tags, contacts, messages and invitations.
 *
 *     $query = XN_Query::create('Content')->filter('owner')->filter('type', '=', 'Topic')
 *             ->filter('my->approved', '<>', 'N')->order('createdDate', 'desc')->begin(0)->end(10);
 *     $topics = $query->execute();
 */
class XN_Query {

    /** How many results a query returns if end() has not been called. */
    const DEFAULT_SIZE = 100;

    protected $subject;
    /** @var XN_Query_InternalType_FilterClause[] */
    protected $filters = array();
    /** @var array  array(attribute, direction, type) */
    protected $orders = array();
    protected $begin = 0;
    protected $end = null;
    protected $rollup = null;
    protected $wantsTotalCount = false;

    private $resultSize = null;
    private $totalCount = null;

    protected function __construct($subject) {
        $this->subject = $subject;
    }

    /**
     * Starts a query.
     *
     * @param string $subject  Content, Search, Content_Count, Tag, Tag_ValueCount, Contact, Message or Invitation
     */
    public static function create($subject) {
        $subjects = array('content' => 'Content', 'search' => 'Search', 'content_count' => 'Content_Count', 'tag' => 'Tag', 'tag_valuecount' => 'Tag_ValueCount',
                'contact' => 'Contact', 'message' => 'Message', 'invitation' => 'Invitation');
        $key = strtolower((string) $subject);
        if (! isset($subjects[$key])) { throw new XN_IllegalArgumentException("Cannot query for $subject"); }
        return new XN_Query($subjects[$key]);
    }

    /** Stands for the friends of a member, as in filter('contributorName', 'in', XN_Query::FRIENDS()). */
    public static function FRIENDS($screenName = null) {
        return new XN_Query_Friends($screenName === null ? XN_Profile::current()->screenName : $screenName);
    }

    // Building the query ---------------------------------------------------------------------------

    /**
     * Adds a condition. Results must satisfy all of them.
     *
     * @param mixed $attribute  a property such as title, a custom attribute such as my->city, or a condition made by XN_Filter()
     * @param string $operator  =, <>, <, >, <=, >=, in, like, !like, or eic, neic, likeic to ignore case
     */
    public function filter($attribute, $operator = null, $value = null, $type = null) {
        $this->filters[] = $attribute instanceof XN_Query_InternalType_FilterClause ? $attribute : new XN_Query_InternalType_FilterClause((string) $attribute, $operator, $value, $type);
        return $this;
    }

    /** Sorts the results. Further calls sort those that are equal so far. */
    public function order($attribute = null, $direction = 'asc', $type = null) {
        if ($attribute === null || $attribute === '') { return $this; }
        $this->orders[] = array($attribute, $direction, $type);
        return $this;
    }

    /** Position of the first result to return, counting from 0. */
    public function begin($position) {
        $this->begin = max(0, (int) $position);
        return $this;
    }

    /** Position after the last result to return. */
    public function end($position) {
        $this->end = $position === null ? null : (int) $position;
        return $this;
    }

    public function alwaysReturnTotalCount($wanted = true) {
        $this->wantsTotalCount = (bool) $wanted;
        return $this;
    }

    /** Makes a Content_Count query count the objects for each value of a property. */
    public function rollup($attribute = null) {
        $this->rollup = $attribute;
        return $this;
    }

    // Running it -----------------------------------------------------------------------------------

    /** Returns the results as an array. */
    public function execute() {
        $this->totalCount = null;
        try {
            switch ($this->subject) {
                case 'Content': case 'Search':
                    $results = $this->findContent();
                    break;
                case 'Content_Count':
                    return $this->countContent();
                case 'Tag': case 'Tag_ValueCount':
                    $results = $this->findTags();
                    break;
                case 'Contact':
                    $results = $this->collect(XN_Contact::_find($this->conditions(), $this->orders, $this->limit(), $this->begin));
                    break;
                case 'Message':
                    $results = $this->collect(XN_Message::_find($this->conditions(), $this->limit(), $this->begin));
                    break;
                default:
                    $results = $this->collect(XN_Invitation::_find($this->conditions(), $this->orders, $this->limit(), $this->begin));
            }
        } catch (PDOException $e) {
            throw XN_Exception::reformat("Failed query:\n" . $this->debugString(), $e);
        }
        $this->resultSize = count($results);
        return $results;
    }

    /** Returns the first result, or null. */
    public function uniqueResult() {
        $results = $this->execute();
        return $results ? reset($results) : null;
    }

    private function limit() {
        return max(0, ($this->end === null ? $this->begin + self::DEFAULT_SIZE : $this->end) - $this->begin);
    }

    private function contentQuery() {
        $query = new Collective_ContentQuery($this->subject === 'Search');
        foreach ($this->filters as $filter) { $query->filter($filter); }
        return $query;
    }

    private function findContent() {
        $query = $this->contentQuery();
        foreach ($this->orders as list($attribute, $direction, $type)) { $query->order($attribute, strtolower((string) $direction) === 'desc', $type ?? $this->declaredType($attribute)); }
        if ($query->isImpossible() || $this->limit() === 0) {
            if ($query->isImpossible()) { $this->totalCount = 0; }
            return array();
        }
        if ($this->subject === 'Search') {
            list($sql, $parameters) = $query->select('c.id, c.type, c.title', $this->limit(), $this->begin);
            return array_map(static fn ($row) => new XN_SearchResult(Collective_Content::toId($row['id']), $row['type'], $row['title']), Collective_Db::all($sql, $parameters));
        }
        list($sql, $parameters) = $query->select('c.*', $this->limit(), $this->begin);
        return array_map(array('XN_Content', '_fromRow'), Collective_Db::all($sql, $parameters));
    }

    /** Numbers and dates must not be sorted as text, even if the caller does not mention their type. */
    private function declaredType($attribute) {
        if (! preg_match('/^my(?:\.|->)(.+)$/', $attribute, $match)) { return null; }
        foreach ($this->filters as $filter) {
            if ($filter->attribute !== null && strtolower($filter->attribute) === 'type' && is_string($filter->value)) {
                $type = W_Cache::attributeType($filter->value, $match[1]);
                return $type === XN_Attribute::NUMBER || $type === XN_Attribute::DATE ? $type : null;
            }
        }
        return null;
    }

    private function countContent() {
        $column = $this->rollup === null ? null : array('type' => 'c.type', 'contributorName' => 'c.contributor')[$this->rollup] ?? null;
        list($sql, $parameters) = $this->contentQuery()->count($column);
        if ($column === null) { return $this->totalCount = (int) Collective_Db::value($sql, $parameters); }
        return array_map('intval', Collective_Db::pairs($sql, $parameters));
    }

    private function findTags() {
        $where = $parameters = array();
        $join = '';
        foreach ($this->conditions() as $name => list($operator, $value)) {
            $columns = array('ownername' => 't.owner', 'owner' => 't.owner', 'contentid' => 't.content_id', 'name' => 't.name', 'value' => 't.name', 'content->type' => 'c.type', 'content->contributorname' => 'c.contributor');
            if ($value === null && $name === 'owner') { continue; }
            if (! isset($columns[$name])) { throw new XN_IllegalArgumentException("Cannot filter tags by $name"); }
            if ($columns[$name][0] === 'c') { $join = ' JOIN {content} c ON c.id = t.content_id'; }
            $values = array_values(array_map('strval', (array) $value));
            if ($name === 'contentid') { $values = array_values(array_filter(array_map(array('Collective_Content', 'toNumber'), $values))); }
            if (! $values) { $this->totalCount = 0; return array(); }
            $where[] = $columns[$name] . ' IN (' . Collective_Db::marks($values) . ')';
            array_push($parameters, ...$values);
        }
        $from = "FROM {content_tag} t$join" . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        $page = ' LIMIT ' . $this->limit() . ' OFFSET ' . $this->begin;
        if ($this->subject === 'Tag_ValueCount') {
            // MIN(): the same tag may have been typed with different capital letters
            $rows = Collective_Db::pairs("SELECT MIN(t.raw_name), COUNT(*) $from GROUP BY t.name ORDER BY COUNT(*) DESC, t.name$page", $parameters);
            return array_map('intval', $rows);
        }
        $rows = Collective_Db::all("SELECT t.* $from ORDER BY t.id$page", $parameters);
        return array_map(static fn ($row) => new XN_Tag($row['raw_name'], $row['owner'], Collective_Content::toId($row['content_id']), XN_Attribute::formatDate($row['created'])), $rows);
    }

    /** Returns the filters as name => array(operator, value, type). For subjects whose filters cannot be combined. */
    private function conditions() {
        $conditions = array();
        foreach ($this->filters as $filter) {
            if ($filter->isCombination()) { throw new XN_IllegalArgumentException("Cannot combine conditions in a query for {$this->subject}"); }
            $conditions[strtolower($filter->attribute)] = array(strtolower((string) $filter->operator), $filter->value, $filter->type);
        }
        return $conditions;
    }

    /** Takes over the results and the total count of a query that another class has run. */
    private function collect(array $found) {
        list($results, $this->totalCount) = $found;
        return $results;
    }

    // Information about the results ----------------------------------------------------------------

    /** Returns how many results there would be without begin() and end(). Counted only when asked for. */
    public function getTotalCount() {
        if ($this->totalCount !== null) { return $this->totalCount; }
        if ($this->resultSize === null) { throw new XN_Exception('The query has not been executed yet'); }
        if ($this->resultSize < $this->limit() && ($this->resultSize > 0 || $this->begin === 0)) { return $this->totalCount = $this->begin + $this->resultSize; }
        if ($this->subject !== 'Content' && $this->subject !== 'Search') { return $this->totalCount = $this->begin + $this->resultSize; }
        list($sql, $parameters) = $this->contentQuery()->count();
        return $this->totalCount = (int) Collective_Db::value($sql, $parameters);
    }

    public function getResultFrom() {
        return $this->begin;
    }

    public function getResultTo() {
        return $this->begin + (int) $this->resultSize;
    }

    public function getResultSize() {
        return (int) $this->resultSize;
    }

    // Text -----------------------------------------------------------------------------------------

    /** Returns a text that identifies the query. The application caches results under it. */
    public function _toAtomEndpoint() {
        $text = $this->subject . '?' . implode('&', array_map('strval', $this->filters));
        foreach ($this->orders as $order) { $text .= '&order=' . implode(' ', array_map('strval', $order)); }
        return $text . "&begin={$this->begin}&end={$this->end}" . ($this->wantsTotalCount ? '&count' : '') . ($this->rollup === null ? '' : "&rollup={$this->rollup}");
    }

    public function _toContactEndpoint() {
        return $this->_toAtomEndpoint();
    }

    public function debugString() {
        $text = "XN_Query:\n  subject [{$this->subject}]\n  returnIds [false]\n  begin [{$this->begin}]\n  end [{$this->end}]\n  alwaysReturnTotalCount [" . ($this->wantsTotalCount ? 'true' : 'false') . "]\n  filters:";
        foreach ($this->filters as $filter) { $text .= "\n    $filter"; }
        foreach ($this->orders as $order) { $text .= "\n  order [" . implode(' ', array_map('strval', $order)) . ']'; }
        return $text;
    }

    public function debugHtml() {
        return '<pre>' . xnhtmlentities($this->debugString()) . '</pre>';
    }

    public function printDebugHtml() {
        print $this->debugHtml();
        return $this;
    }
}
