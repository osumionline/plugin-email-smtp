<?php

declare(strict_types=1);

/**
 * Minimal SMTP server fixture for integration tests.
 *
 * Supports one SMTP session and never delivers or
 * forwards messages.
 */

/**
 * @param resource $connection
 */
function readSmtpLine(mixed $connection): string {
	$line = fgets($connection, 8192);

	if (
		$line === false ||
		!str_ends_with($line, "\n")
	) {
		throw new RuntimeException(
			'Unable to read SMTP line.'
		);
	}

	return rtrim($line, "\r\n");
}

/**
 * @param resource $connection
 */
function replySmtp(
	mixed $connection,
	string $response
): void {
	$data = $response . "\r\n";

	if (fwrite($connection, $data) !== strlen($data)) {
		throw new RuntimeException(
			'Unable to write SMTP response.'
		);
	}
}

function writeFixtureFile(
	string $path,
	string $content
): void {
	if (file_put_contents($path, $content) === false) {
		throw new RuntimeException(
			'Unable to write fixture file.'
		);
	}
}

/**
 * @param resource $connection
 */
function handleSmtpSession(
	mixed $connection,
	string $directory,
	string $mode
): void {
	stream_set_timeout($connection, 5);

	$authenticated = $mode === 'accept-no-auth';
	$sender = '';
	$recipients = [];

	if (
		$mode === 'delay-greeting' ||
		$mode === 'stall-greeting'
	) {
		writeFixtureFile(
			$directory . '/greeting-delayed',
			'1'
		);
	}

	if ($mode === 'delay-greeting') {
		usleep(250_000);
	}

	if ($mode === 'stall-greeting') {
		sleep(8);

		return;
	}

	replySmtp(
		$connection,
		'220 localhost SMTP test fixture'
	);

	for ($i = 0; $i < 40; $i++) {
		$command = readSmtpLine($connection);
		$upper = strtoupper($command);

		if (str_starts_with($upper, 'EHLO ')) {
			replySmtp(
				$connection,
				$mode === 'accept-no-auth'
					? '250 localhost'
					: "250-localhost\r\n250 AUTH LOGIN"
			);

			continue;
		}

		if (str_starts_with($upper, 'HELO ')) {
			replySmtp($connection, '250 localhost');

			continue;
		}

		if ($upper === 'AUTH LOGIN') {
			if ($mode === 'accept-no-auth') {
				replySmtp(
					$connection,
					'503 Authentication not supported'
				);

				continue;
			}

			replySmtp(
				$connection,
				'334 ' . base64_encode('Username:')
			);

			$username = base64_decode(
				readSmtpLine($connection),
				true
			);

			replySmtp(
				$connection,
				'334 ' . base64_encode('Password:')
			);

			$password = base64_decode(
				readSmtpLine($connection),
				true
			);

			$authenticated = (
				$mode !== 'reject-auth' &&
				$username === 'test-user' &&
				$password === 'test-password'
			);

			if ($authenticated) {
				replySmtp(
					$connection,
					'235 2.7.0 Authentication successful'
				);
			} else {
				writeFixtureFile(
					$directory . '/auth-rejected',
					'1'
				);

				replySmtp(
					$connection,
					'535 5.7.8 Authentication rejected'
				);
			}

			continue;
		}

		if ($upper === 'QUIT') {
			replySmtp(
				$connection,
				'221 2.0.0 Closing connection'
			);

			return;
		}

		if ($upper === 'NOOP') {
			replySmtp($connection, '250 OK');

			continue;
		}

		if ($upper === 'RSET') {
			$sender = '';
			$recipients = [];

			replySmtp($connection, '250 OK');

			continue;
		}

		if (!$authenticated) {
			replySmtp(
				$connection,
				'530 5.7.0 Authentication required'
			);

			continue;
		}

		if (
			preg_match(
				'/^MAIL FROM:<([^>]+)>$/i',
				$command,
				$matches
			) === 1
		) {
			$sender = $matches[1];
			$recipients = [];

			replySmtp($connection, '250 2.1.0 OK');

			continue;
		}

		if (
			preg_match(
				'/^RCPT TO:<([^>]+)>$/i',
				$command,
				$matches
			) === 1
		) {
			if ($sender === '') {
				replySmtp(
					$connection,
					'503 5.5.1 Sender required'
				);

				continue;
			}

			if (
				$mode === 'reject-recipient' &&
				strcasecmp(
					$matches[1],
					'rejected@example.invalid'
				) === 0
			) {
				writeFixtureFile(
					$directory . '/recipient-rejected',
					'1'
				);

				replySmtp(
					$connection,
					'550 5.1.1 Recipient rejected'
				);

				continue;
			}

			$recipients[] = $matches[1];

			replySmtp($connection, '250 2.1.5 OK');

			continue;
		}

		if ($upper === 'DATA') {
			if ($sender === '' || $recipients === []) {
				replySmtp(
					$connection,
					'503 5.5.1 Envelope required'
				);

				continue;
			}

			replySmtp(
				$connection,
				'354 End data with <CRLF>.<CRLF>'
			);

			$message = '';

			while (true) {
				$line = readSmtpLine($connection);

				if ($line === '.') {
					break;
				}

				// Remove SMTP dot-stuffing.
				if (str_starts_with($line, '..')) {
					$line = substr($line, 1);
				}

				$message .= $line . "\r\n";

				if (strlen($message) > 262144) {
					throw new RuntimeException(
						'Fixture message size exceeded.'
					);
				}
			}

			writeFixtureFile(
				$directory . '/message.json',
				json_encode(
					[
						'sender' => $sender,
						'recipients' => $recipients,
						'message' => $message
					],
					JSON_THROW_ON_ERROR |
						JSON_INVALID_UTF8_SUBSTITUTE
				)
			);

			replySmtp(
				$connection,
				'250 2.0.0 Message accepted'
			);

			$sender = '';
			$recipients = [];

			continue;
		}

		replySmtp(
			$connection,
			'500 5.5.1 Unsupported command'
		);
	}

	throw new RuntimeException(
		'Fixture command limit exceeded.'
	);
}

$directory = $argv[1] ?? '';
$mode = $argv[2] ?? 'accept';

if (
	PHP_SAPI !== 'cli' ||
	!is_dir($directory) ||
	!in_array(
		$mode,
		[
			'accept',
			'reject-auth',
			'accept-no-auth',
			'delay-greeting',
			'stall-greeting',
			'reject-recipient'
		],
		true
	)
) {
	exit(1);
}

$server = stream_socket_server(
	'tcp://127.0.0.1:0',
	$error_code,
	$error_message
);

if ($server === false) {
	throw new RuntimeException(
		'Unable to start SMTP fixture.'
	);
}

try {
	$address = stream_socket_get_name($server, false);

	if ($address === false) {
		throw new RuntimeException(
			'Unable to determine fixture address.'
		);
	}

	$port = substr(
		$address,
		strrpos($address, ':') + 1
	);

	writeFixtureFile(
		$directory . '/ready.tmp',
		$port
	);

	if (
		!rename(
			$directory . '/ready.tmp',
			$directory . '/ready'
		)
	) {
		throw new RuntimeException(
			'Unable to publish fixture port.'
		);
	}

	$connection = stream_socket_accept($server, 15);

	if ($connection === false) {
		throw new RuntimeException(
			'SMTP fixture connection timeout.'
		);
	}

	try {
		handleSmtpSession(
			$connection,
			$directory,
			$mode
		);
	} finally {
		fclose($connection);
	}
} finally {
	fclose($server);
}
