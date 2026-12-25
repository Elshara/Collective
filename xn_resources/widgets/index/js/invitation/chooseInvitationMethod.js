dojo.provide('xg.index.invitation.chooseInvitationMethod');

dojo.require('xg.index.invitation.FriendList');

/**
 * Behavior for the page with the ways of inviting people: prepares the list of friends when its section is opened,
 * because its size is not known before, and sends the chosen names with the form.
 */
(function() {
    var form = document.getElementById('invite_friends_form');
    if (! form) { return; }
    var friendList = null;
    var section = form.parentNode;
    var prepare = function() {
        if (friendList || ! section.open) { return; }
        friendList = dojo.widget.manager.byNode(form.querySelector('.xj_friend_list'));
        friendList.init();
    };
    xg.addOnRequire(function() { // when the widgets of the page exist
        prepare();
        section.addEventListener('toggle', prepare);
    });
    form.addEventListener('submit', function() {
        if (friendList) { friendList.updateHiddenInputs(); }
    });
}());
