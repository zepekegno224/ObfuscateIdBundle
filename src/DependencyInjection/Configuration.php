<?php

namespace Zepekegno\ObfuscateIdBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
	public function getConfigTreeBuilder(): TreeBuilder
	{
		$treeBuilder = new TreeBuilder('obfuscate_id');

		$treeBuilder->getRootNode()
			->children()
				->scalarNode('secret_key')
					->defaultNull()
					->info('Secret used to derive the encryption key. Defaults to "kernel.secret" when null.')
				->end()
				->scalarNode('obfuscate_secret_key')
					->defaultNull()
					->setDeprecated('zepekegno/obfuscate-id-bundle', '2.0', 'The "%node%" option is deprecated, use "secret_key" instead.')
				->end()
			->end();

		return $treeBuilder;
	}
}
