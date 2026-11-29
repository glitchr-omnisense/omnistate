<?php

namespace Omnistate\Model;

/**
 * What an obligation register is asked: a company's profile, and the period
 * whose due dates are wanted. A register uses what its rules need and
 * ignores the rest; what it needs and is not told, it says in each
 * obligation's $condition rather than guess.
 *
 *     new ObligationQuery(
 *         legalForm: new LegalForm('6540'),          // the register's code (France: INSEE's legal category)
 *         createdOn: new \DateTimeImmutable('2019-03-12'),
 *         within: Period::between(new \DateTimeImmutable('today'), new \DateTimeImmutable('+12 months')),
 *         ownsProperty: true,
 *     );
 *
 * $options carries what a register's own rules may use beyond the profile
 * (each register's docs list its keys): figures of the last year that make
 * an obligation due or not, a day the administration gave the company.
 *
 * $locale is the language the obligations' texts are wanted in (a BCP 47
 * tag: "fr", "fr-FR", "en"): a register answers in it when it has it, in
 * English otherwise - each Obligation says which in its own $locale.
 */
final readonly class ObligationQuery
{
    public string $country;
    /** The financial year's closing day, "MM-DD". */
    public string $closing;
    public \DateTimeImmutable $createdOn;
    public ?\DateTimeImmutable $firstClosingOn;
    /** @var array<string, scalar|null> */
    public array $options;
    /** The language wanted, lower case, "-" between subtags: "fr", "fr-fr", "en". */
    public string $locale;

    /**
     * @param string                    $closing        the financial year's closing day, "MM-DD" ("12-31", "06-30"; "02-29" is the last day of February)
     * @param TaxRegime|null            $taxRegime      null: the default the register deduces from the legal form
     * @param \DateTimeInterface|null   $firstClosingOn the first financial year's closing date when it is not the first closing day after the creation (a first year of up to 24 months)
     * @param array<string, scalar|null> $options       the register's own inputs, by key
     * @param string                    $locale         the language of the texts wanted (BCP 47: "fr", "fr-FR"); English when the register does not have it
     *
     * @throws \InvalidArgumentException a period open at one end, a closing day that is no day, a first closing before the creation
     */
    public function __construct(
        public LegalForm $legalForm,
        \DateTimeInterface $createdOn,
        /** The due dates wanted: both ends whole days, both included. */
        public Period $within,
        string $closing = '12-31',
        public ?TaxRegime $taxRegime = null,
        public VatRegime $vatRegime = VatRegime::NONE,
        public bool $hasEmployees = false,
        public bool $ownsProperty = false,
        ?\DateTimeInterface $firstClosingOn = null,
        string $country = 'FR',
        array $options = [],
        string $locale = 'en',
    ) {
        if (null === $within->from?->toDate() || null === $within->to?->toDate()) {
            throw new \InvalidArgumentException('An obligation query is asked over whole days at both ends: Period::between($from, $to).');
        }
        if ($within->from->toDate() > $within->to->toDate()) {
            throw new \InvalidArgumentException(\sprintf('The period %s ends before it starts.', $within));
        }
        if (1 !== preg_match('/^(\d{2})-(\d{2})$/', $closing, $match) || !checkdate((int) $match[1], (int) $match[2], 2024)) {
            throw new \InvalidArgumentException(\sprintf('The closing day is "MM-DD" ("12-31"), not "%s".', $closing));
        }
        $this->closing = $closing;
        $this->createdOn = self::day($createdOn);
        $this->firstClosingOn = null === $firstClosingOn ? null : self::day($firstClosingOn);
        if (null !== $this->firstClosingOn && $this->firstClosingOn < $this->createdOn) {
            throw new \InvalidArgumentException('The first financial year closes after the company was created.');
        }
        $this->country = strtoupper(trim($country));
        $this->options = $options;
        $locale = strtolower(str_replace('_', '-', trim($locale)));
        if (1 !== preg_match('/^[a-z]{2,3}(-[a-z0-9]{1,8})*$/', $locale)) {
            throw new \InvalidArgumentException(\sprintf('The locale is a language tag ("fr", "fr-FR"), not "%s".', $locale));
        }
        $this->locale = $locale;
    }

    /** The language alone, the locale's first subtag: "fr" for "fr-FR". */
    public function language(): string
    {
        return explode('-', $this->locale)[0];
    }

    /**
     * The first of these languages the query's locale asks for, else the
     * first of the list - a register's own fallback, English in this family.
     *
     * @param non-empty-list<string> $languages the languages a register writes, its fallback first
     */
    public function languageAmong(array $languages): string
    {
        return \in_array($this->language(), $languages, true) ? $this->language() : $languages[0];
    }

    /** The first due date wanted. */
    public function from(): \DateTimeImmutable
    {
        return $this->within->from?->toDate() ?? throw new \LogicException('Checked in the constructor.');
    }

    /** The last due date wanted, included. */
    public function to(): \DateTimeImmutable
    {
        return $this->within->to?->toDate() ?? throw new \LogicException('Checked in the constructor.');
    }

    public function covers(\DateTimeInterface $date): bool
    {
        $day = self::day($date);

        return $day >= $this->from() && $day <= $this->to();
    }

    public function closingMonth(): int
    {
        return (int) substr($this->closing, 0, 2);
    }

    public function closingDay(): int
    {
        return (int) substr($this->closing, 3, 2);
    }

    /** The closing day in that year ("02-29" the last day of February). */
    public function closingIn(int $year): \DateTimeImmutable
    {
        $month = $this->closingMonth();
        $last = (int) (new \DateTimeImmutable())->setDate($year, $month, 1)->format('t');

        return self::date($year, $month, min($this->closingDay(), $last));
    }

    /** The first financial year's closing date: the one given, else the first closing day on or after the creation. */
    public function firstClosing(): \DateTimeImmutable
    {
        if (null !== $this->firstClosingOn) {
            return $this->firstClosingOn;
        }
        $year = (int) $this->createdOn->format('Y');
        $closing = $this->closingIn($year);

        return $closing >= $this->createdOn ? $closing : $this->closingIn($year + 1);
    }

    /** Whether the register was given that option. */
    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->options) && null !== $this->options[$key];
    }

    /** @throws \InvalidArgumentException the option is not a number */
    public function number(string $key): ?float
    {
        $value = $this->options[$key] ?? null;
        if (null === $value || \is_int($value) || \is_float($value)) {
            return null === $value ? null : (float) $value;
        }

        throw new \InvalidArgumentException(\sprintf('The option "%s" is a number.', $key));
    }

    /** @throws \InvalidArgumentException the option is not a whole number */
    public function integer(string $key): ?int
    {
        $value = $this->options[$key] ?? null;
        if (null === $value || \is_int($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(\sprintf('The option "%s" is a whole number.', $key));
    }

    /** @throws \InvalidArgumentException the option is not true or false */
    public function flag(string $key): ?bool
    {
        $value = $this->options[$key] ?? null;
        if (null === $value || \is_bool($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(\sprintf('The option "%s" is true or false.', $key));
    }

    /** A key for a cache: the same question, the same key. */
    public function key(): string
    {
        $options = $this->options;
        ksort($options);

        return implode('|', [
            $this->country, $this->legalForm->code, $this->createdOn->format('Y-m-d'), (string) $this->within, $this->closing,
            $this->taxRegime?->value, $this->vatRegime->value, (int) $this->hasEmployees, (int) $this->ownsProperty,
            $this->firstClosingOn?->format('Y-m-d'), json_encode($options, \JSON_THROW_ON_ERROR), $this->locale,
        ]);
    }

    /** That day at midnight, in the default time zone. */
    public static function date(int $year, int $month, int $day): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('today'))->setDate($year, $month, $day);
    }

    private static function day(\DateTimeInterface $date): \DateTimeImmutable
    {
        return self::date((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));
    }
}
