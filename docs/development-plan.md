# OEmailSMTP development plan

## 1. Purpose

OEmailSMTP is a lightweight integration bridge between
Osumi Framework and PHPMailer.

The plugin provides a simple and consistent API for OFW
applications while delegating email generation and SMTP
communication to PHPMailer.

It is not intended to replace PHPMailer or replicate
its complete public API.

## 2. Design principles

- Keep the plugin lightweight and easy to maintain.
- Delegate SMTP and MIME responsibilities to PHPMailer.
- Avoid duplicating functionality already implemented
  by PHPMailer.
- Use OConfig for application configuration.
- Use OLog for sanitized operational logging.
- Use strict PHP typing wherever possible.
- Write source code and comments in English.
- Preserve backwards compatibility whenever reasonable.
- Avoid unnecessary production dependencies.
- Never expose credentials or unnecessary personal data.
- Never send real emails during automated tests.
- Do not publish without explicit maintainer approval.

## 3. Compatibility targets

- PHP 8.5 and later.
- PHPUnit 13.5 for development and testing.
- Osumi Framework 9.
- Older compatible OFW installations where possible.
- Future compatibility with Osumi Framework 10.
- PHPMailer 7.5 or later within the 7.x series.

Compatibility targets must be verified before release.

## 4. Baseline

- Plugin version: 3.1.0.
- Baseline commit: 712e0a4.
- Previous PHPMailer constraint: ^6.9.1.
- PHP constraint: >=8.2.
- Initial audit: 2026-12-15.

## 5. Improvement registry

| ID       | Description                       | Status    |
| -------- | --------------------------------- | --------- |
| SMTP-S01 | Configurable SMTP timeouts        | Completed |
| SMTP-S02 | Secure logs and results           | Completed |
| SMTP-S03 | HTML and plain text messages      | Completed |
| SMTP-S04 | Internationalization and fallback | Completed |
| SMTP-S05 | Configurable sender               | Completed |
| SMTP-S06 | Dependency modernization          | Completed |
| SMTP-S07 | Automated tests and CI            | Completed |
| SMTP-S08 | Configuration validation          | Completed |
| SMTP-S09 | Send state and results            | Completed |
| SMTP-S10 | Strict typing and API consistency | Completed |
| SMTP-S11 | Recipient, CC and BCC semantics   | Completed |

## 6. Implementation roadmap

| Block | Scope                                   | Status    |
| ----- | --------------------------------------- | --------- |
| 00    | Initial audit and planning              | Completed |
| 01.1  | Documentation, dependencies and PHPUnit | Completed |
| 01.2a | Simulated PHPMailer transport           | Completed |
| 01.2b | Local SMTP integration fixture          | Completed |
| 01.3  | GitHub Actions                          | Completed |
| 02    | Dependency compatibility validation     | Completed |
| 03    | Internationalization and typing         | Completed |
| 04    | Secure logging and send results         | Completed |
| 05    | Configuration and sender                | Completed |
| 06    | HTML, plain text and MIME               | Completed |
| 07    | SMTP timeouts                           | Completed |
| 08    | Recipient semantics                     | Completed |
| 09    | Final validation and documentation      | Completed |
| 10    | Release preparation and publication     | Completed |

## 7. Testing strategy

Unit tests must cover the plugin's integration
responsibilities rather than PHPMailer's internal
implementation.

Integration tests must use an isolated local SMTP
fixture without forwarding or delivering real emails.

Tests must not require production credentials, external
SMTP services or access to personal information.

The compatibility matrix must cover supported PHP
versions and include validation against real OFW
installations.

## 8. Out of scope

- Implementing an SMTP client.
- Implementing a MIME generator.
- Replicating PHPMailer's complete API.
- Persistent mail queues.
- Automatic retries.
- Asynchronous delivery.
- Connection pooling.
- Template engines.
- Delivery and open tracking.
- Provider-specific integrations.

## 9. Development decisions

### SMTP-D01: Lightweight integration

OEmailSMTP remains a lightweight bridge between OFW
and PHPMailer.

Existing PHPMailer functionality must be reused rather
than reimplemented.

### SMTP-D02: Dependency modernization

