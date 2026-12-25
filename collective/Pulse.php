<?php
namespace Collective;

/**
 * Tells open pages that something is new, without asking the program all the time: each person has a small file whose
 * content changes when something happens. Browsers look at it every few seconds, which costs the server next to nothing.
 */
final class Pulse extends Folder { }
