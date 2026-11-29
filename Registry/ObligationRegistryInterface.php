<?php

namespace Omnistate\Registry;

use Omnistate\Model\Obligation;
use Omnistate\Model\ObligationQuery;

/**
 * A register of the dated obligations a company owes - its returns, its
 * payments, its partners' decisions, its filings - from its profile: a
 * country's legal and tax calendar (France: omnistate/france). The rules
 * are the register's own (a law, a code, the administration's published
 * calendar), often with no service to ask; it answers what it verified and
 * leaves out what it could not.
 */
interface ObligationRegistryInterface
{
    /** A short name, the Obligation's $source: "france". */
    public function name(): string;

    /** @return list<string> ISO 3166-1 alpha-2 codes of the countries whose companies it knows */
    public function countries(): array;

    /** Whether the profile is one it answers for: its country, a legal form and a tax regime its rules cover. */
    public function supports(ObligationQuery $query): bool;

    /**
     * The obligations due within the query's period, earliest first; none is
     * an empty list.
     *
     * @return list<Obligation>
     *
     * @throws \Omnistate\Exception\NotSupportedException a profile it does not support
     * @throws \Omnistate\Exception\UnavailableException  a register that asks a service, and that service did not answer
     */
    public function obligations(ObligationQuery $query): array;
}
