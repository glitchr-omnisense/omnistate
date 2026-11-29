<?php

namespace Omnistate\Tests\Obligations;

use Omnistate\Model\Obligation;
use Omnistate\Model\ObligationKind;
use Omnistate\Model\ObligationQuery;
use Omnistate\Model\Period;
use Omnistate\Registry\ObligationRegistryInterface;

/** A register of one obligation: an annual return due on 30 April of each year, for legal form "X" in Utopia ("UT"). */
final class FakeObligations implements ObligationRegistryInterface
{
    public int $asked = 0;

    public function __construct(private readonly string $name = 'fake', private readonly string $code = 'ut.return', private readonly int $month = 4)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function countries(): array
    {
        return ['UT'];
    }

    public function supports(ObligationQuery $query): bool
    {
        return 'UT' === $query->country && 'X' === $query->legalForm->code;
    }

    public function obligations(ObligationQuery $query): array
    {
        ++$this->asked;
        $found = [];
        for ($year = (int) $query->from()->format('Y'); $year <= (int) $query->to()->format('Y'); ++$year) {
            $due = ObligationQuery::date($year, $this->month, 30);
            if ($query->covers($due)) {
                $found[] = new Obligation($this->code, 'Annual return', 'The Utopian tax office', $due, 'Utopian tax code, art. 1', Period::year($year - 1), ObligationKind::DECLARATION, $this->name, 'https://example.org/return');
            }
        }

        return $found;
    }
}
