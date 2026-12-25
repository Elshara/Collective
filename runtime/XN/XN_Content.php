<?php
/**
 * An object in the content store, such as a photo, a comment or a member's settings.
 *
 * Every object has the properties id, type, title, description, contributorName, isPrivate, createdDate
 * and updatedDate, any number of custom attributes in $my, and optionally one uploaded file.
 */
class XN_Content {

    /** @var XN_AttributeContainer */
    public $my;

    /** Names under which the application refers to the built-in properties. */
    const PROPERTIES = array('id' => 1, 'type' => 1, 'title' => 1, 'description' => 1, 'contributorName' => 1, 'isPrivate' => 1, 'createdDate' => 1, 'updatedDate' => 1);

    private $id;
    private $type;
    private $title;
    private $description;
    private $contributorName;
    private $isPrivate = false;
    private $created;
    private $updated;
    /** @var array|null  token, name, type, size, width and height of the uploaded file */
    private $file;

    private function __construct() { }

    // Creating, loading, saving, deleting ----------------------------------------------------------

    /** Creates an object that is not stored until save() is called. */
    public static function create($type, $title = null, $description = null) {
        $content = new XN_Content();
        $content->type = (string) $type;
        $content->my = new XN_AttributeContainer($content->type);
        $content->contributorName = XN_Profile::current()->screenName;
        $content->title = $title === null ? null : Collective_Text::clean($title);
        $content->description = $description === null ? null : Collective_Text::clean($description);
        return $content;
    }

    /**
     * Loads objects by ID.
     *
     * @param string|array $ids  an ID, or an array of them
     * @return XN_Content|array|null  the object, or null if it does not exist; for an array, those that exist, in the given order
     */
    public static function load($ids) {
        if ($ids instanceof XN_Content) { return $ids; }
        if (! is_array($ids)) { return Collective_Content::load(array($ids))[0] ?? null; }
        return Collective_Content::load(array_values($ids));
    }

    /** Stores the object. */
    public function save() {
        XN_Event::fire('xn/content/save/before', array($this));
        Collective_Content::save($this);
        XN_Event::fire('xn/content/save/after', array($this));
        return $this;
    }

    /**
     * Deletes objects.
     *
     * @param mixed $objects  a content object, an ID, or an array of them
     */
    public static function delete($objects) {
        $isList = is_array($objects);
        $found = array();
        $ids = array();
        foreach ($isList ? $objects : array($objects) as $object) {
            if ($object instanceof W_Content) { $object = W_Content::unwrap($object); }
            if ($object instanceof XN_Content) { if ($object->id) { $found[$object->id] = $object; } }
            elseif ($object !== null && $object !== '') { $ids[] = $object; }
        }
        // Listeners need to know what kind of object goes away, so load those that are given only by ID
        foreach ($ids ? Collective_Content::load($ids) : array() as $object) { $found[$object->id] = $object; }
        if (! $found) { return; }
        XN_Event::fire('xn/content/delete/before', array($isList ? array_values($found) : reset($found)));
        Collective_Content::delete(array_keys($found));
        XN_Event::fire('xn/content/delete/after', array($isList ? array_values($found) : reset($found)));
    }

    // Properties -----------------------------------------------------------------------------------

    public function __get($name) {
        switch ($name) {
            case 'id': case 'type': case 'title': case 'description': case 'contributorName': case 'isPrivate':
                return $this->$name;
            case 'createdDate': case 'published':
                return $this->created === null ? null : XN_Attribute::formatDate($this->created);
            case 'updatedDate': case 'updated':
                return $this->updated === null ? null : XN_Attribute::formatDate($this->updated);
            case 'contributor': case 'author':
                return $this->contributorName ? XN_Profile::load($this->contributorName) : null;
            case 'ownerName':
                return XN_Application::load()->ownerName;
            case 'data':
                return $this->fileUrl();
        }
        return null;
    }

