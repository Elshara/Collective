<?php

/**
 * Cleans the HTML of a note.
 */
class Notes_Scrubber {

    /**
     * Removes everything that could do more than display something.
     *
     * @param $html string  the HTML from the editor
     * @return string  harmless HTML
     */
    public static function scrub($html) {
        return trim(Collective_Html::clean($html));
    }
}
