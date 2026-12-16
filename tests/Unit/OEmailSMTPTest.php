<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Unit;

use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use PHPUnit\Framework\TestCase;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\CapturingMailer;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\TestableEmailSMTP;
use PHPMailer\PHPMailer\Exception;
use PHPUnit\Framework\Attributes\DataProvider;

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

		$this->configureCore('es');

		$this->email = new OEmailSMTP();
	}

	/**
	 * Configure a lightweight OFW fixture.
	 *
	 * @param string $language Application language.
	 * @return void
	 */
	private function configureCore(
		string $language
	): void {
		$config = new class($language) {
			public function __construct(
				private readonly string $language
			) {
			}

			public function getLog(string $key): string {
				return 'ERROR';
			}

			public function getLang(): string {
				return $this->language;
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
	}

	protected function tearDown(): void {
		if ($this->had_core) {
			$GLOBALS['core'] = $this->previous_core;
		} else {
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

	public function testSendConfiguresMailerCorrectly(): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom(
			'sender@example.invalid',
			'Example sender'
		);

		$email->addRecipient('recipient@example.invalid');
		$email->setCC('copy@example.invalid');
		$email->setBCC('hidden@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);
		self::assertSame('', $result['mens']);

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame([], $email->getResultError());

		self::assertSame('smtp', $mailer->Mailer);
		self::assertSame('127.0.0.1', $mailer->Host);
		self::assertSame(1, $mailer->Port);
		self::assertSame('', $mailer->SMTPSecure);
		self::assertTrue($mailer->SMTPAuth);
		self::assertSame('test-user', $mailer->Username);
		self::assertSame('test-password', $mailer->Password);
		self::assertSame('UTF-8', $mailer->CharSet);

		self::assertSame(
			'sender@example.invalid',
			$mailer->From
		);

		self::assertSame(
			'Example sender',
			$mailer->FromName
		);

		self::assertSame(
			[['recipient@example.invalid', '']],
			$mailer->getToAddresses()
		);

		self::assertSame(
			[['copy@example.invalid', '']],
			$mailer->getCcAddresses()
		);

		self::assertSame(
			[['hidden@example.invalid', '']],
			$mailer->getBccAddresses()
		);

		self::assertSame(
			'Test subject',
			$mailer->Subject
		);

		self::assertStringContainsString(
			'<p>Test message</p>',
			$mailer->Body
		);

		self::assertStringContainsString(
			'Subject: Test subject',
			$mailer->getSentMIMEMessage()
		);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	public function testSendCreatesSeparateMessages(): void {
		$first_mailer = new CapturingMailer();
		$second_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$first_mailer,
			$second_mailer
		);

		$email->setFrom('sender@example.invalid');

		$email->setRecipients([
			'first@example.invalid',
			'second@example.invalid'
		]);

		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertSame(
			[
				'first@example.invalid',
				'second@example.invalid'
			],
			$email->getResultOk()
		);

		self::assertSame([], $email->getResultError());

		self::assertSame(
			[['first@example.invalid', '']],
			$first_mailer->getToAddresses()
		);

		self::assertSame(
			[['second@example.invalid', '']],
			$second_mailer->getToAddresses()
		);

		self::assertSame(
			1,
			$first_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$second_mailer->getTransportCalls()
		);
	}

	public function testSendHandlesTransportFailure(): void {
		$mailer = new CapturingMailer(false);
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('error', $result['status']);
		self::assertNotSame('', $result['mens']);

		self::assertSame([], $email->getResultOk());

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);

		self::assertStringStartsWith(
			'Error al enviar email',
			$result['mens']
		);
	}

	public function testSendExceptionUsesEnglishLanguage(): void {
		$this->configureCore('en-GB');

		$mailer = new CapturingMailer(
			true,
			new Exception('Simulated transport failure.')
		);

		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame(
			'error',
			$result['status']
		);

		self::assertStringStartsWith(
			'Error sending the email',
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

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	public function testSendContinuesAfterTransportException(): void {
		$failed_mailer = new CapturingMailer(
			true,
			new Exception('Simulated transport failure.')
		);

		$successful_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$failed_mailer,
			$successful_mailer
		);

		$email->setFrom('sender@example.invalid');

		$email->setRecipients([
			'first@example.invalid',
			'second@example.invalid'
		]);

		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('error', $result['status']);
		self::assertNotSame('', $result['mens']);

		self::assertSame(
			['second@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			['first@example.invalid'],
			$email->getResultError()
		);

		self::assertSame(
			1,
			$failed_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$successful_mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function languageProvider(): array {
		return [
			'spanish' => [
				'es',
				'¡No hay destinatarios!'
			],
			'spanish-region' => [
				'es-ES',
				'¡No hay destinatarios!'
			],
			'spanish-uppercase-underscore' => [
				' ES_es ',
				'¡No hay destinatarios!'
			],
			'english' => [
				'en',
				'There are no recipients!'
			],
			'english-region' => [
				'en-GB',
				'There are no recipients!'
			],
			'english-uppercase-underscore' => [
				'EN_us',
				'There are no recipients!'
			],
			'unsupported-basque' => [
				'eu',
				'There are no recipients!'
			],
			'unsupported-french' => [
				'fr-FR',
				'There are no recipients!'
			],
			'empty-language' => [
				'',
				'There are no recipients!'
			]
		];
	}

	#[DataProvider('languageProvider')]
	public function testSendWithoutRecipientsUsesConfiguredLanguage(
		string $language,
		string $expected_message
	): void {
		$this->configureCore($language);

		$email = new TestableEmailSMTP();

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => $expected_message
			],
			$result
		);

		self::assertSame(
			[],
			$email->getResultOk()
		);

		self::assertSame(
			[],
			$email->getResultError()
		);
	}
}
