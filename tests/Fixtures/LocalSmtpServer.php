<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Fixtures;

use RuntimeException;
use Throwable;

/**
 * Manages an isolated SMTP fixture process.
 */
final class LocalSmtpServer {
	private string $directory;
	private int $port;

	/** @var resource|null */
	private mixed $process = null;

	public function __construct(
		string $mode = 'accept'
	) {
		if (
			!in_array(
				$mode,
				[
					'accept',
					'reject-auth',
					'accept-no-auth',
					'delay-greeting',
					'stall-greeting',
					'reject-recipient'
				],
				true
			)
		) {
			throw new RuntimeException(
				'Invalid SMTP fixture mode.'
			);
		}

		$this->directory = sys_get_temp_dir() .
			DIRECTORY_SEPARATOR .
			'ofw-smtp-' .
			bin2hex(random_bytes(12));

		if (!mkdir($this->directory, 0700)) {
			throw new RuntimeException(
				'Unable to create fixture directory.'
			);
		}

		try {
			$this->start($mode);
		} catch (Throwable $exception) {
			$this->stop();

			throw $exception;
		}
	}

	/**
	 * Check whether the SMTP fixture rejected a recipient.
	 *
	 * @return bool
	 */
	public function wasRecipientRejected(): bool {
		return is_file(
			$this->directory . '/recipient-rejected'
		);
	}

	private function start(string $mode): void {
		$command = [
			PHP_BINARY,
			__DIR__ . '/smtp-server.php',
			$this->directory,
			$mode
		];

		$descriptors = [
			0 => ['pipe', 'r'],
			1 => [
				'file',
				$this->directory . '/server.log',
				'a'
			],
			2 => ['redirect', 1]
		];

		$process = proc_open(
			$command,
			$descriptors,
			$pipes
		);

		if (!is_resource($process)) {
			throw new RuntimeException(
				'Unable to start SMTP fixture process.'
			);
		}

		$this->process = $process;

		fclose($pipes[0]);

		$ready_file = $this->directory . '/ready';
		$deadline = hrtime(true) + 5_000_000_000;

		while (hrtime(true) < $deadline) {
			clearstatcache(true, $ready_file);

			if (is_file($ready_file)) {
				$content = file_get_contents(
					$ready_file
				);

				if (
					$content === false ||
					!ctype_digit(trim($content))
				) {
					throw new RuntimeException(
						'Invalid SMTP fixture port.'
					);
				}

				$port = (int) trim($content);

				if ($port < 1 || $port > 65535) {
					throw new RuntimeException(
						'SMTP fixture port out of range.'
					);
				}

				$this->port = $port;

				return;
			}

			$status = proc_get_status($process);

			if (!$status['running']) {
				throw new RuntimeException(
					'SMTP fixture exited unexpectedly.'
				);
			}

			usleep(10_000);
		}

		throw new RuntimeException(
			'SMTP fixture startup timeout.'
		);
	}

	public function getPort(): int {
		return $this->port;
	}

	/**
	 * @return array{
	 *     sender: string,
	 *     recipients: list<string>,
	 *     message: string
	 * }|null
	 */
	public function getCapturedMessage(): ?array {
		$path = $this->directory . '/message.json';

		if (!is_file($path)) {
			return null;
		}

		$content = file_get_contents($path);

		if ($content === false) {
			throw new RuntimeException(
				'Unable to read captured message.'
			);
		}

		$result = json_decode(
			$content,
			true,
			512,
			JSON_THROW_ON_ERROR
		);

		if (
			!is_array($result) ||
			!is_string($result['sender'] ?? null) ||
			!is_array($result['recipients'] ?? null) ||
			!is_string($result['message'] ?? null)
		) {
			throw new RuntimeException(
				'Invalid captured message.'
			);
		}

		return $result;
	}

	public function wasAuthenticationRejected(): bool {
		return is_file(
			$this->directory . '/auth-rejected'
		);
	}

	/**
	 * Check whether the delayed greeting scenario
	 * was reached by the SMTP fixture.
	 *
	 * @return bool
	 */
	public function wasGreetingDelayed(): bool {
		return is_file(
			$this->directory . '/greeting-delayed'
		);
	}

	public function stop(): void {
		if (is_resource($this->process)) {
			$status = proc_get_status(
				$this->process
			);

			if ($status['running']) {
				proc_terminate($this->process);
			}

			proc_close($this->process);

			$this->process = null;
		}

		$files = [
			'ready',
			'ready.tmp',
			'message.json',
			'auth-rejected',
			'server.log',
			'greeting-delayed',
			'recipient-rejected',
		];

		foreach ($files as $file) {
			$path = $this->directory . '/' . $file;

			if (is_file($path)) {
				unlink($path);
			}
		}

		if (is_dir($this->directory)) {
			rmdir($this->directory);
		}
	}
}
