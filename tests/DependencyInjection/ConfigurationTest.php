<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Zepekegno\ObfuscateIdBundle\DependencyInjection\Configuration;
use Zepekegno\ObfuscateIdBundle\DependencyInjection\ObfuscateIdExtension;

class ConfigurationTest extends TestCase
{
	public function testSecretKeyOptionIsAccepted(): void
	{
		$config = (new Processor())->processConfiguration(new Configuration(), [['secret_key' => 'abc']]);

		$this->assertSame('abc', $config['secret_key']);
	}

	public function testDefaultsToNull(): void
	{
		$config = (new Processor())->processConfiguration(new Configuration(), [[]]);

		$this->assertNull($config['secret_key']);
	}

	public function testExtensionFallsBackToKernelSecret(): void
	{
		$container = new ContainerBuilder();
		(new ObfuscateIdExtension())->load([[]], $container);

		$this->assertSame('%kernel.secret%', $container->getParameter('zepekegno_obfuscate.secret_key'));
		$this->assertSame('%kernel.project_dir%/var/obfuscate', $container->getParameter('zepekegno_obfuscate.storage_dir'));
	}

	public function testExtensionUsesConfiguredKey(): void
	{
		$container = new ContainerBuilder();
		(new ObfuscateIdExtension())->load([['secret_key' => 'abc']], $container);

		$this->assertSame('abc', $container->getParameter('zepekegno_obfuscate.secret_key'));
	}

	public function testDeprecatedOptionStillWorks(): void
	{
		$container = new ContainerBuilder();
		(new ObfuscateIdExtension())->load([['obfuscate_secret_key' => 'legacy']], $container);

		$this->assertSame('legacy', $container->getParameter('zepekegno_obfuscate.secret_key'));
	}
}
