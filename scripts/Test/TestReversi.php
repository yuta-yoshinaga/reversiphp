<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestReversi.php
///	@brief			アプリ設定クラステストドライバー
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

require_once("../Model/Reversi.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestReversi
///	@brief		アプリ設定クラステストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestReversi
{
	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __construct()
	{
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			デストラクタ
	///	@fn				__destruct()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __destruct()
	{
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			テスト実行
	///	@fn				test_run()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$curCnt = 0;
		$allCnt = 0;
		$testVar = 1;
		$testVarStr = "TEST";

		// *** TEST CASE 1 *** //
		$testObj = new Reversi(ReversiConst::$DEF_MASU_CNT_MAX_VAL,ReversiConst::$DEF_MASU_CNT_MAX_VAL);$allCnt++;
		echo "[TestReversi] Start\n";
		echo "**************************\n";
		if($testObj != NULL){
			echo " - [OK] Class new SUCCESS\n";$curCnt++;
			// *** getter/setter TEST *** //
			// *** TEST CASE 2 *** //
			$var = $testObj->getmMasuSts();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuSts() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuSts() FAILUR ". $var. "\n";
			// *** TEST CASE 3 *** //
			$oldVar = $var;
			$testObj->setmMasuSts($oldVar);$allCnt++;
			$var = $testObj->getmMasuSts();
			if($var == $oldVar){								echo " - [OK] setmMasuSts() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuSts() FAILUR ". $var. "\n";
			// *** TEST CASE 4 *** //
			$var = $testObj->getmMasuStsOld();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsOld() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsOld() FAILUR ". $var. "\n";
			// *** TEST CASE 5 *** //
			$oldVar = $var;
			$testObj->setmMasuStsOld($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsOld();
			if($var == $oldVar){								echo " - [OK] setmMasuStsOld() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsOld() FAILUR ". $var. "\n";
			// *** TEST CASE 6 *** //
			$var = $testObj->getmMasuStsEnaB();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsEnaB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsEnaB() FAILUR ". $var. "\n";
			// *** TEST CASE 7 *** //
			$oldVar = $var;
			$testObj->setmMasuStsEnaB($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsEnaB();
			if($var == $oldVar){								echo " - [OK] setmMasuStsEnaB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsEnaB() FAILUR ". $var. "\n";
			// *** TEST CASE 8 *** //
			$var = $testObj->getmMasuStsCntB();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 9 *** //
			$oldVar = $var;
			$testObj->setmMasuStsCntB($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsCntB();
			if($var == $oldVar){								echo " - [OK] setmMasuStsCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 10 *** //
			$var = $testObj->getmMasuStsPassB();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsPassB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsPassB() FAILUR ". $var. "\n";
			// *** TEST CASE 11 *** //
			$oldVar = $var;
			$testObj->setmMasuStsPassB($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsPassB();
			if($var == $oldVar){								echo " - [OK] setmMasuStsPassB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsPassB() FAILUR ". $var. "\n";
			// *** TEST CASE 12 *** //
			$var = $testObj->getmMasuStsAnzB();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsAnzB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsAnzB() FAILUR ". $var. "\n";
			// *** TEST CASE 13 *** //
			$oldVar = $var;
			$testObj->setmMasuStsAnzB($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsAnzB();
			if($var == $oldVar){								echo " - [OK] setmMasuStsAnzB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsAnzB() FAILUR ". $var. "\n";
			// *** TEST CASE 14 *** //
			$var = $testObj->getmMasuPointB();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuPointB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuPointB() FAILUR ". $var. "\n";
			// *** TEST CASE 15 *** //
			$oldVar = $var;
			$testObj->setmMasuPointB($oldVar);$allCnt++;
			$var = $testObj->getmMasuPointB();
			if($var == $oldVar){								echo " - [OK] setmMasuPointB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuPointB() FAILUR ". $var. "\n";
			// *** TEST CASE 16 *** //
			$var = $testObj->getmMasuPointCntB();$allCnt++;
			if($var == 4){										echo " - [OK] getmMasuPointCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuPointCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 17 *** //
			$testObj->setmMasuPointCntB($testVar);$allCnt++;
			$var = $testObj->getmMasuPointCntB();
			if($var == $testVar){								echo " - [OK] setmMasuPointCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuPointCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 18 *** //
			$var = $testObj->getmMasuBetCntB();$allCnt++;
			if($var == 2){										echo " - [OK] getmMasuBetCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuBetCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 19 *** //
			$testObj->setmMasuBetCntB($testVar);$allCnt++;
			$var = $testObj->getmMasuBetCntB();
			if($var == $testVar){								echo " - [OK] setmMasuBetCntB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuBetCntB() FAILUR ". $var. "\n";
			// *** TEST CASE 20 *** //
			$var = $testObj->getmMasuStsEnaW();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsEnaW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsEnaW() FAILUR ". $var. "\n";
			// *** TEST CASE 21 *** //
			$oldVar = $var;
			$testObj->setmMasuStsEnaW($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsEnaW();
			if($var == $oldVar){								echo " - [OK] setmMasuStsEnaW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsEnaW() FAILUR ". $var. "\n";
			// *** TEST CASE 22 *** //
			$var = $testObj->getmMasuStsCntW();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 23 *** //
			$oldVar = $var;
			$testObj->setmMasuStsCntW($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsCntW();
			if($var == $oldVar){								echo " - [OK] setmMasuStsCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 24 *** //
			$var = $testObj->getmMasuStsPassW();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsPassW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsPassW() FAILUR ". $var. "\n";
			// *** TEST CASE 25 *** //
			$oldVar = $var;
			$testObj->setmMasuStsPassW($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsPassW();
			if($var == $oldVar){								echo " - [OK] setmMasuStsPassW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsPassW() FAILUR ". $var. "\n";
			// *** TEST CASE 26 *** //
			$var = $testObj->getmMasuStsAnzW();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuStsAnzW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuStsAnzW() FAILUR ". $var. "\n";
			// *** TEST CASE 27 *** //
			$oldVar = $var;
			$testObj->setmMasuStsAnzW($oldVar);$allCnt++;
			$var = $testObj->getmMasuStsAnzW();
			if($var == $oldVar){								echo " - [OK] setmMasuStsAnzW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuStsAnzW() FAILUR ". $var. "\n";
			// *** TEST CASE 28 *** //
			$var = $testObj->getmMasuPointW();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuPointW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuPointW() FAILUR ". $var. "\n";
			// *** TEST CASE 29 *** //
			$oldVar = $var;
			$testObj->setmMasuPointW($oldVar);$allCnt++;
			$var = $testObj->getmMasuPointW();
			if($var == $oldVar){								echo " - [OK] setmMasuPointW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuPointW() FAILUR ". $var. "\n";
			// *** TEST CASE 30 *** //
			$var = $testObj->getmMasuPointCntW();$allCnt++;
			if($var == 4){										echo " - [OK] getmMasuPointCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuPointCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 31 *** //
			$testObj->setmMasuPointCntW($testVar);$allCnt++;
			$var = $testObj->getmMasuPointCntW();
			if($var == $testVar){								echo " - [OK] setmMasuPointCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuPointCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 32 *** //
			$var = $testObj->getmMasuBetCntW();$allCnt++;
			if($var == 2){										echo " - [OK] getmMasuBetCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuBetCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 33 *** //
			$testObj->setmMasuBetCntW($testVar);$allCnt++;
			$var = $testObj->getmMasuBetCntW();
			if($var == $testVar){								echo " - [OK] setmMasuBetCntW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuBetCntW() FAILUR ". $var. "\n";
			// *** TEST CASE 34 *** //
			$var = $testObj->getmMasuCnt();$allCnt++;
			if($var == ReversiConst::$DEF_MASU_CNT_MAX_VAL){	echo " - [OK] getmMasuCnt() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuCnt() FAILUR ". $var. "\n";
			// *** TEST CASE 35 *** //
			$testObj->setmMasuCnt($testVar);$allCnt++;
			$var = $testObj->getmMasuCnt();
			if($var == $testVar){								echo " - [OK] setmMasuCnt() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuCnt() FAILUR ". $var. "\n";
			// *** TEST CASE 36 *** //
			$var = $testObj->getmMasuCntMax();$allCnt++;
			if($var == ReversiConst::$DEF_MASU_CNT_MAX_VAL){	echo " - [OK] getmMasuCntMax() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuCntMax() FAILUR ". $var. "\n";
			// *** TEST CASE 37 *** //
			$testObj->setmMasuCntMax($testVar);$allCnt++;
			$var = $testObj->getmMasuCntMax();
			if($var == $testVar){								echo " - [OK] setmMasuCntMax() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuCntMax() FAILUR ". $var. "\n";
			// *** TEST CASE 38 *** //
			$var = $testObj->getmMasuHistCur();$allCnt++;
			if($var == 0){										echo " - [OK] getmMasuHistCur() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuHistCur() FAILUR ". $var. "\n";
			// *** TEST CASE 39 *** //
			$testObj->setmMasuHistCur($testVar);$allCnt++;
			$var = $testObj->getmMasuHistCur();
			if($var == $testVar){								echo " - [OK] setmMasuHistCur() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuHistCur() FAILUR ". $var. "\n";
			// *** TEST CASE 40 *** //
			$var = $testObj->getmMasuHist();$allCnt++;
			if($var != NULL){									echo " - [OK] getmMasuHist() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmMasuHist() FAILUR ". $var. "\n";
			// *** TEST CASE 41 *** //
			$oldVar = $var;
			$testObj->setmMasuHist($oldVar);$allCnt++;
			$var = $testObj->getmMasuHist();
			if($var == $oldVar){								echo " - [OK] setmMasuHist() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmMasuHist() FAILUR ". $var. "\n";

			// *** Method TEST *** //
			$check = function($name, $ok, $expected, $actual) use (&$curCnt, &$allCnt) {
				$allCnt++;
				if ($ok) {
					echo " - [OK] ".$name." SUCCESS\n";$curCnt++;
				} else {
					echo " - [Error] ".$name." expected ".var_export($expected, true)." actual ".var_export($actual, true)." FAILUR\n";
				}
			};
			$black = ReversiConst::$REVERSI_STS_BLACK;
			$white = ReversiConst::$REVERSI_STS_WHITE;
			$none = ReversiConst::$REVERSI_STS_NONE;

			// 初期盤の色別合法手を座標図の規則どおり照合する。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$actual = array();
			for ($y = 0; $y < 8; $y++) {
				for ($x = 0; $x < 8; $x++) {
					if ($t->getMasuStsEna($black, $y, $x) !== 0) {
						$actual[] = "$y,$x";
					}
				}
			}
			$expected = array('2,4','3,5','4,2','5,3');
			sort($actual);
			sort($expected);
			$check('黒合法手集合', $actual === $expected, $expected, $actual);
			$actual = array();
			for ($y = 0; $y < 8; $y++) {
				for ($x = 0; $x < 8; $x++) {
					if ($t->getMasuStsEna($white, $y, $x) !== 0) {
						$actual[] = "$y,$x";
					}
				}
			}
			$expected = array('2,3','3,2','4,5','5,4');
			sort($actual);
			sort($expected);
			$check('白合法手集合', $actual === $expected, $expected, $actual);

			// 黒 (2,4) の初手で (3,4) が反転し、全盤面と石数が黒4白1になる。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$r = $t->setMasuSts($black, 2, 4);
			$expectedBoard = array('........','........','....B...','...BB...','...WB...','........','........','........');
			$actualBoard = $this->boardToDiagram($t);
			$blackCount = 0;
			$whiteCount = 0;
			foreach ($actualBoard as $row) {
				$blackCount += substr_count($row, 'B');
				$whiteCount += substr_count($row, 'W');
			}
			$actual = array($r, $blackCount, $whiteCount, $actualBoard);
			$expected = array(0, 4, 1, $expectedBoard);
			$check('初手の盤面と石数', $actual === $expected, $expected, $actual);
			$actual = array();
			for ($y = 0; $y < 8; $y++) {
				for ($x = 0; $x < 8; $x++) {
					if ($t->getMasuStsEna($white, $y, $x) !== 0) {
						$actual[] = "$y,$x";
					}
				}
			}
			$expected = array('2,3','2,5','4,5');
			sort($actual);
			sort($expected);
			$check('初手後の白合法手', $actual === $expected, $expected, $actual);

			// 着手後の候補一覧と枚数は新しい盤、getMasuStsOld は着手前の盤を返す。
			$points = array();
			for ($i = 0; $i < $t->getPointCnt($white); $i++) {
				$point = $t->getPoint($white, $i);
				$points[] = $point->gety().','.$point->getx();
			}
			sort($points);
			$check('初手後の白候補一覧', $points === $expected, $expected, $points);
			$actual = array($t->getPointCnt($white), $t->getBetCnt($black), $t->getBetCnt($white));
			$check('初手後の候補数と枚数', $actual === array(3, 4, 1), array(3, 4, 1), $actual);
			$actual = array($t->getMasuStsOld(2, 4), $t->getMasuStsOld(3, 4), $t->getMasuSts(3, 4));
			$check('着手前の盤の保持', $actual === array($none, $white, $black), array($none, $white, $black), $actual);

			// 8方向の白白黒を一手で反転し、無関係な白石は盤上に残す。
			$directions = array(array(-1,-1),array(-1,0),array(-1,1),array(0,-1),array(0,1),array(1,-1),array(1,0),array(1,1));
			$directionOk = true;
			$directionActual = array();
			foreach ($directions as $d) {
				$rows = array('........','........','........','........','........','........','........','........');
				$grid = array();
				for ($y = 0; $y < 8; $y++) {
					$grid[$y] = str_split($rows[$y]);
				}
				$grid[0][7] = 'W';
				for ($i = 1; $i <= 2; $i++) {
					$grid[3 + $d[0] * $i][3 + $d[1] * $i] = 'W';
				}
				$grid[3 + $d[0] * 3][3 + $d[1] * 3] = 'B';
				$grid[3][3] = '.';
				$rows = array_map('implode', $grid);
				$t = $this->boardFromDiagram($rows);
				$r = $t->setMasuSts($black, 3, 3);
				for ($i = 0; $i <= 2; $i++) {
					$grid[3 + $d[0] * $i][3 + $d[1] * $i] = 'B';
				}
				$valid = $r === 0 && $this->boardToDiagram($t) === array_map('implode', $grid);
				$directionActual[] = $valid;
				$directionOk = $directionOk && $valid;
			}
			$check('8方向の反転と盤全体', $directionOk, array_fill(0, 8, true), $directionActual);

			// 強制配置直後は候補が古く、二回解析すると白が合法に着手できる。
			$t = $this->boardFromDiagram(array('........','........','........','........','........','........','........','........'));
			$t->setMasuStsForcibly($black, 1, 1);
			$t->setMasuStsForcibly($white, 1, 2);
			$stale = $t->getMasuStsEna($white, 1, 0);
			$before = $t->setMasuSts($white, 1, 0);
			$t->AnalysisReversi(0, 0);
			$t->AnalysisReversi(0, 0);
			$r = $t->setMasuSts($white, 1, 0);
			$actual = array($stale, $before, $r, $t->getMasuSts(1, 1));
			$expected = array(0, -1, 0, $white);
			$check('強制配置後の再解析', $actual === $expected, $expected, $actual);

			// 二手の合法着手が正しい色と座標で履歴に記録される。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$t->setMasuSts($black, 2, 4);
			$t->setMasuSts($white, 2, 3);
			$h0 = $t->getHistory(0);
			$h1 = $t->getHistory(1);
			$actual = array($t->getHistoryCnt(), $h0->getColor(), $h0->getPoint()->gety(), $h0->getPoint()->getx(), $h1->getColor(), $h1->getPoint()->gety(), $h1->getPoint()->getx(), $t->getMasuSts(3, 3));
			$expected = array(2, $black, 2, 4, $white, 2, 3, $white);
			$check('二手の履歴と反転', $actual === $expected, $expected, $actual);

			// 片側だけが打てる盤は終局でなく、打てない側だけ -1 を返す。
			$t = $this->boardFromDiagram(array('.WBBBBBB','BBBBBBBB','BBBBBBBB','BBBBBBBB','BBBBBBBB','BBBBBBBB','BBBBBBBB','BBBBBBBB'));
			$actual = array($t->getGameEndSts(), $t->getColorEna($black), $t->getColorEna($white));
			$check('片側のみ黒合法手', $actual === array(0, 0, -1), array(0, 0, -1), $actual);
			$t = $this->boardFromDiagram(array('.BWWWWWW','WWWWWWWW','WWWWWWWW','WWWWWWWW','WWWWWWWW','WWWWWWWW','WWWWWWWW','WWWWWWWW'));
			$actual = array($t->getGameEndSts(), $t->getColorEna($black), $t->getColorEna($white));
			$check('片側のみ白合法手', $actual === array(0, -1, 0), array(0, -1, 0), $actual);

			// 黒の角取りで白がパスする解析だけが 3 になり、通常解析は 3 にならない。
			$t = $this->boardFromDiagram(array('.WB.....','........','........','........','........','........','........','........'));
			$blackPass = $t->getPassEna($black, 0, 0);
			$t->AnalysisReversi(1, 0);
			$blackEnabled = $t->getMasuStsEna($black, 0, 0);
			$t->AnalysisReversi(0, 0);
			$blackNormal = $t->getMasuStsEna($black, 0, 0);
			$check('黒のパス解析', $blackPass === 1 && $blackEnabled === 3 && $blackNormal !== 3, array(1, 3, 'not 3'), array($blackPass, $blackEnabled, $blackNormal));
			// 色を入れ替えた同じ図で白のパス解析も照合する。
			$t = $this->boardFromDiagram(array('.BW.....','........','........','........','........','........','........','........'));
			$whitePass = $t->getPassEna($white, 0, 0);
			$t->AnalysisReversi(0, 1);
			$whiteEnabled = $t->getMasuStsEna($white, 0, 0);
			$t->AnalysisReversi(0, 0);
			$whiteNormal = $t->getMasuStsEna($white, 0, 0);
			$check('白のパス解析', $whitePass === 1 && $whiteEnabled === 3 && $whiteNormal !== 3, array(1, 3, 'not 3'), array($whitePass, $whiteEnabled, $whiteNormal));
			// 初期盤の通常手は相手パスを起こさない。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$check('初期盤はパスなし', $t->getPassEna($black, 2, 4) === 0, 0, $t->getPassEna($black, 2, 4));

			// 角の隣 (0,1) に置くと角を取られる手は、危険手として評価される。解析は盤を変えない。
			$risky = array(
				array($black, array('..W.....','.W......','.B......','........','........','........','........','........')),
				array($white, array('..B.....','.B......','.W......','........','........','........','........','........'))
			);
			foreach ($risky as $case) {
				$t = $this->boardFromDiagram($case[1]);
				$bad = $t->getPointAnz($case[0], 0, 1)->getBadPoint();
				$name = $case[0] === $black ? '黒' : '白';
				$check($name.'の角隣危険手', $bad >= 100000, '>=100000', $bad);
				$check($name.'の解析は盤不変', $this->boardToDiagram($t) === $case[1], $case[1], $this->boardToDiagram($t));
			}

			// 角隣の安全判定を、盤サイズ・色・鏡像ごとに照合する。
			$edgeSquares = array(array(0,1), array(1,0), array(1,1));
			$mirrors = array(array(0,0), array(1,0), array(0,1), array(1,1));
			$patterns = array(array('far-own', 1), array('far-opponent', 0), array('far-empty', 1));
			foreach (array(6, 8) as $size) {
				foreach (array($black, $white) as $color) {
					$opponent = $color === $black ? $white : $black;
					foreach ($edgeSquares as $edge) {
						$dy = $edge[0] === 0 ? 0 : 1;
						$dx = $edge[1] === 0 ? 0 : 1;
						foreach ($patterns as $pattern) {
							foreach ($mirrors as $mirror) {
								$t = new Reversi($size, 20);
								$t->reset();
								for ($step = 0; $step < $size - 1; $step++) {
									$lineY = $edge[0] + ($dy * $step);
									$lineX = $edge[1] + ($dx * $step);
									$stone = $color;
									if ($step === $size - 2 && $pattern[0] === 'far-opponent') $stone = $opponent;
									if ($step === $size - 2 && $pattern[0] === 'far-empty') $stone = $none;
									$mirrorY = $mirror[1] ? $size - 1 - $lineY : $lineY;
									$mirrorX = $mirror[0] ? $size - 1 - $lineX : $lineX;
									$t->setMasuStsForcibly($stone, $mirrorY, $mirrorX);
								}
								$checkY = $mirror[1] ? $size - 1 - $edge[0] : $edge[0];
								$checkX = $mirror[0] ? $size - 1 - $edge[1] : $edge[1];
								$name = 'checkEdge '.$size.' '.$pattern[0].' '.$checkY.','.$checkX.' '.$color;
								$actual = $t->checkEdge($color, $checkY, $checkX);
								$check($name, $actual === $pattern[1], $pattern[1], $actual);
							}
						}
					}
				}
			}

			// 違法手 (駒のあるマス、裏返せないマス) は -1 を返し、盤と履歴を変えない。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$before = $this->boardToDiagram($t);
			$actual = array($t->setMasuSts($black, 3, 3), $t->setMasuSts($black, 0, 0), $t->getHistoryCnt());
			$check('違法手の戻り値と履歴', $actual === array(-1, -1, 0), array(-1, -1, 0), $actual);
			$check('違法手は盤不変', $this->boardToDiagram($t) === $before, $before, $this->boardToDiagram($t));

			// 盤端まで相手の駒が続く方向は挟めないので裏返らない。上方向だけが裏返る。
			$t = $this->boardFromDiagram(array('........','...B....','...W....','....WWWW','........','........','........','........'));
			$t->setMasuSts($black, 3, 3);
			$expected = array('........','...B....','...B....','...BWWWW','........','........','........','........');
			$check('挟めない端方向は不反転', $this->boardToDiagram($t) === $expected, $expected, $this->boardToDiagram($t));

			// 両者とも打てなければ終局 (1)、初期盤は継続 (0)。
			$t = $this->boardFromDiagram(array_fill(0, 8, 'BBBBBBBB'));
			$check('両者不可で終局', $t->getGameEndSts() === 1, 1, $t->getGameEndSts());
			$t = new Reversi(8, 20);
			$t->reset();
			$check('初期盤は継続', $t->getGameEndSts() === 0, 0, $t->getGameEndSts());

			// 盤の大きさを変えると中央に初期配置し直す。上限を超える値は拒否する。
			$t = new Reversi(8, 20);
			$t->reset();
			$result = $t->setMasuCnt(6);
			$actual = array($result, $t->getmMasuCnt(), $t->getMasuSts(2, 2), $t->getMasuSts(2, 3), $t->getMasuSts(3, 2), $t->getMasuSts(3, 3));
			$expected = array(0, 6, $black, $white, $white, $black);
			$check('盤サイズ6', $actual === $expected, $expected, $actual);
			$actual = array($t->setMasuCnt(21), $t->getmMasuCnt());
			$check('盤サイズ上限拒否', $actual === array(-1, 6), array(-1, 6), $actual);

			// 辺分類を指定された8行図の全64マスで照合する。
			$t = new Reversi(8, 20);
			$t->reset();
			$maps = array('01233210','11....11','2.2..2.2','3......3','3......3','2.2..2.2','11....11','01233210');
			$edgeOk = true;
			$edgeDiff = '';
			for ($y = 0; $y < 8; $y++) {
				for ($x = 0; $x < 8; $x++) {
					$category = $maps[$y][$x] === '.' ? -1 : (int)$maps[$y][$x];
					$expected = array($category === 0 ? 0 : -1, $category === 1 ? 0 : -1, $category === 2 ? 0 : -1, $category === 3 ? 0 : -1);
					$actual = array($t->getEdgeSideZero($y, $x), $t->getEdgeSideOne($y, $x), $t->getEdgeSideTwo($y, $x), $t->getEdgeSideThree($y, $x));
					if ($expected !== $actual) {
						$edgeOk = false;
						$edgeDiff = "$y,$x ".var_export($actual, true);
					}
				}
			}
			$check('全64マス辺分類', $edgeOk, '指定の8行図と一致', $edgeDiff === '' ? '一致' : $edgeDiff);

			// 座標範囲外は値を読めず、着手可能情報も持たない。
			$t = $this->boardFromDiagram(array('........','........','........','...BW...','...WB...','........','........','........'));
			$actual = array($t->getMasuSts(-1, 0), $t->getMasuSts(0, -1), $t->getMasuStsCnt($black, -1, 0), $t->getMasuStsCnt($white, 0, -1));
			$check('座標範囲外', $actual === array(-1, -1, -1, -1), array(-1, -1, -1, -1), $actual);

			// 盤の1つ外側の座標と番号は範囲外で、警告を発生させない。配列は最大の20マスで確保されるため、20マスの盤でも確認する。
			$expected = array(-1, -1, -1, -1, 0, 0, -1, -1, 0, 0, NULL, NULL, NULL, NULL);
			foreach (array(8, 20) as $size) {
				$t = new Reversi($size, 20);
				$t->reset();
				$warningCnt = 0;
				set_error_handler(function() use (&$warningCnt) { $warningCnt++; return true; });
				$actual = array(
					$t->getMasuSts($size, 0), $t->getMasuSts(0, $size),
					$t->getMasuStsOld($size, 0), $t->getMasuStsOld(0, $size),
					$t->getMasuStsEna($black, $size, 0), $t->getMasuStsEna($black, 0, $size),
					$t->getMasuStsCnt($black, $size, 0), $t->getMasuStsCnt($black, 0, $size),
					$t->getPassEna($black, $size, 0), $t->getPassEna($black, 0, $size),
					$t->getPointAnz($black, $size, 0), $t->getPointAnz($black, 0, $size),
					$t->getPoint($black, $size * $size), $t->getHistory($size * $size)
				);
				restore_error_handler();
				$check($size. 'マス盤の1つ外側は範囲外', $actual === $expected, $expected, $actual);
				$check($size. 'マス盤の範囲外参照で警告なし', $warningCnt === 0, 0, $warningCnt);
			}

			// 盤の有効な端と番号の最後の要素は読み取れる。
			$t = new Reversi(8, 20);
			$t->reset();
			$t->setMasuStsForcibly($black, 7, 7);
			$check('右下角の黒', $t->getMasuSts(7, 7) === $black, $black, $t->getMasuSts(7, 7));
			$actual = array($t->getPoint($black, 63), $t->getHistory(63));
			$check('最後の番号は範囲内', is_object($actual[0]) && is_object($actual[1]), 'オブジェクト2件', array(is_object($actual[0]), is_object($actual[1])));

		}else{
			echo " - [Error] Class Create FAILUR\n";
		}
		echo "**************************\n";
		$result = "FAILUR";
		if($curCnt == $allCnt) $result = "SUCCESS";
		echo "[TestReversi] End $curCnt / $allCnt ". $result. "\n\n";
	}
	private function boardFromDiagram($rows)
	{
		$board = new Reversi(8, 20);
		$values = array('.' => ReversiConst::$REVERSI_STS_NONE, 'B' => ReversiConst::$REVERSI_STS_BLACK, 'W' => ReversiConst::$REVERSI_STS_WHITE);
		for ($y = 0; $y < 8; $y++) {
			for ($x = 0; $x < 8; $x++) {
				$board->setMasuStsForcibly($values[$rows[$y][$x]], $y, $x);
			}
		}
		$board->AnalysisReversi(0, 0);
		$board->AnalysisReversi(0, 0);
		return $board;
	}

	private function emptyDiagram()
	{
		return array_fill(0, 8, '........');
	}

	private function boardToDiagram($board)
	{
		$values = array(ReversiConst::$REVERSI_STS_NONE => '.', ReversiConst::$REVERSI_STS_BLACK => 'B', ReversiConst::$REVERSI_STS_WHITE => 'W');
		$rows = array();
		for ($y = 0; $y < 8; $y++) {
			$row = '';
			for ($x = 0; $x < 8; $x++) {
				$row .= $values[$board->getMasuSts($y, $x)];
			}
			$rows[] = $row;
		}
		return $rows;
	}

}

?>
