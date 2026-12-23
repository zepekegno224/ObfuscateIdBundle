<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;
use Zepekegno\ObfuscateIdBundle\DependencyInjection\ObfuscateIdExtension;
use Zepekegno\ObfuscateIdBundle\Service\ObfuscateService;
use Zepekegno\ObfuscateIdBundle\ValueResolver\ObfuscateIdValueResolver;

class ServicesWiringTest extends TestCase
{
	private function container(array $config = []): ContainerBuilder
	{
		$container = new ContainerBuilder();
		$container->setParameter('kernel.secret', 'app-secret');
		$container->setParameter('kernel.project_dir', sys_get_temp_dir());
		(new ObfuscateIdExtension())->load([$config], $container);

		return $container;
	}

	public function testServicesAreRegistered(): void
	{
		$container = $this->container();

		$this->assertTrue($container->hasAlias(ObfuscateIdInterface::class));
		$this->assertTrue($container->hasDefinition('zepekegno_obfuscate.service.obfuscate'));
		$this->assertTrue($container->hasDefinition(ObfuscateIdValueResolver::class));
	}

	public function testResolverIsTargetedOnly(): void
	{
		$tags = $this->container()->getDefinition(ObfuscateIdValueResolver::class)->getTags();

		$this->assertArrayHasKey('controller.targeted_value_resolver', $tags);
		$this->assertArrayNotHasKey('controller.argument_value_resolver', $tags);
	}

	public function testNoDoctrineListenerIsRegistered(): void
	{
		foreach ($this->container()->getDefinitions() as $definition) {
			$this->assertArrayNotHasKey('doctrine.event_listener', $definition->getTags());
		}
	}

	public function testServiceReceivesSecretAndStorageDir(): void
	{
		$container = $this->container(['secret_key' => 'abc']);
		$args = $container->getDefinition('zepekegno_obfuscate.service.obfuscate')->getArguments();

		$this->assertSame('%zepekegno_obfuscate.secret_key%', $args[0]);
		$this->assertSame('abc', $container->getParameter('zepekegno_obfuscate.secret_key'));
		$this->assertSame(ObfuscateService::class, $container->getDefinition('zepekegno_obfuscate.service.obfuscate')->getClass());
	}
}
