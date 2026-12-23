<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Zepekegno\ObfuscateIdBundle\ObfuscateIdBundle;

/**
 * Minimal Symfony kernel booting FrameworkBundle, TwigBundle and ObfuscateIdBundle.
 * Without Doctrine, the entity manager is a synthetic service the tests replace with a stub;
 * with Doctrine, a real in-memory SQLite database is used.
 */
final class TestKernel extends Kernel
{
	use MicroKernelTrait;

	public function __construct(
		private readonly string  $varDir,
		private readonly ?string $secretKey = null,
		private readonly bool    $withDoctrine = false,
	)
	{
		parent::__construct('test', true);
	}

	public function registerBundles(): iterable
	{
		yield new FrameworkBundle();
		yield new TwigBundle();
		yield new ObfuscateIdBundle();
		if ($this->withDoctrine) {
			yield new DoctrineBundle();
		}
	}

	public function getProjectDir(): string
	{
		return $this->varDir;
	}

	public function getCacheDir(): string
	{
		return $this->varDir . '/cache';
	}

	public function getLogDir(): string
	{
		return $this->varDir . '/log';
	}

	protected function configureContainer(ContainerConfigurator $container): void
	{
		$container->extension('framework', [
			'secret' => 'integration-secret',
			'test' => true,
			'router' => ['utf8' => true],
			'http_method_override' => false,
			'handle_all_throwables' => true,
			'php_errors' => ['log' => false],
		]);

		if ($this->secretKey !== null) {
			$container->extension('obfuscate_id', ['secret_key' => $this->secretKey]);
		}

		$services = $container->services();
		$services->set('logger', NullLogger::class);
		$services->alias('test.twig', 'twig')->public();

		if ($this->withDoctrine) {
			$container->extension('doctrine', [
				'dbal' => ['url' => 'sqlite:///:memory:'],
				'orm' => [
					'auto_mapping' => false,
					'mappings' => ['Test' => [
						'type' => 'attribute',
						'dir' => __DIR__ . '/Entity',
						'prefix' => 'Zepekegno\\ObfuscateIdBundle\\Tests\\Integration\\Entity',
						'is_bundle' => false,
					]],
				],
			]);
			$services->alias('test.em', 'doctrine.orm.entity_manager')->public();
		} else {
			$services->set('doctrine.orm.default_entity_manager')->synthetic()->public();
		}

		$services->set(TestController::class)->autowire()->public()->tag('controller.service_arguments');
		$services->alias('test.obfuscate', 'zepekegno_obfuscate.service.obfuscate')->public();
	}

	protected function configureRoutes(RoutingConfigurator $routes): void
	{
		$routes->add('user_id', '/users/{id}')->controller([TestController::class, 'showId']);
		$routes->add('user_entity', '/entities/{id}')->controller([TestController::class, 'showEntity']);
		$routes->add('user_custom', '/custom/{ref}')->controller([TestController::class, 'showCustom']);
		$routes->add('user_nullable', '/nullable/{id}')->controller([TestController::class, 'showNullable']);
		$routes->add('article_id', '/articles/{id}')->controller([TestController::class, 'showArticle']);
		$routes->add('article_ref', '/articles/by-ref/{ref}')->controller([TestController::class, 'showArticleByRef']);
		$routes->add('user_plain', '/plain/{id}')->controller([TestController::class, 'showPlain']);
	}
}
