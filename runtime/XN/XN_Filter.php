<?php
/**
 * Combines conditions: XN_Filter::any(XN_Filter('my.visibility', '=', 'all'), XN_Filter('my.visibility', '=', null)).
 *
 * The function of the same name, in functions.php, creates a single condition.
 */
class XN_Filter {

    /** At least one of the conditions must hold. */
    public static function any(...$filters) {
        return new XN_Query_InternalType_FilterClause(null, 'any', $filters);
    }

    /** All conditions must hold. */
    public static function all(...$filters) {
        return new XN_Query_InternalType_FilterClause(null, 'all', $filters);
    }
}
