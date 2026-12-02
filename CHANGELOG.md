# Changelog

## [1.2.0] - 2026-12-02

### Added
- Filings, read where the administration shows them: `Registry\FilingStatusInterface` (`name()`,
  `countries()`, `challenge()`, `signIn()`, `filings()`), a sign-in made by a person there and then;
  the models `Filing` (an obligation's code and period, filed on, paid on, due on), `SignInChallenge`
  (the state to give back and the image to copy) and `SignIn` (identifier, password, the image's
  characters; never serialized, masked when dumped). omnistate/france's `TaxAccount` is the first.

## [1.1.0] - 2026-11-30

### Added
- Obligations, the family's new capability: what a company owes and by when, from its profile.
  `Registry\ObligationRegistryInterface` (`name()`, `countries()`, `supports(ObligationQuery)`,
  `obligations(ObligationQuery)`), the models `ObligationQuery` (a readonly profile: legal form,
  creation, closing day, tax regime, VAT regime, employees, property, first closing, country, a
  register's own options; and the period, whole days), `Obligation` (code, title, office, due date,
  legal basis, the period covered, kind, source, url, confirmed, the date granted online, form,
  condition, note), the enums `TaxRegime`, `VatRegime` and `ObligationKind`; `Period::between()`;
  the facade's `obligations($query, ?$registry)` (every register that supports the profile,
  earliest first), `obligationRegistries(?$country)`, `obligationRegistry($name)`
  (`Policy\GuardedObligationRegistry`), its `obligations:` argument (last), the bundle's
  `omnistate.obligation_registry` tag with omnistate/france registered when installed.
  `RegistryContractTests` checks an obligation register (`obligationQuery()`); a question
  answered without any request is not read as unavailable. The harness lists omnistate/france
  (from its checkout only). docs/obligations.md; concepts, configuration, providers, testing,
  symfony, index, README.
- Obligations in the language asked: `ObligationQuery`'s `locale` (last argument, default `en`;
  `language()`, `languageAmong()`, part of `key()`), `Obligation`'s `locale` (last argument, the
  language its texts are in). A register answers in the language asked when it writes it, in
  English otherwise; `RegistryContractTests` checks it.
