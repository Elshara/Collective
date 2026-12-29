<?php
namespace Collective;

/**
 * What can be changed about what is open: each of its values with how it is now, what stands on it, and what else belongs to it. "Undo" is always there.
 *
 *     Person::current(ada());
 *     $titles = static fn (string $of) => array_column(array_filter(Menu::at($of)->holds('edit'), 'is_array'), 'title');
 *     $titles('/posts')  →  ['Undo', 'Nothing that you can change is open', 'What I have done']
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     $holds = Menu::at($post->url())->holds('edit');
 *     [$holds[2]['group'], $holds[2]['holds'][0]['title'], $holds[2]['holds'][0]['is'], in_array('Delete', $titles($post->url()))]  →  ['Tea', 'Text', 'Text', true]
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    $isMine = $idea && Action::fits(Actions::get('edit'), $idea, $menu->person);
    $own = $isMine ? Menus::get('edit')->values($menu) : [];
    $deeds = $menu->deeds(['manage'], ['edit', 'delete', 'copy', 'keep_template', 'convert', 'release', 'replace', 'arrange', 'give']);
    $address = $menu->list && ! empty($menu->list->facts['bulk']) ? $menu->list->address(['page' => null]) : '';
    return [
        $menu->undo() ?? ['title' => t('Undo'), 'icon' => 'undo', 'is' => t('nothing has been done yet'), 'isOff' => true],
        '-',
        $own ? ['group' => $idea->headline(40), 'holds' => $own] : null,
        $idea && ! $menu->part ? ['title' => t('What stands on it'), 'icon' => 'layers', 'branch' => 'edit/parts'] : null,
        '-', ...$deeds, 'deed:arrange', 'deed:delete',
        $own || $deeds ? null : ['title' => t('Nothing that you can change is open'), 'icon' => 'info', 'says' => t('Open something that you have made, or that you look after: then everything about it that can be changed stands here.'), 'isOff' => true],
        '-', $address === '' ? null : ['title' => t('Several at once'), 'icon' => 'list-checks', 'says' => t('Choose which ones, and what to do with them'), 'address' => '/do/several?of=' . rawurlencode($address), 'asks' => true],
        $menu->past(),
        'page:me?tab=history',
    ];
};
