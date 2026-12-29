<?php

final class LegacyTest extends PHPUnit\Framework\TestCase
{
	public static function legacyClasses(): array
	{
		return [
			'TestReversiSetting' => ['TestReversiSetting'],
			'TestReversiPoint' => ['TestReversiPoint'],
			'TestRequestOrigin' => ['TestRequestOrigin'],
			'TestReversiHistory' => ['TestReversiHistory'],
			'TestReversiAnz' => ['TestReversiAnz'],
			'TestReversi' => ['TestReversi'],
			'TestReversiPlay' => ['TestReversiPlay'],
			'TestReversiSearch' => ['TestReversiSearch'],
			'TestReversiWebController' => ['TestReversiWebController'],
			'TestGameCookie' => ['TestGameCookie'],
			'TestWholeGame' => ['TestWholeGame'],
			'TestLayers' => ['TestLayers'],
		];
	}

	#[PHPUnit\Framework\Attributes\DataProvider('legacyClasses')]
	public function testLegacyClass(string $class): void
	{
		require_once __DIR__ . "/$class.php";
		ob_start();
		try {
			(new $class())->test_run();
		} finally {
			$output = ob_get_clean();
		}

		$errorLines = array_values(array_filter(explode("\n", $output), static fn (string $line): bool => str_contains($line, '[Error]')));
		self::assertStringNotContainsString('[Error]', $output, implode("\n", $errorLines));
		preg_match_all('/^\[.+\] End (\d+) \/ (\d+) (?:SUCCESS|FAILUR)$/m', $output, $matches, PREG_SET_ORDER);
		self::assertCount(1, $matches, 'Expected exactly one End summary line.');
		self::assertGreaterThan(0, (int) $matches[0][2]);
		self::assertSame((int) $matches[0][2], (int) $matches[0][1]);
	}
}
