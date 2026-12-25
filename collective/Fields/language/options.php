<?php
namespace Collective;

/**
 * Returns the languages, in their own words.
 *
 *     (new Field('language', ['type' => 'language']))->options()['de']  →  'Deutsch'
 */
return function (Field $field): array {
    return ['en' => 'English', 'ar' => 'العربية', 'bg' => 'Български', 'bn' => 'বাংলা', 'ca' => 'Català', 'cs' => 'Čeština', 'cy' => 'Cymraeg', 'da' => 'Dansk', 'de' => 'Deutsch', 'el' => 'Ελληνικά', 'eo' => 'Esperanto', 'es' => 'Español', 'et' => 'Eesti', 'eu' => 'Euskara',
        'fa' => 'فارسی', 'fi' => 'Suomi', 'fr' => 'Français', 'ga' => 'Gaeilge', 'gl' => 'Galego', 'he' => 'עברית', 'hi' => 'हिन्दी', 'hr' => 'Hrvatski', 'hu' => 'Magyar', 'hy' => 'Հայերեն', 'id' => 'Bahasa Indonesia', 'is' => 'Íslenska', 'it' => 'Italiano', 'ja' => '日本語', 'ka' => 'ქართული',
        'ko' => '한국어', 'lt' => 'Lietuvių', 'lv' => 'Latviešu', 'mk' => 'Македонски', 'ms' => 'Bahasa Melayu', 'nl' => 'Nederlands', 'no' => 'Norsk', 'pl' => 'Polski', 'pt' => 'Português', 'pt-BR' => 'Português (Brasil)', 'ro' => 'Română', 'ru' => 'Русский', 'sk' => 'Slovenčina', 'sl' => 'Slovenščina',
        'sq' => 'Shqip', 'sr' => 'Српски', 'sv' => 'Svenska', 'sw' => 'Kiswahili', 'ta' => 'தமிழ்', 'te' => 'తెలుగు', 'th' => 'ไทย', 'tl' => 'Filipino', 'tr' => 'Türkçe', 'uk' => 'Українська', 'ur' => 'اردو', 'vi' => 'Tiếng Việt', 'zh' => '中文', 'zh-TW' => '繁體中文'];
};
