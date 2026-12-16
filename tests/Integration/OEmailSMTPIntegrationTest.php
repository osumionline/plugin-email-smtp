<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Integration;

use RuntimeException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\LocalSmtpServer;
use Osumi\OsumiFramework\Core\OConfig;
use Osumi\OsumiFramework\Core\OCore;

final class OEmailSMTPIntegrationTest extends TestCase {
	private bool $had_core = false;
	private mixed $previous_core = null;

	private ?LocalSmtpServer $server = null;
	private ?string $base_dir = null;

	protected function setUp(): void {
		parent::setUp();

		$this->had_core = array_key_exists(
			'core',
			$GLOBALS
		);

		$this->previous_core = $GLOBALS['core'] ?? null;
	}

	protected function tearDown(): void {
		try {
			try {
				$this->server?->stop();
			} finally {
				$this->server = null;
				$this->removeApplicationDirectory();
			}
		} finally {
			if ($this->had_core) {
				$GLOBALS['core'] = $this->previous_core;
			} else {
				unset($GLOBALS['core']);
			}

			parent::tearDown();
		}
	}

	/**
	 * Remove the temporary OFW application directory.
	 */
	private function removeApplicationDirectory(): void {
		if ($this->base_dir === null) {
			return;
		}

		$files = [
			'src/Config/Config.json',
			'ofw/logs/smtp-test.log',
			'fixture.txt'
		];

		foreach ($files as $file) {
			$path = $this->base_dir . $file;

			if (is_file($path)) {
				unlink($path);
			}
		}

		$directories = [
			'src/Config',
			'src',
			'ofw/logs',
			'ofw',
			''
		];

		foreach ($directories as $directory) {
			$path = $this->base_dir . $directory;

			if (is_dir($path)) {
				rmdir($path);
			}
		}

		$this->base_dir = null;
	}

	/**
	 * Create an email instance connected to the local
	 * SMTP integration fixture.
	 */
	private function createEmail(
		string $mode = 'accept',
		string $log_level = 'ERROR',
		?int $timeout = null,
		?int $timelimit = null
	): OEmailSMTP {
		$this->server = new LocalSmtpServer($mode);

		$this->base_dir = sys_get_temp_dir() .
			DIRECTORY_SEPARATOR .
			'ofw-smtp-app-' .
			bin2hex(random_bytes(12)) .
			DIRECTORY_SEPARATOR;

		$config_dir = $this->base_dir . 'src/Config/';

		if (!mkdir($config_dir, 0700, true)) {
			throw new RuntimeException(
				'Unable to create OFW configuration directory.'
			);
		}

		$config_data = [
			'name' => 'SMTP integration tests',
			'lang' => 'es',
			'mailing_from' => 'sender@example.invalid',
			'log_level' => $log_level,
			'log' => [
				'name' => 'smtp-test',
				'max_file_size' => 1,
				'max_num_files' => 3
			],
			'plugins' => [
				'email_smtp' => [
					'host' => '127.0.0.1',
					'port' => $this->server->getPort(),
					'secure' => '',
					'user' => 'test-user',
					'pass' => 'test-password',
					'from_name' => 'Example sender'
				]
			]
		];

		if ($mode === 'accept-no-auth') {
			$config_data['plugins']['email_smtp']['auth'] = false;

			unset(
				$config_data['plugins']['email_smtp']['user'],
				$config_data['plugins']['email_smtp']['pass']
			);
		}

		if ($timeout !== null) {
			$config_data['plugins']['email_smtp']['timeout'] =
				$timeout;
		}

		if ($timelimit !== null) {
			$config_data['plugins']['email_smtp']['timelimit'] =
				$timelimit;
		}

		$config_json = json_encode(
			$config_data,
			JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT
		);

		if (
			file_put_contents(
				$config_dir . 'Config.json',
				$config_json
			) === false
		) {
			throw new RuntimeException(
				'Unable to write OFW configuration file.'
			);
		}

		$core = new OCore();
		$core->config = new OConfig($this->base_dir);

		$GLOBALS['core'] = $core;

		$email = new OEmailSMTP();

		$email->addRecipient(
			'recipient@example.invalid'
		);

		$email->setSubject('Integration test');
		$email->setMessage(
			'<p>SMTP integration test message.</p>'
		);

		return $email;
	}

	public function testSendThroughLocalSmtpServer(): void {
		$email = $this->createEmail();

		$email->setCC('copy@example.invalid');
		$email->setBCC('hidden@example.invalid');

		$result = $email->send();

		self::assertSame('ok', $result['status']);
		self::assertSame('', $result['mens']);

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			[],
			$email->getResultError()
		);

		self::assertNotNull($this->server);

		$captured = $this->server->getCapturedMessage();

		self::assertNotNull($captured);

		self::assertSame(
			'sender@example.invalid',
			$captured['sender']
		);

		self::assertSame(
			[
				'recipient@example.invalid',
				'copy@example.invalid',
				'hidden@example.invalid'
			],
			$captured['recipients']
		);

