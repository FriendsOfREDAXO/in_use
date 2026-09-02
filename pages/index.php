<?php

/**
 * Standard-Index: Titel + aktuelle Subpage laden (siehe bloecks/pages/index.php).
 */
echo rex_view::title(rex_i18n::msg('in_use_title'));
echo rex_api_function::getMessage();
rex_be_controller::includeCurrentPageSubPath();
