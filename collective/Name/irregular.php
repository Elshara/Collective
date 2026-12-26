<?php
namespace Collective;

/**
 * Returns English words that do not follow the rules: nouns with their plural, or verbs with their past.
 *
 *     Name::irregular('nouns')['child']  →  'children'
 *     Name::irregular('verbs')['write']  →  ['wrote', 'written']
 */
return function (string $sort): array {
    static $known = [];
    if (isset($known[$sort])) { return $known[$sort]; }
    $texts = [
        'nouns' => 'person people, child children, man men, woman women, foot feet, tooth teeth, goose geese, mouse mice, ox oxen, half halves, shelf shelves, wife wives, knife knives, life lives, leaf leaves, loaf loaves, wolf wolves, thief thieves, scarf scarves, hero heroes, potato potatoes, tomato tomatoes, echo echoes, veto vetoes, quiz quizzes, criterion criteria, phenomenon phenomena, medium media, datum data, series series, species species, news news, sheep sheep, fish fish, deer deer, software software, equipment equipment, music music, information information, content content, advice advice, homework homework, feedback feedback, stuff stuff',
        'verbs' => 'be was been, bear bore borne, beat beat beaten, become became become, begin began begun, bend bent bent, bet bet bet, bid bid bid, bind bound bound, bite bit bitten, blow blew blown, break broke broken, bring brought brought, build built built, burn burnt burnt, buy bought bought, catch caught caught, choose chose chosen, come came come, cost cost cost, cut cut cut, deal dealt dealt, dig dug dug, do did done, draw drew drawn, dream dreamt dreamt, drink drank drunk, drive drove driven, eat ate eaten, fall fell fallen, feed fed fed, feel felt felt, fight fought fought, find found found, fly flew flown, forbid forbade forbidden, forget forgot forgotten, forgive forgave forgiven, freeze froze frozen, get got got, give gave given, go went gone, grow grew grown, hang hung hung, have had had, hear heard heard, hide hid hidden, hit hit hit, hold held held, hurt hurt hurt, keep kept kept, know knew known, lay laid laid, lead led led, leave left left, lend lent lent, let let let, lie lay lain, light lit lit, lose lost lost, make made made, mean meant meant, meet met met, pay paid paid, put put put, quit quit quit, read read read, ride rode ridden, ring rang rung, rise rose risen, run ran run, say said said, see saw seen, sell sold sold, send sent sent, set set set, shake shook shaken, shine shone shone, shoot shot shot, show showed shown, shut shut shut, sing sang sung, sink sank sunk, sit sat sat, sleep slept slept, speak spoke spoken, spend spent spent, split split split, spread spread spread, spring sprang sprung, stand stood stood, steal stole stolen, stick stuck stuck, strike struck struck, swear swore sworn, sweep swept swept, swim swam swum, swing swung swung, take took taken, teach taught taught, tear tore torn, tell told told, think thought thought, throw threw thrown, understand understood understood, undo undid undone, wake woke woken, wear wore worn, win won won, wind wound wound, withdraw withdrew withdrawn, write wrote written, cowrite cowrote cowritten, rewrite rewrote rewritten',
    ];
    $known[$sort] = [];
    foreach (explode(', ', $texts[$sort]) as $line) {
        $words = explode(' ', $line);
        $known[$sort][$words[0]] = $sort === 'nouns' ? $words[1] : [$words[1], $words[2]];
    }
    return $known[$sort];
};
