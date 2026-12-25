<?php
/**
 * The themes that owners and members can choose from: name => settings of Index_AppearanceHelper.
 * Every text can be read well on its background (test/runtime/AppearanceTest.php checks this).
 */
$theme = function ($text, $link, $margin, $header, $headerText, $page, $moduleHead, $moduleHeadText, $bar, $textFont = 'System', $headingFont = 'System', $more = array()) {
    return $more + array('moduleBodyTextColor' => $text, 'siteLinkColor' => $link, 'siteBgColor' => $margin, 'headBgColor' => $header, 'pageHeaderTextColor' => $headerText,
            'pageBgColor' => $page, 'moduleHeadBgColor' => $moduleHead, 'moduleHeadTextColor' => $moduleHeadText, 'ningbarColor' => $bar, 'textFont' => $textFont, 'headingFont' => $headingFont);
};
return array(
    //               text      link      margin    header    its text  page      module    its text  bar       fonts
    'Garden'       => $theme('1f2a30', '1d6b52', 'eef1ee', 'ffffff', '17352a', 'ffffff', 'ffffff', '17352a', '17352a', 'System', 'System'),
    'Harbor'       => $theme('1d2b36', '0a6c7c', 'e8f0f2', '0f4c5c', 'ffffff', 'ffffff', 'f4f8f9', '0f4c5c', '0b3a47', 'System', 'System'),
    'Sky'          => $theme('1c2733', '0b5fb8', 'e7f0fa', '0b5fb8', 'ffffff', 'ffffff', 'f3f8fd', '0a4a8f', '083f7b', 'System', 'System'),
    'Berry'        => $theme('2b2029', '9c2371', 'f6eef3', '5a1846', 'ffffff', 'ffffff', 'fbf5f9', '5a1846', '42112f', 'System', 'System'),
    'Clay'         => $theme('33261f', 'a5401c', 'f4ece5', 'a5401c', 'ffffff', 'fffdfb', 'faf3ed', '6e2a11', '5b2310', 'System', 'Serif'),
    'Paper'        => $theme('2f2a25', '9b2d1f', 'f1ece1', 'fffdf8', '2a211a', 'fffdf8', 'f8f2e7', '2a211a', '2a211a', 'Serif', 'Serif'),
    'Ink'          => $theme('161616', '0b57d0', 'ffffff', '111111', 'ffffff', 'ffffff', 'f4f4f4', '111111', '111111', 'System', 'System'),
    'Lavender'     => $theme('29253a', '5b3fb5', 'f0edf9', 'e4def6', '32245f', 'ffffff', 'f7f5fd', '32245f', '32245f', 'Rounded', 'Rounded'),
    'Sunrise'      => $theme('3a2a1a', 'b04a00', 'fff3e2', 'ffb347', '3a2200', 'fffdf9', 'fff6e9', '5a3300', '4a2a08', 'Rounded', 'Rounded'),
    'Moss'         => $theme('252b1f', '4a6b1f', 'eef0e4', '44582b', 'ffffff', 'ffffff', 'f6f8f0', '33441f', '2c3a1c', 'Humanist', 'Humanist'),
    'Candy'        => $theme('33222b', 'c2185b', 'ffeef4', 'ff8fb3', '3d0c22', 'ffffff', 'fff5f8', '7a1440', '5e0f32', 'Rounded', 'Rounded'),
    'Midnight'     => $theme('dce3ec', '7db7ff', '090d13', '121821', 'f3f6fa', '121821', '1a222e', 'f3f6fa', '05080c', 'System', 'System'),
    'Graphite'     => $theme('e3e3e1', 'ffc24b', '161616', '232323', 'ffffff', '1e1e1e', '292929', 'ffffff', '0f0f0f', 'System', 'System'),
    'Aubergine'    => $theme('eadff0', 'f29bd0', '140c1a', '2a1635', 'ffffff', '1e1226', '2a1a35', 'ffffff', '0e0713', 'Humanist', 'Humanist'),
    '8-Bit'        => $theme('ffffff', 'ff9f14', '000000', '00477d', 'ffffff', '00477d', '005292', 'ffffff', '000000', 'System', 'Typewriter'),
    'Blue Jeans'   => $theme('333333', '283f4b', '528097', 'b1c8d4', '283f4b', 'ffffff', 'd4e2e9', '333333', '3f484b', 'Humanist', 'Serif'),
    'Cheesecake'   => $theme('1a0701', 'b9121b', 'bd8d46', '4c1b1b', 'ffffff', 'fffde8', 'eee2bb', '1a0701', '1a0701', 'System', 'Humanist'),
    'Chirp'        => $theme('2e4f4e', 'db0048', 'ecfaf1', 'ffffff', '6b6b6b', 'e0fceb', 'd9f5e4', '393a3d', '393a3d', 'Humanist', 'Humanist'),
    'Dance Club'   => $theme('ffffff', 'ffe3d1', '278ba0', '216f86', 'ccffff', '216f86', '002233', 'ffffff', '222222', 'Humanist', 'Serif'),
    'Dusty'        => $theme('292929', '526c6a', '412a22', '5b7876', 'ffffff', 'ece8d6', 'c8ccbe', '292929', '23120c', 'System', 'Humanist'),
    'Encore'       => $theme('4f4f4f', '464646', '000000', '000000', 'ffffff', 'ffffff', 'ffffff', '980d0d', '000000', 'System', 'System'),
    'Light Slate'  => $theme('222222', '004879', '313b42', 'dddddd', '004879', 'ffffff', 'dddddd', '222222', '000000', 'System', 'Humanist'),
    'Martini'      => $theme('222222', 'c03000', '787746', 'c03000', 'ffffff', 'ffffff', 'd4d4b6', '222222', '32331d', 'System', 'Humanist'),
    'Neon'         => $theme('cccccc', 'aeed00', '090909', '222222', '01afef', '191919', '222222', 'cccccc', '000000', 'System', 'Humanist'),
    'Newsroom'     => $theme('004276', '3333cc', 'dadada', 'ffffff', '252323', 'ffffff', 'ffffff', 'be1b3a', 'dadada', 'Serif', 'Humanist'),
    'Ocean'        => $theme('efecca', 'ffffff', 'e6e2af', '046380', 'ffffff', '002f2f', '002424', 'ffffff', 'a7a37e', 'System', 'Humanist'),
    'Pistachio'    => $theme('222222', '69523b', '677e52', 'afcc99', '49321b', 'ffffff', 'd2dfc8', '222222', '69523b', 'System', 'Humanist'),
    'Rouge'        => $theme('2b0c03', '613f3f', '831723', 'f8dfdf', '831723', 'ffffff', 'f8dfdf', '2b0c03', '331100', 'System', 'Humanist'),
    'Sunshine'     => $theme('2b0c03', '80714c', 'd9af37', 'ffe18c', '934900', 'ffffff', 'feedbd', '2b0c03', '8e7e54', 'System', 'Humanist'),
    'Terracotta'   => $theme('2b0c03', '8e2800', 'b64926', '8e2800', 'ffffff', 'fff8d5', 'f2daac', '2b0c03', '468966', 'System', 'Humanist'),
);
