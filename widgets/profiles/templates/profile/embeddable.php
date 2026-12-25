<?php
XG_EmbeddableHelper::startPage(xg_text('MEMBER_BADGE'), $this->options);
echo $this->screenName ? XG_EmbeddableHelper::memberBadge($this->screenName, $this->options['customText'] ?? null, $this->options) : XG_EmbeddableHelper::networkBadge(false, $this->options);
XG_EmbeddableHelper::endPage(); ?>
