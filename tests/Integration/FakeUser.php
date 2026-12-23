<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration;

final class FakeUser
{
	public function __construct(public int $id, public string $name)
	{
	}
}
