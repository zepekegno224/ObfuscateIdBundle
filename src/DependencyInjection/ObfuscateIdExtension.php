<?php

namespace Zepekegno\ObfuscateIdBundle\DependencyInjection;

use Exception;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\XmlFileLoader;

class ObfuscateIdExtension extends Extension
{
	/**
	 * @throws Exception
	 */
	public function load(array $configs, ContainerBuilder $container): void
	{
		$configuration = new Configuration();
		$config = $this->processConfiguration($configuration, $configs);
		// "obfuscate_secret_key" is the deprecated name of "secret_key".
		$secretKey = $config['secret_key'] ?? $config['obfuscate_secret_key'] ?? '%kernel.secret%';
		$container->setParameter('zepekegno_obfuscate.secret_key', $secretKey);
		$container->setParameter('zepekegno_obfuscate.storage_dir', '%kernel.project_dir%/var/obfuscate');
		$loader = new XmlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
		$loader->load('services.xml');
	}
}
