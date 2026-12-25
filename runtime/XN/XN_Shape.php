<?php
/**
 * Describes the attributes that objects of a type may have, and which of them the search box covers.
 */
class XN_Shape {

    public $type;
    /** Whether objects of this type can be found with the search box. */
    public $searchable = false;
    /** @var array  attribute name (e.g., title or my.city) => XN_ShapeAttribute */
    public $attributes = array();
    /** Raised each time the shape is saved. */
    public $version = 0;

    /** @var array  type => array decoded from the database, for this request */
    private static $loaded = null;

    private function __construct($type) {
        $this->type = $type;
    }

    public static function create($type) {
        return new XN_Shape($type);
    }

    /**
     * Returns the shape of a type of objects.
     *
     * @param string|null $type  the type, or null for the shapes of all types
     * @return XN_Shape|array|null  null if there is neither a model nor any object of that type
     */
    public static function load($type = null) {
        if ($type === null) {
            $shapes = array();
            foreach (Collective_Db::column('SELECT DISTINCT type FROM {content} ORDER BY type') as $name) { $shapes[$name] = self::load($name); }
            return $shapes;
        }
        $shape = new XN_Shape($type);
        $declared = W_Cache::attributeTypes($type);
        foreach ($declared as $name => $attributeType) {
            $key = isset(XN_Content::PROPERTIES[$name]) ? $name : "my.$name";
            $shape->attributes[$key] = new XN_ShapeAttribute($shape, $key, $attributeType);
        }
        $stored = self::definition($type);
        if ($stored) {
            $shape->searchable = (bool) $stored['searchable'];
            $shape->version = (int) $stored['version'];
            foreach ($stored['attributes'] as $name => list($attributeType, $indexing)) { $shape->attributes[$name] = new XN_ShapeAttribute($shape, $name, $attributeType, $indexing); }
        } elseif (! $declared && ! Collective_Db::value('SELECT 1 FROM {content} WHERE type = ? LIMIT 1', array($type))) {
            return null;
        }
        return $shape;
    }

    /**
     * Declares or changes an attribute.
     *
     * @param string|array $settings  its type, or an array with the keys type and indexing (ignored, stored, phrase or text)
     */
    public function setAttribute($name, $settings) {
        if (! is_array($settings)) { $settings = array('type' => $settings); }
        if (! isset($this->attributes[$name])) { $this->attributes[$name] = new XN_ShapeAttribute($this, $name); }
        foreach (array('type', 'indexing') as $key) {
            if (isset($settings[$key])) { $this->attributes[$name]->$key = $settings[$key]; }
        }
        return $this;
    }

    public function deleteAttribute($name) {
        unset($this->attributes[$name]);
    }

    /** Stores the shape, and lists existing objects in the search index if what is searchable has changed. */
    public function save() {
        $before = self::definition($this->type);
        $attributes = array();
        foreach ($this->attributes as $name => $attribute) { $attributes[$name] = array($attribute->type, $attribute->indexing); }
        $after = array('searchable' => (bool) $this->searchable, 'version' => ++$this->version, 'attributes' => $attributes);
        Collective_Db::upsert('shape', array('type' => $this->type, 'definition' => json_encode($after)), array('type'));
        self::$loaded[strtolower($this->type)] = $after;
        if (Collective_Search::fields($before) !== Collective_Search::fields($after)) { Collective_Search::reindex($this->type); }
    }

    /** @internal  The stored definition of a type, or null. */
    public static function definition(string $type): ?array {
        if (self::$loaded === null) {
            self::$loaded = array();
            foreach (Collective_Db::pairs('SELECT type, definition FROM {shape}') as $name => $definition) { self::$loaded[strtolower($name)] = json_decode($definition, true); }
        }
        return self::$loaded[strtolower($type)] ?? null;
    }

    /** @internal  Forgets what has been read. Used by the tests. */
    public static function reset(): void {
        self::$loaded = null;
    }
}
