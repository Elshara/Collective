<?php
/** An attribute in the shape of a type of objects. */
class XN_ShapeAttribute {

    public $name;
    public $type;
    /** ignored, stored, phrase or text: how the search box treats the attribute */
    public $indexing;
    private $shape;

    public function __construct(XN_Shape $shape, $name, $type = XN_Attribute::STRING, $indexing = 'ignored') {
        $this->shape = $shape;
        $this->name = $name;
        $this->type = $type;
        $this->indexing = $indexing;
    }

    /** Stores a new attribute; fails if another request has just stored one of the same name. */
    public function create() {
        $stored = XN_Shape::definition($this->shape->type);
        if (isset($stored['attributes'][$this->name])) { throw new XN_Exception("The attribute {$this->name} exists already"); }
        $this->shape->save();
    }
}
