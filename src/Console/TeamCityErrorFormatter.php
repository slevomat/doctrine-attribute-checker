<?php declare(strict_types = 1);

namespace Slevomat\DoctrineAttributeChecker\Console;

use Slevomat\DoctrineAttributeChecker\Baseline\Baseline;
use Slevomat\DoctrineAttributeChecker\Baseline\RelativePath;
use Slevomat\DoctrineAttributeChecker\Violation;
use function explode;
use function sprintf;
use function str_replace;
use const PHP_EOL;

/**
 * @see https://www.jetbrains.com/help/teamcity/service-messages.html#Reporting+Inspections
 *
 * @phpstan-import-type BaselineEntry from Baseline
 */
final class TeamCityErrorFormatter
{

	private const string CATEGORY = 'Doctrine attributes';

	private const string UNMATCHED_BASELINE_ENTRY_TYPE = 'baseline.unmatched';

	/**
	 * @param list<Violation> $violations
	 * @param list<BaselineEntry> $unmatchedBaselineEntries
	 */
	public function format(string $rootDirectory, array $violations, array $unmatchedBaselineEntries, bool $fix): string
	{
		$result = '';
		$reportedTypes = [];

		foreach ($violations as $violation) {
			if (!isset($reportedTypes[$violation->rule])) {
				$result .= $this->createInspectionType($violation->rule);
				$reportedTypes[$violation->rule] = true;
			}

			$member = explode('::', $violation->target, 2)[1] ?? null;
			$message = $member === null
				? $violation->message
				: sprintf('%s: %s', $member, $violation->message);
			if (!$fix && $violation->fixable) {
				$message .= ' (fixable with --fix)';
			}

			$result .= $this->createLine('inspection', [
				'typeId' => $violation->rule,
				'message' => $message,
				'file' => RelativePath::fromRoot($rootDirectory, $violation->file),
				'line' => (string) $violation->line,
				'SEVERITY' => 'ERROR',
			]);
		}

		if ($unmatchedBaselineEntries !== []) {
			$result .= $this->createInspectionType(self::UNMATCHED_BASELINE_ENTRY_TYPE);
		}

		foreach ($unmatchedBaselineEntries as $entry) {
			$result .= $this->createLine('inspection', [
				'typeId' => self::UNMATCHED_BASELINE_ENTRY_TYPE,
				'message' => sprintf(
					'Baseline entry of rule %s for %s was not matched: %s',
					$entry['rule'],
					$entry['target'],
					$entry['message'],
				),
				'file' => $entry['path'],
				'SEVERITY' => 'ERROR',
			]);
		}

		return $result;
	}

	private function createInspectionType(string $id): string
	{
		return $this->createLine('inspectionType', [
			'id' => $id,
			'name' => $id,
			'category' => self::CATEGORY,
			'description' => $id,
		]);
	}

	/**
	 * @param array<string, string> $attributes
	 */
	private function createLine(string $messageName, array $attributes): string
	{
		$line = '##teamcity[' . $messageName;
		foreach ($attributes as $name => $value) {
			$line .= sprintf(" %s='%s'", $name, $this->escape($value));
		}

		return $line . ']' . PHP_EOL;
	}

	private function escape(string $value): string
	{
		return str_replace(
			['|', "'", "\n", "\r", '[', ']'],
			['||', "|'", '|n', '|r', '|[', '|]'],
			$value,
		);
	}

}
