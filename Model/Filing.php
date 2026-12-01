<?php

namespace Omnistate\Model;

/**
 * An obligation as an administration's online account shows it: filed on a
 * day, paid on a day, or known there and neither. $code and $period are the
 * Obligation's, so the two are matched. $dueOn is the account's own due
 * date, where it gives one: the company's, sometimes not the usual one.
 */
final readonly class Filing
{
    public function __construct(
        /** The Obligation's code: "fr.2065". */
        public string $code,
        /** The Obligation's period. */
        public Period $period,
        /** The register that read it: its name(). */
        public string $source,
        /** The day it was first filed; null: not filed, or nothing to file. */
        public ?\DateTimeImmutable $filedOn = null,
        /** The day it was paid; null: not paid, or the account does not tell. */
        public ?\DateTimeImmutable $paidOn = null,
        public ?\DateTimeImmutable $dueOn = null,
    ) {
    }

    public function isFiled(): bool
    {
        return null !== $this->filedOn;
    }

    public function isPaid(): bool
    {
        return null !== $this->paidOn;
    }
}
