<?php

namespace FriendsOfRedaxo\InUse;

use rex_sql;

/**
 * Listet beliebige DB-Tabellen und ihre textartigen Spalten fuer die
 * Konfigurationsseite auf (Muster wie mediapool_tools/search_it).
 */
class DbInspector
{
    /**
     * @return list<string>
     */
    public static function listTables(): array
    {
        try {
            $tables = rex_sql::factory()->getTablesAndViews();
        } catch (\Throwable) {
            return [];
        }

        $tables = array_values(array_filter($tables, static fn (string $table): bool => !str_starts_with($table, 'tmp_')));
        sort($tables);

        return $tables;
    }

    /**
     * @return list<array{name: string, type: string}>
     */
    public static function listColumns(string $tableName, bool $withInteger = false): array
    {
        if ($tableName === '') {
            return [];
        }

        try {
            $columns = rex_sql::showColumns($tableName);
        } catch (\Throwable) {
            return [];
        }

        $result = [];
        foreach ($columns as $column) {
            $name = (string) ($column['name'] ?? '');
            $type = (string) ($column['type'] ?? '');
            if ($name === '') {
                continue;
            }

            $typeLower = mb_strtolower($type);
            $isTextLike = str_contains($typeLower, 'char')
                || str_contains($typeLower, 'text')
                || str_contains($typeLower, 'blob')
                || str_contains($typeLower, 'json')
                || ($withInteger && str_contains($typeLower, 'int(') && 'id' !== $name);

            if (!$isTextLike) {
                continue;
            }

            $result[] = ['name' => $name, 'type' => $type];
        }

        return $result;
    }
}
