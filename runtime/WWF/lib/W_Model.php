<?php
/**
 * Base class of the kinds of content objects, such as Photo or Topic.
 *
 * Models are descriptions with static functions. The few that have ordinary methods can also be called on a
 * content object: $photo->isApproved(). There, $this->title is the title of the content object and
 * $this->approved is its attribute $photo->my->approved.
 */
#[AllowDynamicProperties]
class W_Model {

    /** @var W_Content|null  the content object that this model stands for */
    private $_content = null;

    /** @internal  Returns a model through which methods can be called on a content object. */
    public static function _for($class, W_Content $content) {
        $model = new $class();
        foreach (W_Cache::attributeTypes($class) as $name => $type) { unset($model->$name); } // so that __get() is asked for them
        foreach (array('title', 'description', 'my', 'id', 'type', 'contributorName', 'isPrivate', 'createdDate', 'updatedDate') as $name) { unset($model->$name); }
        $model->_content = $content;
        return $model;
    }

    public function __get($name) {
        if (! $this->_content) { return null; }
        return $name === 'my' || isset(XN_Content::PROPERTIES[$name]) || isset(W_Content::$_systemAttributes[$name]) ? $this->_content->$name : $this->_content->my->$name;
    }

    public function __set($name, $value) {
        if (! $this->_content) { $this->$name = $value; return; }
        if (isset(W_Content::$_systemAttributes[$name])) { $this->_content->$name = $value; }
        else { $this->_content->my->$name = $value; }
    }

    public function __isset($name) {
        return $this->__get($name) !== null;
    }

    public function __unset($name) {
        if ($this->_content) { unset($this->_content->my->$name); }
    }

    /** Passes on what the content object can do, such as save(). */
    public function __call($name, $arguments) {
        if (! $this->_content) { throw new BadMethodCallException(get_class($this) . " has no method $name"); }
        return call_user_func_array(array($this->_content, $name), $arguments);
    }

    /**
     * Models may define functions of the same name with other parameters, which PHP does not allow if they
     * are declared here.
     */
    public static function __callStatic($name, $arguments) {
        if (strtolower($name) === 'findbyid') { return self::find(...$arguments); }
        throw new BadMethodCallException(static::class . " has no function $name");
    }

    /** Returns the object of the given type and ID, or null. Somebody who has the object already gets it back. */
    private static function find($type, $id = null) {
        if ($id instanceof W_Content || $id instanceof XN_Content) { $content = W_Content::unwrap($id); }
        else { $content = $id === null || $id === '' ? null : XN_Content::load($id); }
        return $content && $content->type === $type ? W_Content::create($content) : null;
    }
}
