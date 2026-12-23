<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\ValueResolver;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Zepekegno\ObfuscateIdBundle\Service\ObfuscateService;
use Zepekegno\ObfuscateIdBundle\ValueResolver\Attribute\ObfuscateId;
use Zepekegno\ObfuscateIdBundle\ValueResolver\ObfuscateIdValueResolver;

class FakeEntity
{
}

class ObfuscateIdValueResolverTest extends TestCase
{
	private ObfuscateService $service;

	protected function setUp(): void
	{
		$this->service = new ObfuscateService('test-secret', sys_get_temp_dir());
	}

	private function resolver(?object $entity = null, ?array $expectedCriteria = null): ObfuscateIdValueResolver
	{
		if ($expectedCriteria !== null) {
			$repo = $this->createMock(EntityRepository::class);
			$repo->expects($this->once())->method('findOneBy')->with($expectedCriteria)->willReturn($entity);
		} else {
			$repo = $this->createStub(EntityRepository::class);
			$repo->method('findOneBy')->willReturn($entity);
		}
		$em = $this->createStub(EntityManagerInterface::class);
		$em->method('getRepository')->willReturn($repo);

		return new ObfuscateIdValueResolver($this->service, $em);
	}

	private function arg(string $name, ?string $type, bool $nullable = false, ?ObfuscateId $attr = null): ArgumentMetadata
	{
		return new ArgumentMetadata($name, $type, false, false, null, $nullable, $attr ? [$attr] : []);
	}

	private function request(array $attributes): Request
	{
		return new Request([], [], $attributes);
	}

	public function testIgnoresArgumentWithoutAttribute(): void
	{
		$token = $this->service->obfuscate(5);

		$this->assertSame([], $this->resolver()->resolve($this->request(['id' => $token]), $this->arg('id', 'int')));
	}

	public function testResolvesInt(): void
	{
		$token = $this->service->obfuscate(5);
		$result = $this->resolver()->resolve($this->request(['id' => $token]), $this->arg('id', 'int', false, new ObfuscateId()));

		$this->assertSame([5], $result);
	}

	public function testResolvesString(): void
	{
		$token = $this->service->obfuscate(5);
		$result = $this->resolver()->resolve($this->request(['id' => $token]), $this->arg('id', 'string', false, new ObfuscateId()));

		$this->assertSame(['5'], $result);
	}

	public function testResolvesEntityByIdentifierField(): void
	{
		$entity = new FakeEntity();
		$token = $this->service->obfuscate(7);
		$attr = new ObfuscateId(identifierField: 'uid', routeParam: 'ref');

		$result = $this->resolver($entity, ['uid' => 7])
			->resolve($this->request(['ref' => $token]), $this->arg('thing', FakeEntity::class, false, $attr));

		$this->assertSame([$entity], $result);
	}

	public function testUsesArgumentNameWhenPresentInRoute(): void
	{
		$token = $this->service->obfuscate(9);
		$result = $this->resolver()->resolve($this->request(['userId' => $token]), $this->arg('userId', 'int', false, new ObfuscateId()));

		$this->assertSame([9], $result);
	}

	public function testZeroIdIsResolved(): void
	{
		$token = $this->service->obfuscate(0);
		$result = $this->resolver()->resolve($this->request(['id' => $token]), $this->arg('id', 'int', false, new ObfuscateId()));

		$this->assertSame([0], $result);
	}

	public function testMissingRouteParamLetsSymfonyHandleIt(): void
	{
		$this->assertSame([], $this->resolver()->resolve($this->request([]), $this->arg('id', 'int', false, new ObfuscateId())));
	}

	public function testInvalidTokenThrowsNotFound(): void
	{
		$this->expectException(NotFoundHttpException::class);
		$this->resolver()->resolve($this->request(['id' => '12345']), $this->arg('id', 'int', false, new ObfuscateId()));
	}

	public function testUnknownEntityThrowsNotFound(): void
	{
		$token = $this->service->obfuscate(7);

		$this->expectException(NotFoundHttpException::class);
		$this->resolver(null)->resolve($this->request(['id' => $token]), $this->arg('e', FakeEntity::class, false, new ObfuscateId()));
	}

	public function testNullableArgumentGetsNullInsteadOfNotFound(): void
	{
		$result = $this->resolver(null)->resolve($this->request(['id' => 'zz']), $this->arg('id', 'int', true, new ObfuscateId()));

		$this->assertSame([null], $result);
	}
}
