<?php xg_header('main', null, null, array('isMainPage' => $this->isMainPage)); ?>
<div id="xg_body">
  <?php XG_LayoutHelper::renderLayout($this->xgLayout, $this); ?>
</div>
<?php xg_footer(); ?>
