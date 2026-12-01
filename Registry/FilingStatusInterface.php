<?php

namespace Omnistate\Registry;

use Omnistate\Model\Filing;
use Omnistate\Model\Period;
use Omnistate\Model\SignIn;
use Omnistate\Model\SignInChallenge;

/**
 * What a company has already filed and paid, read in its own online account
 * with an administration (France: omnistate/france's TaxAccount), never
 * written there. A person signs in, each time: the sign-in asks for what
 * only a person gives (a password, the characters of an image), so nothing
 * here runs unattended.
 *
 *     $challenge = $account->challenge();           // the image to show the person
 *     $session = $account->signIn($challenge, new SignIn($identifier, $password, $answer));
 *     $filings = $account->filings($session, '552032534', $period);
 *
 * The challenge's state and the session are secrets of one sign-in: kept as
 * long as it lasts, server side, never stored nor logged; the password is
 * kept nowhere.
 */
interface FilingStatusInterface
{
    /** A short name, the Filing's $source: "france". */
    public function name(): string;

    /** @return list<string> ISO 3166-1 alpha-2 codes of the countries whose accounts it reads */
    public function countries(): array;

    /**
     * A sign-in begun: what to show the person.
     *
     * @throws \Omnistate\Exception\UnavailableException the account's site did not answer, or not with a page it knows
     */
    public function challenge(): SignInChallenge;

    /**
     * The person signed in, once - never tried again by itself: accounts lock after a few refusals.
     *
     * @return string the session, to give filings()
     *
     * @throws \Omnistate\Exception\OmnistateException   refused (the identifier, the password, the image), or a step it does not know
     * @throws \Omnistate\Exception\UnavailableException the account's site did not answer, or not with a page it knows
     */
    public function signIn(SignInChallenge $challenge, #[\SensitiveParameter] SignIn $signIn): string;

    /**
     * What the account shows filed or paid for the obligations of a period, one Filing for each obligation found.
     * An obligation it does not hold is left out: not filed, or not known there. A page that does not read as
     * expected is an exception, never an obligation taken as filed.
     *
     * @return list<Filing>
     *
     * @throws \Omnistate\Exception\NotSupportedException the account opened is not that company's
     * @throws \Omnistate\Exception\UnavailableException  no answer, the session over, or a page it cannot read
     */
    public function filings(#[\SensitiveParameter] string $session, string $company, Period $within): array;
}