Move to PHPMailer 7.5 before completing the testing
infrastructure to avoid installing dependencies affected
by known security advisories.

Composer security protections must remain enabled.

### SMTP-D03: PHP compatibility

PHP 8.5 is the minimum supported version.

This requirement is aligned with current Osumi Framework
and plugin-websocket development.

PHPUnit 13.5 or later within the 13.x series is required
for development and testing.

The initial compatibility matrix will cover PHP 8.5
and PHP 8.6.

The increased minimum PHP version must be considered
when determining the next plugin release version.

### SMTP-D04: Release version

The next release version remains undecided.

Evaluate semantic versioning after all compatibility
checks and implementation work have been completed.

### SMTP-D05: Transport simulation

Use a protected createMailer() method to allow tests
to provide predefined PHPMailer instances.

The CapturingMailer fixture overrides postSend()
to simulate transport operations while retaining
PHPMailer's real message preparation and MIME generation.

Do not introduce a production transport abstraction
or replicate PHPMailer's public API for testing.

Unexpected fixture usage must never fall back to
real email delivery.

### SMTP-D06: Initial validation

Block 01.1 was validated by the maintainer using:

- PHP 8.6.0.
- Composer 2.11.3.
- PHPMailer 7.5.0.
- PHPUnit 13.5.2.
- Eight successful unit tests.
- No vulnerabilities reported by Composer audit.

Validation commit: b7fb496.

### SMTP-D07: Simulated transport validation

Block 01.2a was validated by the maintainer.

All twelve unit tests passed.

The production implementation retains its existing
behavior, with a protected createMailer() method
as the only new extension point.

Validation commit: 292a8a2.

### SMTP-D08: Local SMTP integration fixture

Use a minimal PHP SMTP fixture running in a separate
process for integration tests.

The fixture must:

- Listen exclusively on IPv4 loopback.
- Use an operating system assigned port.
- Use synthetic authentication credentials.
- Capture the SMTP envelope and MIME message.
- Support controlled authentication failures.
- Never deliver or forward messages.
- Bound connection and read waiting times.
- Remove temporary files during cleanup.

The initial fixture supports one SMTP session.

Additional scenarios will be implemented only when
required by specific regression tests.

The fixture is a development tool and must never
be used as a production SMTP server.

No additional production dependencies are required.

### SMTP-D09: Integration fixture validation

Block 01.2b was validated by the maintainer.

- Twelve successful unit tests.
- Two successful integration tests.
- Fourteen successful tests in total.
- Real PHPMailer SMTP transport exercised locally.
- SMTP authentication failure scenario covered.
- SMTP envelope and MIME capture covered.
- BCC header privacy covered.
- No additional production dependencies.

Validation commit: ca27411.

### SMTP-D10: Continuous integration

Use GitHub Actions to validate the plugin on
PHP 8.5 and PHP 8.6.

The workflow runs on push, pull request and
manual dispatch events.

Each matrix job must:

- Validate Composer metadata.
- Resolve compatible dependencies.
- Report installed versions.
- Check platform requirements.
- Check integration test requirements.
- Lint PHP source and test files.
- Execute unit tests.
- Execute integration tests.
- Audit dependencies.

Matrix jobs must run independently.

Each job has a ten-minute execution limit.

The workflow requires read-only repository access
and no secrets or external SMTP services.

Use the same GitHub Actions conventions as
plugin-websocket where applicable.

Real OFW compatibility validation will be addressed
during block 02.

### SMTP-D11: Continuous integration validation

Block 01.3 was validated successfully.

GitHub Actions completed all checks on PHP 8.5
and PHP 8.6.

Both matrix jobs passed:

- Composer metadata validation.
- Dependency resolution.
- Platform requirements.
- PHP syntax checks.
- Twelve unit tests.
- Two integration tests.
- Dependency security audit.

Validation commit: cb23392.
Workflow run: 49745136479.

SMTP-S07 is completed.

### SMTP-D12: Real framework integration

Add Osumi Framework ^9.12.1 as a development
dependency.

Do not introduce a mandatory framework version
constraint in production at this stage.

Disable plugin-updater execution in the plugin
development repository.

