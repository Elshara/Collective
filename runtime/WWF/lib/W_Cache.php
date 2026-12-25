<?php
/**
 * Keeps track of the widgets, the widget in use, and what is known about the models.
 */
class W_Cache {

    /** @var W_BaseWidget[]  keyed by directory name, e.g., main */
    private static $widgets = array();
    /** @var W_BaseWidget[]  the last one is in use */
    private static $stack = array();
    private static $classes = array('app' => 'W_WidgetApp');
    /** Model => widget */
    private static $models = array();
    private static $shapes = array();

    // Classes --------------------------------------------------------------------------------------

    /** Returns the name of the class that plays the given part, e.g., "app". */
    public static function getClass($role) {
        return self::$classes[$role] ?? null;
    }

    public static function putClass($role, $class) {
        self::$classes[$role] = $class;
    }

    // Widgets --------------------------------------------------------------------------------------

    /** Returns the widget with the given directory name. @throws NF_Exception  if there is none */
    public static function getWidget($directory) {
        if (isset(self::$widgets[$directory])) { return self::$widgets[$directory]; }
        // It may have been created since this request started
        $app = self::getClass('app');
        return W_Widget::factory(call_user_func(array($app, 'getInstanceIdentifier'), $directory));
    }

    /** Whether there is a widget with the given directory name. */
    public static function hasWidget($directory) {
        return isset(self::$widgets[$directory]);
    }

    /** @internal  Called when a widget has been loaded. */
    public static function putWidget(W_BaseWidget $widget) {
        self::$widgets[$widget->dir] = $widget;
    }

    /** @internal */
    public static function removeWidget($directory) {
        unset(self::$widgets[$directory]);
    }

    /** Returns all widgets, keyed by directory name. */
    public static function allWidgets() {
        return self::$widgets;
    }

    /** Returns the widget that is being used, or null. @param string $class  always "W_Widget" */
    public static function current($class = 'W_Widget') {
        return self::$stack ? self::$stack[count(self::$stack) - 1] : null;
    }

    /** Makes a widget the current one, until pop() is called. */
    public static function push($widget) {
        self::$stack[] = $widget;
    }

    public static function pop($widget = null) {
        return array_pop(self::$stack);
    }

    // Models ---------------------------------------------------------------------------------------

    /** @internal  Notes that a widget contains a model. The first widget with the model counts. */
    public static function putModel($model, W_BaseWidget $widget) {
        if (! isset(self::$models[$model])) { self::$models[$model] = $widget; }
    }

    /** Returns the widget that a model belongs to. */
    public static function getModel($model) {
        if (! isset(self::$models[$model])) { throw new NF_Exception("There is no model $model"); }
        return self::$models[$model];
    }

    public static function hasModel($model) {
        return isset(self::$models[$model]);
    }

    /** Returns all models as name => widget. */
    public static function allModels() {
        return self::$models;
    }

    /** Describes the attributes of a model. @return W_Shape */
    public static function getShape($model) {
        if (! isset(self::$shapes[$model])) {
            if (! isset(self::$models[$model])) { throw new NF_Exception("There is no model $model"); }
            self::$shapes[$model] = W_Shape::fromFile(self::$models[$model]->modelPath($model));
        }
        return self::$shapes[$model];
    }

    /** Returns the types of the attributes that a model declares, as name => type; empty if there is no such model. */
    public static function attributeTypes($model) {
        if (! isset(self::$models[$model])) { return array(); }
        return self::getShape($model)->types();
    }

    /** Returns the type that a model declares for an attribute, or null. */
    public static function attributeType($model, $attribute) {
        return self::attributeTypes($model)[$attribute] ?? null;
    }
}
