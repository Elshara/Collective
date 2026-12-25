<?php
/**
 * The custom attributes of a content object: $content->my->rating = 5.
 */
class XN_AttributeContainer implements IteratorAggregate {

    /** Type of the content object, used to look up how its model declares an attribute. */
    private $contentType;
    /** @var array  name => array(type, value) */
    private $values = array();
    /** @var array  names of attributes set or removed since the object was loaded or saved */
    private $changes = array();

    public function __construct($contentType, array $values = array()) {
        $this->contentType = $contentType;
        $this->values = $values;
    }

    public function __get($name) {
        return isset($this->values[$name]) ? $this->values[$name][1] : null;
    }

    public function __set($name, $value) {
        $this->set($name, $value);
    }

    public function __isset($name) {
        return isset($this->values[$name]);
    }

    public function __unset($name) {
        $this->remove($name);
    }

    /** Returns the value of an attribute whose name is not known in advance. */
    public function raw($name) {
        return $this->__get($name);
    }

    /**
     * Sets an attribute.
     *
     * @param string|null $type  one of the types of XN_Attribute. If omitted: the type the model declares,
     *         else the type the attribute has already, else the type that fits the value
     */
    public function set($name, $value, $type = null) {
        $name = (string) $name;
        if ($type === null) {
            $type = W_Cache::attributeType($this->contentType, $name) ?? $this->values[$name][0] ?? (is_int($value) || is_float($value) ? XN_Attribute::NUMBER : XN_Attribute::STRING);
        }
        $value = XN_Attribute::normalize($value, $type);
        if ($value === null) {
            $this->remove($name);
            return;
        }
        if (isset($this->values[$name]) && $this->values[$name][0] === $type && $this->values[$name][1] === $value) { return; }
        $this->values[$name] = array($type, $value);
        $this->changes[$name] = true;
    }

    /** Removes an attribute. */
    public function remove($name) {
        if (! isset($this->values[$name])) { return; }
        unset($this->values[$name]);
        $this->changes[$name] = true;
    }

    /**
     * Returns XN_Attribute objects.
     *
     * @param string|null $name  name of the attribute, or null for all
     * @param bool $asArrays  whether to return an array for each name, from the time when names could have several values
     */
    public function attribute($name = null, $asArrays = false) {
        if ($name !== null) {
            $attribute = isset($this->values[$name]) ? new XN_Attribute($name, $this->values[$name][1], $this->values[$name][0]) : null;
            return $asArrays ? ($attribute ? array($attribute) : array()) : $attribute;
        }
        $attributes = array();
        foreach ($this->values as $key => list($type, $value)) {
            $attribute = new XN_Attribute($key, $value, $type);
            $attributes[$key] = $asArrays ? array($attribute) : $attribute;
        }
        return $attributes;
    }

    public function getIterator(): Iterator {
        return new ArrayIterator(array_map(static fn ($entry) => $entry[1], $this->values));
    }

    /** @internal  All attributes as name => array(type, value). */
    public function _all(): array {
        return $this->values;
    }

    /** @internal  The names of changed attributes. */
    public function _changes(): array {
        return array_keys($this->changes);
    }

    /** @internal  Called after the object has been stored, with what is stored now. */
    public function _saved(array $values): void {
        $this->values = $values;
        $this->changes = array();
    }
}
