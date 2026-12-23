<?php

namespace Zepekegno\ObfuscateIdBundle\Twig\Extension;

use Twig\Extension\RuntimeExtensionInterface;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;

final readonly class ObfuscateRuntime implements RuntimeExtensionInterface
{
	public function __construct(private ObfuscateIdInterface $obfuscateService)
	{
	}

	/**
	 * Filter "obfuscate": turns an identifier into an obfuscated token.
	 */
	public function obfuscate(int $value): string
	{
		return $this->obfuscateService->obfuscate($value);
	}

	/**
	 * Filter "deobfuscate": turns a token back into the identifier, or null if the token is invalid.
	 */
	public function deobfuscate(string $value): ?int
	{
		return $this->obfuscateService->deobfuscate($value);
	}
}
