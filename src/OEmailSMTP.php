<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins;

use Osumi\OsumiFramework\Log\OLog;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailerException;

/**
 * Utility class to send emails using SMTP
 */
class OEmailSMTP {
	private const string DEFAULT_LANGUAGE = 'en';

	private const int DEFAULT_SMTP_TIMEOUT = 30;
	private const int DEFAULT_SMTP_TIMELIMIT = 30;
	private const int MAX_SMTP_TIMEOUT = 3600;

	public const string NO_RECIPIENTS = 'NO_RECIPIENTS';
	public const string ERROR_SENDING = 'ERROR_SENDING';
	public const string INVALID_CONFIGURATION = 'INVALID_CONFIGURATION';
	public const string INVALID_SENDER = 'INVALID_SENDER';
	public const string INVALID_RECIPIENTS = 'INVALID_RECIPIENTS';
	public const string INVALID_ATTACHMENTS = 'INVALID_ATTACHMENTS';

	private const array ERRORS = [
		'es' => [
			self::NO_RECIPIENTS => '¡No hay destinatarios!',
			self::ERROR_SENDING => 'Error al enviar email.',
			self::INVALID_CONFIGURATION => 'La configuración SMTP no es válida.',
			self::INVALID_SENDER => 'El remitente no es válido.',
			self::INVALID_RECIPIENTS => 'La lista de destinatarios no es válida.',
			self::INVALID_ATTACHMENTS => 'La lista de archivos adjuntos no es válida.'
		],
		'en' => [
			self::NO_RECIPIENTS => 'There are no recipients!',
			self::ERROR_SENDING => 'Error sending the email.',
			self::INVALID_CONFIGURATION => 'The SMTP configuration is invalid.',
			self::INVALID_SENDER => 'The sender is invalid.',
			self::INVALID_RECIPIENTS => 'The recipient list is invalid.',
			self::INVALID_ATTACHMENTS => 'The attachment list is invalid.'
		]
	];

	private ?OLog $logger = null;
	private string $lang = self::DEFAULT_LANGUAGE;

	/** @var array<string, mixed>|null */
	private ?array $smtp_data = null;

	/** @var array<array-key, string> */
	private array $recipients = [];

	private ?string $cc = null;
	private ?string $bcc = null;
	private string $subject = '';
	private string $message = '';
	private ?string $alt_message = null;
	private bool $is_html = true;
	private string $from = '';
	private ?string $from_name = null;

	/** @var array<array-key, string> */
	private array $attachments = [];

	/** @var array<array-key, string> */
	private array $result_ok = [];

	/** @var array<array-key, string> */
	private array $result_error = [];

	/**
	 * Load SMTP configuration, application language
	 * and default sender information.
	 */
	public function __construct() {
		global $core;

		$this->lang = $this->normalizeLanguage(
			$core->config->getLang()
		);

		$this->smtp_data = $core->config->getPluginConfig(
			'email_smtp'
		);

		$data = $this->smtp_data ?? [];

		if (array_key_exists('from', $data)) {
			$this->from = is_string($data['from'])
				? $data['from']
				: '';
		} else {
			$this->from = $core->config->getMailingFrom();
		}

		$from_name = $data['from_name'] ?? null;

		$this->from_name = is_string($from_name)
			? $from_name
			: null;
	}

	/**
	 * Write a sanitized operational log entry.
	 *
	 * Logging failures must not alter the send result.
	 *
	 * @param string $level Log level.
	 * @param string $message Sanitized log message.
	 * @return void
	 */
	private function log(
		string $level,
		string $message
	): void {
		try {
			$this->logger ??= new OLog('OEmailSMTP');

			match ($level) {
				'DEBUG' => $this->logger->debug($message),
				'INFO' => $this->logger->info($message),
				'ERROR' => $this->logger->error($message)
			};
		} catch (\Throwable) {
			// Logging failures must not affect email sending.
		}
	}

	/**
	 * Set the primary email recipients.
	 *
	 * @param array<array-key, string> $r Recipient addresses.
	 * @return void
	 */
	public function setRecipients(array $r): void {
		$this->recipients = $r;
	}

	/**
	 * Get the primary email recipients.
	 *
	 * @return array<array-key, string> Recipient addresses.
	 */
	public function getRecipients(): array {
		return $this->recipients;
	}

