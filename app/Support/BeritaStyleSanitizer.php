<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

final class BeritaStyleSanitizer implements AttributeSanitizerInterface
{
    private const ALLOWED_DIV_CLASSES = [
        'se-component',
        'se-image-container',
        '__se__float-none',
        '__se__float-left',
        '__se__float-center',
        '__se__float-right',
    ];

    private const ALLOWED_IMG_ALIGN = ['basic', 'none', 'left', 'center', 'right'];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): array
    {
        return ['style', 'class', 'data-align', 'data-proportion'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        return match ($attribute) {
            'class' => $this->sanitizeDivClass($element, $value),
            'data-align' => $element === 'img' ? $this->sanitizeEnum($value, self::ALLOWED_IMG_ALIGN) : null,
            'data-proportion' => $element === 'img' ? $this->sanitizeEnum($value, ['true', 'false']) : null,
            'style' => $this->sanitizeStyle($value),
            default => null,
        };
    }

    private function sanitizeEnum(string $value, array $allowed): ?string
    {
        $normalized = strtolower(trim($value));

        return in_array($normalized, $allowed, true) ? $normalized : null;
    }

    private function sanitizeDivClass(string $element, string $value): ?string
    {
        if ($element !== 'div') {
            return null;
        }

        $tokens = preg_split('/\s+/', trim($value)) ?: [];
        $allowed = array_values(array_unique(array_filter(
            $tokens,
            fn (string $token): bool => in_array($token, self::ALLOWED_DIV_CLASSES, true)
        )));

        return $allowed ? implode(' ', $allowed) : null;
    }

    private function sanitizeStyle(string $value): ?string
    {
        $styles = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $setting] = array_pad(explode(':', $declaration, 2), 2, '');
            $property = strtolower(trim($property));
            $setting = trim($setting);
            $pattern = match ($property) {
                'color', 'background-color' => '#[a-f0-9]{3,8}|[a-z]{3,20}|rgba?\([\d., %]+\)',
                'font-family' => "[a-z0-9 ,\"'-]{1,80}",
                'font-size' => '\d{1,2}(?:\.\d{1,2})?(?:px|pt)|[0-4](?:\.\d{1,2})?(?:em|rem)',
                'text-align' => 'left|center|right|justify|start|end',
                'line-height' => '[1-3](?:\.\d{1,2})?|(?:100|125|150|175|200)%',
                'margin' => 'auto|0',
                'margin-left', 'margin-right', 'padding-left', 'padding-right' => 'auto|0|\d{1,3}px|\d{1,2}%',
                'width', 'height' => 'auto|\d{1,4}px|(?:100|\d{1,2})(?:\.\d{1,2})?%',
                'min-width' => 'auto|100%',
                'float' => 'none|left|right',
                'vertical-align' => 'top|middle|bottom|baseline',
                'font-weight' => 'normal|bold|[1-9]00',
                'font-style' => 'normal|italic|oblique',
                'text-decoration', 'text-decoration-line' => 'none|underline|line-through|underline line-through',
                default => null,
            };

            if ($pattern !== null && preg_match('~\A(?:' . $pattern . ')\z~i', $setting)) {
                $styles[] = $property . ': ' . $setting;
            }
        }

        return $styles ? implode('; ', $styles) : null;
    }
}
