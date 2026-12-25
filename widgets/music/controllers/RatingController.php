<?php

class Music_RatingController extends W_Controller {
    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Music_TrackHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Music_ContentHelper.php');
    }

    /**
     * Saves how the current person rates a song.
     *
     * Expected GET parameters:
     *     trackId - ID of the Track
     *     xn_out - "json"
     *
     * Expected POST parameters:
     *     rating - number of stars, from 1 to 5
     */
    public function action_update() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        if (! $this->_user->isLoggedIn()) { throw new Exception('Not signed in'); }
        $rating = (int) $_POST['rating'];
        if ($rating < 1 || $rating > 5) { throw new Exception('Rating must be between 1 and 5'); }
        $track = Track::load($_GET['trackId']);
        $user = Music_UserHelper::load($this->_user);
        Music_TrackHelper::addRating($track, Music_UserHelper::getRating($user, $track->id), $rating);
        $track->save();
        Music_UserHelper::setRating($user, $track->id, $rating);
        $user->save();
        $this->rating = (float) $track->my->ratingAverage;
    }
}
