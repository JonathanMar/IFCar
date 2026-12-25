<?php

declare(strict_types=1);

namespace IFCar;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data): string
    {
        $data['content'] = self::capture($template, $data);

        return self::capture('layout', $data);
    }

    /** @param array<string, mixed> $data */
    private static function capture(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require dirname(__DIR__) . "/views/$template.php";
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
