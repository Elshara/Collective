<?php
echo XG_BoxHelper::start($this->embed, 'xg_module_comment_wall', '<span id="chatter_box_heading">' . ($this->chatterInfo['numComments'] ? xg_html('COMMENT_WALL_N_COMMENTS', xg_number($this->chatterInfo['numComments'])) : xg_html('COMMENT_WALL')) . '</span>',
        $this->_buildUrl('embed', 'setValuesForChatters', array('id' => $this->embed->getLocator())), array(
        'itemCount' => array('label' => xg_text('OPTION_SHOW'), 'options' => XG_BoxHelper::counts(5, 10, 20, 50), 'value' => $this->embed->get('itemCount')),
        'moderate' => array('label' => xg_text('APPROVE_COMMENTS_FIRST'), 'isOn' => $this->userModeratesChatters === 'Y', 'value' => 'Y', 'off' => 'N'))) ?>
    <div class="xg_module_body">
        <?php $this->renderPartial('fragment_chatter_add','chatter',array('profile' => $this->profile, 'isOwner' => $this->embed->isOwnedByCurrentUser())) ?>
    </div>
    <?= $this->moduleBodyAndFooterHtml ?>
</div>