- An obligation register gives no two obligations of an answer the same code and period
  (`Obligation::$code`'s docblock; `RegistryContractTests` checks it).

## [1.0.1] - 2026-11-13

### Changed
- The examples, docs and recorded answers use a large listed company (DANONE, SIREN 552032534,
  VAT FR27552032534) instead of a small company whose register record named its officer: README,
  docs (installation, harness, usage, testing, symfony), the docblocks, the tests and
  `docker/harness/recorded/` (Recherche d'entreprises' answer with its officers left out; the VIES
  answer composed from the register's record). `RegistryContractTests`' defaults follow:
  `companyIdentifier()` 552032534, `vatNumber()` FR27552032534, `searchQuery()` "danone" - a source
  whose recorded answers are keyed on the identifier overrides them.

## [1.0.0] - 2026-11-13

### Added
- Statistics, the family's new capability (Marco, 2026-11-10: in omnistate, no new family):
  `Registry\StatisticsRegistryInterface` (`supports()`, `series($id, $from, $to, $last, $history)`,
  `datasets($query, $limit)`), the models `Series`, `Observation`, `TimePeriod` (year, half-year,
  quarter, month, ISO week, day, as SDMX writes them), `Frequency`, `ObservationStatus`, `Dataset`
  and `IndexChange` (two values of an index: `ratio()`, `percent()`, `apply()`); the facade's
  `series($ref)` ("insee:IRL", or an id alone), `indexChange()`, `datasets()`,
  `statisticsRegistries()`, `statisticsRegistry()` (`Policy\GuardedStatisticsRegistry`), its
  `statistics:` argument (last), the bundle's `omnistate.statistics_registry` tag;
  `Sdmx\Structures`, `Sdmx\ObservationFlags`, `Sdmx\Datasets`, what the sources share. The
  first sources: omnistate/insee, omnistate/eurostat, omnistate/ecb. `RegistryContractTests`
  checks a statistics source too (`seriesIdentifier()`, `datasetQuery()`). docs/statistics.md,
  with a lease's revision by the IRL.
- `Http\JsonClient::answer()` takes the error statuses to give back (`$pass`).
- The harness installs a source not on GitHub yet from its checkout only (plugins.php's fourth
  element), and `bare` asks the IRL.
- On omnisense/contracts, the kernel of the omni families, with usage policies. Every call the
  facade makes to a register goes through its policy's guard (`Policy\Guards`): the policy it
  declares (`DeclaresUsagePolicyInterface`, its `policy.json`), tightened by the site's
  (`policies:`, by register name, never looser), checked against what the site is (`usage:`); a
  call over a limit is never made (`Exception\UsageLimitReachedException`, an
  `UnavailableException` with `$retryAfter`, `$provider` and `$limit`), a register's 429 holds
  every call to it for its `$retryAfter`, an answer kept in the cache is not a call and is kept no
  longer than the policy allows. `limiter:` counts across processes. `Omnistate::policy()`,
  `policies()`, `guard()`; `civilRegistries()` and `civilRegistry()` give each register behind
  its guard (`Policy\GuardedCivilRegistry`, `inner()`).
- `UnavailableException::$status` (a fourth, optional constructor argument) and
  `isTooManyCalls()`; the registers pass 429 on a 429.
- `Http\JsonClient`: omnisense/contracts' JSON client with the family's rule on errors (401, 403,
  429, 5xx, no answer and an unreadable body an `UnavailableException`, another 4xx an
  `OmnistateException`); `answer()` gives any answer (XML too), null on 404, a 429 with its
  Retry-After.
- `Testing\RegistryContractTests::testItsUsagePolicyIsDeclaredAndHonoured()`: the policy reads and
  names the register; a site's tighter limit and a 429 refuse the next call with no request.
- PHPStan at level max (`phpstan.neon`), its baseline the 103 findings of 2026-11-10; the harness
  runs it (`phpstan`) and installs omnisense/contracts from its checkout
  (`OMNISENSE_CONTRACTS`) or GitHub.

### Changed
- Requires `omnisense/contracts: ^1.0`: stable versions, so `composer require omnisense/omnistate` installs in a project at the default minimum-stability. `extra.branch-alias` names 1.x (`1.x-dev`); the CI (`.github/workflows/ci.yml`, glitchr-studio/ci's shared workflow) and the release on a tag (`release.yml`).
- The package passes its CI alone, without the sources: the bundle checks each statistics source and IANA's `Bootstrap` with a `class_exists()` of its own (PHPStan knew none of them), and the two bundle tests that need omnistate/vies or omnistate/annuaire-sante are skipped without them (the harness, which installs every source, still runs them).
- PHPStan at level max with an empty baseline, types only: the models' `$raw` is `array<mixed>`,
  `CompanySearch::row()` its row's shape (`CompanyRow`), `CivilQuery`'s `$kinds` any array of kinds
  (listed by it). A validator given an object that is not `Stringable`, and `Sex::fromAny()` given
  one, read it as an empty string (a violation, `Sex::UNKNOWN`) instead of throwing PHP's `Error`.
  `RegistryContractTests` hands the facade a facility register as a professional one only when it
  is one (`ProfessionalRegistryInterface`, as `Omnistate`'s `professionals:` takes them).
- `OmnistateException` implements omnisense/contracts' `ExceptionInterface`.
- `Http\Redaction` is omnisense/contracts' under the family's name: the same methods.
- `Omnistate\Http\Redaction`: a request's secrets (`secrets()`), a text without them (`text()`), a
  failure's copy to wrap in its place (`copy()`), a trace without arguments (`withoutArguments()`),
  for the registers that call with a key or a token.

### Fixed
- `Siret::isValid()` accepts La Poste's head office, `35600000000048`: a La Poste SIRET is valid
  when it passes the Luhn check or, La Poste's own rule, when its digits sum to a multiple of 5.
  The sum rule alone was applied to it (but for the NIC `00012`), so the head office, which passes
  Luhn only, was refused: `company('35600000000048')` was a `NotSupportedException` and the
  `#[Siret]` constraint refused it.