Integration tests must use real OCore, OConfig
and OLog instances.

Load application configuration from an isolated
temporary Config.json file.

Unit tests retain lightweight configuration fixtures.

No database, web application bootstrap or external
SMTP service is required.

### SMTP-D13: Dependency compatibility matrix

Extend the GitHub Actions matrix to cover:

- PHP 8.5 with latest dependencies.
- PHP 8.5 with lowest dependencies.
- PHP 8.6 with latest dependencies.
- PHP 8.6 with lowest dependencies.

Use Composer dependency resolution without bypassing
security protections.

The lowest dependency profile represents the lowest
installable and permitted dependency versions.

### SMTP-D14: Framework sender configuration

OConfig already provides a mailing_from setting
and a getMailingFrom() method.

Evaluate reuse of this existing framework setting
during SMTP-S05.

Determine whether a plugin-specific sender setting
is necessary and document its precedence if added.

Do not duplicate existing framework functionality
without a justified integration requirement.

### SMTP-D15: Dependency compatibility validation

Block 02 was validated successfully.

All four GitHub Actions matrix jobs passed:

- PHP 8.5 with lowest dependencies.
- PHP 8.5 with latest dependencies.
- PHP 8.6 with lowest dependencies.
- PHP 8.6 with latest dependencies.

Each environment passed fifteen tests, including
three integration tests using real OFW components.

All dependency audits passed.

Validation commit: c14f93b.
Workflow run: 49749887660.

SMTP-S06 is completed.

### SMTP-D16: Internationalization

Support Spanish and English plugin error messages.

Normalize the configured application language by:

- Removing surrounding whitespace.
- Converting the language code to lowercase.
- Normalizing underscore separators to hyphens.
- Selecting the primary language code.

Unsupported and empty language codes fall back
to English.

Keep plugin translations in a typed class constant.

Do not introduce a separate translation dependency
or modify PHPMailer's global language configuration.

### SMTP-D17: Strict typing and API consistency

Use typed constants for internal error identifiers
and translation messages.

Declare an explicit array return type for send().

Preserve the existing send result structure:

- status: ok or error.
- mens: string.

Preserve existing public parameter names to maintain
compatibility with named arguments.

Document nullable values and array element types
accurately.

Do not introduce stricter runtime validation of
recipient or attachment collections in this block.

Document that successful SMTP sends do not guarantee
final mailbox delivery.

The new send() return type may require changes in
external subclasses overriding that method.

Account for this when determining the next
major release and migration documentation.

### SMTP-D18: Internationalization and typing validation

Block 03 was validated successfully.

All twenty-five tests passed in each of the four
GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: d43ac49.
Workflow run: 49755318705.

SMTP-S04 and SMTP-S10 are completed.

### SMTP-D19: Secure send result contract

Preserve the existing status and mens fields.

Add a nullable code field containing a stable,
language-independent error identifier.

Expose supported error identifiers as typed public
class constants.

Initial error codes:

- NO_RECIPIENTS.
- ERROR_SENDING.

Successful operations return a null error code.

Do not expose recipient addresses, credentials,
message content, attachment paths or raw transport
exception messages in send results.

Do not classify transport errors by parsing localized
PHPMailer exception messages.

Preserve recipient result collections for internal
application use.

### SMTP-D20: Secure operational logging

Delegate log level filtering to OLog.

Use lazy logger initialization.

Use DEBUG for operation start, INFO for successful
operations and ERROR for failed operations.

Log only stable identifiers and operation counters.

Never include raw PHPMailer exceptions or SMTP
protocol traces in plugin logs.

Logging exceptions must not alter the result of
an SMTP send operation.

Keep logging exception handling isolated from
transport exception handling.

### SMTP-D21: Send operation state

Reset result_ok and result_error at the beginning
of every send() call.

Preserve message configuration between operations.

Continue processing remaining primary recipients
after an individual send failure.

Report error status when at least one primary
recipient send fails.

Do not introduce automatic retries.

A successful send does not guarantee final delivery,
and a failed send may represent an uncertain delivery
state.

### SMTP-D22: Logging regression tests

Use isolated real OCore and OConfig instances in
unit tests requiring OLog functionality.

