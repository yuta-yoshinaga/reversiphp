<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/Version.php';

final class VersionTest extends TestCase
{
	public function testResponseIncludesCommitAndNoStoreHeaders(): void
	{
		$response = Version::response('0123456789abcdef');
		self::assertSame(200, $response['status']);
		self::assertSame(array('Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store'), $response['headers']);
		self::assertSame("0123456789abcdef\n", $response['body']);
	}

	public function testResponseUsesUnknownForMissingCommit(): void
	{
		self::assertSame("unknown\n", Version::response('')['body']);
		self::assertSame("unknown\n", Version::response(false)['body']);
	}
}
