<?php
/**
 * Translates the conditions of an XN_Query about content into SQL.
 *
 * An attribute that an object does not have counts as null: it satisfies "= null" and "<> 'Y'", but no
 * other comparison. The application relies on this everywhere, e.g., my->approved <> 'N' includes
 * objects that were never subject to approval.
 */
final class Collective_ContentQuery {

    /** Attributes that hold free text; "like" finds beginnings of words in them. In all others it finds whole entries of a list. */
    const FREE_TEXT = '/(text|searchable|name|title|description)$/i';

    /** Whether results come from the search index, where every object listed has words. */
    private $isSearch;
    /** @var array  attribute name => alias of the joined table */
    private $aliases = array();
    /** @var array  aliases without which no object can match, so that the database can start with them */
    private $required = array();
    private $parameters = array();
    private $where = array();
    private $order = array();
    private $orderParameters = array();
    private $needsWords = false;
    /** @var array  words of the search box, used to sort by relevance */
    private $searched = array();

    public function __construct(bool $isSearch = false) {
        $this->isSearch = $isSearch;
        $this->needsWords = $isSearch;
    }

    /** Adds a condition that every result must satisfy. */
    public function filter(XN_Query_InternalType_FilterClause $filter): void {
        $this->where[] = $this->condition($filter, true);
    }

    public function order(string $attribute, bool $descending, ?string $type): void {
        $direction = $descending ? 'DESC' : 'ASC';
        list($name, $isCustom) = self::parseName($attribute);
        if (strncasecmp($name, 'random', 6) === 0) { $this->order[] = Collective_Db::isMysql() ? 'RAND()' : 'RANDOM()'; return; }
        if ($isCustom) {
            $alias = $this->alias($name);
            $column = $type === XN_Attribute::NUMBER || $type === XN_Attribute::DATE ? "$alias.number" : "$alias.text_key";
            // Objects without the attribute come last, whatever the direction
            if (empty($this->required[$alias])) { $this->order[] = "$column IS NULL"; }
            $this->order[] = "$column $direction";
            return;
        }
        $columns = array('id' => 'c.id', 'title' => 'c.title_key', 'name' => 'c.title_key', 'createddate' => 'c.created', 'published' => 'c.created', 'updateddate' => 'c.updated', 'updated' => 'c.updated',
                'type' => 'c.type', 'contributorname' => 'c.contributor', 'contributor' => 'c.contributor', 'author' => 'c.contributor');
        $column = $columns[strtolower($name)] ?? null;
        if (! $column) { throw new XN_IllegalArgumentException("Cannot sort by $attribute"); }
        $this->order[] = "$column $direction";
    }

    /** @return array  array(SQL, parameters) that selects the given columns */
    public function select(string $columns, int $limit, int $offset): array {
        list($sql, $parameters) = $this->body();
        $order = $this->order;
        $orderParameters = $this->orderParameters;
        if (! $order && $this->searched && Collective_Db::isMysql()) {
            $order[] = 'MATCH (s.body) AGAINST (? IN BOOLEAN MODE) DESC';
            $orderParameters[] = implode(' ', $this->searched);
        }
        $last = end($order);
        // Objects created within the same second still need a definite order, or pages would overlap
        if (! $order || (stripos($last, 'rand') === false && strpos($last, 'c.id ') !== 0)) { $order[] = 'c.id ' . (! $order || substr($last, -4) === 'DESC' ? 'DESC' : 'ASC'); }
        $sql = "SELECT $columns $sql ORDER BY " . implode(', ', $order) . " LIMIT $limit" . ($offset ? " OFFSET $offset" : '');
        return array($sql, array_merge($parameters, $orderParameters));
    }

    /** @return array  array(SQL, parameters) that counts the matching objects, optionally for each value of a column */
    public function count(?string $groupBy = null): array {
        list($sql, $parameters) = $this->body();
        return array($groupBy ? "SELECT $groupBy, COUNT(*) $sql GROUP BY $groupBy" : "SELECT COUNT(*) $sql", $parameters);
    }

    /** Whether a condition can never be true, e.g., "id in ()". */
    public function isImpossible(): bool {
        return in_array('1 = 0', $this->where, true);
    }

