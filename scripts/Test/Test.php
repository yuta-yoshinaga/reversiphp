<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			Test.php
///	@brief			テスト実行
///	@author			Yuta Yoshinaga
///	@date			2018.03.02
///	$Version:		$
///	$Revision:		$
///
/// Copyright (c) 2018 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

$time_start = microtime(true);								// 処理時間計測開始

require_once("TestReversiSetting.php");
$testObj1 = new TestReversiSetting();
$testObj1->test_run();
unset($testObj1);

require_once("TestReversiPoint.php");
$testObj1 = new TestReversiPoint();
$testObj1->test_run();

require_once("TestRequestOrigin.php");
$testObj1 = new TestRequestOrigin();
$testObj1->test_run();

require_once("TestReversiHistory.php");
$testObj1 = new TestReversiHistory();
$testObj1->test_run();

require_once("TestReversiAnz.php");
$testObj1 = new TestReversiAnz();
$testObj1->test_run();

require_once("TestReversi.php");
$testObj1 = new TestReversi();
$testObj1->test_run();

require_once("TestReversiPlay.php");
$testObj1 = new TestReversiPlay();
$testObj1->test_run();

require_once("TestReversiSearch.php");
$testObj1 = new TestReversiSearch();
$testObj1->test_run();

require_once("TestReversiWebController.php");
$testObj1 = new TestReversiWebController();
$testObj1->test_run();

require_once("TestGameCookie.php");
$testObj1 = new TestGameCookie();
$testObj1->test_run();

require_once("TestWholeGame.php");
$testObj1 = new TestWholeGame();
$testObj1->test_run();

require_once("TestLayers.php");
$testObj1 = new TestLayers();
$testObj1->test_run();

$time_end = microtime(true);								// 処理時間計測終了
$time = $time_end - $time_start;							// 処理時間を求める

echo 'execute [Test.php] '. date("Y/m/d H:i:s"). ' successed! '. '処理時間 : '.$time. ' sec'. "\n";

?>
