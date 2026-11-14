<?php

declare(strict_types=1);

namespace Unphramed\Tools;

/** Read-only discovery shared by terminal and IDE clients. */
final class DiInspector
{
    public static function inspect(string $root): array
    {
        $sources = new DiSources($root);
        $inventory = DiDiscovery::read($sources);
        $targets = [];
        $diagnostics = $inventory["diagnostics"];

        foreach ($inventory["targets"] as $target) {
            try {
                $options = $target + ["expose" => [], "shared" => [], "name" => [], "factory" => []];
                $generator = new DiGenerator($sources, $options);
                $factories = [];
                $suggestions = [];

                foreach ($inventory["classes"] as $type => $location) {
                    if ($type === $target["class"]) {
                        continue;
                    }

                    $existing = $generator->existingFactories($type);

                    if ($existing) {
                        $factories[] = ["type" => $type, "methods" => $existing] + $location;
                        continue;
                    }

                    $links = DiSuggestions::related($sources, $generator, $type);

                    if (!$links) {
                        continue;
                    }

                    $probe = (new DiGenerator($sources, \array_replace($options, ["expose" => [$type]])))->plan();
                    $suggestions[] = ["type" => $type, "links" => $links, "constructible" => $probe["ok"], "graph" => $probe["graph"], "diagnostics" => $probe["diagnostics"]] + $location;
                }

                $targets[] = $target + ["factories" => $factories, "suggestions" => $suggestions];
            } catch (DiDiagnostic $error) {
                $diagnostics[] = DiDiscovery::diagnostic($error);
            }
        }

        return ["version" => 1, "operation" => "inspect", "ok" => $diagnostics === [], "targets" => $targets, "diagnostics" => $diagnostics, "message" => "Read-only DI inventory; existing factory bodies are not executed or regenerated."];
    }
}
