<?php

use FriendsOfRedaxo\InUse\ArticleScanner;
use FriendsOfRedaxo\InUse\Config;
use FriendsOfRedaxo\InUse\PageRenderer;
use FriendsOfRedaxo\InUse\YformInspector;

$csrf = rex_csrf_token::factory('in_use_articles_config');
$func = rex_request('func', 'string', '');
$message = '';

if ('' !== $func && !$csrf->isValid()) {
    $message = rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    $func = '';
}

$existingEntries = Config::getArticleEntries();
$existingByTable = [];
foreach ($existingEntries as $entry) {
    $existingByTable[$entry['table']] = $entry;
}

$testArticleId = 0;
$testResults = null;
if ('test' === $func) {
    $testArticleId = rex_post('test_article_id', 'int', 0);
    if ($testArticleId > 0) {
        $testResults = ArticleScanner::runChecks($testArticleId);
    }
}

if ('save' === $func) {
    $entries = array_merge(
        PageRenderer::parsePosted(rex_post('yform', 'array', []), 'yform'),
        PageRenderer::parsePosted(rex_post('db', 'array', []), 'db'),
    );
    Config::setArticleEntries($entries);

    $message = rex_view::success('Konfiguration gespeichert.');

    $existingEntries = Config::getArticleEntries();
    $existingByTable = [];
    foreach ($existingEntries as $entry) {
        $existingByTable[$entry['table']] = $entry;
    }
}

$modeLabels = PageRenderer::articleModeLabels();

$yformTables = YformInspector::listTables();
$yformSection = !YformInspector::isAvailable()
    ? '<p class="help-block">YForm ist nicht verfügbar.</p>'
    : PageRenderer::renderYformSection($yformTables, [YformInspector::class, 'listArticleColumns'], $existingByTable, 'yform', $modeLabels, 'Verweise erkannt');

$dbTables = PageRenderer::dbTables();
$dbColumnsMap = PageRenderer::dbColumnsMap($dbTables, true); // auch Ganzzahlen, z. B. link1
$dbTableOptions = PageRenderer::dbTableOptions($dbTables);
$dbRepeaterHtml = PageRenderer::renderDbRepeater($existingEntries, $dbColumnsMap, 'db', $modeLabels, $dbTableOptions);

$body = '<div id="in-use-config-root"'
    . ' data-db-columns="' . rex_escape(json_encode($dbColumnsMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . '"'
    . ' data-mode-labels="' . rex_escape(json_encode(['db' => $modeLabels], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') . '"'
    . '>';
$body .= $message;
$body .= '<p class="help-block">Verhindert das Löschen eines Artikels/einer Kategorie über den Extension Point <code>ART_PRE_DELETED</code>, solange dessen/deren ID noch in einer konfigurierten Spalte referenziert wird. Core hat dafür keinen eingebauten Check (anders als bei Medien).</p>';

$body .= '<div class="panel panel-default" id="in-use-test-panel">';
$body .= '<div class="panel-heading"><strong>Testlauf</strong></div>';
$body .= '<div class="panel-body">';
$body .= '<p class="help-block">Prüft eine Artikel-/Kategorie-ID gegen die aktuell gespeicherte Konfiguration - es wird nichts gelöscht.</p>';
$body .= '<form method="post" action="' . rex_escape(rex_url::currentBackendPage()) . '" class="form-inline">';
$body .= $csrf->getHiddenField();
$body .= '<input type="hidden" name="func" value="test">';
$body .= '<div class="form-group"><input type="number" min="1" class="form-control" name="test_article_id" value="' . ($testArticleId > 0 ? (int) $testArticleId : '') . '" placeholder="Artikel-ID" style="width:100%;max-width:260px;"></div> ';
$body .= '<button type="submit" class="btn btn-default"><i class="rex-icon fa-search"></i> Prüfen</button>';
$body .= '</form>';
if (null !== $testResults) {
    $body .= '<div style="margin-top:15px;">';
    $body .= [] === $testResults
        ? rex_view::info('Keine Verwendung von Artikel-ID <code>' . $testArticleId . '</code> gefunden.')
        : rex_view::warning('Artikel-ID <code>' . $testArticleId . '</code> wird verwendet in:<br /><br />' . implode('<br /><br />', $testResults));
    $body .= '</div>';
}
$body .= '</div></div>';

$body .= '<form method="post" action="' . rex_escape(rex_url::currentBackendPage()) . '">';
$body .= $csrf->getHiddenField();
$body .= '<input type="hidden" name="func" value="save">';

$body .= '<h3>YForm-Tabellen</h3>';
$body .= '<p class="help-block">Spalten mit erkannter Artikel-Liste (mform <code>linklist</code>), Link-Feld (<code>custom_link</code>), Richtext oder Builder-Inhalt sind automatisch vorausgewählt. Native <code>be_link</code>-Felder sind ausgeblendet, die deckt YForm bereits selbst ab.</p>';
$body .= $yformSection;

$body .= '<h3 style="margin-top:30px;">Beliebige DB-Tabellen</h3>';
$body .= $dbRepeaterHtml;

$body .= '<p style="margin-top:20px;"><button type="submit" class="btn btn-primary"><i class="rex-icon fa-save"></i> Konfiguration speichern</button></p>';
$body .= '</form></div>';

$fragment = new rex_fragment();
$fragment->setVar('title', 'Artikel & Kategorien', false);
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');
