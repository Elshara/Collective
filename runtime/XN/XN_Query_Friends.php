<?php
/** Stands for "the friends of this member" in a query. */
class XN_Query_Friends {

    public $screenName;

    public function __construct($screenName) {
        $this->screenName = (string) $screenName;
    }

    public function __toString() {
        return 'FRIENDS(' . $this->screenName . ')';
    }
}
