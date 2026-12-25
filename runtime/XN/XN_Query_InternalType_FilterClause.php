<?php
/** A condition of a query, or a combination of conditions. */
class XN_Query_InternalType_FilterClause {

    /** Name of the property or attribute, or null for a combination. */
    public $attribute;
    /** A comparison such as = or like; for a combination: any or all. */
    public $operator;
    /** What to compare with; for a combination: the conditions. */
    public $value;
    /** Type of the value, or null to decide by the value itself. */
    public $type;

    public function __construct($attribute, $operator = null, $value = null, $type = null) {
        $this->attribute = $attribute;
        $this->operator = $operator;
        $this->value = $value;
        $this->type = $type;
    }

    public function isCombination() {
        return $this->attribute === null;
    }

    /** Returns text that is the same for equal conditions, and different for different ones. */
    public function __toString() {
        if ($this->isCombination()) { return $this->operator . '(' . implode(', ', array_map('strval', $this->value)) . ')'; }
        return $this->attribute . ($this->operator === null ? '' : ' ' . $this->operator . ' ' . self::describe($this->value)) . ($this->type === null ? '' : ' [' . $this->type . ']');
    }

    private static function describe($value) {
        if (is_array($value)) { return '(' . implode(', ', array_map(array(__CLASS__, 'describe'), $value)) . ')'; }
        if (is_string($value)) { return "'" . addcslashes($value, "'\\") . "'"; }
        if ($value === null) { return 'null'; }
        return is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
    }
}
