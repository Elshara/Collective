<?php
namespace Collective;

/** What an action has led to. Pages, the API, automations and the assistant all get the same answer. */
final class Outcome {

    /** The names of the values that somebody has given; everything else is as usual */
    public array $said = [];
    /** Numbers of the ideas with which it worked */
    public array $done = [];
    /** Ideas with which it did not work, and why: number => reason */
    public array $refused = [];
    /** What has to be filled in differently: field => what is wrong */
    public array $problems = [];
    /** Whether the action has questions that have not been answered */
    public bool $asks = false;
    /** How many ideas are dealt with later, because there are many */
    public int $later = 0;
    /** The idea that has been made, if one has */
    public ?Idea $made = null;
    /** An idea at which people can look now, without being led there */
    public ?Idea $see = null;
    /** Where to go next */
    public ?string $go = null;
    /** Anything else that the action has found out */
    public mixed $result = null;
    /** What can be taken back: the number of an entry in the history, or the name of everything that was done at once */
    public int|string|null $step = null;
    /** By which way it was done; with a sign behind it (see Step::mark), it is one of several things that were done at once */
    public string $via = 'page';
    /** For actions without an idea: values before and after, for the history */
    public ?array $was = null, $became = null;
    public string $message = '';

    public function __construct(public readonly Word $action) { }

    /** Returns whether everything has worked. */
    public function isGood(): bool {
        return ! $this->refused && ! $this->problems && ! $this->asks;
    }

    /** Returns what programs need to know. */
    public function toArray(): array {
        return array_filter(['action' => $this->action->name, 'ok' => $this->isGood(), 'done' => $this->done, 'refused' => (object) $this->refused, 'problems' => (object) $this->problems, 'later' => $this->later,
            'made' => $this->made?->id, 'address' => $this->made?->id ? $this->made->url(true) : null, 'message' => $this->message, 'result' => $this->result], static fn ($value) => $value !== null && $value !== '' && $value !== 0);
    }
}
