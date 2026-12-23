<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Twig;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Zepekegno\ObfuscateIdBundle\Service\ObfuscateService;
use Zepekegno\ObfuscateIdBundle\Twig\Extension\ObfuscateExtension;
use Zepekegno\ObfuscateIdBundle\Twig\Extension\ObfuscateRuntime;

class ObfuscateRuntimeTest extends TestCase
{
	private ObfuscateService $service;
	private ObfuscateRuntime $runtime;

	protected function setUp(): void
	{
		$this->service = new ObfuscateService('test-secret', sys_get_temp_dir());
		$this->runtime = new ObfuscateRuntime($this->service);
	}

	public function testObfuscateAndDeobfuscateRoundTrip(): void
	{
		$this->assertSame(42, $this->runtime->deobfuscate($this->runtime->obfuscate(42)));
	}

	public function testDeobfuscateReturnsNullOnInvalidToken(): void
	{
		$this->assertNull($this->runtime->deobfuscate('not-a-token'));
	}

	public function testFiltersAreAvailableInTemplates(): void
	{
		$twig = new Environment(new ArrayLoader([
			't' => '{{ id|obfuscate }}|{{ token|deobfuscate }}|{{ "bad"|deobfuscate is null ? "null" : "set" }}',
		]));
		$twig->addExtension(new ObfuscateExtension());
		$twig->addRuntimeLoader(new FactoryRuntimeLoader([ObfuscateRuntime::class => fn() => $this->runtime]));

		$token = $this->service->obfuscate(7);
		$this->assertSame($token . '|7|null', $twig->render('t', ['id' => 7, 'token' => $token]));
	}
}
