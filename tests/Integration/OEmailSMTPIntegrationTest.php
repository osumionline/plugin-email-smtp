<?php declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Integration;

use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\LocalSmtpServer;
use PHPUnit\Framework\TestCase;

final class OEmailSMTPIntegrationTest extends TestCase {
	private bool $had_core = false;
	private mixed $previous_core = null;

	private ?LocalSmtpServer $server = null;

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
			$this->server?->stop();
			$this->server = null;
		}
		finally {
			if ($this->had_core) {
				$GLOBALS['core'] = $this->previous_core;
			}
			else {
				unset($GLOBALS['core']);
			}

			parent::tearDown();
		}
	}

	private function createEmail(
		string $mode = 'accept'
	): OEmailSMTP {
		$this->server = new LocalSmtpServer($mode);

		$config = new class($this->server->getPort()) {
			public function __construct(
				private readonly int $port
			) {}

			public function getLog(string $key): string {
				return 'ERROR';
			}

			public function getLang(): string {
				return 'es';
			}

			/**
			 * @return array<string, string|int>|null
			 */
			public function getPluginConfig(
				string $plugin
			): ?array {
				if ($plugin !== 'email_smtp') {
					return null;
				}

				return [
					'host' => '127.0.0.1',
					'port' => $this->port,
					'secure' => '',
					'user' => 'test-user',
					'pass' => 'test-password'
				];
			}
		};

		$GLOBALS['core'] = (object) [
			'config' => $config
		];

		$email = new OEmailSMTP();

		$email->setFrom(
			'sender@example.invalid',
			'Example sender'
		);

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
	}
}