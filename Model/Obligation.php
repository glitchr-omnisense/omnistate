<?php

namespace Omnistate\Model;

/**
 * A dated obligation of a company: what it must do (file, pay, decide,
 * lodge), for whom, by when, under which text, for which period.
 *
 * $dueOn is the last day it can be done, already moved past a weekend or a
 * bank holiday where the rule says so. When the administration fixes the
 * day each year and has not published it yet for that year (or the day is
 * the company's own, shown in its online account), $dueOn is the usual one
 * computed from the rule and $confirmed is false. $onlineDueOn is the later
 * day granted to those who file online, when it is granted. $condition says
 * what the profile asked did not tell and the obligation depends on ("only
 * if the previous year's corporate tax exceeded 3,000 €"): null when it
 * applies as it is.
 *
 *     $obligation->title;        // "Return of results of a non-trading property company (2072-S)"
 *     $obligation->dueOn;        // 2026-05-05
 *     $obligation->onlineDueOn;  // 2026-05-20
 *     $obligation->legalBasis;   // "CGI, ann. III, art. 46 B to 46 D; CGI, art. 1649 quater B quater"
 *
 * Its texts - title, office, legal basis, condition, note - are in
 * $locale's language: the one the query asked for when the register writes
 * it, English otherwise. $code, $form and $url do not change with it.
 */
final readonly class Obligation
{
    public function __construct(
        /**
         * The register's stable key for that obligation: "fr.2072", "fr.is.instalment.2". With
         * $period it names one obligation of an answer - its date aside, so a date corrected
         * the next year finds the same one: the instalments of a series each have their own.
         */
        public string $code,
        public string $title,
        /** Who it is owed to: "Service des impôts des entreprises (DGFiP)", "Greffe du tribunal de commerce", "the partners". */
        public string $office,
        public \DateTimeImmutable $dueOn,
        /** The texts it rests on: "CGI, art. 1668". */
        public string $legalBasis,
        /** The period it covers: a financial year, a month, a quarter, a tax year. */
        public Period $period,
        public ObligationKind $kind,
        /** The register that gave it: its name(). */
        public string $source,
        /** The official page the rule and the date were checked on. */
        public ?string $url = null,
        /** false: the usual date, not yet confirmed for that year (or set per company). */
        public bool $confirmed = true,
        /** The later due date granted when filing online, when one is granted. */
        public ?\DateTimeImmutable $onlineDueOn = null,
        /** The form's number: "2072-S-SD", "2572-SD", "3310-CA3-SD". */
        public ?string $form = null,
        /** What it depends on that the profile did not tell; null: it applies as it is. */
        public ?string $condition = null,
        /** Anything else worth reading: how the date was found, a reform under way. */
        public ?string $note = null,
        /** The language its texts are in: "en", "fr". */
        public string $locale = 'en',
    ) {
    }

    public function isConditional(): bool
    {
        return null !== $this->condition;
    }

    /** The last day it can be done: $onlineDueOn when filing online and one is granted, $dueOn otherwise. */
    public function deadline(bool $online = false): \DateTimeImmutable
    {
        return $online && null !== $this->onlineDueOn ? $this->onlineDueOn : $this->dueOn;
    }
}
