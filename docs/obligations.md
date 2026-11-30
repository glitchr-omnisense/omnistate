---
title: Obligations
order: 37
---

# Obligations

What a company owes, and by when: its tax returns, its payments, its partners' decisions, its
filings with a registry - dated, from its profile, within a period. A country's rules are a
package of their own; the first is `omnistate/france`.

| Package | Class | What | Access |
|---|---|---|---|
| `omnistate/france` | `France\France` | the legal and tax calendar of a French SCI, SARL, EURL, SAS or SASU: 2072 or 2065, corporate tax, VAT (CA3, CA12), CFE, CVAE, property tax, the declaration of occupation, the approval and filing of the accounts, the DSN | no service: the rules are the package's own |

```php
use Omnistate\Model\{LegalForm, ObligationQuery, Period, VatRegime};

$omnistate = new Omnistate(obligations: [new France()]);

$obligations = $omnistate->obligations(new ObligationQuery(
    legalForm: new LegalForm('6540'),                      // INSEE's legal category: an SCI
    createdOn: new \DateTimeImmutable('2015-06-01'),
    within: Period::between(new \DateTimeImmutable('today'), new \DateTimeImmutable('+12 months')),
    ownsProperty: true,
    options: ['unfurnished_homes_only' => true],
));

foreach ($obligations as $obligation) {
    echo $obligation->dueOn->format('Y-m-d'), ' ', $obligation->title, ' - ', $obligation->legalBasis, "\n";
}
// 2026-05-05 Return of the results of a property company not liable to corporate tax (2072-S, or 2072-C) - CGI, ann. III, art. 46 B to 46 D; ...
// 2026-06-30 Approval of the annual accounts - The statutes; ... (Code civil, art. 1856)
// 2026-06-30 Declaration of the occupation of residential premises on 1 January 2026 ... - CGI, art. 1418
// 2026-10-15 Property tax 2026 (taxes foncières): payment - CGI, art. 1380 and 1400, ...
```

## The contract

`Registry\ObligationRegistryInterface`:

| Method | |
|---|---|
| `name()` | `france`: each `Obligation::$source` |
| `countries()` | the ISO 3166-1 alpha-2 codes of the countries whose companies it knows |
| `supports(ObligationQuery $query)` | whether it answers for that profile: its country, a legal form and a tax regime its rules cover |
| `obligations(ObligationQuery $query)` | `list<Obligation>` due within the query's period, earliest first; `NotSupportedException` for a profile it does not support |

The facade: `obligations($query, ?$registry)` asks the register named, or every register that
supports the profile, and merges their answers earliest first (`NotSupportedException` when none
does); `obligationRegistries(?$country)` and `obligationRegistry($name)` give each behind its
guard (`Policy\GuardedObligationRegistry`). Answers are kept in the cache like the others' (the
key: the register and `ObligationQuery::key()`).

## The query

`Model\ObligationQuery`, a readonly profile and a period:

| Argument | Type | Default | |
|---|---|---|---|
| `legalForm` | `LegalForm` | | its `code` as the register knows it (France: INSEE's legal category, `Company::$legalForm` from `omnistate/annuaire-entreprises`) |
| `createdOn` | `DateTimeInterface` | | the company's creation (a day) |
| `within` | `Period` | | the due dates wanted, whole days at both ends, both included: `Period::between($from, $to)` |
| `closing` | `string` | `'12-31'` | the financial year's closing day, `MM-DD` (`'02-29'`: the last day of February) |
| `taxRegime` | `?TaxRegime` | `null` | `INCOME_TAX` or `CORPORATE_TAX`; `null`: the register's default for the legal form |
| `vatRegime` | `VatRegime` | `NONE` | `NONE` (none, exempt or franchise), `SIMPLIFIED`, `NORMAL_MONTHLY`, `NORMAL_QUARTERLY` |
| `hasEmployees` | `bool` | `false` | |
| `ownsProperty` | `bool` | `false` | real property |
| `firstClosingOn` | `?DateTimeInterface` | `null` | the first financial year's closing, when it is not the first closing day after the creation |
| `country` | `string` | `'FR'` | ISO 3166-1 alpha-2 |
| `options` | `array<string, scalar\|null>` | `[]` | what a register's rules may use beyond the profile; each register's docs list its keys |
| `locale` | `string` | `'en'` | the language of the obligations' texts (BCP 47: `fr`, `fr-FR`, `fr_FR`; kept lower case with `-`): a register answers in it when it writes it, in English otherwise |

`language()` (the locale's first subtag: `fr`), `languageAmong($languages)` (the first of a
register's languages the locale asks for, else the list's first - its fallback), `from()`, `to()`, `covers($date)`, `closingIn($year)`, `firstClosing()`; `number($key)`,
`integer($key)`, `flag($key)` read an option (an `InvalidArgumentException` when it is not of
that type), `has($key)`. The constructor refuses a period open at one end or ending before it
starts, a closing day that is no day, a first closing before the creation.

## The model

`Model\Obligation`:

| Property | |
|---|---|
| `code` | the register's stable key: `fr.2072`, `fr.is.instalment.2`, `fr.vat.ca3.monthly`; with `period`, it names one obligation of an answer - its date aside, so a date corrected later finds the same one (the instalments of a series each have their own code) |
| `title` | what it is |
| `office` | who it is owed to: the tax office, the registry, the partners |
| `dueOn` | the last day, moved past a weekend or a bank holiday where the rule says so |
| `legalBasis` | the texts it rests on |
| `period` | what it covers: a financial year, a month, a quarter, a tax year (`Period`) |
| `kind` | `ObligationKind`: `DECLARATION`, `PAYMENT`, `MEETING`, `FILING` |
| `source` | the register's name |
| `url` | the official page the rule and the date were checked on |
| `confirmed` | `false`: the usual date, which the administration fixes each year and has not published yet for that year, or a day that is the company's own (its VAT day) |
| `onlineDueOn` | the later day granted when filing online, when one is |
| `form` | the form's number (`2072-S-SD`) |
| `condition` | what it depends on that the profile did not tell ("only if last year's corporate tax exceeded 3,000 €"); `null`: it applies as it is |
| `note` | how the date was found, a reform under way |
| `locale` | the language its texts are in: the one asked when the register writes it, `en` otherwise |

`deadline(bool $online = false)`, `isConditional()`.

Its texts - `title`, `office`, `legalBasis`, `condition`, `note` - are in `locale`'s language;
`code`, `form`, `url`, the dates and the period never change with it. A register writes each
language in that administration's own terms (omnistate/france: « Déclaration de résultats n° 2072 »,
« Service des impôts des entreprises »), not as a translation. `Series` carries its source's
titles by language (`titles`), as the source gives them; an obligation's texts are the register's
own, so the query says which language to write them in.

A register never returns an obligation it could not verify: it leaves it out and says so in its
docs. What depends on a figure it was not given is returned with its `condition`, not guessed.

## Writing one

An obligation register needs no HTTP client when its rules are its own: the conformance suite
([Testing](testing.md#the-conformance-suite)) checks that it makes no request, and gives its
`obligationQuery()` (a profile it supports, something due within its period) to the facade. Its
`policy.json` says nothing limits it (`rateLimits: []`). The suite checks each obligation's
`locale` is the language asked or `en`, and that asking in a language no register writes (`zz`)
gives the same obligations, in English.
