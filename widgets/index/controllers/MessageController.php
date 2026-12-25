<?php

/**
 * Dispatches requests pertaining to composing messages to friends.
 */
class Index_MessageController extends W_Controller {

    /**
     * Displays a form for sending messages to friends.
     *
     * Expected GET variables:
     *     sent - whether messages were just sent
     */
    public function action_new() {
        $this->redirectTo(W_Cache::getWidget('profiles')->buildUrl('message', 'new'));
    }

}


