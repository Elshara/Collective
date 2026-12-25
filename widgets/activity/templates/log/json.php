<?php
$values = array();
foreach ($this->logItems as $item) {
    ob_start();
    $this->renderPartial('fragment_logItem', 'log', array('item' => $item, 'isProfile' => false, 'fmt' => 'rss'));
    $html = trim(ob_get_clean());
    $values[] = array('created' => date('r', strtotime($item->createdDate)), 'id' => $item->id, 'title' => (string) $item->title,
            'link' => $item->my->link ? xg_absolute_url($item->my->link) : $this->link, 'description' => $html);
}
echo json_encode(array('total' => count($values), 'values' => $values), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
