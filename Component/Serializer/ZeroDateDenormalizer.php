<?php

namespace PM\PlentyMarketsBundle\Component\Serializer;

use DateTimeImmutable;
use DateTimeInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

use function is_a;
use function is_string;
use function str_starts_with;

/**
 * Reads the zero date plentymarkets sends for "no date" (0000-00-00T00:00:00+01:00).
 *
 * Since Symfony 8.2 the DateTimeNormalizer rejects dates that do not exist, and one zero date
 * fails the whole response. This gives the date PHP makes of it, -0001-11-30, as before. All
 * other dates are left to Symfony.
 */
final class ZeroDateDenormalizer implements DenormalizerInterface
{
    private const string ZERO_DATE = '0000-00-00';

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): DateTimeInterface
    {
        $class = DateTimeInterface::class === $type ? DateTimeImmutable::class : $type;

        return new $class($data);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_string($data) && str_starts_with($data, self::ZERO_DATE) && is_a($type, DateTimeInterface::class, true);
    }

    public function getSupportedTypes(?string $format): array
    {
        /* false: whether a date belongs here depends on its value */
        return [DateTimeInterface::class => false];
    }
}