		self::assertStringContainsString(
			'Subject: Integration test',
			$captured['message']
		);

		self::assertStringContainsString(
			'SMTP integration test message.',
			$captured['message']
		);

		self::assertStringContainsString(
			'copy@example.invalid',
			$captured['message']
		);

		self::assertDoesNotMatchRegularExpression(
			'/^Bcc:/mi',
			$captured['message']
		);

		self::assertStringNotContainsString(
			'hidden@example.invalid',
			$captured['message']
		);

		self::assertFalse(
			$this->server->wasAuthenticationRejected()
		);
	}

	public function testSendHandlesAuthenticationFailure(): void {
		$email = $this->createEmail('reject-auth');

		$result = $email->send();

		self::assertSame(
			'error',
			$result['status']
		);

		self::assertNotSame(
			'',
			$result['mens']
		);

		self::assertSame(
			[],
			$email->getResultOk()
		);

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertNotNull($this->server);

		self::assertTrue(
			$this->server->wasAuthenticationRejected()
		);

		self::assertNull(
			$this->server->getCapturedMessage()
		);

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$result['code']
		);

		self::assertSame(
			'Error al enviar email.',
			$result['mens']
		);

		self::assertNotNull($this->base_dir);

		$log_path = $this->base_dir .
			'ofw/logs/smtp-test.log';

		self::assertFileExists($log_path);

		$content = file_get_contents($log_path);

		self::assertIsString($content);

		self::assertStringContainsString(
			'[ERROR]',
			$content
		);

		self::assertStringContainsString(
			'code=ERROR_SENDING',
			$content
		);

		self::assertStringNotContainsString(
			'[DEBUG]',
			$content
		);

		self::assertStringNotContainsString(
			'recipient@example.invalid',
			$content
		);

		self::assertStringNotContainsString(
			'test-user',
			$content
		);

		self::assertStringNotContainsString(
			'test-password',
			$content
		);

		self::assertStringNotContainsString(
			'Authentication rejected',
			$content
		);
	}

	/**
	 * @return array<string, array{string, bool, bool}>
	 */
	public static function logLevelProvider(): array {
		return [
			'all' => ['ALL', true, true],
			'debug' => ['DEBUG', true, true],
			'info' => ['INFO', false, true],
			'error' => ['ERROR', false, false]
		];
	}

	#[DataProvider('logLevelProvider')]
	public function testSendIntegratesWithFrameworkLogger(
		string $level,
		bool $expect_debug,
		bool $expect_info
	): void {
		$email = $this->createEmail(
			'accept',
			$level
		);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

		self::assertNotNull($this->server);

		self::assertNotNull(
			$this->server->getCapturedMessage()
		);

		self::assertNotNull($this->base_dir);

		$log_path = $this->base_dir .
			'ofw/logs/smtp-test.log';

		if (!$expect_debug && !$expect_info) {
			self::assertFileDoesNotExist($log_path);

			return;
		}

		self::assertFileExists($log_path);

		$content = file_get_contents($log_path);

		self::assertIsString($content);

		self::assertSame(
			$expect_debug,
			str_contains($content, '[DEBUG]')
		);

		self::assertSame(
			$expect_info,
			str_contains($content, '[INFO]')
		);

		self::assertStringNotContainsString(
			'[ERROR]',
			$content
		);

		self::assertStringContainsString(
			'code=OK',
			$content
		);

		self::assertStringNotContainsString(
			'recipient@example.invalid',
			$content
		);

		self::assertStringNotContainsString(
			'sender@example.invalid',
			$content
		);
	}

	public function testSendThroughUnauthenticatedSmtpServer(): void {
		$email = $this->createEmail(
			'accept-no-auth'
		);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

		self::assertNotNull($this->server);

		$captured = $this->server->getCapturedMessage();

		self::assertNotNull($captured);

		self::assertSame(
			'sender@example.invalid',
			$captured['sender']
		);

		self::assertSame(
			['recipient@example.invalid'],
			$captured['recipients']
		);

		self::assertStringContainsString(
			'From: Example sender <sender@example.invalid>',
			$captured['message']
		);

		self::assertFalse(
			$this->server->wasAuthenticationRejected()
		);
	}

	public function testSendPlainTextMessage(): void {
		$email = $this->createEmail();

		$email->setIsHtml(false);

		$message = '<b>Kaixo</b> &amp; café';

		$email->setMessage($message);
		$email->setAltMessage('Unused alternative.');

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

		self::assertNotNull($this->server);

		$captured = $this->server->getCapturedMessage();

		self::assertNotNull($captured);

		$mime = $captured['message'];

		self::assertMatchesRegularExpression(
			'/Content-Type: text\/plain;\s*charset="?UTF-8"?/i',
			$mime
		);

		self::assertStringContainsString(
			$message,
			$mime
		);

		self::assertStringNotContainsString(
			'Content-Type: text/html',
			$mime
		);

		self::assertStringNotContainsString(
			'multipart/alternative',
			$mime
		);

		self::assertStringNotContainsString(
			'Unused alternative.',
			$mime
		);
	}

	public function testSendHtmlMessageWithAttachment(): void {
		$email = $this->createEmail();

		self::assertNotNull($this->base_dir);

		$attachment_content = "SMTP attachment fixture.\n";

		$attachment_path = $this->base_dir .
			'fixture.txt';

		self::assertSame(
			strlen($attachment_content),
			file_put_contents(
				$attachment_path,
				$attachment_content
			)
		);

		$email->setIsHtml(true);

		$email->setMessage(
			'<p>HTML content with attachment.</p>'
		);

		$email->setAltMessage(
			'Custom plain text alternative.'
		);

		$email->addAttachment(
			$attachment_path
		);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

		self::assertNotNull($this->server);

		$captured = $this->server->getCapturedMessage();

		self::assertNotNull($captured);

		$mime = $captured['message'];

		self::assertStringContainsString(
			'Content-Type: multipart/mixed',
			$mime
		);

		self::assertStringContainsString(
			'Content-Type: multipart/alternative',
			$mime
		);

		self::assertStringContainsString(
			'Content-Type: text/html',
			$mime
		);

		self::assertStringContainsString(
			'Content-Type: text/plain',
			$mime
		);

		self::assertStringContainsString(
			'<p>HTML content with attachment.</p>',
			$mime
		);

		self::assertStringContainsString(
			'Custom plain text alternative.',
			$mime
		);

		self::assertMatchesRegularExpression(
			'/Content-Disposition: attachment;\s*filename="?fixture\.txt"?/i',
			$mime
		);

		self::assertStringContainsString(
			base64_encode($attachment_content),
			$mime
		);

		self::assertStringNotContainsString(
			$attachment_path,
			$mime
		);
	}

	public function testSendSucceedsWithDelayedGreeting(): void {
		$email = $this->createEmail(
			mode: 'delay-greeting',
			timeout: 3,
			timelimit: 3
		);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

		self::assertNotNull($this->server);

		self::assertTrue(
			$this->server->wasGreetingDelayed()
		);

		self::assertNotNull(
			$this->server->getCapturedMessage()
		);

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			[],
			$email->getResultError()
		);
	}

	public function testSendFailsWhenGreetingExceedsTimelimit(): void {
		$email = $this->createEmail(
			mode: 'stall-greeting',
			timeout: 4,
			timelimit: 1
		);

		global $core;

		$smtp_data = $core->config->getPluginConfig(
			'email_smtp'
		);

		self::assertIsArray($smtp_data);

		self::assertSame(
			4,
			$smtp_data['timeout'] ?? null
		);

		self::assertSame(
			1,
			$smtp_data['timelimit'] ?? null
		);

		$started_at = hrtime(true);

		$result = $email->send();

		$elapsed_seconds =
			(hrtime(true) - $started_at) / 1_000_000_000;

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'Error al enviar email.',
				'code' => OEmailSMTP::ERROR_SENDING
			],
			$result
		);

		self::assertNotNull($this->server);

		self::assertTrue(
			$this->server->wasGreetingDelayed()
		);

		self::assertNull(
			$this->server->getCapturedMessage()
		);

		self::assertSame(
			[],
			$email->getResultOk()
		);

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertGreaterThanOrEqual(
			0.7,
			$elapsed_seconds
		);

		self::assertLessThan(
			6.5,
			$elapsed_seconds
		);
	}

	/**
	 * @return array<string, array{
	 *     string,
	 *     string|null,
	 *     list<string>
	 * }>
	 */
	public static function recipientRejectionProvider(): array {
		return [
			'copy-rejected' => [
				'recipient@example.invalid',
				'rejected@example.invalid',
				['recipient@example.invalid']
			],
			'primary-rejected' => [
				'rejected@example.invalid',
				'copy@example.invalid',
				['copy@example.invalid']
			],
			'all-rejected' => [
				'rejected@example.invalid',
				null,
				[]
			]
		];
	}

	#[DataProvider('recipientRejectionProvider')]
	public function testSendHandlesSmtpRecipientRejection(
		string $recipient,
		?string $cc,
		array $expected_accepted
	): void {
		$email = $this->createEmail(
			'reject-recipient'
		);

		$email->setRecipients([$recipient]);
		$email->setCC($cc);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'Error al enviar email.',
				'code' => OEmailSMTP::ERROR_SENDING
			],
			$result
		);

		self::assertSame(
			[],
			$email->getResultOk()
		);

		self::assertSame(
			[$recipient],
			$email->getResultError()
		);

		self::assertNotNull($this->server);

		self::assertTrue(
			$this->server->wasRecipientRejected()
		);

		$captured = $this->server->getCapturedMessage();

		if ($expected_accepted === []) {
			self::assertNull($captured);
			return;
		}

		self::assertNotNull($captured);

		self::assertSame(
			$expected_accepted,
			$captured['recipients']
		);

		self::assertStringContainsString(
			'SMTP integration test message.',
			$captured['message']
		);
	}
}
