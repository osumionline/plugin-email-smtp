<?php

declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins;

use Osumi\OsumiFramework\Log\OLog;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Utility class to send emails using SMTP
 */
class OEmailSMTP {
	private const string DEFAULT_LANGUAGE = 'en';

	private const string NO_RECIPIENTS = 'NO_RECIPIENTS';
	private const string ERROR_SENDING = 'ERROR_SENDING';

	private const array ERRORS = [
		'es' => [
			self::NO_RECIPIENTS => '¡No hay destinatarios!',
			self::ERROR_SENDING => 'Error al enviar email a: '
		],
		'en' => [
			self::NO_RECIPIENTS => 'There are no recipients!',
			self::ERROR_SENDING => 'Error sending the email to: '
		]
	];

	private bool $debug = false;
	private ?OLog $l = null;
	private string $lang = self::DEFAULT_LANGUAGE;

	/** @var array<string, mixed> */
	private array $smtp_data = [];

	/** @var array<array-key, string> */
	private array $recipients = [];

	private ?string $cc = null;
	private ?string $bcc = null;
	private string $subject = '';
	private string $message = '';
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
	 * Load the logger, SMTP configuration and application
	 * language on startup.
	 */
	public function __construct() {
		global $core;

		$this->debug = (
			$core->config->getLog('level') === 'ALL'
		);

		if ($this->debug) {
			$this->l = new OLog();
		}

		$this->lang = $this->normalizeLanguage(
			$core->config->getLang()
		);

		$this->smtp_data = $core->config->getPluginConfig(
			'email_smtp'
		);
	}

	/**
	 * Log internal plugin information.
	 *
	 * @param string $str Message to log.
	 * @return void
	 */
	private function log(string $str): void {
		if ($this->debug && $this->l !== null) {
			$this->l->debug($str);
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
	 * Set emails CC copy recipient
	 *
	 * @param string $cc Emails copy recipient
	 *
	 * @return void
	 */
	public function setCC(string $cc): void {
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
	 * Set emails BCC copy recipient
	 *
	 * @param string $bcc Emails copy recipient
	 *
	 * @return void
	 */
	public function setBCC(string $bcc): void {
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
	 * @return array{status: 'ok'|'error', mens: string}
	 */
	public function send(): array {
		$ret = ['status' => 'ok', 'mens' => ''];

		// If there are no recipients, return error
		if (count($this->getRecipients()) == 0) {
			$ret['status'] = 'error';
			$ret['mens'] = $this->getErrorMessage(self::NO_RECIPIENTS);
		} else {
			$list = $this->getRecipients();
			$this->log('[OEmailSMTP] - Sending emails to ' . count($list) . ' addresses.');

			foreach ($list as $item) {
				try {
					$mail = $this->createMailer();
					$mail->isSMTP();

					$mail->CharSet = 'UTF-8';
					$mail->Host = $this->smtp_data['host'];
					$mail->Port = $this->smtp_data['port'];
					$mail->SMTPSecure = $this->smtp_data['secure'];
					$mail->SMTPAuth = true;
					$mail->Username = $this->smtp_data['user'];
					$mail->Password = $this->smtp_data['pass'];
					if (is_null($this->getFromName())) {
						$mail->setFrom($this->getFrom());
					} else {
						$mail->setFrom($this->getFrom(), $this->getFromName());
					}
					if (!is_null($this->getCC())) {
						$mail->addCC($this->getCC());
					}
					if (!is_null($this->getBCC())) {
						$mail->addBCC($this->getBCC());
					}
					$mail->addAddress($item);
					$mail->Subject = $this->getSubject();
					$mail->msgHTML($this->getMessage());

					if (count($this->attachments) > 0) {
						foreach ($this->attachments as $attachment) {
							$mail->addAttachment($attachment);
						}
					}

					if ($mail->send()) {
						$this->addResultOk($item);
						$this->log('Email sent to: ' . $item);
					} else {
						$this->addResultError($item);
						$ret['status'] = 'error';
						$ret['mens'] .= $this->getErrorMessage(self::ERROR_SENDING) . $item . ' - ';
						$this->log('Error sending email to: ' . $item);
					}
				} catch (\Exception $e) {
					$this->addResultError($item);
					$ret['status'] = 'error';
					$ret['mens'] .= $this->getErrorMessage(self::ERROR_SENDING) . $item . ' - Error: ' . $e->getMessage();
					$this->log('Error sending email to: "' . $item . '": ' . $e->getMessage());
				}

				$mail = null;
			}
		}

		return $ret;
	}
}
