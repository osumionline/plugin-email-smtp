<?php declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Unit;

use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use PHPUnit\Framework\TestCase;

final class OEmailSMTPTest extends TestCase {
	private bool $had_core = false;
	private mixed $previous_core = null;
	private OEmailSMTP $email;

	protected function setUp(): void {
		parent::setUp();

		$this->had_core = array_key_exists(
			'core',
			$GLOBALS
		);

		$this->previous_core = $GLOBALS['core'] ?? null;

		$config = new class {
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
					'port' => 1,
					'secure' => '',
					'user' => 'test-user',
					'pass' => 'test-password'
				];
			}
		};

		$GLOBALS['core'] = (object) [
			'config' => $config
		];

		$this->email = new OEmailSMTP();
	}

	protected function tearDown(): void {
		if ($this->had_core) {
			$GLOBALS['core'] = $this->previous_core;
		}
		else {
			unset($GLOBALS['core']);
		}

		parent::tearDown();
	}

	public function testDefaultValues(): void {
		self::assertSame(
			[],
			$this->email->getRecipients()
		);

		self::assertNull($this->email->getCC());
		self::assertNull($this->email->getBCC());
		self::assertSame('', $this->email->getSubject());
		self::assertSame('', $this->email->getMessage());
		self::assertTrue($this->email->getIsHtml());
		self::assertSame('', $this->email->getFrom());
		self::assertNull($this->email->getFromName());
		self::assertSame([], $this->email->getAttachments());
		self::assertSame([], $this->email->getResultOk());
		self::assertSame([], $this->email->getResultError());
	}

	public function testRecipientsCanBeManaged(): void {
		$this->email->setRecipients([
			'first@example.invalid'
		]);

		$this->email->addRecipient(
			'second@example.invalid'
		);

		self::assertSame(
			[
				'first@example.invalid',
				'second@example.invalid'
			],
			$this->email->getRecipients()
		);

		$this->email->setRecipients([]);

		self::assertSame(
			[],
			$this->email->getRecipients()
		);
	}

	public function testCopyRecipientsCanBeManaged(): void {
		$this->email->setCC('copy@example.invalid');
		$this->email->setBCC('hidden@example.invalid');

		self::assertSame(
			'copy@example.invalid',
			$this->email->getCC()
		);

		self::assertSame(
			'hidden@example.invalid',
			$this->email->getBCC()
		);
	}

	public function testMessagePropertiesCanBeManaged(): void {
		$this->email->setSubject('Test subject');
		$this->email->setMessage('<p>Test message</p>');

		self::assertSame(
			'Test subject',
			$this->email->getSubject()
		);

		self::assertSame(
			'<p>Test message</p>',
			$this->email->getMessage()
		);

		self::assertTrue($this->email->getIsHtml());

		$this->email->setIsHtml(false);
		$this->email->setMessage('Plain text message');

		self::assertFalse($this->email->getIsHtml());

		self::assertSame(
			'Plain text message',
			$this->email->getMessage()
		);
	}

	public function testSenderCanBeManaged(): void {
		$this->email->setFrom(
			'sender@example.invalid',
			'Example sender'
		);

		self::assertSame(
			'sender@example.invalid',
			$this->email->getFrom()
		);

		self::assertSame(
			'Example sender',
			$this->email->getFromName()
		);

		$this->email->setFrom(
			'other@example.invalid'
		);

		self::assertSame(
			'other@example.invalid',
			$this->email->getFrom()
		);

		self::assertSame(
			'Example sender',
			$this->email->getFromName()
		);

		$this->email->setFromName('New sender name');

		self::assertSame(
			'New sender name',
			$this->email->getFromName()
		);
	}

	public function testAttachmentsCanBeManaged(): void {
		$this->email->setAttachments([
			'first.txt'
		]);

		$this->email->addAttachment('second.txt');

		self::assertSame(
			['first.txt', 'second.txt'],
			$this->email->getAttachments()
		);

		$this->email->setAttachments([]);

		self::assertSame(
			[],
			$this->email->getAttachments()
		);
	}

	public function testResultListsCanBeManaged(): void {
		$this->email->setResultOk([
			'first@example.invalid'
		]);

		$this->email->addResultOk(
			'second@example.invalid'
		);

		$this->email->setResultError([
			'third@example.invalid'
		]);

		$this->email->addResultError(
			'fourth@example.invalid'
		);

		self::assertSame(
			[
				'first@example.invalid',
				'second@example.invalid'
			],
			$this->email->getResultOk()
		);

		self::assertSame(
			[
				'third@example.invalid',
				'fourth@example.invalid'
			],
			$this->email->getResultError()
		);
	}

	public function testSendWithoutRecipientsReturnsError(): void {
		$result = $this->email->send();

		self::assertSame('error', $result['status']);
		self::assertIsString($result['mens']);
		self::assertNotSame('', $result['mens']);

		self::assertSame(
			[],
			$this->email->getResultOk()
		);

		self::assertSame(
			[],
			$this->email->getResultError()
		);
	}
}