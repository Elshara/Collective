<?php
XG_EmbeddableHelper::startPage(XN_Application::load()->name, $this->options);
echo XG_EmbeddableHelper::networkBadge($this->isLarge, $this->options);
XG_EmbeddableHelper::endPage(); ?>
