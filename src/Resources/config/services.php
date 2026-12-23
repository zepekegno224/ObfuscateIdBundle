<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;
use Zepekegno\ObfuscateIdBundle\Service\ObfuscateService;
use Zepekegno\ObfuscateIdBundle\Twig\Extension\ObfuscateExtension;
use Zepekegno\ObfuscateIdBundle\Twig\Extension\ObfuscateRuntime;
use Zepekegno\ObfuscateIdBundle\ValueResolver\ObfuscateIdValueResolver;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
	$services = $container->services();

	$services->set('zepekegno_obfuscate.service.obfuscate', ObfuscateService::class)
		->args(['%zepekegno_obfuscate.secret_key%', '%zepekegno_obfuscate.storage_dir%']);

	$services->alias(ObfuscateIdInterface::class, 'zepekegno_obfuscate.service.obfuscate');

	$services->set('zepekegno_obfuscate.twig.extension.obfuscate', ObfuscateExtension::class)
		->tag('twig.extension');

	$services->set('zepekegno_obfuscate.twig.runtime.obfuscate', ObfuscateRuntime::class)
		->arg('$obfuscateService', service('zepekegno_obfuscate.service.obfuscate'))
		->tag('twig.runtime');

	$services->set(ObfuscateIdValueResolver::class)
		->arg('$obfuscate', service(ObfuscateIdInterface::class))
		->arg('$entityManager', service('doctrine.orm.default_entity_manager'))
		->tag('controller.targeted_value_resolver');
};
