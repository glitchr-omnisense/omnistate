<?php

namespace Omnistate\Policy;

use Omnistate\Model\ObligationQuery;
use Omnistate\Registry\ObligationRegistryInterface;

/**
 * An obligation register as Omnistate::obligationRegistries() and
 * obligationRegistry() give it: obligations() under its usage policy's
 * guard. inner() is the register itself.
 */
final class GuardedObligationRegistry implements ObligationRegistryInterface
{
    public function __construct(private readonly ObligationRegistryInterface $registry, private readonly Guards $guards)
    {
    }

    public function inner(): ObligationRegistryInterface
    {
        return $this->registry;
    }

    public function name(): string
    {
        return $this->registry->name();
    }

    public function countries(): array
    {
        return $this->registry->countries();
    }

    public function supports(ObligationQuery $query): bool
    {
        return $this->registry->supports($query);
    }

    public function obligations(ObligationQuery $query): array
    {
        return $this->guards->call($this->registry->name(), $this->registry, 'obligations', fn (): array => $this->registry->obligations($query));
    }
}
