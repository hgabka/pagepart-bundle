<?php

namespace Hgabka\PagePartBundle\Api;

use DateTimeInterface;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use ReflectionException;
use ReflectionMethod;
use ReflectionObject;

use function in_array;
use function is_scalar;

use const DATE_ATOM;

/**
 * Used for pageparts without a dedicated normalizer: exposes every scalar (or null / DateTime)
 * value readable through a public getXxx() / isXxx() / hasXxx() method without arguments.
 */
readonly class FallbackPagePartNormalizer implements PagePartNormalizerInterface
{
    private const array SKIPPED = ['getid', 'getdefaultview', 'getadminview', 'getview', 'getdefaultadmintype'];

    public function supports(PagePartInterface $pagePart): bool
    {
        return true;
    }

    public function getType(PagePartInterface $pagePart): ?string
    {
        return null;
    }

    /**
     * @throws ReflectionException
     */
    public function normalize(PagePartInterface $pagePart, string $locale, ?HasPagePartsInterface $page = null): array
    {
        $data = [];
        $reflection = new ReflectionObject($pagePart);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            if ($method->isStatic()
                || $method->getNumberOfRequiredParameters() > 0
                || !preg_match('/^(get|is|has)([A-Z].*)$/', $name, $matches)
                || in_array(strtolower($name), self::SKIPPED, true)
            ) {
                continue;
            }

            $value = $method->invoke($pagePart);
            if ($value instanceof DateTimeInterface) {
                $value = $value->format(DATE_ATOM);
            } elseif (null !== $value && !is_scalar($value)) {
                continue;
            }

            $data[lcfirst($matches[2])] = $value;
        }

        return $data;
    }
}
