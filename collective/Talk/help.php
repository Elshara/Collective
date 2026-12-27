<?php
namespace Collective;

/**
 * Explains the conversation with examples that can be tried at once.
 *
 *     Person::current(ada());
 *     str_contains(Talk::help(), 'Picnic next Saturday 14:00')  →  true
 */
return function (): Html {
    $try = static fn (string $words, string $says) => ['title' => t($words), 'says' => t($says), 'icon' => 'message-circle', 'address' => '/say?words=' . rawurlencode(t($words))];
    return Talk::said(Html::join([
        Html::p(t('Everything begins with a few words. I look at them and offer what fits; you choose by the number, the name, or a click. What you choose is a draft that only you see, and each answer is saved at once. Try one of these:')),
        Talk::ways([$try('Picnic next Saturday 14:00', 'a time makes it an event'), $try('Why do the leaves turn yellow?', 'a question can be answered'), $try('I grow ___ in my garden', 'a blank is filled in by others'), $try('make an album called Summer', 'say what you want to have'), $try('show me photos', 'say what you want to see'), $try('change the colours', 'say what should be different')]),
        Html::p(t('The four buttons lead everywhere else. View: what is shown, and how. Add: write or drop something, and save it as what you like. Manage: what you have saved, and what it can do. Customize: everything else. You can also write their names.')),
        Html::p(t('While something is being built, whatever you write is added as its next part. “Keep this as …” puts it aside as a template: write its name, and you begin with it. “Publish” finishes it, “later” leaves it for another day. A slash in front does something at once: {example}.', ['example' => '/undo']), ['class' => 'muted']),
    ]));
};