    private function body(): array {
        $sql = 'FROM {content} c';
        $parameters = array();
        if ($this->needsWords) { $sql .= ($this->isSearch ? ' JOIN' : ' LEFT JOIN') . ' {content_search} s ON s.content_id = c.id'; }
        foreach ($this->aliases as $name => $alias) {
            $sql .= (empty($this->required[$alias]) ? ' LEFT JOIN' : ' JOIN') . " {content_attribute} $alias ON $alias.content_id = c.id AND $alias.name = ?";
            $parameters[] = (string) $name;
        }
        $where = array_filter($this->where, static fn ($condition) => $condition !== '1 = 1');
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        return array($sql, array_merge($parameters, $this->parameters));
    }

    private function alias(string $name): string {
        if (! isset($this->aliases[$name])) { $this->aliases[$name] = 'a' . (count($this->aliases) + 1); }
        return $this->aliases[$name];
    }

    /** @return array  array(name, whether it is a custom attribute) */
    private static function parseName(string $attribute): array {
        $attribute = trim($attribute);
        return preg_match('/^my(\.|->)(.+)$/s', $attribute, $match) ? array($match[2], true) : array($attribute, false);
    }

    /**
     * @param bool $mustHold  whether no object can match unless this condition is true
     */
    private function condition(XN_Query_InternalType_FilterClause $filter, bool $mustHold): string {
        if ($filter->isCombination()) {
            $parts = array();
            foreach ($filter->value as $part) { $parts[] = $this->condition($part, $mustHold && $filter->operator === 'all'); }
            if (! $parts) { return $filter->operator === 'all' ? '1 = 1' : '1 = 0'; }
            return '(' . implode($filter->operator === 'all' ? ' AND ' : ' OR ', $parts) . ')';
        }
        list($name, $isCustom) = self::parseName($filter->attribute);
        $operator = strtolower(trim((string) $filter->operator));
        $operator = array('==' => '=', '!=' => '<>', 'notlike' => '!like', 'notin' => '!in', 'not in' => '!in')[$operator] ?? $operator;
        $value = $filter->value;
        if (is_object($value) && ! $value instanceof XN_Query_Friends) { $value = isset($value->screenName) ? $value->screenName : (isset($value->id) ? $value->id : (string) $value); }
        if (is_array($value) && in_array($operator, array('=', 'eic'), true)) { $operator = 'in'; }
        if (is_array($value) && in_array($operator, array('<>', 'neic'), true)) { $operator = '!in'; }
        if ($isCustom) { return $this->attributeCondition($name, $operator, $value, $filter->type, $mustHold); }
        return $this->propertyCondition(strtolower($name), $operator, $value, $filter);
    }

    // Built-in properties --------------------------------------------------------------------------

    private function propertyCondition(string $name, string $operator, $value, XN_Query_InternalType_FilterClause $filter): string {
        switch ($name) {
            case 'owner': case 'ownername': case 'ownerurl': case 'application': case 'relativeurl':
                return '1 = 1'; // there is only one network in this database
            case 'id': case 'content->id':
                return $this->idCondition($operator, $value);
            case 'type': case 'content->type':
                return $this->textCondition('c.type', $operator, $value, false);
            case 'contributorname': case 'contributor': case 'author': case 'contributor->screenname':
                return $this->textCondition('c.contributor', $operator, $value, false);
            case 'title':
                if (in_array($operator, array('like', 'likeic', '!like'), true)) { return $this->wordCondition("COALESCE(c.title, '')", $operator, (string) $value, true); }
                return $this->textCondition('c.title_key', $operator, $value, in_array($operator, array('=', '<>'), true));
            case 'description':
                if (in_array($operator, array('like', 'likeic', '!like'), true)) { return $this->wordCondition("COALESCE(c.description, '')", $operator, (string) $value, true); }
                if ($value === null) { return $operator === '=' ? "COALESCE(c.description, '') = ''" : "COALESCE(c.description, '') <> ''"; }
                $this->parameters[] = (string) $value;
                return 'c.description ' . ($operator === '<>' ? '<>' : '=') . ' ?';
            case 'isprivate':
                $isTrue = is_string($value) ? ! in_array(strtolower($value), array('', '0', 'false'), true) : (bool) $value;
                return 'c.is_private = ' . ($isTrue === ($operator !== '<>') ? 1 : 0);
            case 'createddate': case 'published': case 'updateddate': case 'updated':
                return $this->dateCondition($name === 'createddate' || $name === 'published' ? 'c.created' : 'c.updated', $operator, $value);
            case 'tag': case 'tag->value': case 'tag.value':
                $values = array_values(array_map('strval', (array) $value));
                if (! $values) { return '1 = 0'; }
                array_push($this->parameters, ...$values);
                return ($operator === '<>' || $operator === 'neic' || $operator === '!in' ? 'NOT ' : '') . 'EXISTS (SELECT 1 FROM {content_tag} t WHERE t.content_id = c.id AND t.name IN (' . Collective_Db::marks($values) . '))';
            case 'fulltext':
                return $this->searchCondition((string) $value);
        }
        throw new XN_IllegalArgumentException('Unknown property in query: ' . $filter);
    }