	/**
	 * Add recipient to the list
	 *
	 * @param string $r New recipients email
	 *
	 * @return void
	 */
	public function addRecipient(string $r): void {
		$this->recipients[] = $r;
	}

	/**
	 * Set or clear the carbon copy recipient.
	 *
	 * @param string|null $cc Carbon copy recipient address.
	 * @return void
	 */
	public function setCC(?string $cc): void {
		$this->cc = $cc;
	}

	/**
	 * Get the carbon copy recipient.
	 *
	 * @return string|null Carbon copy recipient address.
	 */
	public function getCC(): ?string {
		return $this->cc;
	}

	/**
	 * Set or clear the blind carbon copy recipient.
	 *
	 * @param string|null $bcc Blind carbon copy recipient address.
	 * @return void
	 */
	public function setBCC(?string $bcc): void {
		$this->bcc = $bcc;
	}

	/**
	 * Get the blind carbon copy recipient.
	 *
	 * @return string|null Blind carbon copy recipient address.
	 */
	public function getBCC(): ?string {
		return $this->bcc;
	}

	/**
	 * Set emails subject
	 *
	 * @param string $s Emails subject
	 *
	 * @return void
	 */
	public function setSubject(string $s): void {
		$this->subject = $s;
	}

	/**
	 * Get emails subject
	 *
	 * @return string Emails subject
	 */
	public function getSubject(): string {
		return $this->subject;
	}

	/**
	 * Set emails message content (plain text or HTML)
	 *
	 * @param string $m Emails message content
	 *
	 * @return void
	 */
	public function setMessage(string $m): void {
		$this->message = $m;
	}

	/**
	 * Get emails message content
	 *
	 * @return string Emails message content
	 */
	public function getMessage(): string {
		return $this->message;
	}

	/**
	 * Set an optional plain text alternative for HTML emails.
	 *
	 * A null or empty value enables automatic generation
	 * by PHPMailer.
	 *
	 * @param string|null $message Plain text alternative.
	 * @return void
	 */
	public function setAltMessage(?string $message): void {
		$this->alt_message = $message;
	}

	/**
	 * Get the configured plain text alternative.
	 *
	 * @return string|null Plain text alternative.
	 */
	public function getAltMessage(): ?string {
		return $this->alt_message;
	}

	/**
	 * Set if the email content is plain text or HTML
	 *
	 * @param bool $ih Emails message content is HTML
	 *
	 * @return void
	 */
	public function setIsHtml(bool $ih): void {
		$this->is_html = $ih;
	}

	/**
	 * Get if the email content is HTML
	 *
	 * @return bool Emails content is HTML
	 */
	public function getIsHtml(): bool {
		return $this->is_html;
	}

	/**
	 * Set the sender address and optionally the sender name.
	 *
	 * A null name preserves the previously configured name.
	 *
	 * @param string $f Sender address.
	 * @param string|null $name Sender name.
	 * @return void
	 */
	public function setFrom(string $f, string | null $name = null): void {
		$this->from = $f;
		if (!is_null($name)) {
			$this->from_name = $name;
		}
	}

	/**
	 * Get emails sender address
	 *
	 * @return string Senders email address
	 */
	public function getFrom(): string {
		return $this->from;
	}

	/**
	 * Set senders full name
	 *
	 * @param string $n Senders full name
	 *
	 * @return void
	 */
	public function setFromName(string $n): void {
		$this->from_name = $n;
	}

	/**
	 * Get the sender name.
	 *
	 * @return string|null Sender name.
	 */
	public function getFromName(): ?string {
		return $this->from_name;
	}

	/**
	 * Set the paths of files to attach to the email.
	 *
	 * @param array<array-key, string> $a Attachment paths.
	 * @return void
	 */
	public function setAttachments(array $a): void {
		$this->attachments = $a;
	}

	/**
	 * Get the configured attachment paths.
	 *
	 * @return array<array-key, string> Attachment paths.
	 */
	public function getAttachments(): array {
		return $this->attachments;
	}

	/**
	 * Add a file path to the attachment collection.
	 *
	 * @param string $a Attachment path.
	 * @return void
	 */
	public function addAttachment(string $a): void {
		$this->attachments[] = $a;
	}

