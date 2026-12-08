<?php

namespace Foziluff\SmsRason\Support;

/** What the gateway took: the message ids (in the order of the numbers), the cost in dirams and the numbers left out. */
final readonly class SmsSent
{
    /**
     * @param  list<int>  $ids
     * @param  int  $cost  in dirams (100 dirams = 1 somoni), charged at once
     * @param  int  $rejected  not a Tajik number, a duplicate or refused by the gateway
     */
    public function __construct(
        public array $ids = [],
        public int $cost = 0,
        public int $rejected = 0,
    ) {}

    /** The number of messages taken. */
    public function count(): int
    {
        return count($this->ids);
    }

    /** The id of the message (the first one of a bulk). */
    public function id(): ?int
    {
        return $this->ids[0] ?? null;
    }

    public function plus(self $other): self
    {
        return new self([...$this->ids, ...$other->ids], $this->cost + $other->cost, $this->rejected + $other->rejected);
    }

    /** The cost in somoni for people: `16` → `0.16`. */
    public function costText(): string
    {
        return sprintf('%d.%02d', intdiv($this->cost, 100), $this->cost % 100);
    }
}
