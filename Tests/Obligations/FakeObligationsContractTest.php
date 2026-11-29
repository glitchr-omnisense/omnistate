<?php

namespace Omnistate\Tests\Obligations;

use Omnistate\Model\LegalForm;
use Omnistate\Model\ObligationQuery;
use Omnistate\Model\Period;
use Omnistate\Testing\RegistryContractTests;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** The conformance suite on an obligation register whose rules are its own: no request, no recorded answer. */
final class FakeObligationsContractTest extends TestCase
{
    use RegistryContractTests;

    protected function registry(HttpClientInterface $http): object
    {
        return new FakeObligations();
    }

    protected function recordedAnswers(): array
    {
        return [];
    }

    protected function obligationQuery(): ObligationQuery
    {
        return new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')), country: 'UT');
    }
}
