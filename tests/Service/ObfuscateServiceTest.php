<?php

namespace Zepekegno\ObfuscateIdBundle\Tests\Service;

use PHPUnit\Framework\TestCase;
use Random\RandomException;
use Zepekegno\ObfuscateIdBundle\Service\ObfuscateService;

class ObfuscateServiceTest extends TestCase
{

	private ObfuscateService $obfuscateService;

	private string $storageDir;

	protected function setUp(): void
	{
		$this->storageDir = sys_get_temp_dir() . '/obfuscate-test-' . bin2hex(random_bytes(4));
		$this->obfuscateService = new ObfuscateService(null, $this->storageDir);
	}

	protected function tearDown(): void
	{
		foreach (glob($this->storageDir . '/*') ?: [] as $file) {
			unlink($file);
		}
		if (is_dir($this->storageDir)) {
			rmdir($this->storageDir);
		}
	}

	public function testKeyIsStoredInConfiguredDirWithRestrictedPermissions(): void
	{
		$this->obfuscateService->obfuscate(1);

		$this->assertSame('0700', substr(sprintf('%o', fileperms($this->storageDir)), -4));
		foreach (['obfuscate_key.txt'] as $file) {
			$this->assertFileExists($this->storageDir . '/' . $file);
			$this->assertSame('0600', substr(sprintf('%o', fileperms($this->storageDir . '/' . $file)), -4));
		}
	}

	public function testGeneratedKeyPersistsAcrossInstances(): void
	{
		$token = $this->obfuscateService->obfuscate(42);
		$other = new ObfuscateService(null, $this->storageDir);

		$this->assertSame(42, $other->deobfuscate($token));
	}

	public function testConfiguredKeyDoesNotWriteKeyFile(): void
	{
		$service = new ObfuscateService('my-secret', $this->storageDir);
		$service->obfuscate(1);

		$this->assertFileDoesNotExist($this->storageDir . '/obfuscate_key.txt');
	}


	/**
	 * @throws RandomException
	 */
	public function testObfuscateAndDeobfuscate(): void
	{
		$originalId = 12345;

		// Test that the obfuscate method works
		$obfuscatedId = $this->obfuscateService->obfuscate($originalId);
		$this->assertNotEmpty($obfuscatedId, 'Obfuscation should return a non-empty string.');

		// Test that the deobfuscate method works and returns the original ID
		$deobfuscatedId = $this->obfuscateService->deobfuscate($obfuscatedId);
		$this->assertSame($originalId, $deobfuscatedId, 'Deobfuscation should return the original ID.');
	}

	public function testInvalidHexStringReturnsNull(): void
	{
		// Test that an invalid hex string returns null
		$invalidHexString = 'invalidhexstring';
		$this->assertNull($this->obfuscateService->deobfuscate($invalidHexString), 'Invalid hex string should return null.');
	}


	public function testObfuscateIsDeterministic(): void
	{
		$id = '123';

		$obfuscated1 = $this->obfuscateService->obfuscate($id);
		$obfuscated2 = $this->obfuscateService->obfuscate($id);

		$this->assertEquals($obfuscated1, $obfuscated2, 'L\'obfuscation doit être identique pour le même ID');
	}

	public function testTokenHasFixedShape(): void
	{
		$token = $this->obfuscateService->obfuscate(1);

		$this->assertSame(48, strlen($token));
		$this->assertTrue($this->obfuscateService->isObfuscated($token));
	}

	public function testRoundTripOnBoundaryValues(): void
	{
		foreach ([0, 1, 255, 65536, 2147483647, PHP_INT_MAX] as $id) {
			$this->assertSame($id, $this->obfuscateService->deobfuscate($this->obfuscateService->obfuscate($id)));
		}
	}

	public function testDistinctIdsGiveDistinctTokens(): void
	{
		$this->assertNotSame($this->obfuscateService->obfuscate(1), $this->obfuscateService->obfuscate(2));
	}

	public function testNegativeIdIsRejected(): void
	{
		$this->expectException(\InvalidArgumentException::class);
		$this->obfuscateService->obfuscate(-1);
	}

	public function testTamperedTokenIsRejected(): void
	{
		$token = $this->obfuscateService->obfuscate(42);

		for ($i = 0; $i < strlen($token); $i++) {
			$tampered = $token;
			$tampered[$i] = $tampered[$i] === '0' ? '1' : '0';
			$this->assertNull($this->obfuscateService->deobfuscate($tampered), "Flipped char $i must be rejected.");
		}
	}

	public function testTruncatedOrExtendedTokenIsRejected(): void
	{
		$token = $this->obfuscateService->obfuscate(42);

		$this->assertNull($this->obfuscateService->deobfuscate(substr($token, 0, -2)));
		$this->assertNull($this->obfuscateService->deobfuscate($token . '00'));
		$this->assertNull($this->obfuscateService->deobfuscate(''));
	}

	public function testPlainNumbersAndShortHexAreNotTokens(): void
	{
		foreach (['10', '12345', 'deadbeef', '0'] as $value) {
			$this->assertFalse($this->obfuscateService->isObfuscated($value));
			$this->assertNull($this->obfuscateService->deobfuscate($value));
		}
	}

	public function testTokenFromAnotherSecretIsRejected(): void
	{
		$a = new ObfuscateService('secret-a', $this->storageDir);
		$b = new ObfuscateService('secret-b', $this->storageDir);

		$this->assertNull($b->deobfuscate($a->obfuscate(42)));
		$this->assertSame(42, $a->deobfuscate($a->obfuscate(42)));
	}
}
