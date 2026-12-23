<?php

namespace Zepekegno\ObfuscateIdBundle\Service;

use Random\RandomException;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;

final class ObfuscateService implements ObfuscateIdInterface
{
	private const CIPHER = 'aes-256-ctr';
	private const TAG_LENGTH = 16;
	private const PAYLOAD_LENGTH = 8;

	/**
	 * @param string|null $secretKey  Secret used to derive the encryption key. When null, a key is
	 *                                generated once and persisted in $storageDir.
	 * @param string|null $storageDir Directory where the generated key is persisted. Defaults to
	 *                                a directory in the system temp dir (standalone usage only); the
	 *                                bundle injects "%kernel.project_dir%/var/obfuscate".
	 */
	public function __construct(
		private readonly ?string $secretKey = null,
		private readonly ?string $storageDir = null,
	)
	{
	}

	/**
	 * Returns the storage directory, creating it with restrictive permissions (0700) if needed.
	 */
	private function getStorageDir(): string
	{
		$dir = $this->storageDir ?? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'obfuscate-id-bundle';

		if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
			throw new \RuntimeException(sprintf('Failed to create directory: "%s"', $dir));
		}

		return $dir;
	}

	/**
	 * Writes a file with 0600 permissions.
	 */
	private function writeSecretFile(string $path, string $content): void
	{
		if (file_put_contents($path, $content, LOCK_EX) === false) {
			throw new \RuntimeException(sprintf('Failed to write "%s"', $path));
		}
		chmod($path, 0600);
	}

	/**
	 * Gets the encryption key.
	 *
	 * @return string The SHA-256 hashed encryption key in binary format
	 * @throws RandomException If key generation fails
	 *
	 * If no custom key was provided in constructor, this will:
	 * 1. Check for existing key in the storage directory
	 * 2. Generate and store a new key if none exists
	 * 3. Return the hashed key
	 */
	public function getSecretKey(): string
	{
		$secretKey = $this->secretKey ?? $this->loadOrGenerateKey();
		return hash('sha256', $secretKey, true);
	}


	/**
	 * Obfuscates a non-negative integer ID into an authenticated hexadecimal token.
	 *
	 * Token layout (24 bytes, 48 hex chars): tag (16 bytes) || ciphertext (8 bytes).
	 * - tag        = HMAC-SHA256(macKey, id) truncated to 16 bytes; it doubles as the
	 *                (synthetic) IV and as the authentication tag (SIV-like construction).
	 * - ciphertext = AES-256-CTR(encKey, iv = tag, id as 64-bit big-endian).
	 *
	 * The output is deterministic (same ID => same token, stable URLs) but cannot be
	 * forged or tampered with without the secret.
	 *
	 * @throws \InvalidArgumentException If the ID is negative
	 * @throws \RuntimeException If encryption fails
	 */
	public function obfuscate(int $value): string
	{
		if ($value < 0) {
			throw new \InvalidArgumentException('Only non-negative IDs can be obfuscated.');
		}

		[$encKey, $macKey] = $this->deriveKeys();
		$plain = pack('J', $value);
		$tag = $this->computeTag($macKey, $plain);
		$cipher = openssl_encrypt($plain, self::CIPHER, $encKey, OPENSSL_RAW_DATA, $tag);
		if ($cipher === false) {
			throw new \RuntimeException('Failed to encrypt the ID.');
		}

		return bin2hex($tag . $cipher);
	}

	/**
	 * Deobfuscates a token back to the original ID.
	 *
	 * @return int|null The original ID, or null if the token is malformed, altered,
	 *                  or was produced with another secret.
	 */
	public function deobfuscate(string $value): ?int
	{
		if (!$this->isObfuscated($value)) {
			return null;
		}

		$raw = hex2bin($value);
		$tag = substr($raw, 0, self::TAG_LENGTH);
		$cipher = substr($raw, self::TAG_LENGTH);

		[$encKey, $macKey] = $this->deriveKeys();
		$plain = openssl_decrypt($cipher, self::CIPHER, $encKey, OPENSSL_RAW_DATA, $tag);
		if ($plain === false || strlen($plain) !== self::PAYLOAD_LENGTH) {
			return null;
		}

		if (!hash_equals($this->computeTag($macKey, $plain), $tag)) {
			return null;
		}

		$id = unpack('J', $plain)[1];

		return $id >= 0 ? $id : null;
	}

	/**
	 * Checks that a string has the exact shape of a token (hexadecimal, fixed length).
	 * It does not verify authenticity: use deobfuscate() for that.
	 */
	public function isObfuscated(string $value): bool
	{
		return strlen($value) === (self::TAG_LENGTH + self::PAYLOAD_LENGTH) * 2 && ctype_xdigit($value);
	}

	/**
	 * @return array{0: string, 1: string} [encryption key, MAC key], 32 bytes each
	 */
	private function deriveKeys(): array
	{
		$master = $this->getSecretKey();

		return [
			hash_hkdf('sha256', $master, 32, 'obfuscate-id/enc'),
			hash_hkdf('sha256', $master, 32, 'obfuscate-id/mac'),
		];
	}

	private function computeTag(string $macKey, string $plain): string
	{
		return substr(hash_hmac('sha256', $plain, $macKey, true), 0, self::TAG_LENGTH);
	}

	/**
	 * Loads or generates an encryption key.
	 *
	 * @return string The encryption key
	 * @throws RandomException If key generation fails
	 * @throws \RuntimeException If directory creation fails
	 *
	 * The key is stored in obfuscate_key.txt inside the storage directory and persists between requests.
	 */
	private function loadOrGenerateKey(): string
	{
		$keyFile = $this->getStorageDir() . DIRECTORY_SEPARATOR . 'obfuscate_key.txt';

		if (is_file($keyFile)) {
			return trim((string)file_get_contents($keyFile));
		}
		$generatedKey = bin2hex(random_bytes(16));
		$this->writeSecretFile($keyFile, $generatedKey);
		return $generatedKey;
	}
}
