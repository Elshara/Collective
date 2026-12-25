<?php
namespace Collective;

/**
 * What can be done: publish, edit, move, follow, buy ... Each action says what it needs to know, who may do it and what
 * happens. Everything that changes something is an action, so that permissions, history, bulk operations, automations,
 * the API and the assistant work for all of them. People can make their own: see the kind "action".
 */
final class Actions extends Words {
    const MADE = 'action';
}