	/**
	 * Set the addresses associated with successful sends.
	 *
	 * @param array<array-key, string> $ro Recipient addresses.
	 * @return void
	 */
	public function setResultOk(array $ro): void {
		$this->result_ok = $ro;
	}

	/**
	 * Get the addresses associated with successful sends.
	 *
	 * A successful send does not guarantee final delivery
	 * to the recipient's mailbox.
	 *
	 * @return array<array-key, string> Recipient addresses.
	 */
	public function getResultOk(): array {
		return $this->result_ok;
	}

	/**
	 * Record a recipient associated with a successful send.
	 *
	 * @param string $ro Recipient address.
	 * @return void
	 */
	public function addResultOk(string $ro): void {
		$this->result_ok[] = $ro;
	}

	/**
	 * Set the addresses associated with failed sends.
	 *
	 * @param array<array-key, string> $re Recipient addresses.
	 * @return void
	 */
	public function setResultError(array $re): void {
		$this->result_error = $re;
	}

	/**
	 * Get the addresses associated with failed sends.
	 *
	 * A reported failure does not guarantee that the
	 * message was never accepted by the SMTP server.
	 *
	 * @return array<array-key, string> Recipient addresses.
	 */
	public function getResultError(): array {
		return $this->result_error;
	}

	/**
	 * Record a recipient associated with a failed send.
	 *
	 * @param string $re Recipient address.
	 * @return void
	 */
	public function addResultError(string $re): void {
		$this->result_error[] = $re;
	}

	/**
	 * Normalize the configured language to a supported
	 * primary language code.
	 *
	 * Unsupported languages fall back to English.
	 *
	 * @param string $language Application language code.
	 * @return string Supported language code.
	 */
	private function normalizeLanguage(
		string $language
	): string {
		$normalized = strtolower(trim($language));

		$normalized = str_replace(
			'_',
			'-',
			$normalized
		);

		$primary = explode('-', $normalized, 2)[0];

		return array_key_exists($primary, self::ERRORS)
			? $primary
			: self::DEFAULT_LANGUAGE;
	}

	/**
	 * Get a localized plugin error message.
	 *
	 * @param string $key Internal error message code.
	 * @return string Localized error message.
	 */
	private function getErrorMessage(string $key): string {
		return self::ERRORS[$this->lang][$key];
	}

	/**
	 * Validate and resolve the SMTP configuration.
	 *
	 * Transport-specific validation remains PHPMailer's
	 * responsibility.
	 *
	 * @return array{
	 *     host: string,
	 *     port: int,
	 *     secure: string,
	 *     auth: bool,
	 *     user: string,
	 *     pass: string,
	 *     timeout: int,
	 *     timelimit: int
	 * }|null
	 */
	private function getValidatedSmtpConfig(): ?array {
		$data = $this->smtp_data;

		if ($data === null) {
			return null;
		}

		$host = $data['host'] ?? null;
		$port = $data['port'] ?? null;
		$secure = $data['secure'] ?? null;

		$auth = array_key_exists('auth', $data)
			? $data['auth']
			: true;

		$user = array_key_exists('user', $data)
			? $data['user']
			: '';

		$pass = array_key_exists('pass', $data)
			? $data['pass']
			: '';

		$timeout = array_key_exists('timeout', $data)
			? $data['timeout']
			: self::DEFAULT_SMTP_TIMEOUT;

		$timelimit = array_key_exists('timelimit', $data)
			? $data['timelimit']
			: self::DEFAULT_SMTP_TIMELIMIT;

		if (
			!is_string($host) ||
			trim($host) === '' ||
			str_contains($host, "\r") ||
			str_contains($host, "\n") ||
			str_contains($host, "\0")
		) {
			return null;
		}

		if (
			!is_int($port) ||
			$port < 1 ||
			$port > 65535
		) {
			return null;
		}

		if (
			!is_string($secure) ||
			!in_array(
				$secure,
				[
					'',
					PHPMailer::ENCRYPTION_STARTTLS,
					PHPMailer::ENCRYPTION_SMTPS
				],
				true
			)
		) {
			return null;
		}

		if (!is_bool($auth)) {
			return null;
		}

		if (!is_string($user) || !is_string($pass)) {
			return null;
		}

		if (
			$auth &&
			(trim($user) === '' || $pass === '')
		) {
			return null;
		}

		if (
			array_key_exists('from', $data) &&
			!is_string($data['from'])
		) {
			return null;
		}

		if (
			array_key_exists('from_name', $data) &&
			$data['from_name'] !== null &&
			!is_string($data['from_name'])
		) {
			return null;
		}

		if (
			!is_int($timeout) ||
			$timeout < 1 ||
			$timeout > self::MAX_SMTP_TIMEOUT
		) {
			return null;
		}

		if (
			!is_int($timelimit) ||
			$timelimit < 1 ||
			$timelimit > self::MAX_SMTP_TIMEOUT
		) {
			return null;
		}

		return [
			'host' => $host,
			'port' => $port,
			'secure' => $secure,
			'auth' => $auth,
			'user' => $auth ? $user : '',
			'pass' => $auth ? $pass : '',
			'timeout' => $timeout,
			'timelimit' => $timelimit
		];
	}

