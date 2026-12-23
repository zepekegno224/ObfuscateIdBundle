<?php

namespace Zepekegno\ObfuscateIdBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
	public function getConfigTreeBuilder(): TreeBuilder
	{
		$treeBuilder = new TreeBuilder('obfuscate_id');

		$rootNode = $treeBuilder->getRootNode();
		if (!$rootNode instanceof ArrayNodeDefinition) {
			throw new \LogicException('The root node of "obfuscate_id" must be an array node.');
		}

		$children = $rootNode->children();
		$children
			->scalarNode('secret_key')
				->defaultNull()
				->info('Secret used to derive the encryption key. Defaults to "kernel.secret" when null.')
			->end();
		$children
			->scalarNode('obfuscate_secret_key')
				->defaultNull()
				->setDeprecated('zepekegno/obfuscate-id-bundle', '2.0', 'The "%node%" option is deprecated, use "secret_key" instead.')
			->end();

		return $treeBuilder;
	}
}
