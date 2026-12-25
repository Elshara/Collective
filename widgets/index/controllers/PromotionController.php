<?php

XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');

/**
 * Features things on the main page, or takes them off again.
 */
class Index_PromotionController extends W_Controller {

    /**
     * Displays a button for featuring (or no longer featuring) a content object
     *
     * @param $content XN_Content  The content object
     * @param $type string  What the activity list calls the object, e.g., "post"; null for the type of the object
     */
    public function action_link($content, $type = null) {
        $this->content = $content;
        $this->isFeatured = ! is_null(XG_PromotionHelper::promotedOn($content));
        $this->type = is_null($type) ? mb_strtolower($content->type) : $type;
    }

    /**
     * Features the object.
     * Expected GET variables: id, type
     */
    public function action_promote() {
        $content = $this->requestedContent();
        XG_PromotionHelper::promote($content);
        XG_PromotionHelper::addActivityLogItem((string) $_GET['type'], $content);
        $content->save();
        $this->message = xg_text('ITEM_WILL_APPEAR');
    }

    /**
     * No longer features the object.
     * Expected GET variables: id
     */
    public function action_remove() {
        $content = $this->requestedContent();
        XG_PromotionHelper::remove($content);
        $content->save();
        $this->message = xg_text('ITEM_WILL_NO_LONGER_APPEAR');
    }

    private function requestedContent() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $content = XN_Content::load($_GET['id']);
        if (! XG_PromotionHelper::currentUserCanPromote($content)) { throw new Exception('Not allowed to feature this'); }
        return $content;
    }

}
