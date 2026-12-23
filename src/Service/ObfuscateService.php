<?php

namespace Zepekegno\ObfuscateIdBundle\Service;

use Random\RandomException;
use Zepekegno\ObfuscateIdBundle\Contract\ObfuscateIdInterface;

final class ObfuscateService implements ObfuscateIdInterface
{
	private const CIPHER = 'aes-256-cbc';

	/**
	 * @param string|null $secretKey  Secret used to derive the encryption key. When null, a key is
	 *                                generated once and persisted in $storageDir.
	 * @param string|null $storageDir Directory where the generated key/IV are persisted. Defaults to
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
	 * Writes a file atomically-ish with 0600 permissions.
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
	 * Obfuscates a numeric ID into an encrypted hexadecimal string.
	 *
	 * @param int $value The numeric ID to obfuscate
	 * @return string Hexadecimal representation of the encrypted ID
	 * @throws RandomException If IV generation fails
	 * @throws \RuntimeException If encryption fails
	 *
	 * The encryption process:
	 * 1. Generates or loads an initialization vector (IV)
	 * 2. Encrypts the ID using AES-256-CBC
	 * 3. Returns the result as a hexadecimal string
	 */
	public function obfuscate(int $value): string
	{
		$iv = $this->loadOrGenerateIV();
		$encrypted = openssl_encrypt((string)$value, self::CIPHER, $this->getSecretKey(), 0, $iv);
		if ($encrypted === false) {
			throw new \RuntimeException('Failed to encrypt the ID.');
		}

		return bin2hex($encrypted);
	}

	/**
	 * Deobfuscates an encrypted hexadecimal string back to the original numeric ID.
	 *
	 * @param string $value The hexadecimal string to deobfuscate
	 * @return int|null The original numeric ID, or null if:
	 *                  - The input is not a valid obfuscated string
	 *                  - Decryption fails
	 *
	 * The decryption process attempts two methods:
	 * 1. Standard decryption with current IV
	 * 2. Legacy decryption (for values encrypted with older versions)
	 * @throws RandomException
	 */
	public function deobfuscate(string $value): ?int
	{
		if (!$this->isObfuscated($value)) {
			return null;
		}

		$encryptedData = hex2bin($value);
		$iv = $this->loadOrGenerateIV();
		$decrypted = openssl_decrypt($encryptedData, self::CIPHER, $this->getSecretKey(), 0, $iv);
		if ($decrypted !== false) {
			return (int)$decrypted;
		}

		$ivLength = openssl_cipher_iv_length(self::CIPHER);
		$iv = substr($encryptedData, 0, $ivLength);
		$encryptedPayload = substr($encryptedData, $ivLength);
		$key = $this->secretKey ?? $this->loadOrGenerateKey();
		$decryptedOld = openssl_decrypt($encryptedPayload, self::CIPHER, $key, 0, $iv);
		if ($decryptedOld !== false) {
			return (int)$decryptedOld;
		}
		return null;
	}

	/**
	 * Checks if a string is a valid obfuscated ID.
	 *
	 * @param string $value The string to validate
	 * @return bool True if the string is a valid hexadecimal representation
	 *              of encrypted data, false otherwise
	 */
	public function isObfuscated(string $value): bool
	{
		if (!ctype_xdigit($value) || strlen($value) % 2 !== 0) {
			return false;
		}
		$data = hex2bin($value);
		return $data !== false;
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

	/**
	 * Loads or generates an initialization vector (IV) for encryption.
	 *
	 * @return string The IV (16 bytes)
	 * @throws \RuntimeException|RandomException If directory creation or file writing fails
	 *
	 * The IV is stored in obfuscate_iv.bin inside the storage directory and persists between requests.
	 */
	private function loadOrGenerateIV(): string
	{
		$ivFile = $this->getStorageDir() . DIRECTORY_SEPARATOR . 'obfuscate_iv.bin';

		// Return existing IV if found
		if (is_file($ivFile) && is_readable($ivFile)) {
			return file_get_contents($ivFile) ?: '';
		}

		// Generate a new IV (exact 16 bytes)
		$generatedIV = random_bytes(16); // No bin2hex()

		$this->writeSecretFile($ivFile, $generatedIV);

		return $generatedIV;
	}


}
