<?php

namespace Zepekegno\ObfuscateIdBundle\Twig\Extension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class ObfuscateExtension extends AbstractExtension
{
	/**
	 * Declares the Twig filters.
	 */
	public function getFilters(): array
	{
		return [
			new TwigFilter('obfuscate', [ObfuscateRuntime::class, 'obfuscate']),
			new TwigFilter('deobfuscate', [ObfuscateRuntime::class, 'deobfuscate']),
		];
	}

}
