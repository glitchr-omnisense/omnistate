<?php

namespace Omnistate\Model;

/**
 * A sign-in begun on an administration's account: the image whose characters
 * the person copies, and the state that carries the sign-in from one request
 * to the next (a secret, opaque: kept server side, never shown).
 */
final readonly class SignInChallenge
{
    public function __construct(
        /** The sign-in's state. */
        #[\SensitiveParameter] public string $state,
        /** The image to copy, as a data: URI; null: nothing to copy. */
        public ?string $image = null,
    ) {
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['state' => '***', 'image' => null === $this->image ? null : '(image)'];
    }
}
