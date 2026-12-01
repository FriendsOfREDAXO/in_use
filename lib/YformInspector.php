<?php

namespace FriendsOfRedaxo\InUse;

use rex_yform_manager_field;
use rex_yform_manager_table;

/**
 * Listet YForm-Tabellen und deren Spalten fuer die Konfigurationsseite auf,
 * inkl. Teilautomatik-Erkennung von Richtext-Feldern (cke5/tinymce/markitup).
 */
class YformInspector
{
    /** Substrings, die in einem Textarea-Feld auf einen Richtext-Editor hindeuten. */
    private const RICHTEXT_MARKERS = [
        'cke5-editor',
        'ckeditor',
        'tiny-editor',
        'tinymce',
        'markitup',
    ];

    public static function isAvailable(): bool
    {
        return \rex_addon::get('yform')->isAvailable() && class_exists(rex_yform_manager_table::class);
    }

    /**
     * @return array<string, string> table_name => Label
     */
    public static function listTables(): array
    {
        if (!self::isAvailable()) {
            return [];
        }

        $tables = [];
        try {
            foreach (rex_yform_manager_table::getAll() as $table) {
                if (!$table instanceof rex_yform_manager_table) {
                    continue;
                }
                $tableName = trim($table->getTableName());
                if ($tableName === '') {
                    continue;
                }
                $label = trim((string) $table->getName());
                $tables[$tableName] = $label !== '' ? $label . ' (' . $tableName . ')' : $tableName;
            }
        } catch (\Throwable) {
            return [];
        }

        ksort($tables);

        return $tables;
    }

    /**
     * @return list<array{name: string, label: string, type_name: string, auto_detected: bool}>
     */
    public static function listColumns(string $tableName): array
    {
        if (!self::isAvailable() || $tableName === '') {
            return [];
        }

        $table = rex_yform_manager_table::get($tableName);
        if (!$table instanceof rex_yform_manager_table) {
            return [];
        }

        $columns = [];
        foreach ($table->getValueFields() as $field) {
            if (!$field instanceof rex_yform_manager_field) {
                continue;
            }

            // Native Medienfelder deckt REDAXO Core (be_media) bereits ab.
            $typeName = (string) $field->getTypeName();
            if (in_array($typeName, ['be_media', 'be_medialist'], true)) {
                continue;
            }

            $name = trim((string) $field->getName());
            if ($name === '') {
                continue;
            }

            $label = trim((string) $field->getLabel());

            $columns[] = [
                'name' => $name,
                'label' => $label !== '' ? $label : $name,
                'type_name' => $typeName,
                'auto_detected' => self::looksLikeRichtext($typeName, self::getAttributes($field)),
                'auto_mode' => Config::MODE_CONTAINS,
            ];
        }

        return $columns;
    }

    /**
     * Spalten, die potenziell eine Artikel-ID (oder kommagetrennte Liste davon)
     * speichern. Das native "be_link"-Feld ist ausgeblendet, das deckt YForm
     * bereits selbst ab (YFORM_ARTICLE_IS_IN_USE / rex_yform_value_be_link::isArticleInUse).
     *
     * @return list<array{name: string, label: string, type_name: string, auto_detected: bool, auto_mode: string}>
     */
    public static function listArticleColumns(string $tableName): array
    {
        if (!self::isAvailable() || $tableName === '') {
            return [];
        }

        $table = rex_yform_manager_table::get($tableName);
        if (!$table instanceof rex_yform_manager_table) {
            return [];
        }

        $columns = [];
        foreach ($table->getValueFields() as $field) {
            if (!$field instanceof rex_yform_manager_field) {
                continue;
            }

            $typeName = (string) $field->getTypeName();
            if ('be_link' === $typeName) {
                continue;
            }

            $name = trim((string) $field->getName());
            if ($name === '') {
                continue;
            }

            $label = trim((string) $field->getLabel());
            // mform's "linklist" speichert kommagetrennte Artikel-IDs, wird von
            // YForm/Core nicht automatisch beim Loeschen geprueft.
            $isLinklist = 'linklist' === $typeName;
            // Links im Text: Richtext, Builder-Inhalte und Link-Felder (redaxo://ID)
            $hasLinks = in_array($typeName, ['custom_link', 'content_builder'], true) || self::looksLikeRichtext($typeName, self::getAttributes($field));

            $columns[] = [
                'name' => $name,
                'label' => $label !== '' ? $label : $name,
                'type_name' => $typeName,
                'auto_detected' => $isLinklist || $hasLinks,
                'auto_mode' => $isLinklist ? Config::MODE_LIST : ($hasLinks ? Config::MODE_LINK : Config::MODE_EXACT),
            ];
        }

        return $columns;
    }

    private static function getAttributes(rex_yform_manager_field $field): string
    {
        try {
            $value = $field->getElement('attributes');
        } catch (\Throwable) {
            return '';
        }

        return is_string($value) ? $value : '';
    }

    private static function looksLikeRichtext(string $typeName, string $attributes): bool
    {
        if ($typeName !== 'textarea' || $attributes === '') {
            return false;
        }

        $haystack = mb_strtolower($attributes);
        foreach (self::RICHTEXT_MARKERS as $marker) {
            if (str_contains($haystack, mb_strtolower($marker))) {
                return true;
            }
        }

        return false;
    }
}
