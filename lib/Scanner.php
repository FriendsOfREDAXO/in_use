<?php

namespace FriendsOfRedaxo\InUse;

use rex;
use rex_extension_point;
use rex_sql;
use rex_sql_exception;
use rex_url;

/**
 * Registriert sich auf dem Core Extension Point MEDIA_IS_IN_USE und prueft
 * zusaetzlich die ueber die Konfigurationsseite hinterlegten YForm-/DB-Tabellen
 * sowie optional Template-/Modul-Code auf Vorkommen des Dateinamens.
 */
class Scanner
{
    /**
     * @param rex_extension_point<mixed> $ep
     * @return mixed
     */
    public static function isMediaInUse(rex_extension_point $ep): mixed
    {
        $params = $ep->getParams();
        $warning = $ep->getSubject();
        if (!is_array($warning)) {
            $warning = (array) $warning;
        }

        $filename = trim((string) ($params['filename'] ?? ''));
        if ($filename === '') {
            return $warning;
        }

        return array_merge($warning, self::runChecks($filename));
    }

    /**
     * Fuehrt denselben Scan wie isMediaInUse() aus, unabhaengig vom Extension
     * Point - fuer den Testlauf-Button auf der Konfigurationsseite.
     *
     * @return list<string> HTML-Bloecke, einer pro Fundstelle-Gruppe
     */
    public static function runChecks(string $filename): array
    {
        $filename = trim($filename);
        if ($filename === '') {
            return [];
        }

        $results = [];

        foreach (Config::getEntries() as $entry) {
            $messages = self::scanEntry($entry, $filename);
            if ($messages !== '') {
                $label = Config::entryLabel($entry);
                $results[] = rex_escape($label) . '<br /><ul>' . $messages . '</ul>';
            }
        }

        if (Config::isWatchingTemplates()) {
            $messages = self::scanTemplates($filename);
            if ($messages !== '') {
                $results[] = 'Templates<br /><ul>' . $messages . '</ul>';
            }
        }

        if (Config::isWatchingModules()) {
            $messages = self::scanModules($filename);
            if ($messages !== '') {
                $results[] = 'Module<br /><ul>' . $messages . '</ul>';
            }
        }

        return $results;
    }

    /**
     * @param array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>} $entry
     */
    private static function scanEntry(array $entry, string $filename): string
    {
        if ('yform' === $entry['source'] && !\rex_addon::get('yform')->isAvailable()) {
            return '';
        }

        $sql = rex_sql::factory();
        $conditions = [];
        foreach ($entry['columns'] as $column) {
            $conditions[] = self::buildCondition($sql, $column['name'], $column['mode'], $filename);
        }

        if ($conditions === []) {
            return '';
        }

        try {
            $rows = $sql->getArray(
                'SELECT `id` FROM `' . $entry['table'] . '` WHERE ' . implode(' OR ', $conditions)
            );
        } catch (rex_sql_exception) {
            // Tabelle/Spalte existiert nicht mehr - Konfiguration ist veraltet.
            return '';
        }

        if ($rows === []) {
            return '';
        }

        $messages = '';
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $messages .= '<li>' . Config::entryRowLink($entry, $id) . '</li>';
        }

        return $messages;
    }

    private static function buildCondition(rex_sql $sql, string $columnName, string $mode, string $filename): string
    {
        $column = $sql->escapeIdentifier($columnName);
        $escapedFilename = $sql->escape($filename);

        return match ($mode) {
            Config::MODE_EXACT => $column . ' = ' . $escapedFilename,
            Config::MODE_LIST => 'FIND_IN_SET(' . $escapedFilename . ', ' . $column . ')',
            // LIKE zuerst: grenzt schnell ein, der regulaere Ausdruck prueft danach die Wortgrenzen
            default => '(' . $column . ' LIKE ' . $sql->escape('%' . $sql->escapeLikeWildcards($filename) . '%') . ' AND ' . $column . ' REGEXP ' . $sql->escape(Config::filenamePattern($filename)) . ')',
        };
    }

    private static function scanTemplates(string $filename): string
    {
        $sql = rex_sql::factory();
        try {
            $rows = $sql->getArray(
                'SELECT `id`, `name` FROM `' . rex::getTable('template') . '` WHERE `content` REGEXP '
                . $sql->escape(Config::filenamePattern($filename))
            );
        } catch (rex_sql_exception) {
            return '';
        }

        $messages = '';
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $name = (string) ($row['name'] ?? ('Template ' . $id));
            $editUrl = rex_url::backendPage('templates', ['template_id' => $id]);
            $messages .= '<li><a href="' . $editUrl . '">' . rex_escape($name) . ' [id=' . $id . ']</a></li>';
        }

        return $messages;
    }

    private static function scanModules(string $filename): string
    {
        $sql = rex_sql::factory();
        $pattern = $sql->escape(Config::filenamePattern($filename));

        try {
            $rows = $sql->getArray(
                'SELECT `id`, `name` FROM `' . rex::getTable('module') . '` WHERE `input` REGEXP ' . $pattern
                . ' OR `output` REGEXP ' . $pattern
            );
        } catch (rex_sql_exception) {
            return '';
        }

        $messages = '';
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $name = (string) ($row['name'] ?? ('Modul ' . $id));
            $editUrl = rex_url::backendPage('modules', ['module_id' => $id]);
            $messages .= '<li><a href="' . $editUrl . '">' . rex_escape($name) . ' [id=' . $id . ']</a></li>';
        }

        return $messages;
    }
}
