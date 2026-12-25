<?php

/**
 * Common code for saving and querying Comment objects
 */
class Video_CommentHelper {

    public static function getCommentsFor($videoId, $page, $pageSize) {
        $page = $page ? $page : 1;
        $start = ($page-1) * $pageSize;
        return Comment::getCommentsFor($videoId, $start, $start + $pageSize);
    }
    
    /**
     * Loads a comment.
     *
     * @param id The id of the comment
     * @return The comment object if it exists, or null
     */
    public static function load($id) {
        return Comment::load($id);
    }

    public static function count($videoId) {
        $results = Comment::getCommentsFor($videoId, 0, 1);
        return $results['numComments'];
    }

}
