<?php
class NF_App {
    /** Returns the widget, controller and action that the address stands for. */
    public static function routeRequest() {
        return W_WidgetApp::parsePath($_SERVER['PATH_INFO'] ?? '/');
    }
}
