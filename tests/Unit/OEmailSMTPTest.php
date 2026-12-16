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

	private const array SMTP_CONFIG = [
		'host' => '127.0.0.1',
		'port' => 1,
		'secure' => '',
		'user' => 'test-user',
		'pass' => 'test-password'
	];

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
	 * @param array<string, mixed>|null $smtp_data SMTP configuration.
	 * @param string $mailing_from Framework default sender.
	 *
	 * @return void
	 */
	private function configureCore(
		string $language,
		?array $smtp_data = self::SMTP_CONFIG,
		string $mailing_from = ''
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
		$config->setMailingFrom($mailing_from);

		if ($smtp_data !== null) {
			$config->setPluginConfig(
				'email_smtp',
				$smtp_data
			);
		}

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
		self::assertNull(
			$this->email->getAltMessage()
		);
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

		$this->email->setCC(null);
		$this->email->setBCC(null);

		self::assertNull($this->email->getCC());
		self::assertNull($this->email->getBCC());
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
		$this->email->setCC('copy@example.invalid');
		$this->email->setBCC('hidden@example.invalid');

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
		$email->setCC('copy@example.invalid');
		$email->setBCC('hidden@example.invalid');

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

		foreach ([$first_mailer, $second_mailer] as $mailer) {
			self::assertSame(
				[['copy@example.invalid', '']],
				$mailer->getCcAddresses()
			);

			self::assertSame(
				[['hidden@example.invalid', '']],
				$mailer->getBccAddresses()
			);

			self::assertDoesNotMatchRegularExpression(
				'/^Bcc:/mi',
				$mailer->getSentMIMEMessage()
			);

			self::assertStringNotContainsString(
				'hidden@example.invalid',
				$mailer->getSentMIMEMessage()
			);
		}

		self::assertStringNotContainsString(
			'second@example.invalid',
			$first_mailer->getSentMIMEMessage()
		);

		self::assertStringNotContainsString(
			'first@example.invalid',
			$second_mailer->getSentMIMEMessage()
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

	/**
	 * @return array<string, array{array<string, mixed>|null}>
	 */
	public static function invalidConfigProvider(): array {
		$cases = [
			'missing-config' => [
				null
			],
			'empty-config' => [
				[]
			],
			'missing-host' => [
				array_diff_key(
					self::SMTP_CONFIG,
					['host' => true]
				)
			],
			'empty-host' => [
				array_replace(
					self::SMTP_CONFIG,
					['host' => '   ']
				)
			],
			'host-with-line-break' => [
				array_replace(
					self::SMTP_CONFIG,
					['host' => "localhost\r\n"]
				)
			],
			'invalid-host-type' => [
				array_replace(
					self::SMTP_CONFIG,
					['host' => []]
				)
			],
			'string-port' => [
				array_replace(
					self::SMTP_CONFIG,
					['port' => '587']
				)
			],
			'port-too-low' => [
				array_replace(
					self::SMTP_CONFIG,
					['port' => 0]
				)
			],
			'port-too-high' => [
				array_replace(
					self::SMTP_CONFIG,
					['port' => 65536]
				)
			],
			'missing-secure' => [
				array_diff_key(
					self::SMTP_CONFIG,
					['secure' => true]
				)
			],
			'unknown-secure' => [
				array_replace(
					self::SMTP_CONFIG,
					['secure' => 'unknown']
				)
			],
			'string-auth' => [
				array_replace(
					self::SMTP_CONFIG,
					['auth' => 'true']
				)
			],
			'null-auth' => [
				array_replace(
					self::SMTP_CONFIG,
					['auth' => null]
				)
			],
			'missing-username' => [
				array_diff_key(
					self::SMTP_CONFIG,
					['user' => true]
				)
			],
			'empty-password' => [
				array_replace(
					self::SMTP_CONFIG,
					['pass' => '']
				)
			],
			'null-password' => [
				array_replace(
					self::SMTP_CONFIG,
					['pass' => null]
				)
			],
			'invalid-from-type' => [
				array_replace(
					self::SMTP_CONFIG,
					['from' => 123]
				)
			],
			'invalid-from-name-type' => [
				array_replace(
					self::SMTP_CONFIG,
					['from_name' => []]
				)
			]
		];

		$invalid_values = [
			'zero' => 0,
			'negative' => -1,
			'above-maximum' => 3601,
			'string' => '10',
			'null' => null,
			'float' => 1.5
		];

		foreach (['timeout', 'timelimit'] as $field) {
			foreach ($invalid_values as $name => $value) {
				$cases[$field . '-' . $name] = [
					array_replace(
						self::SMTP_CONFIG,
						[$field => $value]
					)
				];
			}
		}

		return $cases;
	}

	#[DataProvider('invalidConfigProvider')]
	public function testSendRejectsInvalidConfiguration(
		?array $smtp_data
	): void {
		$this->configureCore(
			'es',
			$smtp_data
		);

		$email = new TestableEmailSMTP();

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$email->setResultOk([
			'previous-success@example.invalid'
		]);

		$email->setResultError([
			'previous-error@example.invalid'
		]);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'La configuración SMTP no es válida.',
				'code' => OEmailSMTP::INVALID_CONFIGURATION
			],
			$result
		);

		self::assertSame([], $email->getResultOk());
		self::assertSame([], $email->getResultError());
	}

	/**
	 * @return array<string, array{
	 *     array<string, mixed>,
	 *     string,
	 *     string|null,
	 *     string|null,
	 *     string,
	 *     string
	 * }>
	 */
	public static function senderProvider(): array {
		return [
			'framework-default' => [
				[],
				'framework@example.invalid',
				null,
				null,
				'framework@example.invalid',
				''
			],
			'plugin-overrides-framework' => [
				[
					'from' => 'plugin@example.invalid',
					'from_name' => 'Plugin sender'
				],
				'framework@example.invalid',
				null,
				null,
				'plugin@example.invalid',
				'Plugin sender'
			],
			'explicit-address-preserves-name' => [
				[
					'from' => 'plugin@example.invalid',
					'from_name' => 'Plugin sender'
				],
				'framework@example.invalid',
				'explicit@example.invalid',
				null,
				'explicit@example.invalid',
				'Plugin sender'
			],
			'explicit-address-and-name' => [
				[
					'from' => 'plugin@example.invalid',
					'from_name' => 'Plugin sender'
				],
				'framework@example.invalid',
				'explicit@example.invalid',
				'Explicit sender',
				'explicit@example.invalid',
				'Explicit sender'
			]
		];
	}

	#[DataProvider('senderProvider')]
	public function testSenderPrecedence(
		array $overrides,
		string $mailing_from,
		?string $explicit_from,
		?string $explicit_name,
		string $expected_from,
		string $expected_name
	): void {
		$this->configureCore(
			'es',
			array_replace(
				self::SMTP_CONFIG,
				$overrides
			),
			$mailing_from
		);

		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		if ($explicit_from !== null) {
			$email->setFrom(
				$explicit_from,
				$explicit_name
			);
		}

		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		self::assertSame(
			$expected_from,
			$email->getFrom()
		);

		$result = $email->send();

		self::assertSame('ok', $result['status']);
		self::assertSame(null, $result['code']);

		self::assertSame(
			$expected_from,
			$mailer->From
		);

		self::assertSame(
			$expected_name,
			$mailer->FromName
		);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{
	 *     array<string, mixed>,
	 *     string,
	 *     string|null
	 * }>
	 */
	public static function invalidSenderProvider(): array {
		return [
			'no-default-sender' => [
				[],
				'',
				null
			],
			'invalid-framework-sender' => [
				[],
				'invalid-address',
				null
			],
			'invalid-plugin-sender' => [
				['from' => 'invalid-address'],
				'framework@example.invalid',
				null
			],
			'empty-plugin-sender' => [
				['from' => ''],
				'framework@example.invalid',
				null
			],
			'invalid-explicit-sender' => [
				['from' => 'plugin@example.invalid'],
				'framework@example.invalid',
				'invalid-address'
			],
			'empty-explicit-sender' => [
				['from' => 'plugin@example.invalid'],
				'framework@example.invalid',
				''
			]
		];
	}

	#[DataProvider('invalidSenderProvider')]
	public function testSendRejectsInvalidSender(
		array $overrides,
		string $mailing_from,
		?string $explicit_from
	): void {
		$this->configureCore(
			'es',
			array_replace(
				self::SMTP_CONFIG,
				$overrides
			),
			$mailing_from
		);

		$email = new TestableEmailSMTP();

		if ($explicit_from !== null) {
			$email->setFrom($explicit_from);
		}

		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'El remitente no es válido.',
				'code' => OEmailSMTP::INVALID_SENDER
			],
			$result
		);

		self::assertSame([], $email->getResultOk());
		self::assertSame([], $email->getResultError());
	}

	public function testSenderNameCanBeOverridden(): void {
		$this->configureCore(
			'es',
			array_replace(
				self::SMTP_CONFIG,
				[
					'from' => 'plugin@example.invalid',
					'from_name' => 'Default name'
				]
			)
		);

		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFromName('Custom name');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertSame(
			'plugin@example.invalid',
			$mailer->From
		);

		self::assertSame(
			'Custom name',
			$mailer->FromName
		);
	}

	public function testSendSupportsDisabledAuthentication(): void {
		$this->configureCore(
			'es',
			[
				'host' => '127.0.0.1',
				'port' => 1,
				'secure' => '',
				'auth' => false
			],
			'sender@example.invalid'
		);

		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Test subject');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertFalse($mailer->SMTPAuth);
		self::assertSame('', $mailer->Username);
		self::assertSame('', $mailer->Password);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{
	 *     bool,
	 *     string|null,
	 *     string,
	 *     string
	 * }>
	 */
	public static function messageFormatProvider(): array {
		return [
			'html-automatic-alternative' => [
				true,
				null,
				'Kaixo & café',
				'multipart/alternative'
			],
			'html-custom-alternative' => [
				true,
				'Custom plain text alternative.',
				'Custom plain text alternative.',
				'multipart/alternative'
			],
			'html-empty-alternative' => [
				true,
				'',
				'Kaixo & café',
				'multipart/alternative'
			],
			'plain-text' => [
				false,
				null,
				'',
				'text/plain'
			],
			'plain-text-ignores-alternative' => [
				false,
				'Unused alternative.',
				'',
				'text/plain'
			],
			'html-zero-alternative' => [
				true,
				'0',
				"0\r\n",
				'multipart/alternative'
			],
		];
	}

	#[DataProvider('messageFormatProvider')]
	public function testSendConfiguresMessageFormat(
		bool $is_html,
		?string $alt_message,
		string $expected_alt,
		string $expected_mime_type
	): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$message = '<p>Kaixo &amp; café</p>';

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Message format test');

		$email->setIsHtml($is_html);
		$email->setMessage($message);
		$email->setAltMessage($alt_message);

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
			$is_html,
			$email->getIsHtml()
		);

		self::assertSame(
			$alt_message,
			$email->getAltMessage()
		);

		self::assertSame(
			'UTF-8',
			$mailer->CharSet
		);

		self::assertSame(
			$message,
			$mailer->Body
		);

		self::assertSame(
			$expected_alt,
			$mailer->AltBody
		);

		$mime = $mailer->getSentMIMEMessage();

		if ($alt_message === '0') {
			self::assertStringContainsString(
				"\r\n\r\n0\r\n",
				$mime
			);
		}

		self::assertStringContainsString(
			'Content-Type: ' . $expected_mime_type,
			$mime
		);

		if ($is_html) {
			self::assertStringContainsString(
				'Content-Type: text/html',
				$mime
			);

			self::assertStringContainsString(
				'Content-Type: text/plain',
				$mime
			);
		} else {
			self::assertStringNotContainsString(
				'Content-Type: text/html',
				$mime
			);

			self::assertStringNotContainsString(
				'multipart/alternative',
				$mime
			);
		}

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	public function testSendCanSwitchMessageFormats(): void {
		$html_mailer = new CapturingMailer();
		$plain_mailer = new CapturingMailer();
		$second_html_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$html_mailer,
			$plain_mailer,
			$second_html_mailer
		);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Message format test');

		$email->setMessage('<p>First message</p>');
		$email->setAltMessage('Custom alternative.');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertSame(
			'Custom alternative.',
			$html_mailer->AltBody
		);

		$email->setIsHtml(false);
		$email->setMessage('<p>Second message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertSame(
			'<p>Second message</p>',
			$plain_mailer->Body
		);

		self::assertSame(
			'',
			$plain_mailer->AltBody
		);

		self::assertSame(
			'Custom alternative.',
			$email->getAltMessage()
		);

		$email->setIsHtml(true);
		$email->setAltMessage(null);
		$email->setMessage('<p>Third message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);

		self::assertSame(
			'Third message',
			$second_html_mailer->AltBody
		);

		self::assertSame(
			1,
			$html_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$plain_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$second_html_mailer->getTransportCalls()
		);
	}

	public function testSendHandlesMissingAttachment(): void {
		self::assertNotNull($this->base_dir);

		$missing_path = $this->base_dir .
			'missing-attachment.txt';

		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Attachment test');
		$email->setMessage('<p>Test message</p>');

		$email->addAttachment($missing_path);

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
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertSame(
			0,
			$mailer->getTransportCalls()
		);

		self::assertStringNotContainsString(
			$missing_path,
			$result['mens']
		);

		$log_path = $this->base_dir .
			'ofw/logs/smtp-unit.log';

		self::assertFileExists($log_path);

		$content = file_get_contents($log_path);

		self::assertIsString($content);

		self::assertStringNotContainsString(
			$missing_path,
			$content
		);
	}

	/**
	 * @return array<string, array{
	 *     array<string, int>,
	 *     int,
	 *     int
	 * }>
	 */
	public static function timeoutConfigProvider(): array {
		return [
			'defaults' => [
				[],
				30,
				30
			],
			'custom-timeout' => [
				['timeout' => 10],
				10,
				30
			],
			'custom-timelimit' => [
				['timelimit' => 15],
				30,
				15
			],
			'custom-both' => [
				[
					'timeout' => 1,
					'timelimit' => 5
				],
				1,
				5
			],
			'maximum-values' => [
				[
					'timeout' => 3600,
					'timelimit' => 3600
				],
				3600,
				3600
			]
		];
	}

	#[DataProvider('timeoutConfigProvider')]
	public function testSendConfiguresTimeouts(
		array $overrides,
		int $expected_timeout,
		int $expected_timelimit
	): void {
		$this->configureCore(
			'es',
			array_replace(
				self::SMTP_CONFIG,
				$overrides
			),
			'sender@example.invalid'
		);

		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Timeout configuration test');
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
			$expected_timeout,
			$mailer->Timeout
		);

		self::assertSame(
			$expected_timelimit,
			$mailer->getSMTPInstance()->Timelimit
		);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function invalidCollectionElementProvider(): array {
		return [
			'integer' => [123],
			'null' => [null],
			'array' => [['invalid']],
			'object' => [new \stdClass()]
		];
	}

	#[DataProvider('invalidCollectionElementProvider')]
	public function testSendRejectsInvalidRecipientTypes(
		mixed $invalid_recipient
	): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');

		$email->setRecipients([
			'valid@example.invalid',
			$invalid_recipient
		]);

		$email->setSubject('Recipient validation test');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'La lista de destinatarios no es válida.',
				'code' => OEmailSMTP::INVALID_RECIPIENTS
			],
			$result
		);

		self::assertSame([], $email->getResultOk());
		self::assertSame([], $email->getResultError());

		self::assertSame(
			0,
			$mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{
	 *     string|null,
	 *     string|null,
	 *     string|null,
	 *     string|null
	 * }>
	 */
	public static function copyCollisionProvider(): array {
		return [
			'primary-matches-cc' => [
				' RECIPIENT@example.invalid ',
				'hidden@example.invalid',
				null,
				'hidden@example.invalid'
			],
			'primary-matches-bcc' => [
				'copy@example.invalid',
				'recipient@example.invalid',
				'copy@example.invalid',
				null
			],
			'primary-matches-both' => [
				'recipient@example.invalid',
				'recipient@example.invalid',
				null,
				null
			],
			'cc-matches-bcc' => [
				'copy@example.invalid',
				'COPY@example.invalid',
				'copy@example.invalid',
				null
			]
		];
	}

	#[DataProvider('copyCollisionProvider')]
	public function testSendHandlesCopyRecipientCollisions(
		?string $cc,
		?string $bcc,
		?string $expected_cc,
		?string $expected_bcc
	): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setCC($cc);
		$email->setBCC($bcc);

		$email->setSubject('Recipient collision test');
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
			[['recipient@example.invalid', '']],
			$mailer->getToAddresses()
		);

		self::assertSame(
			$expected_cc === null
				? []
				: [[$expected_cc, '']],
			$mailer->getCcAddresses()
		);

		self::assertSame(
			$expected_bcc === null
				? []
				: [[$expected_bcc, '']],
			$mailer->getBccAddresses()
		);

		self::assertSame(
			1,
			$mailer->getTransportCalls()
		);
	}

	public function testSendPreservesRepeatedPrimaryRecipients(): void {
		$first_mailer = new CapturingMailer();
		$second_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$first_mailer,
			$second_mailer
		);

		$email->setFrom('sender@example.invalid');

		$email->setRecipients([
			'recipient@example.invalid',
			'recipient@example.invalid'
		]);

		$email->setSubject('Repeated recipient test');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame('ok', $result['status']);
		self::assertNull($result['code']);

		self::assertSame(
			[
				'recipient@example.invalid',
				'recipient@example.invalid'
			],
			$email->getResultOk()
		);

		self::assertSame([], $email->getResultError());

		self::assertSame(
			1,
			$first_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$second_mailer->getTransportCalls()
		);
	}

	public function testSendContinuesAfterInvalidPrimaryRecipient(): void {
		$first_mailer = new CapturingMailer();
		$second_mailer = new CapturingMailer();

		$email = new TestableEmailSMTP(
			$first_mailer,
			$second_mailer
		);

		$email->setFrom('sender@example.invalid');

		$email->setRecipients([
			'invalid-address',
			'valid@example.invalid'
		]);

		$email->setSubject('Recipient validation test');
		$email->setMessage('<p>Test message</p>');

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
			['valid@example.invalid'],
			$email->getResultOk()
		);

		self::assertSame(
			['invalid-address'],
			$email->getResultError()
		);

		self::assertSame(
			0,
			$first_mailer->getTransportCalls()
		);

		self::assertSame(
			1,
			$second_mailer->getTransportCalls()
		);
	}

	/**
	 * @return array<string, array{string|null, string|null}>
	 */
	public static function invalidCopyProvider(): array {
		return [
			'invalid-cc' => [
				'invalid-address',
				null
			],
			'invalid-bcc' => [
				null,
				'invalid-address'
			]
		];
	}

	#[DataProvider('invalidCopyProvider')]
	public function testSendRejectsInvalidCopyRecipient(
		?string $cc,
		?string $bcc
	): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');

		$email->setCC($cc);
		$email->setBCC($bcc);

		$email->setSubject('Invalid copy test');
		$email->setMessage('<p>Test message</p>');

		$result = $email->send();

		self::assertSame(
			OEmailSMTP::ERROR_SENDING,
			$result['code']
		);

		self::assertSame('error', $result['status']);
		self::assertSame([], $email->getResultOk());

		self::assertSame(
			['recipient@example.invalid'],
			$email->getResultError()
		);

		self::assertSame(
			0,
			$mailer->getTransportCalls()
		);
	}

	#[DataProvider('invalidCollectionElementProvider')]
	public function testSendRejectsInvalidAttachmentTypes(
		mixed $invalid_attachment
	): void {
		$mailer = new CapturingMailer();
		$email = new TestableEmailSMTP($mailer);

		$email->setFrom('sender@example.invalid');
		$email->addRecipient('recipient@example.invalid');
		$email->setSubject('Attachment validation test');
		$email->setMessage('<p>Test message</p>');

		$email->setAttachments([
			$invalid_attachment
		]);

		$result = $email->send();

		self::assertSame(
			[
				'status' => 'error',
				'mens' => 'La lista de archivos adjuntos no es válida.',
				'code' => OEmailSMTP::INVALID_ATTACHMENTS
			],
			$result
		);

		self::assertSame([], $email->getResultOk());
		self::assertSame([], $email->getResultError());

		self::assertSame(
			0,
			$mailer->getTransportCalls()
		);
	}
}
