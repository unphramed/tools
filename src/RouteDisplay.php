<?php

declare(strict_types=1);

namespace Unphramed\Tools;

/** Presentation only: never use this label to match or edit a route. */
final class RouteDisplay
{
    public static function path(string $path): string
    {
        $start = \str_starts_with($path, "^");
        $end = false;

        if (\str_ends_with($path, "$")) {
            $slashes = 0;

            for ($i = \strlen($path) - 2; $i >= 0 && $path[$i] === "\\"; $i--) {
                $slashes++;
            }

            $end = $slashes % 2 === 0;
        }

        if (!$start && !$end) {
            return $path;
        }

        $label = \substr($path, $start ? 1 : 0, \strlen($path) - (int) $start - (int) $end);
        return $label . ($start && $end ? "" : " [partial match]");
    }
}
