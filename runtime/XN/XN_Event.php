<?php
/**
 * Lets parts of the application react to what happens elsewhere, e.g., xn/content/save/after.
 */
class XN_Event {

    private static $listeners = array();

    /** Calls the function each time the event is fired. */
    public static function listen($event, $callback, $extraArguments = array()) {
        self::$listeners[$event][] = array($callback, (array) $extraArguments);
    }

    /** Tells the listeners, in the order in which they registered. Returning false does not stop the others. */
    public static function fire($event, $arguments = array()) {
        foreach (self::$listeners[$event] ?? array() as list($callback, $extraArguments)) {
            call_user_func_array($callback, array_merge(array_values((array) $arguments), $extraArguments));
        }
    }

    /** Removes the listeners of an event. Used by the tests. */
    public static function clear($event) {
        unset(self::$listeners[$event]);
    }
}
