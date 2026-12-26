<?php
namespace Collective;

/**
 * What is checked about the host and the network. Each word says in "do" how it is: [state, sentence, what to do about it,
 * [address, title] of a form that helps], where the state is "good", "warn" (it works, but something is missing) or
 * "bad"; or null if it cannot be found out. Facts: parts (of PHP), gives (what works with them), without (what does not),
 * isNeeded (the network cannot run without it), before (can be checked before there is a network), isSlow (asks the
 * server itself, so it is only checked once a day and on the page about the system), isWatched (tell the owner when it
 * changes).
 */
final class Checkups extends Words { }