Keep the SMTP transport simulated during unit tests.

Verify real framework logging on ALL, DEBUG, INFO
and ERROR levels in integration tests.

Verify that synthetic sensitive data is absent from
public send results and operational logs.

Do not introduce additional production dependencies
or a separate logging abstraction.

### SMTP-D23: Secure results validation

Block 04 was validated successfully.

All thirty tests passed in each of the four
GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: fe5c2a0.
Workflow run: 49763274911.

SMTP-S02 and SMTP-S09 are completed.

### SMTP-D24: Sender configuration precedence

Resolve default sender information when constructing
an OEmailSMTP instance.

Sender address precedence:

1. Explicit setFrom() value.
2. Plugin-specific from configuration.
3. Framework mailing_from configuration.

Reuse OConfig::getMailingFrom() rather than introducing
an alternative general sender setting.

Support an optional from_name configuration value.

Preserve existing setFrom() and setFromName()
behavior.

Do not silently replace invalid configured or explicit
sender addresses.

Do not use the SMTP username as an implicit sender.

Delegate sender address validation to PHPMailer.

### SMTP-D25: SMTP configuration validation

Allow missing plugin configuration to be represented
internally as null.

Validate required configuration types and values
before attempting transport.

Require an integer port between 1 and 65535.

Support PHPMailer's existing encryption constants.

Support optional boolean auth configuration,
enabled by default.

Require non-empty credentials when authentication
is enabled.

Do not implement custom SMTP host parsing,
DNS validation or transport validation.

Preserve PHPMailer's automatic TLS behavior and
certificate verification defaults.

### SMTP-D26: Pre-transport errors

Introduce two stable public error codes:

- INVALID_CONFIGURATION.
- INVALID_SENDER.

Validate configuration and sender before attempting
recipient delivery.

Keep recipient result collections empty when
pre-transport validation fails.

Do not expose invalid configuration values or sender
addresses in error results or operational logs.

Invalid configuration types are rejected rather than
implicitly converted.

### SMTP-D27: Unauthenticated SMTP validation

Extend the local SMTP fixture to support connections
without authentication.

Verify authenticated and unauthenticated SMTP sends
using the real PHPMailer transport.

Verify framework default sender configuration
through real OConfig integration.

No additional production dependencies are required.

### SMTP-D28: Configuration and sender validation

Block 05 was validated successfully.

All sixty-one tests passed in each of the four
GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: a44d753.
Workflow run: 49767787785.

SMTP-S05 and SMTP-S08 are completed.

### SMTP-D29: Message format handling

Preserve HTML as the default message format.

Honor the existing setIsHtml() configuration.

For HTML messages, use PHPMailer's msgHTML()
method to prepare HTML content and generate
a plain text alternative.

For plain text messages, configure PHPMailer
with isHTML(false), assign Body directly and
clear AltBody.

Do not transform plain text content.

Delegate MIME generation, transfer encoding
and attachment handling to PHPMailer.

Preserve UTF-8 message configuration.

### SMTP-D30: Custom plain text alternative

Introduce setAltMessage() and getAltMessage()
as a minimal integration API for PHPMailer's
AltBody functionality.

Null and empty values enable automatic plain
text alternative generation.

Ignore the configured alternative when sending
plain text messages.

Preserve the alternative configuration between
send operations.

Do not implement an HTML-to-text converter
or a separate MIME generation system.

### SMTP-D31: Content and attachment regression tests

Verify HTML and plain text message preparation
using simulated PHPMailer transport.

Verify automatic and custom plain text alternatives.

Verify switching message formats between send
operations.

Verify UTF-8 plain text messages through the
local SMTP fixture.

Verify multipart HTML messages containing
a plain text alternative and a file attachment.

Verify that missing attachments produce sanitized
error results without attempting transport.

No additional production dependencies are required.

### SMTP-D32: Message format validation

Block 06 was validated successfully.

All seventy tests passed in each of the four
GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: bddca05.
Workflow run: 49771894457.

SMTP-S03 is completed.

### SMTP-D33: Configurable SMTP timeouts

Introduce two optional SMTP configuration values:

- timeout.
- timelimit.

