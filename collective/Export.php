<?php
namespace Collective;

/**
 * Ideas written into a file: to keep them, to read them elsewhere, or to move to another place. What is to be taken along
 * is in "choice" (see Export/where.php), and in which form in "format", a word in Formats/.
 *
 * Most formats give one file and know only begin, item and end. Those that make a package have the functions "each", and if
 * they need them "start" and "close"; they use
 *
 *     $export->put('texts/roses.md', $text)       a whole file
 *     $export->add('collective.json', $piece)     a file that grows with each idea
 *     $export->local($html, '../')                takes the pictures and files that a text shows along, and makes their
 *                                                 addresses relative
 *
 * The package is a ZIP archive that is never written as a whole: pictures, sounds and films stay where they are and are only
 * put in while somebody downloads it. So even a large network needs hardly any space for its copy.
 */
final class Export extends Work {

    /** First the list of all ideas, then one after the other, then the package */
    const PASSES = ['collect', 'fill', 'tie', 'close'];

    /** What is written about ideas and people besides their record, for another network of this kind */
    const OF_IDEAS = ['allows', 'pinned', 'locked', 'featured', 'verified', 'edited', 'accepted', 'solution', 'fills', 'position', 'who', 'look', 'rules', 'sources', 'why', 'until'];
    const OF_PEOPLE = ['role', 'groups', 'notices', 'mail', 'ways', 'time_zone', 'currency', 'reading', 'look', 'quiet', 'hidden', 'alone', 'digest', 'verified', 'allows', 'why', 'until'];

    /** Connections that move along. What somebody has reported, or how far they have read, stays */
    const LINKS = ['likes', 'saves', 'follows', 'hears', 'member', 'asks', 'invites', 'shares', 'mentions', 'voted', 'attends', 'rates', 'writes', 'blocks', 'mutes', 'silences', 'bought', 'supports', 'solved', 'finished'];

    /** Of these, others are not told; they only move with the whole network */
    const PRIVATE_LINKS = ['saves', 'hears', 'asks', 'blocks', 'mutes', 'silences', 'bought'];

    /** Kinds that nobody takes along: they are about the network, or hold keys for other places */
    const LEFT = ['import', 'export', 'outlet', 'tag', 'chat'];

    /** Files that are taken along already: "token/name" => name in the package */
    public array $taken = [];

    /** The ideas that are taken along, as id => position */
    public array $chosen = [];

    /** Files that are open while the work goes on: name in the folder => handle */
    public array $handles = [];

    /** Names in the package that are taken already: for files, and for texts in folders */
    public ?array $names = null;
    public ?array $used = null;
}
