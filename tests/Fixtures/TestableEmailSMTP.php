<?php declare(strict_types=1);

namespace Osumi\OsumiFramework\Plugins\Tests\Fixtures;

use LogicException;
use Osumi\OsumiFramework\Plugins\OEmailSMTP;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * OEmailSMTP fixture that uses predefined mailers
 * instead of creating real transport instances.
 */
final class TestableEmailSMTP extends OEmailSMTP {
	/** @var list<CapturingMailer> */
	private array $mailers;

	public function __construct(CapturingMailer ...$mailers) {
		parent::__construct();

		$this->mailers = $mailers;
	}

	protected function createMailer(): PHPMailer {
		$mailer = array_shift($this->mailers);

		if ($mailer === null) {
			throw new LogicException(
				'No simulated mailer available.'
			);
		}

		return $mailer;
	}
}