    private function idCondition(string $operator, $value): string {
        $ids = array();
        foreach (is_array($value) ? $value : array($value) as $id) {
            $number = Collective_Content::toNumber($id);
            if ($number) { $ids[] = $number; }
        }
        switch ($operator) {
            case '=': case 'eic': case 'in': case 'like':
                return $ids ? 'c.id IN (' . implode(', ', $ids) . ')' : '1 = 0';
            case '<>': case 'neic': case '!in': case '!like':
                return $ids ? 'c.id NOT IN (' . implode(', ', $ids) . ')' : '1 = 1';
            case '<': case '>': case '<=': case '>=':
                return $ids ? "c.id $operator $ids[0]" : '1 = 0';
        }
        throw new XN_IllegalArgumentException("Unknown comparison $operator");
    }

    private function dateCondition(string $column, string $operator, $value): string {
        if ($value === null) { return $operator === '=' ? '1 = 0' : '1 = 1'; }
        $time = XN_Attribute::toTime($value);
        if ($time === null || ! in_array($operator, array('=', '<>', '<', '>', '<=', '>='), true)) { throw new XN_IllegalArgumentException("Cannot compare a date like this: $operator " . print_r($value, true)); }
        return "$column $operator $time";
    }

    /** Compares a column that holds a short text. */
    private function textCondition(string $column, string $operator, $value, bool $caseSensitive): string {
        if ($value instanceof XN_Query_Friends) {
            $this->parameters[] = $value->screenName;
            return "$column " . (in_array($operator, array('!in', '<>', 'neic'), true) ? 'NOT ' : '') . "IN (SELECT f.contact FROM {contact} f WHERE f.owner = ? AND f.relationship = 'friend')";
        }
        switch ($operator) {
            case 'in': case '!in':
                $values = array_values(array_unique(array_map(static fn ($item) => Collective_Content::key((string) $item), is_array($value) ? $value : array($value))));
                if (! $values) { return $operator === 'in' ? '1 = 0' : '1 = 1'; }
                array_push($this->parameters, ...$values);
                return "$column " . ($operator === 'in' ? 'IN' : 'NOT IN') . ' (' . Collective_Db::marks($values) . ')';
            case '=': case 'eic': case 'like': case 'likeic':
                $text = self::unquote((string) $value, $operator);
                $this->parameters[] = Collective_Content::key($text);
                return "$column = ?" . ($caseSensitive ? $this->sameCase($column, $text) : '');
            case '<>': case 'neic': case '!like':
                $text = self::unquote((string) $value, $operator);
                $this->parameters[] = Collective_Content::key($text);
                return $caseSensitive && self::hasLetters($text) ? "$column <> ? " . self::binary() : "$column <> ?";
            case '<': case '>': case '<=': case '>=':
                $this->parameters[] = Collective_Content::key((string) $value);
                return "$column $operator ?";
        }
        throw new XN_IllegalArgumentException("Unknown comparison $operator");
    }

    // Custom attributes ----------------------------------------------------------------------------

    private function attributeCondition(string $name, string $operator, $value, ?string $type, bool $mustHold): string {
        $alias = $this->alias($name);
        $isNegative = in_array($operator, array('<>', 'neic', '!like', '!in'), true);
        if ($value === null) {
            if (! $isNegative) { return "$alias.content_id IS NULL"; }
            if ($mustHold) { $this->required[$alias] = true; }
            return "$alias.content_id IS NOT NULL";
        }
        if (! $isNegative && $mustHold) { $this->required[$alias] = true; }
        if ($value instanceof XN_Query_Friends || $operator === 'in' || $operator === '!in') {
            $condition = $this->textCondition("$alias.text_key", $operator, $value, false);
        } elseif ($operator === 'like' || $operator === 'likeic' || $operator === '!like') {
            $text = (string) $value;
            $isFreeText = (bool) preg_match(self::FREE_TEXT, $name);
            if ($this->isSearch && ! $isFreeText && ! preg_match('/[,#]/', $text) && $operator !== 'likeic') {
                // Search indexes such attributes as one word
                $condition = $this->textCondition("$alias.text_key", $operator, $text, false);
            } else {
                // The two columns are sorted differently, so MySQL has to be told how to compare the result
                $condition = $this->wordCondition("COALESCE($alias.long_text, $alias.text_key)" . (Collective_Db::isMysql() ? ' COLLATE utf8mb4_unicode_ci' : ''), $operator, $text, $isFreeText);
            }
        } else {
            $condition = $this->valueCondition($alias, $operator, $value, $type);
        }
        // A missing attribute differs from every value
        return $isNegative ? "($alias.content_id IS NULL OR $condition)" : $condition;
    }

