<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;
use Zepekegno\ObfuscateIdBundle\Tests\Integration\Entity\Article;

/**
 * Same kernel, but with a real Doctrine ORM on an in-memory SQLite database.
 */
class DoctrineIntegrationTest extends TestCase
{
	private string $varDir;
	private TestKernel $kernel;
	private EntityManagerInterface $em;

	protected function setUp(): void
	{
		if (!extension_loaded('pdo_sqlite')) {
			$this->markTestSkipped('The pdo_sqlite extension is required.');
		}

		$this->varDir = sys_get_temp_dir() . '/obfuscate-doctrine-' . bin2hex(random_bytes(4));
		$this->kernel = new TestKernel($this->varDir, null, true);
		$this->kernel->boot();

		$this->em = $this->kernel->getContainer()->get('test.em');
		(new SchemaTool($this->em))->createSchema([$this->em->getClassMetadata(Article::class)]);
	}

	protected function tearDown(): void
	{
		if (isset($this->kernel)) {
			$this->kernel->shutdown();
			(new Filesystem())->remove($this->varDir);
		}
	}

	private function persist(string $title, int $ref): Article
	{
		$article = new Article($title, $ref);
		$this->em->persist($article);
		$this->em->flush();
		$this->em->clear();

		return $article;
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

	public function testEntityIsLoadedFromDatabaseByPrimaryKey(): void
	{
		$article = $this->persist('Hello', 100);
		$response = $this->get('/articles/' . $this->token($article->id));

		$this->assertSame(200, $response->getStatusCode());
		$this->assertSame('article=Hello', $response->getContent());
	}

	public function testEntityIsLoadedByCustomIdentifierField(): void
	{
		$this->persist('First', 111);
		$this->persist('Second', 222);
		$response = $this->get('/articles/by-ref/' . $this->token(222));

		$this->assertSame('article-ref=Second', $response->getContent());
	}

	public function testMissingRowGives404(): void
	{
		$this->persist('Only', 1);

		$this->assertSame(404, $this->get('/articles/' . $this->token(9999))->getStatusCode());
	}

	public function testRawDatabaseIdDoesNotResolve(): void
	{
		$article = $this->persist('Hidden', 5);

		$this->assertSame(404, $this->get('/articles/' . $article->id)->getStatusCode());
	}
}
