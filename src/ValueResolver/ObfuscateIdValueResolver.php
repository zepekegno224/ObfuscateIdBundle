<?php

namespace Zepekegno\ObfuscateIdBundle\ValueResolver;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;
use Zepekegno\ObfuscateIdBundle\ValueResolver\Attribute\ObfuscateId;

/**
 * Resolves controller arguments marked with #[ObfuscateId].
 *
 * Only arguments carrying the attribute are handled (the resolver is registered as a
 * targeted value resolver). The obfuscated route parameter is deobfuscated and converted
 * according to the argument type:
 * - int / ?int  : the real identifier
 * - string      : the real identifier as a string
 * - class name  : the entity found by $identifierField (default "id")
 *
 * An invalid token, or an entity that cannot be found, results in a 404 (or null when
 * the argument is nullable).
 */
final readonly class ObfuscateIdValueResolver implements ValueResolverInterface
{
	public function __construct(
		private ObfuscateIdInterface   $obfuscate,
		private EntityManagerInterface $entityManager,
	)
	{
	}

	/**
	 * @return iterable<int, mixed>
	 */
	public function resolve(Request $request, ArgumentMetadata $argument): iterable
	{
		/** @var ObfuscateId|null $attribute */
		$attribute = $argument->getAttributes(ObfuscateId::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null;
		if ($attribute === null) {
			return [];
		}

		$routeParam = $attribute->routeParam
			?? ($request->attributes->has($argument->getName()) ? $argument->getName() : 'id');

		if (!$request->attributes->has($routeParam)) {
			return [];
		}

		$token = $request->attributes->get($routeParam);
		$id = is_string($token) ? $this->obfuscate->deobfuscate($token) : null;

		if ($id === null) {
			return $this->notFound($argument, sprintf('Invalid identifier for "%s".', $routeParam));
		}

		$type = $argument->getType();

		if ($type === 'int') {
			return [$id];
		}

		if ($type === 'string') {
			return [(string)$id];
		}

		$entityClass = $attribute->entity ?? $type;
		if ($entityClass === null || !class_exists($entityClass)) {
			return [];
		}

		$entity = $this->entityManager
			->getRepository($entityClass)
			->findOneBy([$attribute->identifierField ?? 'id' => $id]);

		if ($entity === null) {
			return $this->notFound($argument, sprintf('"%s" object not found.', $entityClass));
		}

		return [$entity];
	}

	/**
	 * @return iterable<null>
	 */
	private function notFound(ArgumentMetadata $argument, string $message): iterable
	{
		if ($argument->isNullable()) {
			return [null];
		}

		throw new NotFoundHttpException($message);
	}
}
