<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Integration\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'article')]
class Article
{
	#[ORM\Id]
	#[ORM\GeneratedValue]
	#[ORM\Column(type: 'integer')]
	public ?int $id = null;

	public function __construct(
		#[ORM\Column(type: 'string')]
		public string $title,
		#[ORM\Column(type: 'integer', unique: true)]
		public int $ref,
	)
	{
	}
}
