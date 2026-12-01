<?php

namespace Omnistate\Model;

/**
 * What a person types to sign in to their account: used once, kept nowhere.
 * It cannot be serialized (a queue, a session, a cache), and a dump shows none of it.
 */
final readonly class SignIn
{
    public function __construct(
        #[\SensitiveParameter] public string $identifier,
        #[\SensitiveParameter] public string $password,
        /** The characters of the challenge's image. */
        #[\SensitiveParameter] public ?string $answer = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['identifier' => '***', 'password' => '***', 'answer' => '***'];
    }

    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        throw new \LogicException('A sign-in is never serialized: its password is used once and kept nowhere.');
    }
}
