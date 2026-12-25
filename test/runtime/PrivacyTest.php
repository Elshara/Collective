<?php
/** Who may find what, when the owner makes the network private or public. */

function make($type, $attributes = array(), $isPrivate = true) {
    $content = XN_Content::create($type, 'Title', 'Text');
    foreach ($attributes as $name => $value) { $content->my->$name = $value; }
    $content->isPrivate = $isPrivate;
    $content->save();
    return $content->id;
}

test('A network becomes public', function () {
    fresh_network();
    $public = array(make('BlogPost', array('visibility' => 'all')), make('Photo', array('visibility' => 'all', 'approved' => 'Y')), make('Topic'), make('Track', array('enableProfileUsage' => 'on')), make('Playlist'), make('Event', array('privacy' => 1, 'excludeFromPublicSearch' => 'N')));
    $private = array(make('BlogPost', array('visibility' => 'friends')), make('Photo', array('visibility' => 'me')), make('Photo', array('visibility' => 'all', 'approved' => 'N')), make('Track', array('enableProfileUsage' => 'off')),
            make('Event', array('privacy' => 2, 'excludeFromPublicSearch' => 'Y')), make('Topic', array('excludeFromPublicSearch' => 'Y')), make('Comment'), make('User'), make('ContactList'), make('Invitation'));
    XG_PrivacyHelper::setContentPrivacy(false);
    foreach ($public as $i => $id) { same(false, XN_Content::load($id)->isPrivate, "public object $i"); }
    foreach ($private as $i => $id) { same(true, XN_Content::load($id)->isPrivate, "private object $i"); }
    XG_PrivacyHelper::setContentPrivacy(true);
    foreach (array_merge($public, $private) as $id) { same(true, XN_Content::load($id)->isPrivate, "object $id"); }
});
