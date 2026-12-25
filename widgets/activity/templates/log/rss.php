<?php
$date = date('r', strtotime($this->logItems ? $this->logItems[0]->createdDate : 'now'));
echo '<?xml version="1.0" encoding="UTF-8"?>' ?>

<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title><?= xg_xmlentities($this->title) ?></title>
        <description><?= xg_xmlentities($this->title) ?></description>
        <link><?= xg_xmlentities($this->link) ?></link>
        <atom:link rel="self" type="application/rss+xml" href="<?= xg_xmlentities(XG_HttpHelper::currentUrl()) ?>"/>
        <pubDate><?= $date ?></pubDate>
        <lastBuildDate><?= $date ?></lastBuildDate>
        <?php
        foreach ($this->logItems as $item) {
            ob_start();
            $this->renderPartial('fragment_logItem', 'log', array('item' => $item, 'isProfile' => false, 'fmt' => 'rss'));
            $html = trim(ob_get_clean());
            if ($html === '') { continue; } ?>
            <item>
                <guid isPermaLink="false"><?= xg_xmlentities(xg_origin() . '/activity#' . $item->id) ?></guid>
                <title><?= xg_xmlentities($item->title ?: Collective_Text::excerpt(Collective_Text::fromHtml($html), 100)) ?></title>
                <link><?= xg_xmlentities($item->my->link ? xg_absolute_url($item->my->link) : $this->link) ?></link>
                <description><?= xg_xmlentities($html) ?></description>
                <pubDate><?= date('r', strtotime($item->createdDate)) ?></pubDate>
            </item>
        <?php } ?>
    </channel>
</rss>
