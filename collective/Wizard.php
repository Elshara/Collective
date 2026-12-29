<?php
namespace Collective;

/**
 * The way through an action: one question at a time. Each answer is kept before the next question comes, and without an answer there
 * is no next question. Everything that asks for something goes this way: joining, posting, changing something, settings.
 *
 * Where something new comes about, the answers wait in the table "pass" until the last button is pressed. Where something is there
 * already (a draft, a post, a setting), each answer counts at once: then the wizard "keeps".
 *
 *     Wizard::of(Actions::get('report'), [$idea])->show()
 */
final class Wizard extends Folder {
    /** For how many seconds the answers of members and of guests wait */
    const LONG = 2592000, SHORT = 86400;
    /** Whether this page asks something: then nothing else on it does */
    public static bool $isAsking = false;
    /** Where the answers wait, which question is asked, and which one has just been answered */
    public string $code = '', $at = '', $was = '';
    /** What has been answered, as it was sent; what is never kept (a password) and goes along sealed; what was wrong */
    public array $sent = [], $secret = [], $problems = [];
    /** Whether each answer counts at once, and whether nothing more is asked by itself */
    public bool $keeps = false, $isOver = false;
    /** The step of an example to which these questions belong: then each has an answer that is suggested, see Example */
    public ?array $example = null;
    /** Whether only this one question is asked, and nothing after it: this is how a value is changed from the menu */
    public bool $isAlone = false;

    public function __construct(public readonly Word $action, public array $ideas = [], public array $given = [], public array $look = []) { }
}
