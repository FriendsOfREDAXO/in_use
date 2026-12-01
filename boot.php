<?php

use FriendsOfRedaxo\InUse\ArticleScanner;
use FriendsOfRedaxo\InUse\Scanner;

// Unconditional wie bei mediaplace/mform - der "Datei in Verwendung"-Check kann
// auch ausserhalb eines eingeloggten Backend-Requests feuern (z.B. API/Cronjob).
rex_extension::register('MEDIA_IS_IN_USE', [Scanner::class, 'isMediaInUse']);

// Ebenfalls unconditional - analog zu yrewrite's ART_PRE_DELETED-Hook (siehe
// yrewrite/boot.php), der so verhindert, dass Domain-Start-/Mount-/404-Artikel
// geloescht werden. ART_PRE_DELETED feuert fuer Artikel UND Kategorien (eine
// Kategorie ist intern ein Artikel mit startarticle=1, siehe
// structure/lib/service_article.php::_deleteArticle()).
// EARLY: vor AddOns, die beim Loeschen schon etwas tun (z.B. Papierkorb).
rex_extension::register('ART_PRE_DELETED', [ArticleScanner::class, 'onArticlePreDeleted'], rex_extension::EARLY);

if (rex::isBackend() && rex::getUser()) {
    rex_perm::register('in_use[]');

    $addon = rex_addon::get('in_use');

    if (rex_be_controller::getCurrentPagePart(1) === 'in_use') {
        rex_view::addCssFile($addon->getAssetsUrl('in_use-config.css'));
        rex_view::addJsFile($addon->getAssetsUrl('in_use-config.js'));
    }
}
