<?php

namespace FriendsOfRedaxo\InUse;

/**
 * Liest/schreibt/normalisiert die Scan-Konfiguration des AddOns.
 * Wird sowohl von der Konfigurationsseite als auch vom Scanner genutzt,
 * damit beide dieselbe Datenstruktur annehmen.
 */
class Config
{
    private const ADDON = 'in_use';

    public const MODE_CONTAINS = 'contains';
    public const MODE_EXACT = 'exact';
    public const MODE_LIST = 'list';

    private const MODES = [self::MODE_CONTAINS, self::MODE_EXACT, self::MODE_LIST];

    /**
     * @return list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}>
     */
    public static function getEntries(): array
    {
        $raw = \rex_addon::get(self::ADDON)->getConfig('entries', []);
        if (!is_array($raw)) {
            return [];
        }

        return self::sanitizeEntries($raw);
    }

    /**
     * @param mixed $raw
     * @return list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}>
     */
    public static function sanitizeEntries($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $entries = [];
        foreach ($raw as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $table = trim((string) ($entry['table'] ?? ''));
            if ($table === '') {
                continue;
            }

            $source = ((string) ($entry['source'] ?? 'db')) === 'yform' ? 'yform' : 'db';
            $yformTable = trim((string) ($entry['yform_table'] ?? ''));

            $columns = [];
            $rawColumns = is_array($entry['columns'] ?? null) ? $entry['columns'] : [];
            foreach ($rawColumns as $column) {
                if (!is_array($column)) {
                    continue;
                }

                $name = trim((string) ($column['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $mode = (string) ($column['mode'] ?? self::MODE_CONTAINS);
                if (!in_array($mode, self::MODES, true)) {
                    $mode = self::MODE_CONTAINS;
                }

                $columns[$name] = ['name' => $name, 'mode' => $mode];
            }

            if ($columns === []) {
                continue;
            }

            $entries[] = [
                'source' => $source,
                'table' => $table,
                'yform_table' => $yformTable,
                'columns' => array_values($columns),
            ];
        }

        return $entries;
    }

    /**
     * @param list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}> $entries
     */
    public static function setEntries(array $entries): void
    {
        \rex_config::set(self::ADDON, 'entries', self::sanitizeEntries($entries));
    }

    /**
     * @return list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}>
     */
    public static function getArticleEntries(): array
    {
        $raw = \rex_addon::get(self::ADDON)->getConfig('article_entries', []);

        return self::sanitizeEntries($raw);
    }

    /**
     * @param list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}> $entries
     */
    public static function setArticleEntries(array $entries): void
    {
        \rex_config::set(self::ADDON, 'article_entries', self::sanitizeEntries($entries));
    }

    /**
     * Label fuer eine konfigurierte Tabelle (YForm-Tabellenname oder Tabellenname).
     *
     * @param array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>} $entry
     */
    public static function entryLabel(array $entry): string
    {
        if ('yform' === $entry['source'] && $entry['yform_table'] !== '') {
            $table = \rex_yform_manager_table::get($entry['yform_table']);
            if ($table instanceof \rex_yform_manager_table && trim((string) $table->getName()) !== '') {
                return $table->getName();
            }
        }

        return $entry['table'];
    }

    /**
     * Verlinkter Treffer (Datensatz-Link bei YForm, sonst nur Tabelle+ID).
     *
     * @param array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>} $entry
     */
    public static function entryRowLink(array $entry, int $id): string
    {
        if ('yform' === $entry['source'] && $entry['yform_table'] !== '') {
            $table = \rex_yform_manager_table::get($entry['yform_table']);
            $label = $table instanceof \rex_yform_manager_table && trim((string) $table->getName()) !== ''
                ? $table->getName()
                : $entry['yform_table'];

            $editUrl = \rex_yform_manager::url($entry['yform_table'], $id);

            return '<a href="' . $editUrl . '">' . \rex_escape($label) . ' [id=' . $id . ']</a>';
        }

        return 'Tabelle <code>' . \rex_escape($entry['table']) . '</code> [id=' . $id . ']';
    }

    public static function isWatchingTemplates(): bool
    {
        return (bool) \rex_addon::get(self::ADDON)->getConfig('watch_templates', false);
    }

    public static function isWatchingModules(): bool
    {
        return (bool) \rex_addon::get(self::ADDON)->getConfig('watch_modules', false);
    }

    public static function setWatchTemplates(bool $value): void
    {
        \rex_config::set(self::ADDON, 'watch_templates', $value);
    }

    public static function setWatchModules(bool $value): void
    {
        \rex_config::set(self::ADDON, 'watch_modules', $value);
    }
}
