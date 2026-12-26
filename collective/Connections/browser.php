<?php
namespace Collective;

return ['title' => 'From your browser', 'icon' => 'bookmark-plus', 'order' => 15, 'who' => ['member'], 'show' => static function (Person $person): Html {
    $script = 'javascript:(()=>{const s=String(getSelection()).slice(0,1500);open("' . Request::origin() . '/take?title="+encodeURIComponent(document.title)+"&url="+encodeURIComponent(location.href)+"&text="+encodeURIComponent(s))})()';
    return Html::join([Html::p(t('Draw this button to the bar with your bookmarks. A click on it shares the website that you are looking at, together with the text that you have marked.')),
        Html::p(Html::raw('<a class="button" href="' . htmlspecialchars($script) . '">' . Icon::show('bookmark-plus') . htmlspecialchars(t('Share in {network}', ['network' => (string) Setting::get('name')])) . '</a>')),
        Html::p(t('Browsers can also search here directly from their address field: they learn it by themselves after your first search.'), ['class' => 'small muted'])]);
}];
