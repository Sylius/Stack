<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\AdminUi\Twig\Extension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Exposes the environment indicator ("sylius_admin_ui.environment") to the templates of the admin UIs.
 *
 * The environment name is matched case-sensitively against the configured environments.
 */
final class EnvironmentExtension extends AbstractExtension
{
    /**
     * Color syntaxes accepted for "color" and "foreground": a hex color, a named color, a color function
     * (rgb(), hsl(), hwb(), lab(), lch(), oklab(), oklch(), color()) without nested functions, or var().
     */
    public const COLOR_PATTERN = '~^(?:#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|[a-z]+|(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\([\w\s.,%+/-]*\)|var\(--[\w-]+\))$~iD';

    /**
     * @param array<string, array{label: ?string, color: string, foreground: string}> $environments empty when the indicator is disabled
     */
    public function __construct(
        private readonly string $name,
        private readonly array $environments,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_admin_ui_environment', [$this, 'getEnvironment']),
        ];
    }

    /**
     * @return array{name: string, label: string, color: string, foreground: string}|null null when nothing must be shown
     */
    public function getEnvironment(): ?array
    {
        if (!isset($this->environments[$this->name])) {
            return null;
        }

        $environment = $this->environments[$this->name];

        // The configuration validates colors too, but not those coming from an %env()% placeholder.
        foreach (['color', 'foreground'] as $key) {
            if (1 !== preg_match(self::COLOR_PATTERN, $environment[$key])) {
                throw new \InvalidArgumentException(sprintf('Invalid CSS %s for the environment "%s" of "sylius_admin_ui.environment".', $key, $this->name));
            }
        }

        return [
            'name' => $this->name,
            'label' => $environment['label'] ?? mb_strtoupper($this->name),
            'color' => $environment['color'],
            'foreground' => $environment['foreground'],
        ];
    }
}