Both values default independently to 30 seconds.

Both must be integers between 1 and 3600 seconds.

Reject invalid values before attempting transport.

Map timeout to PHPMailer::$Timeout.

Map timelimit to SMTP::$Timelimit using
PHPMailer's getSMTPInstance() method.

Preserve PHPMailer's native timeout handling.

Do not introduce custom production timers,
signals, worker processes or retry mechanisms.

Timeout values do not guarantee a strict
overall send() duration.

PHPMailer may temporarily increase command
waiting limits for specific SMTP operations.

The new defaults are lower than PHPMailer's
original 300-second defaults.

Applications using slow SMTP servers may
configure higher values when necessary.

### SMTP-D34: Timeout error semantics

Report invalid timeout configuration using
INVALID_CONFIGURATION.

Report transport failures using ERROR_SENDING.

Do not classify SMTP timeouts by parsing
raw exception messages.

Preserve sanitized results and operational logs.

Do not retry failed or uncertain send operations.

### SMTP-D35: Timeout regression tests

Verify default and customized timeout values
using simulated PHPMailer transport.

Verify invalid timeout types and ranges.

Extend the local SMTP fixture with delayed
and stalled greeting scenarios.

Verify successful delivery to a server responding
within the configured waiting limits.

Verify failure when the server does not respond
within the configured command waiting limit.

Use monotonic timing and tolerant assertions
to reduce timing-related CI instability.

Ensure fixture processes and temporary files
are removed after every test.

No additional production dependencies are required.

### SMTP-D36: Timeout validation

Block 07 was validated successfully.

All eighty-nine tests passed in each of the four
GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: c3793ba.
Workflow run: 49779705061.

The initial Windows integration test failure was
caused by applying custom timeout values after
serializing the configuration to JSON.

Direct PHP stream and PHPMailer diagnostics confirmed
correct timeout handling on Windows with PHP 8.6.0
and PHPMailer 7.5.0.

The fixture configuration order was corrected.

No platform-specific production workaround was required.

SMTP-S01 is completed.

### SMTP-D37: Recipient operation semantics

Preserve one independent send operation for every
primary recipient collection entry.

Preserve repeated primary recipient entries for
backward compatibility.

Apply CC and BCC to every independent message.

Use To, CC and BCC precedence within each message.

Delegate address validation and internationalized
domain conversion to PHPMailer.

Check address registration results and do not silently
continue after an unexpected registration failure.

Preserve recipient privacy between independent
primary recipient messages.

### SMTP-D38: Recipient configuration validation

Reject primary recipient collections containing
non-string elements before attempting transport.

Introduce the INVALID_RECIPIENTS error code.

Continue processing remaining primary recipients
after an individual address validation failure.

Allow null in setCC() and setBCC() to clear previously
configured copy recipients.

Preserve existing public parameter names.

The widened setter parameter types may affect
external subclasses overriding these methods.

### SMTP-D39: Partial SMTP acceptance

Preserve PHPMailer's send operation result semantics.

A rejected CC or BCC address may cause the send
operation to report an error even when the primary
recipient was accepted.

Recipient result collections describe primary
recipient send operations, not individual SMTP
envelope recipient delivery states.

Do not reconstruct per-recipient SMTP delivery
results or implement automatic retries.

Verify partial and complete recipient rejection
using the local SMTP fixture.

No additional production dependencies are required.

### SMTP-D40: Recipient semantics validation

Block 08 was validated successfully.

All one hundred and four tests passed in each
of the four GitHub Actions compatibility environments.

All dependency audits passed.

Validation commit: 4945180.
Workflow run: 49783179986.

SMTP-S11 is completed.

All eleven original improvement proposals
have been implemented.

### SMTP-D41: Final edge case corrections

Validate attachment collection element types
before attempting transport.

Introduce the INVALID_ATTACHMENTS error code.

Preserve PHPMailer's responsibility for attachment
file accessibility and MIME handling.

Ensure the custom plain text alternative "0"
is not treated as an empty alternative.

Add regression coverage for these cases.

### SMTP-D42: Final API compatibility review

All original public methods and parameter names
are preserved.

