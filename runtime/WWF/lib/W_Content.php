<?php
/**
 * A content object together with its model: checks the rules of the model when it is saved, and offers the
 * methods of the model.
 */
class W_Content {

    /** Properties that are not custom attributes. */
    public static $_systemAttributes = array('id' => 1, 'type' => 1, 'title' => 1, 'description' => 1, 'contributorName' => 1, 'isPrivate' => 1, 'createdDate' => 1, 'updatedDate' => 1);

    /** @var XN_Content */
    private $content;
    /** @var W_Model|null */
    private $model = null;

    private function __construct(XN_Content $content) {
        $this->content = $content;
    }

    /** Creates an object of the given type, or wraps an existing object. */
    public static function create($type, $title = null, $description = null) {
        if ($type instanceof W_Content) { return $type; }
        return new W_Content($type instanceof XN_Content ? $type : XN_Content::create($type, $title, $description));
    }

    /**
     * Loads an object, given its ID, or wraps an object that has been loaded.
     *
     * @throws XN_Exception  if it does not exist
     */
    public static function load($id) {
        if ($id instanceof W_Content) { return $id; }
        $content = $id instanceof XN_Content ? $id : (is_scalar($id) && (string) $id !== '' ? XN_Content::load((string) $id) : null);
        if (! $content) { throw new XN_Exception('There is no content object ' . (is_scalar($id) ? $id : ''), 404); }
        return new W_Content($content);
    }

    /** Returns the XN_Content object. */
    public static function unwrap($object) {
        return $object instanceof W_Content ? $object->content : $object;
    }

    public static function delete($objects) {
        XN_Content::delete($objects);
    }

    // Properties -----------------------------------------------------------------------------------

    public function __get($name) {
        return $this->content->$name;
    }

    public function __set($name, $value) {
        $this->content->$name = $value;
    }

    public function __isset($name) {
        return isset($this->content->$name);
    }

    public function __clone() {
        $this->content = clone $this->content;
        $this->model = null;
    }

    // Methods --------------------------------------------------------------------------------------

    public function __call($name, $arguments) {
        $class = $this->content->type;
        if (W_Cache::hasModel($class) && method_exists($class, $name) && ! method_exists('W_Model', $name)) {
            $method = new ReflectionMethod($class, $name);
            if ($method->isPublic() && ! $method->isStatic()) {
                if (! $this->model) { $this->model = W_Model::_for($class, $this); }
                return call_user_func_array(array($this->model, $name), $arguments);
            }
        }
        if (method_exists($this->content, $name)) { return call_user_func_array(array($this->content, $name), $arguments); }
        throw new BadMethodCallException("$class has no method $name");
    }

    /** Stores the object. @throws XN_Exception  if it breaks a rule of its model */
    public function save() {
        $errors = $this->check(true);
        if ($errors) { throw new XN_Exception('Cannot save ' . $this->content->type . ': ' . implode('; ', $errors)); }
        $this->content->save();
        return $this;
    }

    /** Returns the rules that the object breaks, as attribute name => message. */
    public function validate() {
        return $this->check(false);
    }

    private function check(bool $shortens): array {
        $class = $this->content->type;
        $errors = array();
        if (! W_Cache::hasModel($class)) { return $errors; }
        foreach (W_Cache::getShape($class)->attrs as $attribute) {
            $name = $attribute->name;
            $holder = isset(self::$_systemAttributes[$name]) ? $this->content : $this->content->my;
            $value = $holder->$name;
            if ($value === null || $value === '') {
                if (! $attribute->isOptional && ! $shortens) { $errors[$name] = "$name is missing"; }
                continue;
            }
            foreach ($attribute->rules as $rule) {
                list($minimum, $maximum) = explode(',', $rule->arg . ',*');
                switch ($rule->name) {
                    case 'length':
                        if ($maximum !== '*' && mb_strlen((string) $value) > (int) $maximum) {
                            if ($shortens) { $holder->$name = mb_substr((string) $value, 0, (int) $maximum); } // better than losing all of what somebody has written
                            else { $errors[$name] = "$name is longer than $maximum characters"; }
                        }
                        break;
                    case 'range':
                        if (($minimum !== '*' && $value < $minimum) || ($maximum !== '*' && $value > $maximum)) { $errors[$name] = "$name must be between $minimum and $maximum"; }
                        break;
                    case 'choice':
                        $choices = get_class_vars($class)[$name . '_choices'] ?? null;
                        if ($choices !== null && ! in_array((string) $value, array_map('strval', $choices), true)) { $errors[$name] = "$name cannot be " . mb_substr((string) $value, 0, 50); }
                        break;
                }
            }
        }
        return $errors;
    }

    /** Returns all attributes as name => value. */
    public function export() {
        $values = array();
        foreach (array_keys(self::$_systemAttributes) as $name) { $values[$name] = $this->content->$name; }
        foreach ($this->content->my as $name => $value) { $values[$name] = $value; }
        return $values;
    }

    /** Shows the object with the template model-templates/<type>/<template>.php of its widget. */
    public function render($template, $arguments = array()) {
        $widget = W_Cache::getModel($this->content->type);
        $file = '/model-templates/' . lcfirst($this->content->type) . '/' . basename(XG_Browser::current()->template($template)) . '.php';
        W_Cache::push($widget);
        try {
            foreach (array(NF_APP_BASE . '/instances/' . $widget->dir, W_WidgetApp::includePrefix() . '/widgets/' . $widget->root) as $directory) {
                if (is_file($directory . $file)) {
                    $this->show($directory . $file, $arguments);
                    return;
                }
            }
            throw new NF_Exception("The template $file does not exist");
        } finally {
            W_Cache::pop($widget);
        }
    }

    private function show(string $__path, array $__arguments): void {
        extract($__arguments, EXTR_SKIP);
        include $__path;
    }
}
