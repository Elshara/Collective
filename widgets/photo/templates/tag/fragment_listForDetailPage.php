<?php
if (xg_count($tags)) {
    $this->renderPartial('fragment_list', 'tag', array('tags' => $tags, 'maxLength' => 15));
}
