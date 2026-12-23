<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

use Symfony\Component\HttpFoundation\Response;
use Zepekegno\ObfuscateIdBundle\Tests\Integration\Entity\Article;
use Zepekegno\ObfuscateIdBundle\ValueResolver\Attribute\ObfuscateId;

final class TestController
{
	public function showId(#[ObfuscateId] int $id): Response
	{
		return new Response('id=' . $id);
	}

	public function showEntity(#[ObfuscateId] FakeUser $user): Response
	{
		return new Response('user=' . $user->name);
	}

	public function showCustom(#[ObfuscateId(identifierField: 'uid', routeParam: 'ref')] FakeUser $user): Response
	{
		return new Response('custom=' . $user->name);
	}

	public function showArticle(#[ObfuscateId] Article $article): Response
	{
		return new Response('article=' . $article->title);
	}

	public function showArticleByRef(#[ObfuscateId(identifierField: 'ref', routeParam: 'ref')] Article $article): Response
	{
		return new Response('article-ref=' . $article->title);
	}

	public function showNullable(#[ObfuscateId] ?int $id): Response
	{
		return new Response('nullable=' . var_export($id, true));
	}

	public function showPlain(string $id): Response
	{
		return new Response('plain=' . $id);
	}
}
