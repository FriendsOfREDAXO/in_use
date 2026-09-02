<?php

use FriendsOfRedaxo\InUse\Config;
use FriendsOfRedaxo\InUse\PageRenderer;
use FriendsOfRedaxo\InUse\Scanner;
use FriendsOfRedaxo\InUse\YformInspector;

$csrf = rex_csrf_token::factory('in_use_media_config');
$func = rex_request('func', 'string', '');
$message = '';

if ('' !== $func && !$csrf->isValid()) {
    $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    $func = '';
}

$existingEntries = Config::getEntries();
$existingByTable = [];
foreach ($existingEntries as $entry) {
    $existingByTable[$entry['table']] = $entry;
}

$testFilename = '';
$testResults = null;
if ('test' === $func) {
    $testFilename = trim(rex_post('test_filename', 'string', ''));
    if ($testFilename !== '') {
        $testResults = Scanner::runChecks($testFilename);
    }
}

if ('save' === $func) {
    $entries = array_merge(
        PageRenderer::parsePosted(rex_post('yform', 'array', []), 'yform'),
        PageRenderer::parsePosted(rex_post('db', 'array', []), 'db'),
    );
    Config::setEntries($entries);
    Config::setWatchTemplates('1' === rex_post('watch_templates', 'string', ''));
    Config::setWatchModules('1' === rex_post('watch_modules', 'string', ''));

    $message = rex_view::success('Konfiguration gespeichert.');

    $existingEntries = Config::getEntries();
    $existingByTable = [];
    foreach ($existingEntries as $entry) {
        $existingByTable[$entry['table']] = $entry;
    }
}

$modeLabels = PageRenderer::mediaModeLabels();

$yformTables = YformInspector::listTables();
$yformSection = !YformInspector::isAvailable()
    ? '<p class="help-block">YForm ist nicht verfügbar.</p>'
    : PageRenderer::renderYformSection($yformTables, [YformInspector::class, 'listColumns'], $existingByTable, 'yform', $modeLabels, 'Richtext erkannt');

$dbTables = PageRenderer::dbTables();
$dbColumnsMap = PageRenderer::dbColumnsMap($dbTables);
$dbTableOptions = PageRenderer::dbTableOptions($dbTables);
$dbRepeaterHtml = PageRenderer::renderDbRepeater($existingEntries, $dbColumnsMap, 'db', $modeLabels, $dbTableOptions);

$watchTemplates = Config::isWatchingTemplates();
$watchModules = Config::isWatchingModules();

$body = '<div id="in-use-config-root"'
    . ' data-db-columns="' . rex_escape(json_encode($dbColumnsMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . '"'
    . ' data-mode-labels="' . rex_escape(json_encode(['db' => $modeLabels], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . '"'
    . '>';
$body .= $message;
$body .= '<p class="help-block">Erweitert den Medienpool-Check "Datei in Verwendung?" (Extension Point <code>MEDIA_IS_IN_USE</code>) um zusätzliche Quellen - Core prüft standardmäßig nur Artikel-Slices.</p>';

$body .= '<div class="panel panel-default" id="in-use-test-panel">';
$body .= '<div class="panel-heading"><strong>Testlauf</strong></div>';
$body .= '<div class="panel-body">';
$body .= '<p class="help-block">Prüft einen Dateinamen gegen die aktuell gespeicherte Konfiguration - es wird nichts gelöscht.</p>';
$body .= '<form method="post" action="' . rex_escape(rex_url::currentBackendPage()) . '" class="form-inline">';
$body .= $csrf->getHiddenField();
$body .= '<input type="hidden" name="func" value="test">';
$body .= '<div class="form-group"><input type="text" class="form-control" name="test_filename" value="' . rex_escape($testFilename) . '" placeholder="dateiname.jpg" style="width:100%;max-width:260px;"></div> ';
$body .= '<button type="submit" class="btn btn-default"><i class="rex-icon fa-search"></i> Prüfen</button>';
$body .= '</form>';
if (null !== $testResults) {
    $body .= '<div style="margin-top:15px;">';
    $body .= [] === $testResults
        ? rex_view::info('Keine Verwendung von <code>' . rex_escape($testFilename) . '</code> gefunden.')
        : rex_view::warning('<code>' . rex_escape($testFilename) . '</code> wird verwendet in:<br /><br />' . implode('<br /><br />', $testResults));
    $body .= '</div>';
}
$body .= '</div></div>';

$body .= '<form method="post" action="' . rex_escape(rex_url::currentBackendPage()) . '">';
$body .= $csrf->getHiddenField();
$body .= '<input type="hidden" name="func" value="save">';

$body .= '<h3>YForm-Tabellen</h3>';
$body .= '<p class="help-block">Spalten mit erkanntem Richtext-Editor (cke5/tinymce/markitup) sind automatisch vorausgewählt. Native Medienfelder (be_media) sind ausgeblendet, die deckt REDAXO bereits selbst ab.</p>';
$body .= $yformSection;

$body .= '<h3 style="margin-top:30px;">Beliebige DB-Tabellen</h3>';
$body .= $dbRepeaterHtml;

$body .= '<h3 style="margin-top:30px;">Template- &amp; Modul-Code</h3>';
$body .= '<div class="checkbox"><label><input type="checkbox" name="watch_templates" value="1"' . ($watchTemplates ? ' checked' : '') . '> Templates durchsuchen (Spalte <code>content</code>)</label></div>';
$body .= '<div class="checkbox"><label><input type="checkbox" name="watch_modules" value="1"' . ($watchModules ? ' checked' : '') . '> Module durchsuchen (Spalten <code>input</code>/<code>output</code>)</label></div>';

$body .= '<p style="margin-top:20px;"><button type="submit" class="btn btn-primary"><i class="rex-icon fa-save"></i> Konfiguration speichern</button></p>';
$body .= '</form></div>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Medien', false);
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');
