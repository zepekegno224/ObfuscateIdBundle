<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

/**
 * Checks the filters through the real "twig" service of a booted kernel.
 */
class TwigIntegrationTest extends TestCase
{
	private string $varDir;
	private TestKernel $kernel;

	protected function setUp(): void
	{
		$this->varDir = sys_get_temp_dir() . '/obfuscate-twig-' . bin2hex(random_bytes(4));
		$this->kernel = new TestKernel($this->varDir);
		$this->kernel->boot();
	}

	protected function tearDown(): void
	{
		$this->kernel->shutdown();
		(new Filesystem())->remove($this->varDir);
	}

	private function render(string $template, array $context = []): string
	{
		/** @var Environment $twig */
		$twig = $this->kernel->getContainer()->get('test.twig');

		return $twig->createTemplate($template)->render($context);
	}

	public function testObfuscateFilterMatchesService(): void
	{
		$expected = $this->kernel->getContainer()->get('test.obfuscate')->obfuscate(42);

		$this->assertSame($expected, $this->render('{{ id|obfuscate }}', ['id' => 42]));
	}

	public function testDeobfuscateFilterReversesObfuscate(): void
	{
		$this->assertSame('42', $this->render('{{ id|obfuscate|deobfuscate }}', ['id' => 42]));
	}

	public function testDeobfuscateFilterReturnsNullOnInvalidToken(): void
	{
		$this->assertSame('null', $this->render('{{ "bad"|deobfuscate is null ? "null" : "set" }}'));
	}

	public function testFilterOutputCanBeUsedAsUrlParameter(): void
	{
		$html = $this->render("{{ path('user_id', {id: id|obfuscate}) }}", ['id' => 7]);

		$this->assertMatchesRegularExpression('#^/users/[0-9a-f]{48}$#', $html);
	}
}
