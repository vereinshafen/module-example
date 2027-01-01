<?php

$config = require dirname(__DIR__, 2) . '/.php-cs-fixer.dist.php';

return $config->setFinder((new PhpCsFixer\Finder())->in(__DIR__));
