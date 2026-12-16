<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Unit;

use RuntimeException;
use PHPMailer\PHPMailer\Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\CapturingMailer;
use Osumi\OsumiFramework\Plugins\Tests\Fixtures\TestableEmailSMTP;
use Osumi\OsumiFramework\Core\OConfig;
use Osumi\OsumiFramework\Core\OCore;

final class OEmailSMTPTest extends TestCase {
	private bool $had_core = false;
	private mixed $previous_core = null;
	private OEmailSMTP $email;
	private ?string $base_dir = null;

	protected function setUp(): void {
		parent::setUp();

		$this->had_core = array_key_exists(
			'core',
			$GLOBALS
		);

		$this->previous_core = $GLOBALS['core'] ?? null;

		$this->base_dir = sys_get_temp_dir() .
			DIRECTORY_SEPARATOR .
			'ofw-smtp-unit-' .
			bin2hex(random_bytes(12)) .
			DIRECTORY_SEPARATOR;

		if (!mkdir($this->base_dir, 0700)) {
			throw new RuntimeException(
				'Unable to create unit test directory.'
			);
		}

		$this->configureCore('es');

		$this->email = new TestableEmailSMTP();
	}

	/**
	 * Configure an isolated OFW environment for unit tests.
	 *
	 * @param string $language Application language.
	 * @return void
	 */
	private function configureCore(
		string $language
	): void {
		if ($this->base_dir === null) {
			throw new RuntimeException(
				'Unit test directory is not available.'
			);
		}

		$config = new OConfig($this->base_dir);

		$config->setLang($language);
		$config->setLog('level', 'ERROR');
		$config->setLog('name', 'smtp-unit');

		$config->setPluginConfig(
			'email_smtp',
			[
				'host' => '127.0.0.1',
				'port' => 1,
				'secure' => '',
				'user' => 'test-user',
				'pass' => 'test-password'
			]
		);

		$core = new OCore();
		$core->config = $config;

		$GLOBALS['core'] = $core;
	}

	protected function tearDown(): void {
		try {
			$this->removeUnitTestDirectory();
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
	 * Remove files created by the unit test environment.
	 */
	private function removeUnitTestDirectory(): void {
		if ($this->base_dir === null) {
			return;
		}

		$log_path = $this->base_dir .
			'ofw/logs/smtp-unit.log';

		if (is_file($log_path)) {
			unlink($log_path);
		}

		$directories = [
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

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$result
		);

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

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$result['code']
		);

		self::assertSame(
			'Error al enviar email.',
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

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$result['code']
		);

		self::assertSame(
			'Error sending the email.',
			$result['mens']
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

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$result['code']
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
				'mens' => $expected_message,
				'code' => OEmailSMTP::NO_RECIPIENTS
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

	public function testSendResetsResultsBetweenCalls(): void {
		$first_mailer = new CapturingMailer();

		$second_mailer = new CapturingMailer(
			false
		);

		$third_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$first_mailer,
			$second_mailer,
			$third_mailer
		);

		$email->setFrom('sender@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$email->setRecipients([
			'first@example.invalid',
			'second@example.invalid'
		]);

		$first_result = $email->send();

		self::assertSame(
			'error',
			$first_result['status']
		);

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$first_result['code']
		);

		self::assertSame(
			['first@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			['second@example.invalid'],
			$email->getResultError()
		);

		$email->setRecipients([
			'third@example.invalid'
		]);

		$second_result = $email->send();

		self::assertSame(
			[
				'status' => 'ok',
				'mens' => '',
				'code' => null
			],
			$second_result
		);

		self::assertSame(
			['third@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			[],
			$email->getResultError()
		);

		$email->setRecipients([]);

		$third_result = $email->send();

		self::assertSame(
			OEmailSMTP::NO_RECIPIENTS,
			$third_result['code']
		);

		self::assertSame(
			[],
			$email->getResultOk()
		);

		self::assertSame(
			[],
			$email->getResultError()
		);

		self::assertSame(
			1,
			$first_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$second_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$third_mailer->getTransportCalls()
		);
	}

	public function testSendDoesNotExposeSensitiveData(): void {
		$exception_message =
			'Transport failure: ' .
			'smtp.private.invalid ' .
			'test-user test-password ' .
			'recipient@example.invalid ' .
			'/private/fixture.txt ' .
			'private-body-token';

		$mailer = new CapturingMailer(
			true,
			new Exception($exception_message)
		);

		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setCC('copy@example.invalid');
		$email->setBCC('hidden@example.invalid');
		$email->setSubject('Private subject');
		$email->setMessage('<p>private-body-token</p>');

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
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertNotNull($this->base_dir);

		$log_path = $this->base_dir .
			'ofw/logs/smtp-unit.log';

		self::assertFileExists($log_path);

		$log_content = file_get_contents($log_path);

		self::assertIsString($log_content);

		self::assertStringContainsString(
			'[ERROR]',
			$log_content
		);

		self::assertStringContainsString(
			'code=ERROR_SENDING',
			$log_content
		);

		$public_content = json_encode(
			$result,
			JSON_THROW_ON_ERROR
		) . "\n" . $log_content;

		$sensitive_values = [
			'smtp.private.invalid',
			'test-user',
			'test-password',
			'sender@example.invalid',
			'recipient@example.invalid',
			'copy@example.invalid',
			'hidden@example.invalid',
			'/private/fixture.txt',
			'Private subject',
			'private-body-token',
			'Transport failure:'
		];

		foreach ($sensitive_values as $value) {
			self::assertStringNotContainsString(
				$value,
				$public_content
			);
		}

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}
}
