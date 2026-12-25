<?php
/** One request of an XN_Job. */
class XN_Task {

    public $executionCallback;
    public $content;
    public $type;

    /**
     * @param string $executionCallback  the address to send the content to
     * @param array|string $content  form fields, or the body of the request
     */
    public static function create($executionCallback, $content = array(), $type = null) {
        $task = new XN_Task();
        $task->executionCallback = $executionCallback;
        $task->content = $content;
        if ($type === null) {
            $isXml = is_string($content) && preg_match('/^\s*</', $content) && @simplexml_load_string($content);
            $type = is_array($content) ? 'application/x-www-form-urlencoded' : ($isXml ? 'application/xml' : 'application/octet-stream');
        }
        $task->type = $type;
        return $task;
    }
}
