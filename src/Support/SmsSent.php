<?php

namespace Foziluff\SmsRason\Support;

/** Что принял шлюз: id сообщений (в порядке номеров), стоимость в дирамах и сколько номеров отброшено. */
final readonly class SmsSent
{
    /**
     * @param  list<int>  $ids
     * @param  int  $cost  в дирамах (100 дирамов = 1 сомони), списано сразу
     * @param  int  $rejected  не таджикский номер, повтор или отклонён шлюзом
     */
    public function __construct(
        public array $ids = [],
        public int $cost = 0,
        public int $rejected = 0,
    ) {}

    /** Сколько сообщений принято. */
    public function count(): int
    {
        return count($this->ids);
    }

    /** id одного сообщения (или первого из рассылки). */
    public function id(): ?int
    {
        return $this->ids[0] ?? null;
    }

    public function plus(self $other): self
    {
        return new self([...$this->ids, ...$other->ids], $this->cost + $other->cost, $this->rejected + $other->rejected);
    }

    /** Стоимость в сомони для людей: `16` → `0.16`. */
    public function costText(): string
    {
        return sprintf('%d.%02d', intdiv($this->cost, 100), $this->cost % 100);
    }
}
