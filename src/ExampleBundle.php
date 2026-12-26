<?php

namespace Vereinshafen\Example;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Vereinshafen\Core\Module\AbstractModuleBundle;

final class ExampleBundle extends AbstractModuleBundle
{
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        parent::loadExtension($config, $container, $builder);
        if (in_array('members', (array) $builder->getParameter('vereinshafen.modules.enabled'), true)) {
            $container->import($this->getPath() . '/config/members.yaml');
        }
        if (in_array('finance', (array) $builder->getParameter('vereinshafen.modules.enabled'), true)) {
            $container->import($this->getPath() . '/config/finance.yaml');
        }
    }
}
