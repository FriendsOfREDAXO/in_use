<?php

namespace FriendsOfRedaxo\InUse;

use rex_api_exception;
use rex_extension_point;
use rex_sql;
use rex_sql_exception;

/**
 * Registriert sich auf dem Core Extension Point ART_PRE_DELETED und prueft
 * die ueber die Konfigurationsseite hinterlegten YForm-/DB-Tabellen auf
 * Referenzen (Artikel-ID) auf den zu loeschenden Artikel/die Kategorie.
 *
 * Anders als MEDIA_IS_IN_USE ist ART_PRE_DELETED kein Veto-EP - der
 * Rueckgabewert wird von rex_article_service::_deleteArticle() direkt danach
 * ueberschrieben und ignoriert. Blockieren geht nur, indem der eigene Handler
 * selbst eine rex_api_exception wirft (genau wie yrewrite es fuer seine
 * Domain-Start-/Mount-/404-Artikel-Pruefung macht, siehe yrewrite/boot.php).
 */
class ArticleScanner
{
    /**
     * @param rex_extension_point<mixed> $ep
     */
    public static function onArticlePreDeleted(rex_extension_point $ep): void
    {
        $params = $ep->getParams();
        $articleId = (int) ($params['id'] ?? 0);
        if ($articleId <= 0) {
            return;
        }

        $messages = self::runChecks($articleId);
        if ($messages === []) {
            return;
        }

        throw new rex_api_exception(
            'Der Artikel/die Kategorie kann nicht gelöscht werden, da er/sie noch verwendet wird:<br /><br />'
            . implode('<br /><br />', $messages)
        );
    }

    /**
     * Fuehrt denselben Scan wie onArticlePreDeleted() aus, unabhaengig vom
     * Extension Point - fuer den Testlauf-Button auf der Konfigurationsseite.
     *
     * @return list<string> HTML-Bloecke, einer pro Fundstelle-Gruppe
     */
    public static function runChecks(int $articleId): array
    {
        if ($articleId <= 0) {
            return [];
        }

        $results = [];
        foreach (Config::getArticleEntries() as $entry) {
            $messages = self::scanEntry($entry, $articleId);
            if ($messages !== '') {
                $label = Config::entryLabel($entry);
                $results[] = rex_escape($label) . '<br /><ul>' . $messages . '</ul>';
            }
        }

        return $results;
    }

    /**
     * @param array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>} $entry
     */
    private static function scanEntry(array $entry, int $articleId): string
    {
        if ('yform' === $entry['source'] && !\rex_addon::get('yform')->isAvailable()) {
            return '';
        }

        $sql = rex_sql::factory();
        $conditions = [];
        foreach ($entry['columns'] as $column) {
            $conditions[] = self::buildCondition($sql, $column['name'], $column['mode'], $articleId);
        }

        if ($conditions === []) {
            return '';
        }

        try {
            // Verweise des Artikels auf sich selbst verhindern das Loeschen nicht
            $self = match ($entry['table']) {
                \rex::getTable('article_slice') => ' AND `article_id` <> ' . $articleId,
                \rex::getTable('article') => ' AND `id` <> ' . $articleId,
                default => '',
            };
            $rows = $sql->getArray(
                'SELECT `id` FROM `' . $entry['table'] . '` WHERE (' . implode(' OR ', $conditions) . ')' . $self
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

    private static function buildCondition(rex_sql $sql, string $columnName, string $mode, int $articleId): string
    {
        $column = $sql->escapeIdentifier($columnName);

        return match ($mode) {
            Config::MODE_LIST => 'FIND_IN_SET(' . $articleId . ', ' . $column . ')',
            // redaxo://12, redaxo://12-1, in JSON redaxo:\/\/12, Backend-Adressen article_id=12
            Config::MODE_LINK => '(' . $column . ' LIKE ' . $sql->escape('%' . $articleId . '%') . ' AND ' . $column . ' REGEXP ' . $sql->escape('(redaxo:(\\\\?/){0,2}|article_id=)' . $articleId . '($|[^0-9])') . ')',
            Config::MODE_CONTAINS => $column . ' REGEXP ' . $sql->escape('(^|[^0-9])' . $articleId . '($|[^0-9])'),
            default => $column . ' = ' . $articleId,
        };
    }
}
