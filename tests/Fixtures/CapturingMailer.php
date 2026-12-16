<?php declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Fixtures;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * PHPMailer fixture that prepares real messages without
 * performing any transport operation.
 */
final class CapturingMailer extends PHPMailer {
	private int $transport_calls = 0;

	public function __construct(
		private readonly bool $send_result = true,
		private readonly ?Exception $send_exception = null
	) {
		parent::__construct(true);
	}

	/**
	 * Simulate the transport operation without sending
	 * the prepared message.
	 *
	 * @return bool
	 */
	public function postSend(): bool {
		$this->transport_calls++;

		if ($this->send_exception !== null) {
			throw $this->send_exception;
		}

		return $this->send_result;
	}

	/**
	 * Get the number of simulated transport operations.
	 *
	 * @return int
	 */
	public function getTransportCalls(): int {
		return $this->transport_calls;
	}
}