    private function valueCondition(string $alias, string $operator, $value, ?string $type): string {
        $isOrdering = in_array($operator, array('<', '>', '<=', '>='), true);
        if ($type === XN_Attribute::DATE) {
            $time = XN_Attribute::toTime($value);
            if ($time === null) { throw new XN_IllegalArgumentException('Not a date: ' . print_r($value, true)); }
            return "$alias.number $operator $time";
        }
        if (is_bool($value) || is_int($value) || is_float($value) || (is_numeric($value) && ($isOrdering || $type === XN_Attribute::NUMBER))) {
            $this->parameters[] = is_bool($value) ? (int) $value : $value + 0;
            return "$alias.number " . (array('eic' => '=', 'neic' => '<>')[$operator] ?? $operator) . ' ?';
        }
        return $this->textCondition("$alias.text_key", $operator, $value, $operator === '=' || $operator === '<>');
    }

    // Text -----------------------------------------------------------------------------------------

    /**
     * Finds text inside a longer text.
     *
     * @param bool $isFreeText  true finds words that begin like the given text; false finds complete entries of a list such as "17,42,99"
     */
    private function wordCondition(string $expression, string $operator, string $text, bool $isFreeText): string {
        $not = $operator === '!like' ? 'NOT ' : '';
        $text = trim(self::unquote($text, $operator));
        if ($text === '') { return $not ? '1 = 1' : '1 = 0'; }
        if ($isFreeText) {
            $this->parameters[] = Collective_Db::like($text) . '%';
            $this->parameters[] = '%' . Collective_Db::like(' ' . $text) . '%';
            return "$not($expression LIKE ? ESCAPE '!' OR $expression LIKE ? ESCAPE '!')";
        }
        // Lists are separated by commas, spaces, # or |, depending on the attribute
        $text = trim(strtr($text, ' #|', ',,,'), ',');
        $list = $expression;
        foreach (array(' ', '#', '|') as $separator) { $list = "REPLACE($list, '$separator', ',')"; }
        $this->parameters[] = '%,' . Collective_Db::like($text) . ',%';
        return $not . '(' . (Collective_Db::isMysql() ? "CONCAT(',', $list, ',')" : "(',' || $list || ',')") . " LIKE ? ESCAPE '!')";
    }

    /** Finds objects that contain all words of a search. */
    private function searchCondition(string $text): string {
        $this->needsWords = true;
        list($expression, $others) = Collective_Search::parse($text);
        $conditions = array();
        if ($expression) {
            $this->parameters[] = implode(' ', $expression);
            $this->searched = array_merge($this->searched, $expression);
            $conditions[] = 'MATCH (s.body) AGAINST (? IN BOOLEAN MODE)';
        }
        foreach ($others as $word) {
            $this->parameters[] = '%' . Collective_Db::like($word) . '%';
            $conditions[] = "s.body LIKE ? ESCAPE '!'";
        }
        return $conditions ? '(' . implode(' AND ', $conditions) . ')' : '1 = 0';
    }

    /** The application puts IDs in quotation marks where Ning's search would otherwise have split them into words. */
    private static function unquote(string $text, string $operator): string {
        return strpos($operator, 'like') !== false && preg_match('/^"(.*)"$/s', $text, $match) ? $match[1] : $text;
    }

    private function sameCase(string $column, string $text): string {
        if (! self::hasLetters($text)) { return ''; }
        $this->parameters[] = Collective_Content::key($text);
        return " AND $column = ? " . self::binary();
    }

    private static function hasLetters(string $text): bool {
        return (bool) preg_match('/[^\x00-\x40\x5b-\x60\x7b-\x7f]/', $text);
    }

    private static function binary(): string {
        return Collective_Db::isMysql() ? 'COLLATE utf8mb4_bin' : 'COLLATE BINARY';
    }
}