	/**
	 * Check whether PHPMailer accepts the configured sender.
	 *
	 * This check does not initiate a transport operation.
	 *
	 * @return bool Whether the sender is accepted.
	 */
	private function isSenderValid(): bool {
		try {
			$mail = new PHPMailer(true);

			$mail->SMTPDebug = SMTP::DEBUG_OFF;

			return $mail->setFrom(
				$this->getFrom(),
				$this->getFromName() ?? ''
			);
		} catch (MailerException) {
			return false;
		}
	}

	/**
	 * Reject a send operation before attempting transport.
	 *
	 * @param string $code Stable error code.
	 * @param int $recipient_count Number of primary recipients.
	 *
	 * @return array{
	 *     status: 'error',
	 *     mens: string,
	 *     code: string
	 * }
	 */
	private function rejectSend(
		string $code,
		int $recipient_count
	): array {
		$this->log(
			'ERROR',
			sprintf(
				'SMTP send finished: code=%s; ' .
					'recipients=%d; successful=0; ' .
					'failed=0; attempted=0.',
				$code,
				$recipient_count
			)
		);

		return [
			'status' => 'error',
			'mens' => $this->getErrorMessage($code),
			'code' => $code
		];
	}

	/**
	 * Generate a comparison key for a recipient address.
	 *
	 * Delegate internationalized domain conversion to
	 * PHPMailer and follow its case-insensitive comparison.
	 *
	 * @param PHPMailer $mail Mailer instance.
	 * @param string $address Recipient address.
	 * @return string Recipient comparison key.
	 */
	private function getRecipientKey(
		PHPMailer $mail,
		string $address
	): string {
		return strtolower(
			$mail->punyencodeAddress(
				trim(
					$address,
					PHPMailer::TRIM_CHARACTERS
				)
			)
		);
	}

	/**
	 * Configure one primary recipient and its optional
	 * copy recipients.
	 *
	 * Recipient precedence is To, CC and BCC.
	 *
	 * @param PHPMailer $mail Mailer instance.
	 * @param string $recipient Primary recipient address.
	 * @return void
	 *
	 * @throws MailerException
	 */
	private function configureRecipients(
		PHPMailer $mail,
		string $recipient
	): void {
		if (!$mail->addAddress($recipient)) {
			throw new MailerException(
				'Unable to add primary recipient.'
			);
		}

		$primary_key = $this->getRecipientKey(
			$mail,
			$recipient
		);

		$seen = [
			$primary_key => true
		];

		$copies = [
			'cc' => $this->getCC(),
			'bcc' => $this->getBCC()
		];

		foreach ($copies as $kind => $address) {
			if ($address === null) {
				continue;
			}

			$key = $this->getRecipientKey(
				$mail,
				$address
			);

			if (isset($seen[$key])) {
				continue;
			}

			$added = match ($kind) {
				'cc' => $mail->addCC($address),
				'bcc' => $mail->addBCC($address)
			};

			if (!$added) {
				throw new MailerException(
					'Unable to add copy recipient.'
				);
			}

			$seen[$key] = true;
		}
	}

