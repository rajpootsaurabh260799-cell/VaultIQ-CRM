<?php

/**
 * @param \Psr\Container\ContainerInterface $container
 * @return \VaultIQ\Utility\ApplicationLanguage
 */
$container['ApplicationLanguages'] = function ($container) {
    $applicationLanguage = new \VaultIQ\Utility\ApplicationLanguage();
    return $applicationLanguage;
};
