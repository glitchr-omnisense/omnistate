<?php

namespace Omnistate\Tests\Obligations;

use Omnistate\Exception\NotSupportedException;
use Omnistate\Model\LegalForm;
use Omnistate\Model\Obligation;
use Omnistate\Model\ObligationKind;
use Omnistate\Model\ObligationQuery;
use Omnistate\Model\PartialDate;
use Omnistate\Model\Period;
use Omnistate\Model\TaxRegime;
use Omnistate\Model\VatRegime;
use Omnistate\Omnistate;
use Omnistate\Policy\GuardedObligationRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/** The obligations capability: the query, the model, the facade. */
final class ObligationsTest extends TestCase
{
    public function testTheQuery(): void
    {
        $query = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2026-03-12 15:30'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')), country: ' ut ', options: ['turnover' => 120000, 'days' => 20, 'homes' => true]);

        self::assertSame('UT', $query->country);
        self::assertSame('2026-03-12 00:00:00', $query->createdOn->format('Y-m-d H:i:s'), 'a day');
        self::assertSame('2026-12-31', $query->firstClosing()->format('Y-m-d'), 'the first closing day after the creation');
        self::assertSame(VatRegime::NONE, $query->vatRegime);
        self::assertNull($query->taxRegime, 'the register deduces it from the legal form');
        self::assertTrue($query->covers(new \DateTimeImmutable('2026-12-31 23:59')));
        self::assertFalse($query->covers(new \DateTimeImmutable('2027-01-01')));
        self::assertSame(120000.0, $query->number('turnover'));
        self::assertSame(20, $query->integer('days'));
        self::assertTrue($query->flag('homes'));
        self::assertNull($query->number('nothing'));
        self::assertFalse($query->has('nothing'));
        self::assertSame($query->key(), (new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2026-03-12'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')), country: 'UT', options: ['homes' => true, 'days' => 20, 'turnover' => 120000]))->key(), 'the options in any order');

        $june = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2026-08-01'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2027-12-31')), '06-30');
        self::assertSame('2027-06-30', $june->firstClosing()->format('Y-m-d'));
        self::assertSame('2028-02-29', (new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2027-03-01'), Period::between(new \DateTimeImmutable('2027-01-01'), new \DateTimeImmutable('2027-12-31')), '02-29'))->closingIn(2028)->format('Y-m-d'));
        self::assertSame('2027-02-28', (new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2027-03-01'), Period::between(new \DateTimeImmutable('2027-01-01'), new \DateTimeImmutable('2027-12-31')), '02-29'))->closingIn(2027)->format('Y-m-d'), 'the last day of February');
    }

    public function testTheLanguageAsked(): void
    {
        $within = Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31'));
        $english = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), $within);
        self::assertSame('en', $english->locale, 'English by default');
        $french = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), $within, locale: 'fr_FR');
        self::assertSame('fr-fr', $french->locale);
        self::assertSame('fr', $french->language());
        self::assertSame('fr', $french->languageAmong(['en', 'fr']));
        self::assertSame('en', (new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), $within, locale: 'de'))->languageAmong(['en', 'fr']), 'the register\'s fallback');
        self::assertNotSame($english->key(), $french->key(), 'another language, another answer kept');
        self::assertSame('en', (new Obligation('ut.return', 'Annual return', 'The tax office', new \DateTimeImmutable('2026-05-05'), 'Code, art. 1', Period::year(2025), ObligationKind::DECLARATION, 'fake'))->locale);
        $this->expectException(\InvalidArgumentException::class);
        new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), $within, locale: 'français');
    }

    public function testAQueryIsOverWholeDays(): void
    {
        foreach ([
            'open' => static fn () => new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::since(2026)),
            'a year' => static fn () => new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::year(2026)),
            'backwards' => static fn () => new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::between(new \DateTimeImmutable('2026-12-31'), new \DateTimeImmutable('2026-01-01'))),
            'no closing day' => static fn () => new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')), '06-31'),
            'a first closing before the creation' => static fn () => new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-12-31')), firstClosingOn: new \DateTimeImmutable('2019-12-31')),
        ] as $case => $build) {
            try {
                $build();
                self::fail($case.': accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $query = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), new Period(new PartialDate(2026, 1, 1), new PartialDate(2026, 1, 31)), options: ['turnover' => 'a lot']);
        $this->expectException(\InvalidArgumentException::class);
        $query->number('turnover');
    }

    public function testTheModel(): void
    {
        $obligation = new Obligation('ut.return', 'Annual return', 'The tax office', new \DateTimeImmutable('2026-05-05'), 'Code, art. 1', Period::year(2025), ObligationKind::DECLARATION, 'fake', onlineDueOn: new \DateTimeImmutable('2026-05-20'));
        self::assertSame('2026-05-05', $obligation->deadline()->format('Y-m-d'));
        self::assertSame('2026-05-20', $obligation->deadline(online: true)->format('Y-m-d'));
        self::assertTrue($obligation->confirmed);
        self::assertFalse($obligation->isConditional());
        self::assertSame(TaxRegime::CORPORATE_TAX, TaxRegime::from('corporate_tax'));
    }

    public function testTheFacadeMergesTheRegistersThatSupportTheProfile(): void
    {
        $fake = new FakeObligations();
        $other = new FakeObligations('other', 'ut.other', 3);
        $cache = new ArrayAdapter();
        $omnistate = new Omnistate(cache: $cache, obligations: [$fake, $other]);
        $query = new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), Period::between(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2027-12-31')), country: 'UT');

        $found = $omnistate->obligations($query);
        self::assertSame(['2026-03-30 ut.other', '2026-04-30 ut.return', '2027-03-30 ut.other', '2027-04-30 ut.return'], array_map(static fn (Obligation $o) => $o->dueOn->format('Y-m-d').' '.$o->code, $found), 'earliest first, across registers');
        self::assertCount(2, $omnistate->obligations($query, 'fake'));
        $omnistate->obligations($query);
        self::assertSame(1, $fake->asked, 'asked once: the answers kept in the cache, whether it is named or not');

        self::assertCount(2, $omnistate->obligationRegistries('ut'));
        self::assertSame([], $omnistate->obligationRegistries('FR'));
        $guarded = $omnistate->obligationRegistry('other');
        self::assertInstanceOf(GuardedObligationRegistry::class, $guarded);
        self::assertSame($other, $guarded->inner());
        self::assertNull($omnistate->obligationRegistry('nobody'));
        self::assertArrayHasKey('fake', $omnistate->policies());

        try {
            $omnistate->obligations($query, 'nobody');
            self::fail('A register not installed was asked.');
        } catch (NotSupportedException $e) {
            self::assertStringContainsString('"nobody"', $e->getMessage());
        }
        $this->expectException(NotSupportedException::class);
        $omnistate->obligations(new ObligationQuery(new LegalForm('X'), new \DateTimeImmutable('2020-01-01'), $query->within, country: 'FR'));
    }
}