	/**
	 * Configure the email body using PHPMailer's
	 * native content handling.
	 *
	 * @param PHPMailer $mail Mailer instance.
	 * @return void
	 */
	private function configureMessage(
		PHPMailer $mail
	): void {
		$mail->Subject = $this->getSubject();

		if ($this->getIsHtml()) {
			$mail->msgHTML($this->getMessage());

			$alt_message = $this->getAltMessage();

			if (
				$alt_message !== null &&
				$alt_message !== ''
			) {
				$mail->AltBody = $alt_message === '0'
					? '0' . PHPMailer::CRLF
					: $alt_message;
			}

			return;
		}

		$mail->isHTML(false);
		$mail->Body = $this->getMessage();
		$mail->AltBody = '';
	}

	/**
	 * Create a new PHPMailer instance with exceptions enabled.
	 *
	 * @return PHPMailer
	 */
	protected function createMailer(): PHPMailer {
		return new PHPMailer(true);
	}

	/**
	 * Send an email independently to each primary recipient.
	 *
	 * Results are reset before every send operation.
	 *
	 * Successful sends do not guarantee final delivery.
	 * Failed sends do not guarantee that the SMTP server
	 * never accepted the message.
	 *
	 * @return array{
	 *     status: 'ok'|'error',
	 *     mens: string,
	 *     code: string|null
	 * }
	 */
	public function send(): array {
		$this->result_ok = [];
		$this->result_error = [];

		$list = $this->getRecipients();
		$recipient_count = count($list);

		if ($recipient_count === 0) {
			return $this->rejectSend(
				self::NO_RECIPIENTS,
				$recipient_count
			);
		}

		foreach ($list as $item) {
			if (!is_string($item)) {
				return $this->rejectSend(
					self::INVALID_RECIPIENTS,
					$recipient_count
				);
			}
		}

		$attachments = $this->getAttachments();

		foreach ($attachments as $attachment) {
			if (!is_string($attachment)) {
				return $this->rejectSend(
					self::INVALID_ATTACHMENTS,
					$recipient_count
				);
			}
		}

		$smtp_config = $this->getValidatedSmtpConfig();

		if ($smtp_config === null) {
			return $this->rejectSend(
				self::INVALID_CONFIGURATION,
				$recipient_count
			);
		}

		if (!$this->isSenderValid()) {
			return $this->rejectSend(
				self::INVALID_SENDER,
				$recipient_count
			);
		}

		$this->log(
			'DEBUG',
			sprintf(
				'SMTP send started: recipients=%d.',
				$recipient_count
			)
		);

		foreach ($list as $item) {
			$sent = false;

			try {
				$mail = $this->createMailer();
				$mail->isSMTP();

				$mail->SMTPDebug = SMTP::DEBUG_OFF;
				$mail->CharSet = 'UTF-8';
				$mail->Host = $smtp_config['host'];
				$mail->Port = $smtp_config['port'];
				$mail->SMTPSecure = $smtp_config['secure'];
				$mail->SMTPAuth = $smtp_config['auth'];
				$mail->Username = $smtp_config['user'];
				$mail->Password = $smtp_config['pass'];
				$mail->Timeout = $smtp_config['timeout'];

				$mail->getSMTPInstance()->Timelimit =
					$smtp_config['timelimit'];

				if ($this->getFromName() === null) {
					$mail->setFrom(
						$this->getFrom()
					);
				} else {
					$mail->setFrom(
						$this->getFrom(),
						$this->getFromName()
					);
				}

				$this->configureRecipients($mail, $item);

				$this->configureMessage($mail);

				foreach ($attachments as $attachment) {
					$mail->addAttachment($attachment);
				}

				$sent = $mail->send();
			} catch (\Exception) {
				// Never expose raw transport exceptions.
				$sent = false;
			} finally {
				$mail = null;
			}

			if ($sent) {
				$this->addResultOk($item);
			} else {
				$this->addResultError($item);
			}
		}

		$successful_count = count($this->result_ok);
		$failed_count = count($this->result_error);

		$code = $failed_count > 0
			? self::ERROR_SENDING
			: null;

		$this->log(
			$code === null ? 'INFO' : 'ERROR',
			sprintf(
				'SMTP send finished: code=%s; ' .
					'recipients=%d; successful=%d; failed=%d.',
				$code ?? 'OK',
				$recipient_count,
				$successful_count,
				$failed_count
			)
		);

		return [
			'status' => $code === null ? 'ok' : 'error',
			'mens' => $code === null
				? ''
				: $this->getErrorMessage($code),
			'code' => $code
		];
	}
}
