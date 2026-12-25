<?php
/**
 * Ends an action whose answer is meant for the program itself, see Collective_Output::capture().
 *
 * It is an Error and not an Exception so that actions that catch every Exception let it pass.
 */
final class Collective_Answer extends Error {
}
