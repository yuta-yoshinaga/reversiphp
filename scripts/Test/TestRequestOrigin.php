<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestRequestOrigin.php
///	@brief			リクエスト元判定テスト
///	@author			Yuta Yoshinaga
///	@date			2026.12.29
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Controller/RequestOrigin.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			TestRequestOrigin
///	@brief			リクエスト元の判定を確認するクラス
///
////////////////////////////////////////////////////////////////////////////////
class TestRequestOrigin
{
	private $allCnt = 0;
	private $curCnt = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			全ケース実行
	///	@fn				test_run()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->allCnt = 0;
		$this->curCnt = 0;
		echo "[TestRequestOrigin] Start\n";
		$this->runCases();
		$result = $this->allCnt === $this->curCnt ? "SUCCESS" : "FAILUR";
		echo "[TestRequestOrigin] End $this->curCnt / $this->allCnt $result\n\n";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			判定ケース実行
	///	@fn				runCases()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function runCases()
	{
		$cases = array(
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
		foreach ($cases as $name => $case) {
			$this->check(RequestOrigin::isCrossSite($case[0]) === $case[1], $name);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			結果を記録
	///	@fn				check($passed, $name)
	///	@param[in]		$passed	結果
	///	@param[in]		$name	ケース名
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function check($passed, $name)
	{
		$this->allCnt++;
		if ($passed) {
			$this->curCnt++;
			echo " - [OK] $name\n";
		} else {
			echo " - [Error] $name\n";
		}
	}
}

?>
