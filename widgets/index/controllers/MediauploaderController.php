<?php

/**
 * Dispatches requests pertaining to the uploader for many photos, videos, or songs.
 */
class Index_MediauploaderController extends W_Controller {

    /**
     * Outputs the uploader.
     *
     * @param $args array
     *         type - photos, videos, or music
     *         uploadUrl - address that receives each file and its title (see createWithUploader of each widget)
     *         successUrl - page to go to afterwards
     *         simpleUrl - page with the form for browsers without JavaScript
     *         maxItems - how many files can be added (optional)
     *         visibility - who may see new items by default: all, friends, or me (photos and videos)
     */
    public function action_container($args) {
        foreach ($args as $key => $value) { $this->{$key} = $value; }
        $megabytes = XG_MediaUploaderHelper::largestFileInMegabytes();
        switch ($this->type) {
            case 'photos':
                $this->dropHtml = xg_html('DROP_PHOTOS_OR_CHOOSE');
                $this->formatsHtml = xg_html('PHOTO_FORMATS_AND_SIZE', $megabytes);
                $this->helpHtml = xg_html('HAVING_PROBLEMS_WITH_PHOTO_UPLOADER', 'href="' . xnhtmlentities($this->simpleUrl) . '"');
                $this->buttonText = xg_text('ADD_PHOTOS');
                $this->visibilityHtml = xg_html('WHO_CAN_VIEW_PHOTOS');
                break;
            case 'videos':
                $this->dropHtml = xg_html('DROP_VIDEOS_OR_CHOOSE');
                $this->formatsHtml = xg_html('VIDEO_FORMATS_AND_SIZE', $megabytes);
                $this->helpHtml = xg_html('HAVING_PROBLEMS_WITH_VIDEO_UPLOADER', 'href="' . xnhtmlentities($this->simpleUrl) . '"');
                $this->buttonText = xg_text('ADD_VIDEOS');
                $this->visibilityHtml = xg_html('WHO_CAN_VIEW_VIDEOS');
                break;
            default:
                $this->dropHtml = xg_html('DROP_SONGS_OR_CHOOSE');
                $this->formatsHtml = xg_html('SONG_FORMATS_AND_SIZE', $this->maxItems, $megabytes);
                $this->helpHtml = xg_html('HAVING_PROBLEMS_WITH_MUSIC_UPLOADER', 'href="' . xnhtmlentities($this->simpleUrl) . '"');
                $this->buttonText = xg_text('ADD_MUSIC');
                $this->canOfferDownloads = W_Cache::getWidget('main')->config['disableMusicDownload'] != 'yes';
        }
        $this->uploadUrl = XG_SecurityHelper::addCsrfToken($this->uploadUrl);
    }

    /**
     * Redirects to the page for adding items. Old links lead here.
     */
    public function action_chooseUploader() {
        $route = XG_App::getRequestedRoute();
        header('Location: ' . XG_HttpHelper::addParameters(W_Cache::getWidget($route['widgetName'])->buildUrl($route['controllerName'], XG_MediaUploaderHelper::action()), $_GET));
        exit;
    }

}