The send() return type is now explicitly declared.

The CC and BCC setter parameter types have been
widened to accept null.

New methods and constants may affect external
subclasses with conflicting declarations.

The send result includes a new code field.

Configuration validation and send result semantics
have changed intentionally.

### SMTP-D43: Release version decision

The proposed next version is 4.0.0.

A major release is appropriate because of:

- Increased minimum PHP version.
- Major PHPMailer dependency upgrade.
- Public API signature changes.
- Updated send result contract.
- Stricter configuration validation.
- Changed default SMTP timeout values.

The Composer version must remain unchanged
until the release preparation block.

Publication requires explicit maintainer approval.

### SMTP-D44: Documentation consolidation

Consolidate README examples and configuration
documentation.

Provide a migration guide from version 3.1.0
to version 4.0.0.

Introduce a project changelog.

Document validated compatibility separately
from future compatibility targets.

Keep the production plugin focused on its role
as an OFW and PHPMailer integration bridge.

### SMTP-D45: Final consolidation validation

Block 09 was validated successfully.

All one hundred and nine tests passed in each
of the four GitHub Actions compatibility environments.

All dependency audits and platform requirement
checks passed.

Validation commit: 7d55d14.
Workflow run: 49787863279.

All eleven improvement proposals are completed.

### SMTP-D46: Release approval

The maintainer approved version 4.0.0 as the
next stable release.

Release preparation started on 2026-12-16.

The release includes all validated functional
improvements, regression tests and documentation.

### SMTP-D47: Release procedure

Update the Composer version to 4.0.0.

Finalize the changelog and installation documentation.

Validate the release preparation commit through
the complete compatibility matrix.

Create the v4.0.0 Git tag and GitHub release.

Verify package availability on Packagist.

Perform an isolated installation from Packagist
without development dependencies.

Record publication and installation validation
before completing block 10.

### SMTP-D48: Release publication

Version 4.0.0 was successfully published
on December 16, 2026.

Release commit:
686ce26ad3d4d49b578aecb0bcefd99cb47ff552.

Git tag: v4.0.0.

GitHub release:
https://github.com/osumionline/plugin-email-smtp/releases/tag/v4.0.0

Packagist package:
https://packagist.org/packages/osumionline/plugin-email-smtp

Release validation workflow runs:

-   49789470582.
-   49790090917.

The complete GitHub Actions compatibility
matrix passed successfully.

The published package metadata was verified.

### SMTP-D49: Published package validation

The maintainer successfully installed version
4.0.0 from Packagist in an isolated Composer project.

The release smoke test passed successfully.

The published package integrates correctly with
Osumi Framework without requiring development
dependencies.

### SMTP-D50: Development completion

All eleven original improvement proposals
have been implemented, tested and released.

All fourteen implementation blocks are completed.

Final automated test suite:

- 95 unit tests.
- 14 integration tests.
- 109 tests in total.

Compatibility validation covers PHP 8.5 and 8.6,
minimum and latest compatible dependencies,
and real Osumi Framework 9 integration.

Future Osumi Framework 10 compatibility
remains subject to validation.

The plugin preserves its original purpose
as a lightweight integration bridge between
Osumi Framework and PHPMailer.

No additional production dependencies,
custom SMTP implementations, persistent queues
or automatic retry mechanisms were introduced.

Development completed on December 16, 2026.

Final released version: 4.0.0.
Y después del apartado 10, al final del documento, añade un último apartado:

## 11. Final status

Project status: Completed.

Released version: 4.0.0.

Completion date: 2026-12-16.

Improvement proposals: 11/11 completed.

Implementation blocks: 14/14 completed.

Automated tests: 109.

Release publication: Verified.

Packagist availability: Verified.

Published package smoke test: Passed.

No outstanding implementation tasks remain
within the scope of this development plan.

## 10. References

- https://github.com/osumionline/plugin-email-smtp
- https://github.com/osumionline/framework
- https://github.com/PHPMailer/PHPMailer

Original improvement proposals:

- Void Universe:
  docs/technical/infrastructure/smtp-plugin-suggestions.md
- Void Universe:
  docs/technical/infrastructure/08-logging-mail-alerts.md
