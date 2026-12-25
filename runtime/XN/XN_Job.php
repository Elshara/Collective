<?php
/**
 * Work that is done after the page has been sent: each task is a request to one of the network's own addresses.
 */
class XN_Job {

    const CREATED = 'created';
    const SAVED = 'saved';

    public $id = null;
    public $status = self::CREATED;
    /** @var XN_Task[] */
    public $tasks = array();
    public $completionCallback = null;
    /** Number of seconds to wait before the work is done. */
    public $delay = 0;

    private function __construct() { }

    public static function create() {
        return new XN_Job();
    }

    public function addTask($task) {
        $this->tasks[] = $task;
        return $this;
    }

    /** Hands the tasks over for execution, in no particular order. */
    public function save() {
        if (! $this->tasks) { return true; }
        foreach ($this->tasks as $task) { $this->id = Collective_Jobs::add($task->executionCallback, $task->content, $task->type, $this->delay); }
        $this->status = self::SAVED;
        return true;
    }
}