    public function __set($name, $value) {
        switch ($name) {
            case 'title': case 'description':
                $this->$name = $value === null ? null : Collective_Text::clean(is_scalar($value) ? (string) $value : '');
                return;
            case 'isPrivate':
                $this->isPrivate = is_string($value) ? ! in_array(strtolower($value), array('', '0', 'false'), true) : (bool) $value;
                return;
            case 'type':
                $this->type = (string) $value;
                return;
            case 'createdDate':
                $this->created = XN_Attribute::toTime($value);
                return;
            case 'contributorName':
                $this->contributorName = $value;
                return;
        }
        throw new XN_IllegalArgumentException("$name is not a property that can be set; use \$content->my->$name");
    }

    public function __isset($name) {
        return $name === 'contributor' || $name === 'ownerName' ? true : $this->__get($name) !== null;
    }

    /** Sets a property. With the type XN_Attribute::UPLOADEDFILE, $value is the value of a form's file field. */
    public function set($name, $value, $type = null) {
        if ($type !== XN_Attribute::UPLOADEDFILE) {
            $this->__set($name, $value);
            return;
        }
        $upload = Collective_Files::upload($value);
        if (! $upload) { throw new XN_Exception("No file was uploaded as $name"); }
        $this->_attachFile(Collective_Files::store($upload['tmp_name'], $upload['name']));
    }

    /** Returns the built-in properties as XN_Attribute objects. */
    public function attribute($name = null, $asArrays = false) {
        $attributes = array();
        foreach (array_keys(self::PROPERTIES) as $key) {
            if ($this->__get($key) !== null) { $attributes[$key] = array(new XN_Attribute($key, $this->__get($key))); }
        }
        return $name === null ? $attributes : ($attributes[$name][0] ?? null);
    }

    // The uploaded file ----------------------------------------------------------------------------

    /** Returns the address of the uploaded file. Parameters such as ?width=100 select a smaller copy of a picture. */
    public function fileUrl($name = 'data') {
        return $this->file ? Collective_Files::url($this->file['token'], $this->file['name']) : null;
    }

    /** Returns array(width, height) of the uploaded picture. */
    public function imageDimensions($name = 'data') {
        return array($this->file['width'] ?? 0, $this->file['height'] ?? 0);
    }

    /** @internal  Details of the uploaded file, or null. */
    public function _file(): ?array {
        return $this->file;
    }

    /** @internal  Makes a file from Collective_Files::store() belong to this object. */
    public function _attachFile(?array $file): void {
        $this->file = $file;
    }

    // Text for debugging ---------------------------------------------------------------------------

    public function debugString() {
        $text = 'XN_Content:';
        foreach ($this->attribute() as $name => $attributes) { $text .= "\n  $name [" . var_export($attributes[0]->value, true) . ']'; }
        foreach ($this->my->attribute() as $name => $attribute) { $text .= "\n  my.$name [" . $attribute->value . "] ($attribute->type)"; }
        return $text;
    }

    public function debugHtml() {
        return '<pre>' . xnhtmlentities($this->debugString()) . '</pre>';
    }

    public function __clone() {
        $this->my = clone $this->my;
    }

    // Used by Collective_Content -------------------------------------------------------------------

    /** @internal  Makes an object from a row of the content table. */
    public static function _fromRow(array $row): XN_Content {
        $content = new XN_Content();
        $content->_restore($row);
        return $content;
    }

    /** @internal  Takes over what is stored now. */
    public function _restore(array $row): void {
        $this->id = Collective_Content::toId($row['id']);
        $this->type = $row['type'];
        $this->title = $row['title'];
        $this->description = $row['description'];
        $this->contributorName = $row['contributor'] === '' ? null : $row['contributor'];
        $this->isPrivate = (bool) $row['is_private'];
        $this->created = (int) $row['created'];
        $this->updated = (int) $row['updated'];
        list($values, $this->file) = Collective_Content::decode($row['attributes']);
        if ($this->my) { $this->my->_saved($values); }
        else { $this->my = new XN_AttributeContainer($this->type, $values); }
    }

    /** @internal  Creation time as a number, or null if it has not been stored yet. */
    public function _created(): ?int {
        return $this->created;
    }
}
