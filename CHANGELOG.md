# Changelog

All notable changes to this project will be
documented in this file.

## [Unreleased]

## [4.0.0] - 2026-12-16

### Added

- Configurable SMTP connection and command timeouts.
- Stable, language-independent send error codes.
- Configurable default sender address and name.
- Integration with the framework mailing_from setting.
- Optional SMTP authentication.
- Custom plain text alternatives for HTML emails.
- Support for clearing CC and BCC recipients.
- SMTP configuration and collection type validation.
- PHPUnit unit and integration test suites.
- Isolated local SMTP integration fixture.
- GitHub Actions compatibility testing.
- Migration guide for version 4.0.0.

### Changed

- Minimum PHP version raised to 8.5.
- PHPMailer dependency updated to ^7.5.
- send() now declares an array return type.
- Send results include a nullable code field.
- Recipient result collections reset before every send.
- Operational logging respects OFW logging levels.
- Default SMTP timeouts reduced to 30 seconds.
- Error messages no longer expose raw transport details.
- Recipient precedence is To, CC and BCC.
- CC and BCC setters accept null values.

### Fixed

- Duplicate Spanish translation key.
- Missing language fallback.
- Missing SMTP configuration handling.
- Ignored plain text message configuration.
- Recipient registration failures.
- Recipient collisions within individual messages.
- Invalid recipient and attachment collection types.
- Plain text alternative handling for the string "0".

### Security

- Sanitized send results and operational logs.
- SMTP protocol debugging remains disabled.
- Raw transport exceptions are not exposed.
- Native PHPMailer certificate verification is preserved.
- Uncertain delivery outcomes are not retried automatically.

## [3.1.0]

Previous stable release.
