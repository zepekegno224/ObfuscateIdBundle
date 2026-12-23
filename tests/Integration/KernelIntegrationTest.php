<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;

/**
 * Boots a real Symfony kernel and sends real requests through it.
 */
class KernelIntegrationTest extends TestCase
{
	private string $varDir;
	private ?TestKernel $kernel = null;

	protected function setUp(): void
	{
		$this->varDir = sys_get_temp_dir() . '/obfuscate-kernel-' . bin2hex(random_bytes(4));
	}

	protected function tearDown(): void
	{
		$this->kernel?->shutdown();
		(new Filesystem())->remove($this->varDir);
	}

	private function boot(?string $secretKey = null): TestKernel
	{
		$this->kernel = new TestKernel($this->varDir, $secretKey);
		$this->kernel->boot();

		$repository = $this->createStub(EntityRepository::class);
		$repository->method('findOneBy')->willReturnCallback(
			static fn(array $criteria) => match ($criteria) {
				['id' => 7] => new FakeUser(7, 'alice'),
				['uid' => 8] => new FakeUser(8, 'bob'),
				default => null,
			}
		);
		$em = $this->createStub(EntityManagerInterface::class);
		$em->method('getRepository')->willReturn($repository);
		$this->kernel->getContainer()->set('doctrine.orm.default_entity_manager', $em);

		return $this->kernel;
	}

	private function token(int $id): string
	{
		/** @var ObfuscateIdInterface $service */
		$service = $this->kernel->getContainer()->get('test.obfuscate');

		return $service->obfuscate($id);
	}

	private function get(string $uri): Response
	{
		return $this->kernel->handle(Request::create($uri));
	}

	public function testServiceIsWiredAndUsesKernelSecretByDefault(): void
	{
		$this->boot();

		$token = $this->token(5);
		$this->assertSame(48, strlen($token));
		$this->assertSame(5, $this->kernel->getContainer()->get('test.obfuscate')->deobfuscate($token));
	}

	public function testConfiguredSecretKeyChangesTokens(): void
	{
		$this->boot();
		$withKernelSecret = $this->token(5);
		$this->kernel->shutdown();
		(new Filesystem())->remove($this->varDir);

		$this->boot('another-secret');

		$this->assertNotSame($withKernelSecret, $this->token(5));
	}

	public function testIntArgumentIsDeobfuscated(): void
	{
		$this->boot();
		$response = $this->get('/users/' . $this->token(42));

		$this->assertSame(200, $response->getStatusCode());
		$this->assertSame('id=42', $response->getContent());
	}

	public function testEntityArgumentIsLoaded(): void
	{
		$this->boot();
		$response = $this->get('/entities/' . $this->token(7));

		$this->assertSame(200, $response->getStatusCode());
		$this->assertSame('user=alice', $response->getContent());
	}

	public function testCustomRouteParamAndIdentifierField(): void
	{
		$this->boot();
		$response = $this->get('/custom/' . $this->token(8));

		$this->assertSame('custom=bob', $response->getContent());
	}

	public function testInvalidTokenGives404(): void
	{
		$this->boot();

		$this->assertSame(404, $this->get('/users/12345')->getStatusCode());
		$this->assertSame(404, $this->get('/users/' . str_repeat('0', 48))->getStatusCode());
	}

	public function testTamperedTokenGives404(): void
	{
		$this->boot();
		$token = $this->token(42);
		$tampered = substr($token, 0, -1) . ($token[-1] === '0' ? '1' : '0');

		$this->assertSame(404, $this->get('/users/' . $tampered)->getStatusCode());
	}

	public function testUnknownEntityGives404(): void
	{
		$this->boot();

		$this->assertSame(404, $this->get('/entities/' . $this->token(999))->getStatusCode());
	}

	public function testNullableArgumentReceivesNullOnInvalidToken(): void
	{
		$this->boot();
		$response = $this->get('/nullable/nope');

		$this->assertSame(200, $response->getStatusCode());
		$this->assertSame('nullable=NULL', $response->getContent());
	}

	public function testArgumentWithoutAttributeIsLeftUntouched(): void
	{
		$this->boot();
		$token = $this->token(42);
		$response = $this->get('/plain/' . $token);

		$this->assertSame('plain=' . $token, $response->getContent());
	}

	public function testTokenFromAnotherSecretGives404(): void
	{
		$this->boot('secret-a');
		$token = $this->token(42);
		$this->kernel->shutdown();
		(new Filesystem())->remove($this->varDir);

		$this->boot('secret-b');

		$this->assertSame(404, $this->get('/users/' . $token)->getStatusCode());
	}
}
