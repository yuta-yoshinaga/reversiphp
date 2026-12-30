<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			RequestOriginTest.php
///	@brief			リクエスト元判定テスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/RequestOrigin.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			RequestOriginTest
///	@brief			リクエスト元の判定を確認するクラス
////////////////////////////////////////////////////////////////////////////////
final class RequestOriginTest extends TestCase
{
	/// リクエスト元判定の各ケースを返す。
	public static function crossSiteCases(): array
	{
		return array(
			'sec-fetch same-origin allowed' => array(array('HTTP_SEC_FETCH_SITE' => 'same-origin', 'HTTP_ORIGIN' => 'https://evil.example', 'HTTP_HOST' => 'game.example'), false),
			'sec-fetch none allowed' => array(array('HTTP_SEC_FETCH_SITE' => 'none'), false),
			'sec-fetch cross-site refused' => array(array('HTTP_SEC_FETCH_SITE' => 'cross-site'), true),
			'sec-fetch other value refused' => array(array('HTTP_SEC_FETCH_SITE' => 'same-site'), true),
			'empty sec-fetch falls back to origin' => array(array('HTTP_SEC_FETCH_SITE' => '', 'HTTP_ORIGIN' => 'https://evil.example', 'HTTP_HOST' => 'game.example'), true),
			'missing origin allowed' => array(array('HTTP_HOST' => 'game.example'), false),
			'empty origin allowed' => array(array('HTTP_ORIGIN' => '', 'HTTP_HOST' => 'game.example'), false),
			'same host and port allowed case-insensitively' => array(array('HTTP_ORIGIN' => 'https://GAME.example:8443', 'HTTP_HOST' => 'game.EXAMPLE:8443'), false),
			'IPv6 host allowed' => array(array('HTTP_ORIGIN' => 'http://[::1]:8080', 'HTTP_HOST' => '[::1]:8080'), false),
			'different port refused' => array(array('HTTP_ORIGIN' => 'https://game.example:8443', 'HTTP_HOST' => 'game.example'), true),
			'foreign origin refused' => array(array('HTTP_ORIGIN' => 'https://evil.example', 'HTTP_HOST' => 'game.example'), true),
			'null origin refused' => array(array('HTTP_ORIGIN' => 'null', 'HTTP_HOST' => 'game.example'), true),
			'unparsable origin refused' => array(array('HTTP_ORIGIN' => 'not an origin', 'HTTP_HOST' => 'game.example'), true),
			'origin without host refused' => array(array('HTTP_ORIGIN' => 'https:///path', 'HTTP_HOST' => 'game.example'), true),
			'origin without host header refused' => array(array('HTTP_ORIGIN' => 'https://game.example'), true),
		);
	}

	/// 各ヘッダー条件で他サイト判定の結果を確認する。
	#[DataProvider('crossSiteCases')]
	public function testIsCrossSite(array $server, bool $expected): void
	{
		self::assertSame($expected, RequestOrigin::isCrossSite($server));
	}
}
