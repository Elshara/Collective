<?php
/** Something found by a query of type Search. */
class XN_SearchResult {

    public $id;
    public $type;
    public $title;

    public function __construct($id, $type, $title = null) {
        $this->id = $id;
        $this->type = $type;
        $this->title = $title;
    }
}
