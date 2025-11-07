<?php

$finder = Symfony\Component\Finder\Finder::create()
    ->in('app')
    ->name('*.php')
;

$config = new PhpCsFixer\Config();

return $config
    ->setRules([
        '@Symfony' => true,
    ])
    ->setFinder($finder);
