<?php

namespace FriendsOfRedaxo\InUse;

/**
 * Gemeinsame HTML-Bausteine fuer die Konfigurations-Unterseiten (media.php /
 * articles.php), damit beide dieselbe Repeater-/Spalten-Auswahl-UI nutzen.
 */
class PageRenderer
{
    /**
     * @return array<string, string>
     */
    public static function mediaModeLabels(): array
    {
        return [
            Config::MODE_CONTAINS => 'enthält (Text/HTML/JSON)',
            Config::MODE_EXACT => 'exakt (Spaltenwert = Dateiname)',
            Config::MODE_LIST => 'Liste (kommagetrennt)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function articleModeLabels(): array
    {
        return [
            Config::MODE_LINK => 'Link im Text (redaxo://ID)',
            Config::MODE_CONTAINS => 'enthält (Text/JSON, Ziffern-Randprüfung)',
            Config::MODE_EXACT => 'exakt (Spaltenwert = Artikel-ID)',
            Config::MODE_LIST => 'Liste (kommagetrennt)',
        ];
    }

    /**
     * @return list<string>
     */
    public static function dbTables(): array
    {
        return DbInspector::listTables();
    }

    /**
     * @param list<string> $dbTables
     * @return array<string, list<array{name: string, type: string}>>
     */
    public static function dbColumnsMap(array $dbTables, bool $withInteger = false): array
    {
        $map = [];
        foreach ($dbTables as $tableName) {
            $map[$tableName] = DbInspector::listColumns($tableName, $withInteger);
        }

        return $map;
    }

    /**
     * @param list<string> $dbTables
     */
    public static function dbTableOptions(array $dbTables): string
    {
        $html = '';
        foreach ($dbTables as $tableName) {
            $html .= '<option value="' . rex_escape($tableName) . '">' . rex_escape($tableName) . '</option>';
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $posted
     * @return list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}>
     */
    public static function parsePosted(array $posted, string $source): array
    {
        $entries = [];
        foreach ($posted as $tableName => $data) {
            $tableName = (string) $tableName;
            $cols = 'yform' === $source
                ? (is_array($data) ? $data : [])
                : (is_array($data['columns'] ?? null) ? $data['columns'] : []);

            $columns = [];
            foreach ($cols as $colName => $colData) {
                if (!is_array($colData) || empty($colData['include'])) {
                    continue;
                }
                $columns[] = [
                    'name' => (string) $colName,
                    'mode' => (string) ($colData['mode'] ?? Config::MODE_CONTAINS),
                ];
            }

            if ($columns !== []) {
                $entries[] = 'yform' === $source
                    ? ['source' => 'yform', 'table' => $tableName, 'yform_table' => $tableName, 'columns' => $columns]
                    : ['source' => 'db', 'table' => $tableName, 'yform_table' => '', 'columns' => $columns];
            }
        }

        return $entries;
    }

    /**
     * @param array<string, string> $labels
     */
    public static function renderModeSelect(string $name, string $current, array $labels): string
    {
        $html = '<select class="form-control input-sm" name="' . rex_escape($name) . '">';
        foreach ($labels as $value => $label) {
            $selected = $value === $current ? ' selected' : '';
            $html .= '<option value="' . rex_escape($value) . '"' . $selected . '>' . rex_escape($label) . '</option>';
        }

        return $html . '</select>';
    }

    /**
     * @param array<string, string> $tables table_name => Label
     * @param array<string, array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}> $existingByTable
     * @param array<string, string> $modeLabels
     */
    public static function renderYformSection(array $tables, callable $columnsFn, array $existingByTable, string $fieldPrefix, array $modeLabels, string $autoBadgeText): string
    {
        if ($tables === []) {
            return '<p class="help-block">Keine YForm-Tabellen gefunden.</p>';
        }

        $html = '';
        foreach ($tables as $tableName => $label) {
            $columns = $columnsFn($tableName);
            if ($columns === []) {
                continue;
            }

            $existingEntry = $existingByTable[$tableName] ?? null;
            $existingColumns = [];
            if ($existingEntry !== null) {
                foreach ($existingEntry['columns'] as $col) {
                    $existingColumns[$col['name']] = $col['mode'];
                }
            }

            $hasAutoDetected = false;
            $rowsHtml = '';
            foreach ($columns as $column) {
                $name = $column['name'];
                $isKnown = $existingEntry !== null;
                $checked = $isKnown ? isset($existingColumns[$name]) : $column['auto_detected'];
                $mode = $existingColumns[$name] ?? ($column['auto_mode'] ?? Config::MODE_CONTAINS);
                if ($column['auto_detected']) {
                    $hasAutoDetected = true;
                }

                $fieldBase = $fieldPrefix . '[' . $tableName . '][' . $name . ']';
                $rowsHtml .= '<div class="row in-use-column-row">';
                $rowsHtml .= '<div class="col-sm-6"><label class="checkbox-inline">';
                $rowsHtml .= '<input type="checkbox" name="' . rex_escape($fieldBase . '[include]') . '" value="1"' . ($checked ? ' checked' : '') . '> ';
                $rowsHtml .= rex_escape($column['label']) . ' <code>' . rex_escape($name) . '</code>';
                if ($column['auto_detected']) {
                    $rowsHtml .= ' <span class="label label-info">' . rex_escape($autoBadgeText) . '</span>';
                }
                $rowsHtml .= '</label></div>';
                $rowsHtml .= '<div class="col-sm-6">' . self::renderModeSelect($fieldBase . '[mode]', $mode, $modeLabels) . '</div>';
                $rowsHtml .= '</div>';
            }

            $isActive = $existingEntry !== null || $hasAutoDetected;
            $badge = $existingEntry !== null
                ? ' <span class="label label-success">aktiv</span>'
                : ($hasAutoDetected ? ' <span class="label label-info">Vorschlag</span>' : '');

            $html .= '<details class="in-use-table-details"' . ($isActive ? ' open' : '') . '>';
            $html .= '<summary>' . rex_escape($label) . $badge . '</summary>';
            $html .= '<div class="in-use-table-body">' . $rowsHtml . '</div>';
            $html .= '</details>';
        }

        return $html;
    }

    /**
     * @param list<array{name: string, type: string}> $columns
     * @param array<string, string> $existingColumns
     * @param array<string, string> $modeLabels
     */
    public static function renderDbFieldset(string $tableName, array $columns, array $existingColumns, string $fieldPrefix, array $modeLabels): string
    {
        $html = '<fieldset class="in-use-db-entry panel panel-default" data-table="' . rex_escape($tableName) . '">';
        $html .= '<div class="panel-heading clearfix"><strong>' . rex_escape($tableName) . '</strong>';
        $html .= '<button type="button" class="btn btn-danger btn-xs pull-right" data-remove-db-entry="1"><i class="rex-icon fa-trash"></i> Entfernen</button></div>';
        $html .= '<div class="panel-body">';

        if ($columns === []) {
            $html .= '<p class="help-block">Keine text-/blob-/json-artigen Spalten gefunden.</p>';
        }

        foreach ($columns as $column) {
            $name = $column['name'];
            $checked = isset($existingColumns[$name]);
            $mode = $existingColumns[$name] ?? Config::MODE_CONTAINS;
            $fieldBase = $fieldPrefix . '[' . $tableName . '][columns][' . $name . ']';

            $html .= '<div class="row in-use-column-row">';
            $html .= '<div class="col-sm-6"><label class="checkbox-inline">';
            $html .= '<input type="checkbox" name="' . rex_escape($fieldBase . '[include]') . '" value="1"' . ($checked ? ' checked' : '') . '> ';
            $html .= '<code>' . rex_escape($name) . '</code> <span class="text-muted">(' . rex_escape($column['type']) . ')</span>';
            $html .= '</label></div>';
            $html .= '<div class="col-sm-6">' . self::renderModeSelect($fieldBase . '[mode]', $mode, $modeLabels) . '</div>';
            $html .= '</div>';
        }

        $html .= '</div></fieldset>';

        return $html;
    }

    /**
     * @param list<array{source: 'yform'|'db', table: string, yform_table: string, columns: list<array{name: string, mode: string}>}> $existingEntries
     * @param array<string, list<array{name: string, type: string}>> $dbColumnsMap
     * @param array<string, string> $modeLabels
     */
    public static function renderDbRepeater(array $existingEntries, array $dbColumnsMap, string $fieldPrefix, array $modeLabels, string $dbTableOptions): string
    {
        $entriesHtml = '';
        foreach ($existingEntries as $entry) {
            if ('db' !== $entry['source']) {
                continue;
            }
            $existingColumns = [];
            foreach ($entry['columns'] as $col) {
                $existingColumns[$col['name']] = $col['mode'];
            }
            $entriesHtml .= self::renderDbFieldset($entry['table'], $dbColumnsMap[$entry['table']] ?? [], $existingColumns, $fieldPrefix, $modeLabels);
        }

        $html = '<div class="in-use-db-repeater" data-field-prefix="' . rex_escape($fieldPrefix) . '">';
        $html .= '<div class="row"><div class="col-sm-6"><select class="form-control in-use-db-table-select">';
        $html .= '<option value="">— Tabelle wählen —</option>' . $dbTableOptions;
        $html .= '</select></div><div class="col-sm-6"><button type="button" class="btn btn-default in-use-db-table-add"><i class="rex-icon fa-plus"></i> Tabelle hinzufügen</button></div></div>';
        $html .= '<div class="in-use-db-entries" style="margin-top:15px;">' . $entriesHtml . '</div>';
        $html .= '</div>';

        return $html;
    }
}
