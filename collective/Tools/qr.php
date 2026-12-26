<?php
namespace Collective;
return ['title' => 'Square code for phones', 'icon' => 'qr-code', 'group' => 'insert', 'order' => 16, 'about' => 'Is drawn here; no other server learns what is in it', 'words' => 'qr barcode', 'takes' => ['text'],
    'fields' => ['text' => ['title' => 'Address or text', 'required' => true, 'most' => 1500]],
    'make' => static function (array $values): Html {
        preg_match('@viewBox="0 0 (\d+) \d+"[^>]*>(.*)</svg>@s', Picture::code($values['text']), $match);
        return Html::figure(Html::raw("<svg viewBox=\"0 0 $match[1] $match[1]\" width=\"180\" height=\"180\" role=\"img\" aria-label=\"" . htmlspecialchars(t('Code for phones: {text}', ['text' => $values['text']])) . "\">$match[2]</svg>"));
    }];
