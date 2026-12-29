<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestReversiPlay.php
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

require_once("../Model/ReversiPlay.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestReversiPlay
///	@brief		アプリ設定クラステストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestReversiPlay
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
		$testObj = new ReversiPlay();$allCnt++;
		echo "[TestReversiPlay] Start\n";
		echo "**************************\n";
		if($testObj != NULL){
			echo " - [OK] Class new SUCCESS\n";$curCnt++;
			// *** getter/setter TEST *** //
			// *** TEST CASE 2 *** //
			$var = $testObj->getmReversi();$allCnt++;
			if($var != NULL){									echo " - [OK] getmReversi() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmReversi() FAILUR ". $var. "\n";
			// *** TEST CASE 3 *** //
			$oldVar = $var;
			$testObj->setmReversi($oldVar);$allCnt++;
			$var = $testObj->getmReversi();
			if($var == $oldVar){								echo " - [OK] setmReversi() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmReversi() FAILUR ". $var. "\n";

			// *** TEST CASE 4 *** //
			$var = $testObj->getmSetting();$allCnt++;
			if($var != NULL){									echo " - [OK] getmSetting() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmSetting() FAILUR ". $var. "\n";
			// *** TEST CASE 5 *** //
			$oldVar = $var;
			$testObj->setmSetting($oldVar);$allCnt++;
			$var = $testObj->getmSetting();
			if($var == $oldVar){								echo " - [OK] setmSetting() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmSetting() FAILUR ". $var. "\n";

			// *** TEST CASE 6 *** //
			$var = $testObj->getmCurColor();$allCnt++;
			if($var == 0){										echo " - [OK] getmCurColor() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmCurColor() FAILUR ". $var. "\n";
			// *** TEST CASE 7 *** //
			$testObj->setmCurColor($testVar);$allCnt++;
			$var = $testObj->getmCurColor();
			if($var == $testVar){								echo " - [OK] setmCurColor() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmCurColor() FAILUR ". $var. "\n";

			// *** TEST CASE 8 *** //
			$var = $testObj->getmCpu();$allCnt++;
			if($var != NULL){									echo " - [OK] getmCpu() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmCpu() FAILUR ". $var. "\n";
			// *** TEST CASE 9 *** //
			$oldVar = $var;
			$testObj->setmCpu($oldVar);$allCnt++;
			$var = $testObj->getmCpu();
			if($var == $oldVar){								echo " - [OK] setmCpu() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmCpu() FAILUR ". $var. "\n";

			// *** TEST CASE 10 *** //
			$var = $testObj->getmEdge();$allCnt++;
			if($var != NULL){									echo " - [OK] getmEdge() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmEdge() FAILUR ". $var. "\n";
			// *** TEST CASE 11 *** //
			$oldVar = $var;
			$testObj->setmEdge($oldVar);$allCnt++;
			$var = $testObj->getmEdge();
			if($var == $oldVar){								echo " - [OK] setmEdge() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmEdge() FAILUR ". $var. "\n";

			// *** TEST CASE 12 *** //
			$var = $testObj->getmPassEnaB();$allCnt++;
			if($var == 0){										echo " - [OK] getmPassEnaB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmPassEnaB() FAILUR ". $var. "\n";
			// *** TEST CASE 13 *** //
			$testObj->setmPassEnaB($testVar);$allCnt++;
			$var = $testObj->getmPassEnaB();
			if($var == $testVar){								echo " - [OK] setmPassEnaB() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmPassEnaB() FAILUR ". $var. "\n";

			// *** TEST CASE 14 *** //
			$var = $testObj->getmPassEnaW();$allCnt++;
			if($var == 0){										echo " - [OK] getmPassEnaW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmPassEnaW() FAILUR ". $var. "\n";
			// *** TEST CASE 15 *** //
			$testObj->setmPassEnaW($testVar);$allCnt++;
			$var = $testObj->getmPassEnaW();
			if($var == $testVar){								echo " - [OK] setmPassEnaW() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmPassEnaW() FAILUR ". $var. "\n";

			// *** TEST CASE 16 *** //
			$var = $testObj->getmGameEndSts();$allCnt++;
			if($var == 0){										echo " - [OK] getmGameEndSts() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmGameEndSts() FAILUR ". $var. "\n";
			// *** TEST CASE 17 *** //
			$testObj->setmGameEndSts($testVar);$allCnt++;
			$var = $testObj->getmGameEndSts();
			if($var == $testVar){								echo " - [OK] setmGameEndSts() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmGameEndSts() FAILUR ". $var. "\n";

			// *** TEST CASE 18 *** //
			$var = $testObj->getmPlayLock();$allCnt++;
			if($var == 0){										echo " - [OK] getmPlayLock() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getmPlayLock() FAILUR ". $var. "\n";
			// *** TEST CASE 19 *** //
			$testObj->setmPlayLock($testVar);$allCnt++;
			$var = $testObj->getmPlayLock();
			if($var == $testVar){								echo " - [OK] setmPlayLock() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setmPlayLock() FAILUR ". $var. "\n";

			// *** TEST CASE 20 *** //
			$var = $testObj->getViewMsgDlg();$allCnt++;
			if($var != NULL){									echo " - [OK] getViewMsgDlg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getViewMsgDlg() FAILUR ". $var. "\n";
			// *** TEST CASE 21 *** //
			$oldVar = $var;
			$testObj->setViewMsgDlg($oldVar);$allCnt++;
			$var = $testObj->getViewMsgDlg();
			if($var == $oldVar){								echo " - [OK] setViewMsgDlg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setViewMsgDlg() FAILUR ". $var. "\n";

			// *** TEST CASE 22 *** //
			$var = $testObj->getDrawSingle();$allCnt++;
			if($var != NULL){									echo " - [OK] getDrawSingle() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getDrawSingle() FAILUR ". $var. "\n";
			// *** TEST CASE 23 *** //
			$oldVar = $var;
			$testObj->setDrawSingle($oldVar);$allCnt++;
			$var = $testObj->getDrawSingle();
			if($var == $oldVar){								echo " - [OK] setDrawSingle() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setDrawSingle() FAILUR ". $var. "\n";

			// *** TEST CASE 24 *** //
			$var = $testObj->getCurColMsg();$allCnt++;
			if($var != NULL){									echo " - [OK] getCurColMsg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getCurColMsg() FAILUR ". $var. "\n";
			// *** TEST CASE 25 *** //
			$oldVar = $var;
			$testObj->setCurColMsg($oldVar);$allCnt++;
			$var = $testObj->getCurColMsg();
			if($var == $oldVar){								echo " - [OK] setCurColMsg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setCurColMsg() FAILUR ". $var. "\n";

			// *** TEST CASE 26 *** //
			$var = $testObj->getCurStsMsg();$allCnt++;
			if($var != NULL){									echo " - [OK] getCurStsMsg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] getCurStsMsg() FAILUR ". $var. "\n";
			// *** TEST CASE 27 *** //
			$oldVar = $var;
			$testObj->setCurStsMsg($oldVar);$allCnt++;
			$var = $testObj->getCurStsMsg();
			if($var == $oldVar){								echo " - [OK] setCurStsMsg() SUCCESS\n";$curCnt++;}
			else												echo " - [Error] setCurStsMsg() FAILUR ". $var. "\n";

			// *** TEST CASE 28 *** //
			// リセット時は盤面描画と情報消去で各座標が2回通知されることを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 0);
			$draws = $this->eventsOf($events, "draw");
			$coordinates = array();
			foreach ($draws as $event) {
				$coordinates[$event[1] . "," . $event[2]] = true;
			}
			$resetOk = count($draws) === 128 && count($coordinates) === 64;
			$resetOk = $resetOk && $play->getmCurColor() === 1 && $play->getmPlayLock() === 0;
			$resetOk = $resetOk && in_array(array("sts", "プレイヤー1 = 2 プレイヤー2 = 2"), $this->eventsOf($events, "sts"), true);
			if ($resetOk) {
				echo " - [OK] reset() two-pass drawing SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] reset expected 128 draws, 64 coordinates, black turn, 2:2 and unlocked; got ". count($draws). ", ". count($coordinates). ", ". $play->getmCurColor(). ", ". $play->getmPlayLock(). " FAILUR \n";
			}

			// *** TEST CASE 29 *** //
			// 初期盤で合法手は1手進み、違法手は盤・手番・履歴を変えないことを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 0);
			$board = $play->getmReversi();
			$before = $board->getHistoryCnt();
			$events = array();
			$play->reversiPlay(2, 4);
			$placed = false;
			$flipped = false;
			foreach ($this->eventsOf($events, "draw") as $event) {
				if ($event[1] === 2 && $event[2] === 4 && $event[3] === 1) {
					$placed = true;
				}
				if ($event[1] === 3 && $event[2] === 4 && $event[3] === 1) {
					$flipped = true;
				}
			}
			$legalOk = $board->getHistoryCnt() === $before + 1 && $play->getmCurColor() === 2 && $placed && $flipped;
			if ($legalOk) {
				echo " - [OK] reversiPlay() legal move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] legal move expected history ". ($before + 1). ", white turn, placed (2,4) and flipped (3,4); got ". $board->getHistoryCnt(). ", ". $play->getmCurColor(). ", ". (int)$placed. ", ". (int)$flipped. " FAILUR \n";
			}
			$allCnt++;
			$events = array();
			$before = $board->getHistoryCnt();
			$snapshot = $board->getmMasuSts();
			$play->reversiPlay(0, 0);
			$illegalOk = in_array(array("dlg", "エラー", "そのマスには置けません。"), $events, true);
			$illegalOk = $illegalOk && $board->getHistoryCnt() === $before;
			$illegalOk = $illegalOk && $board->getmMasuSts() === $snapshot && $play->getmCurColor() === 2;
			if ($illegalOk) {
				echo " - [OK] reversiPlay() illegal move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] illegal move expected unchanged board/turn/history and error dialog; got history ". $board->getHistoryCnt(). ", turn ". $play->getmCurColor(). " FAILUR \n";
			}

			// *** TEST CASE 30 *** //
			// CPU応手が停止せず、手がない時はパス通知または終局を記録することを確認する。
			$allCnt++;
			$violations = 0;
			$turns = 0;
			$finished = 0;
			$games = 0;
			$seedLimits = array(20, 20, 8);
			foreach ($seedLimits as $kind => $seedLimit) {
				for ($seed = 0; $seed < $seedLimit; $seed++) {
					srand($seed);
					$events = array();
					$play = $this->newPlay($events, 0, $kind, 1, 0, 0, ($kind === 2) ? 6 : 8);
					$board = $play->getmReversi();
					$guard = 0;
					while ($play->getmGameEndSts() === 0 && $guard < 130) {
						$guard++;
						$legal = array();
						for ($y = 0; $y < 8; $y++) {
							for ($x = 0; $x < 8; $x++) {
								if ($board->getMasuStsEna(1, $y, $x) !== 0) {
									$legal[] = array($y, $x);
								}
							}
						}
						if (count($legal) === 0) {
							$play->reversiPlay(0, 0);
							continue;
						}
						$move = $legal[0];
						$history = $board->getHistoryCnt();
						$eventStart = count($events);
						$play->reversiPlay($move[0], $move[1]);
						$turns++;
						if ($board->getHistoryCnt() < $history + 2) {
							$passOrEnd = $play->getmGameEndSts() === 1;
							foreach (array_slice($events, $eventStart) as $event) {
								if ($event[0] === "dlg" && $event[2] === "CPUはパスです。") {
									$passOrEnd = true;
								}
							}
							if (!$passOrEnd) {
								$violations++;
							}
						}
					}
					if ($play->getmGameEndSts() === 1) {
						$finished++;
					}
					$games++;
				}
			}
			if ($violations === 0 && $turns > 0 && $finished === $games && $games === 48) {
				echo " - [OK] reversiPlayCpu() deterministic seeds SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] CPU expected zero violations, turns > 0 and 48 finished games; got ". $violations. ", ". $turns. ", ". $finished. "/". $games. " FAILUR \n";
			}

			// 人間が白番なら、乱数に関わらずCPUの黒が必ず初手を打ってから始まることを確認する。
			$allCnt++;
			$openings = 0;
			for ($seed = 0; $seed < 100; $seed++) {
				srand($seed);
				$events = array();
				$play = $this->newPlay($events, 0, 0, 2, 0, 0);
				if ($play->getmReversi()->getHistoryCnt() === 1) {
					$openings++;
				}
			}
			if ($openings === 100) {
				echo " - [OK] reset() CPU opening move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] CPU opening expected 100 of 100 games; got ". $openings. " FAILUR \n";
			}

			// CPU戦の着手後、設定した思考時間の待ちが通知されることを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 0, 0, 1, 0, 0);
			$play->getmSetting()->setmPlayCpuInterVal(321);
			$events = array();
			$play->reversiPlay(2, 4);
			if (in_array(array("wait", 321), $events, true)) {
				echo " - [OK] CPU wait notification SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] expected a 321 msec wait; got ". json_encode($this->eventsOf($events, "wait")). " FAILUR \n";
			}

			// 強いCPUは探索最善手から選び、走査順の先頭を選ばないことを確認する。
			$allCnt++;
			$strongOk = true;
			for ($seed = 0; $seed < 5; $seed++) {
				srand($seed);
				$events = array();
				$play = $this->newPlay($events, 0, 2, 1, 0, 0);
				$diagram = array("........", "........", "..WB....", "...BW...", "....WB..", ".....BW.", "........", "....BW..");
				$this->setBoardFromDiagram($play->getmReversi(), $diagram);
				$board = $play->getmReversi();
				$moves = array();
				for ($y = 0; $y < 8; $y++) {
					for ($x = 0; $x < 8; $x++) {
						if ($board->getMasuStsEna(1, $y, $x) != 0) {
							$moves[] = array($y, $x);
						}
					}
				}
				$search = new ReversiSearch($board->getmMasuSts(), 8, 100000);
				$best = $search->best($moves, 1);
				$play->reversiPlayCpu(1, 1);
				$last = $board->getHistory($board->getHistoryCnt() - 1)->getPoint();
				$chosen = array($last->gety(), $last->getx());
				$strongOk = $strongOk && $chosen !== $moves[0] && in_array(array_search($chosen, $moves, true), $best, true);
			}
			if ($strongOk) {
				echo " - [OK] hard CPU uses search best set SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] hard CPU must choose a non-first best move; got ". json_encode($chosen). " FAILUR \n";
			}

			// 実戦の局面でも、強いCPUは盤の大きさと色に関わらず探索の最善手から選ぶことを確認する。
			$allCnt++;
			$checked = array(1 => 0, 2 => 0);
			$wrongMoves = array();
			foreach (array(6, 8) as $size) {
				for ($seed = 0; $seed < 6; $seed++) {
					srand($seed);
					$side = 1 + $seed % 2;
					$events = array();
					$play = $this->newPlay($events, 1, 2, 1, 0, 0, $size);
					$board = $play->getmReversi();
					for ($i = 0; $i < 10 || $play->getmCurColor() !== $side; $i++) {
						$color = $play->getmCurColor();
						$point = $board->getPoint($color, rand(0, $board->getPointCnt($color) - 1));
						$play->reversiPlay($point->gety(), $point->getx());
					}
					$search = new ReversiSearch($board->getmMasuSts(), $size, 100000);
					$moves = $search->legalMoves($side);
					$best = array();
					foreach ($search->best($moves, $side) as $index) {
						$best[] = $moves[$index];
					}
					$play->reversiPlayCpu($side, 1);
					$point = $board->getHistory($board->getHistoryCnt() - 1)->getPoint();
					$chosen = array($point->gety(), $point->getx());
					if (count($best) < count($moves)) {
						$checked[$side]++;
					}
					if (!in_array($chosen, $best, true)) {
						$wrongMoves[] = array($size, $side, $best, $chosen);
					}
				}
			}
			if (count($wrongMoves) === 0 && $checked[1] >= 4 && $checked[2] >= 4) {
				echo " - [OK] hard CPU follows the search in real positions SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] checked ". json_encode($checked). ", size/color/best/chosen ". json_encode($wrongMoves). " FAILUR \n";
			}

			// 人間がパスし続ける間、CPUは1手ごとに予算を半分にして応答全体を短く保つ。
			$allCnt++;
			$budgetMethod = new ReflectionMethod("ReversiPlay", "cpuBudget");
			$budgets = array();
			foreach (array(0, 1, 2) as $move) {
				$budgets[] = $budgetMethod->invoke(new ReversiPlay(), $move);
			}
			$farBudget = $budgetMethod->invoke(new ReversiPlay(), 70);
			$events = array();
			$play = $this->newPlay($events, 0, 2, 1, 0, 0, 8, new RecordingReversiPlay());
			$row = ".BWWWWWW";
			$empty = "........";
			$diagram = array($row, $empty, $empty, $row, $empty, $empty, $row, $empty);
			$this->setBoardFromDiagram($play->getmReversi(), $diagram);
			$play->reversiPlaySub(1, 2);
			$budgetOk = $budgets === array(100000, 50000, 25000) && $farBudget >= 0;
			if ($budgetOk && $play->cpuMoves === array(0, 1, 2)) {
				echo " - [OK] hard CPU budget shrinks per move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] budgets ". json_encode($budgets). ", moves ". json_encode($play->cpuMoves). " FAILUR \n";
			}

			// やや強い CPU は盤面サイズで予算を制限し、後の応答では手数予算も適用する。
			$levelBudgetMethod = new ReflectionMethod("ReversiPlay", "levelBudget");
			$levelBudgets = array();
			foreach (array(6, 8, 16) as $size) $levelBudgets[] = $levelBudgetMethod->invoke(new ReversiPlay(), 0, $size);
			$shrunkLevelBudget = $levelBudgetMethod->invoke(new ReversiPlay(), 4, 8);
			$allCnt++;
			if ($levelBudgets === array(3600, 6400, 25600) && $shrunkLevelBudget === 6250 && $budgets[0] === 100000) {
				echo " - [OK] fair CPU budget caps by board size and move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] fair budgets ". json_encode(array($levelBudgets, $shrunkLevelBudget)). " FAILUR \n";
			}

			// 読む量で最善手が分かれる局面。やや強い CPU は 0,5 を、深く読む強い CPU は 4,3 を選ぶ。
			$allCnt++;
			$chosen = array();
			foreach (array(3, 2) as $type) {
				$events = array();
				$play = $this->newPlay($events, 1, $type, 1, 0, 0, 6);
				$board = $play->getmReversi();
				$color = 1;
				foreach (explode(" ", "13 12 11 02 31 24 01 42 03 40 35 14 21 34") as $move) {
					if ($board->getColorEna($color) != 0) $color = 3 - $color;
					$board->setMasuSts($color, (int)$move[0], (int)$move[1]);
					$color = 3 - $color;
				}
				$play->reversiPlayCpu(1, 1);
				$point = $board->getHistory(14)->getPoint();
				$chosen[] = array($board->getHistoryCnt(), $point->gety(), $point->getx());
			}
			if ($chosen === array(array(15, 0, 5), array(15, 4, 3))) {
				echo " - [OK] fair CPU looks less far ahead than the strong CPU SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] fair and strong CPU chose ". json_encode($chosen). " FAILUR \n";
			}

			// 普通のCPUの手は、記録した10局と1手も変わらない。82beb43 からの違いは、角の隣の判断を直した2局だけ (#79)。
			$allCnt++;
			$record = "";
			for ($seed = 0; $seed < 10; $seed++) {
				srand($seed);
				$events = array();
				$play = $this->newPlay($events, 0, 1, 1, 0, 0);
				$board = $play->getmReversi();
				while ($play->getmGameEndSts() === 0) {
					$y = 0;
					$x = 0;
					if ($board->getPointCnt(1) > 0) {
						$y = $board->getPoint(1, 0)->gety();
						$x = $board->getPoint(1, 0)->getx();
					}
					$play->reversiPlay($y, $x);
				}
				for ($i = 0; $i < $board->getHistoryCnt(); $i++) {
					$history = $board->getHistory($i);
					$record .= $history->getColor(). $history->getPoint()->gety(). ",". $history->getPoint()->getx(). ";";
				}
			}
			if (md5($record) === "66a2810deca7d287f7c921f4fb15bb87") {
				echo " - [OK] normal CPU plays as before SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] normal CPU moves changed; got ". md5($record). " FAILUR \n";
			}

			// *** TEST CASE 31 *** //
			// 強いCPUの設定では、人の着手・CPUの着手・CPUの初手のどれでも、使わない解析を実行しないことを確認する。
			$allCnt++;
			$wrong = array();
			foreach (array(array("two players", 1, 1, 1), array("CPU reply", 0, 1, 1), array("CPU opening", 0, 2, 0)) as $case) {
				$events = array();
				$play = $this->newPlay($events, $case[1], 2, $case[2], 0, 0);
				if ($case[3]) {
					$play->reversiPlay(2, 4);
				}
				$board = $play->getmReversi();
				$copy = unserialize(serialize($board));
				$copy->AnalysisReversi(0, 0);
				if ($board->getHistoryCnt() === 0 || $this->hasAnalysis($board) || !$this->hasAnalysis($copy)) {
					$wrong[] = $case[0];
				}
			}
			if ($wrong === array()) {
				echo " - [OK] hard level skips the unused analysis SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] hard level expected no analysis; wrong in ". implode(", ", $wrong). " FAILUR \n";
			}

			// *** TEST CASE 32 *** //
			// アシスト消去は文字列0で全座標に先行し、ONの合法手描画は消去後に届くことを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 1, 0);
			$events = array();
			$play->reversiPlay(2, 4);
			$erasures = array();
			$normalMove = false;
			foreach ($events as $index => $event) {
				if ($event[0] === "draw" && $event[5] === "0") {
					$erasures[$event[1] . "," . $event[2]] = $index;
				}
				if ($event[0] === "draw" && $event[1] === 2 && $event[2] === 4 && is_int($event[5])) {
					$normalMove = $index;
				}
			}
			$assistOn = count($erasures) === 64 && $normalMove !== false;
			$assistOn = $assistOn && max($erasures) < $normalMove;
			$events = array();
			$offPlay = $this->newPlay($events, 1, 0, 1, 0, 0);
			$events = array();
			$offPlay->reversiPlay(2, 4);
			$assistOff = true;
			foreach ($events as $event) {
				if ($event[0] === "draw" && $event[5] === "0") {
					$assistOff = false;
				}
			}
			if ($assistOn && $assistOff) {
				echo " - [OK] assist erase ordering SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] assist expected 64 erasures before integer move and no OFF erasures; got ". count($erasures). ", ". json_encode($normalMove). ", ". (int)$assistOff. " FAILUR \n";
			}

			// *** TEST CASE 33 *** //
			// 黒が最後の合法手を打つと白がパスし、対戦人数に応じた文言が記録されることを確認する。
			$allCnt++;
			$passMessages = array();
			$diagram = array(".WB.....", "........", "........", "........", "........", "........", "........", ".WBBBBBB");
			foreach (array(1, 0) as $mode) {
				$events = array();
				$play = $this->newPlay($events, $mode, 0, 1, 0, 0);
				$this->setBoardFromDiagram($play->getmReversi(), $diagram);
				$events = array();
				$play->reversiPlay(0, 0);
				$expected = $mode === 1 ? "プレイヤー2はパスです。" : "CPUはパスです。";
				$passMessages[] = in_array(array("dlg", "", $expected), $events, true);
			}
			$events = array();
			$humanPass = $this->newPlay($events, 0, 0, 2, 0, 0);
			$humanPass->reversiPlayPass(2);
			$passMessages[] = in_array(array("dlg", "", "あなたはパスです。"), $events, true);
			if ($passMessages === array(true, true, true)) {
				echo " - [OK] reversiPlayPass() both sides SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] pass expected player2, CPU and you messages; got ". json_encode($passMessages). " FAILUR \n";
			}

			// *** TEST CASE 34 *** //
			// 規定盤からの終局枚数と二人対戦・一人対戦それぞれの勝者全文を確認する。
			$allCnt++;
			$endResults = array();
			foreach (array(1, 0) as $mode) {
				$events = array();
				$play = $this->newPlay($events, $mode, 0, 1, 0, 0);
				$this->setBoardFromDiagram($play->getmReversi(), array_merge(array(".WBBBBBB"), array_fill(0, 7, "BBBBBBBB")));
				$events = array();
				$play->reversiPlay(0, 0);
				$expected = "プレイヤー1 = 64 プレイヤー2 = 0\n". ($mode === 1 ? "プレイヤー1の勝ちです。" : "あなたの勝ちです。");
				$endResults[] = in_array(array("dlg", "ゲーム終了", $expected), $events, true) && $play->getmGameEndSts() === 1;
			}
			$events = array();
			$loss = $this->newPlay($events, 0, 0, 1, 0, 0);
			$this->setBoardFromDiagram($loss->getmReversi(), array("WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "BWWWWWWW"));
			$loss->setmCurColor(1);
			$loss->reversiPlayEnd();
			$endResults[] = in_array(array("dlg", "ゲーム終了", "プレイヤー1 = 1 プレイヤー2 = 63\nあなたの負けです。"), $events, true);
			$events = array();
			$draw = $this->newPlay($events, 1, 0, 1, 0, 0);
			$this->setBoardFromDiagram($draw->getmReversi(), array("BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW", "WWWWWWWW"));
			$draw->reversiPlayEnd();
			$endResults[] = in_array(array("dlg", "ゲーム終了", "プレイヤー1 = 32 プレイヤー2 = 32\n引き分けです。"), $events, true);
			if ($endResults === array(true, true, true, true)) {
				echo " - [OK] reversiPlayEnd() results SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] end messages expected exact 64:0 win, loss and 32:32 draw; got ". json_encode($endResults). " FAILUR \n";
			}

			// *** TEST CASE 35 *** //
			// 終了アニメーションが63対1を保ち、手番と枚数表示を消去して再表示することを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 1);
			$this->setBoardFromDiagram($play->getmReversi(), array("WBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB", "BBBBBBBB"));
			$events = array();
			$play->reversiPlayEnd();
			$colErase = array_search(array("col", ""), $events, true);
			$stsErase = array_search(array("sts", ""), $events, true);
			$colAgain = false;
			$stsAgain = false;
			foreach ($events as $index => $event) {
				if ($event[0] === "col" && $event[1] !== "" && $index > $colErase) {
					$colAgain = true;
				}
				if ($event[0] === "sts" && $event[1] !== "" && $index > $stsErase) {
					$stsAgain = true;
				}
			}
			$animOk = $play->getmReversi()->getBetCnt(1) === 63 && $play->getmReversi()->getBetCnt(2) === 1;
			$animOk = $animOk && $colErase !== false && $stsErase !== false && $colAgain && $stsAgain;
			if ($animOk) {
				echo " - [OK] gameEndAnimExec() counts and redisplay SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] animation expected 63:1 and erased then restored displays; got ". $play->getmReversi()->getBetCnt(1). ":". $play->getmReversi()->getBetCnt(2). " FAILUR \n";
			}

			// *** TEST CASE 36 *** //
			// セッション復元後も設定・盤・手番が保たれ、次の合法手を通知することを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 2, 1, 0, 0);
			$play->reversiPlay(2, 4);
			$board = $play->getmReversi();
			$history = $board->getHistoryCnt();
			$copy = unserialize(serialize($play));
			$same = $copy->getmCurColor() === $play->getmCurColor();
			$same = $same && $copy->getmSetting()->getmType() === 2;
			$same = $same && $copy->getmReversi()->getmMasuSts() === $board->getmMasuSts();
			$same = $same && $copy->getmReversi()->getHistoryCnt() === $history;
			$events2 = array();
			$this->attachEvents($copy, $events2);
			$point = $copy->getmReversi()->getPoint(2, 0);
			$copy->reversiPlay($point->gety(), $point->getx());
			if ($same && $copy->getmReversi()->getHistoryCnt() === $history + 1 && count($this->eventsOf($events2, "draw")) > 0) {
				echo " - [OK] session serialization and resumed move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] restored session expected next history ". ($history + 1). "; got ". $copy->getmReversi()->getHistoryCnt(). " FAILUR \n";
			}

			// *** TEST CASE 37 *** //
			// Delegateは登録順に呼び出し、最後の戻り値を返し、削除した関数を呼ばないことを確認する。
			$allCnt++;
			$delegate = new Delegate();
			$seen = array();
			$one = function($value) use (&$seen) {
				$seen[] = "a" . $value;
				return "first";
			};
			$two = function($value) use (&$seen) {
				$seen[] = "b" . $value;
				return "last";
			};
			$delegate->add($one)->add($two);
			$returned = $delegate("!");
			$delegate->remove($one);
			$delegate("?");
			if ($returned === "last" && $seen === array("a!", "b!", "b?")) {
				echo " - [OK] Delegate add/invoke/remove SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] Delegate expected [a!,b!,b?] and last return; got ". json_encode($seen). ", ". json_encode($returned). " FAILUR \n";
			}

			// *** TEST CASE 38 *** //
			// 強制再描画は情報表示または消去も含め、各座標を2周して通知することを確認する。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 0);
			$events = array();
			$play->drawUpdateForcibly(0);
			$draws = $this->eventsOf($events, "draw");
			$coordinates = array();
			foreach ($draws as $event) {
				$coordinates[$event[1] . "," . $event[2]] = true;
			}
			$fullDrawOk = count($draws) === 128 && count($coordinates) === 64;
			$events = array();
			$play->sendDrawMsg(0, 0);
			$singleOk = count($this->eventsOf($events, "draw")) === 1;
			$events = array();
			$play->sendDrawInfoMsg(0, 0);
			$infoOk = count($this->eventsOf($events, "draw")) === 1;
			$events = array();
			$play->drawUpdate(0);
			$updateOk = count($this->eventsOf($events, "col")) > 0 && count($this->eventsOf($events, "sts")) > 0;
			if ($fullDrawOk && $singleOk && $infoOk && $updateOk) {
				echo " - [OK] drawing and message dispatch SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] draw expected 128/64 coordinates, single/info and labels; got ". count($draws). ", ". count($coordinates). ", ". (int)$singleOk. ", ". (int)$infoOk. ", ". (int)$updateOk. " FAILUR \n";
			}

			// *** TEST CASE 39 *** //
			// 相手のパス後、続けて打つ人の合法手が、アシストありのときだけ描かれることを確認する。
			$allCnt++;
			$hints = array();
			foreach (array(1, 0) as $assist) {
				$events = array();
				$play = $this->newPlay($events, 1, 2, 1, $assist, 0, 6);
				foreach (array("31", "43", "54", "53", "44", "45", "24", "55") as $move) {
					$events = array();
					$play->reversiPlay((int)$move[0], (int)$move[1]);
				}
				$passed = in_array(array("dlg", "", "プレイヤー1はパスです。"), $events, true) && $play->getmCurColor() === 2;
				$hints[] = array($passed, $this->hintsOf($events));
				// 一人対戦では、CPUのパス後に人の合法手を描く。
				$play = $this->newPlay($events, 0, 0, 1, $assist, 0);
				$this->setBoardFromDiagram($play->getmReversi(), array(".WB.....", "........", "........", "........", "........", "........", "........", ".WBBBBBB"));
				$events = array();
				$play->reversiPlay(0, 0);
				$hints[] = array(in_array(array("dlg", "", "CPUはパスです。"), $events, true), $this->hintsOf($events));
			}
			$expected = array(array(true, array("11", "13", "21")), array(true, array("70")), array(true, array()), array(true, array()));
			if ($hints === $expected) {
				echo " - [OK] legal moves after a pass SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] legal moves after a pass expected ". json_encode($expected). "; got ". json_encode($hints). " FAILUR \n";
			}


			// *** TEST CASE 40 *** //
			// 最後の着手通知と対局結果通知の値・順序を確認する。
			$allCnt++;
			$events = array();
			$blackStart = $this->newPlay($events, 0, 2, 1, 0, 0, 6);
			$blackStartOk = in_array(array('last', -1, -1), $events, true);
			$events = array();
			$whiteStart = $this->newPlay($events, 0, 2, 2, 0, 0, 6);
			$count = $whiteStart->getmReversi()->getHistoryCnt();
			$point = $whiteStart->getmReversi()->getHistory($count - 1)->getPoint();
			$whiteStartOk = in_array(array('last', $point->gety(), $point->getx()), $events, true);
			$movePlay = $this->newPlay($events, 0, 2, 1, 0, 0, 6);
			$events = array();
			$movePlay->reversiPlay(1, 3);
			$cpuPoint = $movePlay->getmReversi()->getHistory($movePlay->getmReversi()->getHistoryCnt() - 1)->getPoint();
			$afterDraw = 0;
			foreach ($events as $index => $event) {
				if ($event[0] === 'last' && $events[$index - 1][0] === 'draw' && array_slice($events[$index - 1], 1, 2) === array_slice($event, 1)) $afterDraw++;
			}
			$moveOk = $movePlay->getmReversi()->getHistoryCnt() === 2 && $afterDraw === 2
				&& $this->eventsOf($events, 'last') === array(array('last', 1, 3), array('last', $cpuPoint->gety(), $cpuPoint->getx()));
			// 最後の一手で終局する。アニメーションありでは石を並べ直すので、印は消える。
			$full = array_merge(array('.WBBBBBB'), array_fill(0, 7, 'BBBBBBBB'));
			$endOk = true;
			foreach (array(0 => array('last', 0, 0), 1 => array('last', -1, -1)) as $anim => $expected) {
				$play = $this->newPlay($events, 1, 0, 1, 0, $anim);
				$this->setBoardFromDiagram($play->getmReversi(), $full);
				$events = array();
				$play->reversiPlay(0, 0);
				$lasts = $this->eventsOf($events, 'last');
				$endOk = $endOk && $play->getmGameEndSts() != 0 && $lasts[0] === array('last', 0, 0) && end($lasts) === $expected;
			}
			$half = array_merge(array_fill(0, 4, 'BBBBBBBB'), array_fill(0, 4, 'WWWWWWWW'));
			$black = array_fill(0, 8, 'BBBBBBBB');
			$results = array();
			foreach (array(array(0, 2, 1, $black), array(0, 1, 2, $black), array(0, 2, 2, $half), array(1, 2, 2, $black), array(1, 0, 1, $half)) as $config) {
				$play = $this->newPlay($events, $config[0], $config[1], $config[2], 0, 0);
				$this->setBoardFromDiagram($play->getmReversi(), $config[3]);
				$events = array();
				$play->reversiPlayEnd();
				foreach ($events as $index => $event) {
					if ($event[0] === 'result') $results[] = array(array_slice($event, 1), $events[$index + 1]);
				}
			}
			$blackScore = "プレイヤー1 = 64 プレイヤー2 = 0\n";
			$halfScore = "プレイヤー1 = 32 プレイヤー2 = 32\n引き分けです。";
			$resultsOk = $results === array(
				array(array(1, 1, 2), array('dlg', 'ゲーム終了', $blackScore . 'あなたの勝ちです。')),
				array(array(1, 2, 1), array('dlg', 'ゲーム終了', $blackScore . 'あなたの負けです。')),
				array(array(0, 2, 2), array('dlg', 'ゲーム終了', $halfScore)),
				array(array(1, 0, 0), array('dlg', 'ゲーム終了', $blackScore . 'プレイヤー1の勝ちです。')),
				array(array(0, 0, 0), array('dlg', 'ゲーム終了', $halfScore))
			);
			if ($blackStartOk && $whiteStartOk && $moveOk && $endOk && $resultsOk) {
				echo " - [OK] LastMove and GameResult exact events SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] LastMove/GameResult ". json_encode(array($blackStartOk, $whiteStartOk, $moveOk, $endOk, $results), JSON_UNESCAPED_UNICODE). " FAILUR\n";
			}

			// *** TEST CASE 41 *** //
			// 続行条件は指定された七項目だけを比較し、再描画で対局状態を変えない。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 0, 6);
			$base = $play->getmSetting();
			$continueOk = $play->canContinue(clone $base);
			foreach (array('setmMode' => 0, 'setmType' => 1, 'setmPlayer' => 2, 'setmMasuCnt' => 8) as $setter => $value) {
				$changed = clone $base;
				$changed->$setter($value);
				$continueOk = $continueOk && !$play->canContinue($changed);
			}
			foreach (array('setmAssist' => 1, 'setmGameSpd' => 2, 'setmEndAnim' => 1) as $setter => $value) {
				$changed = clone $base;
				$changed->$setter($value);
				$continueOk = $continueOk && $play->canContinue($changed);
			}
			$before = serialize($play);
			$play->redraw();
			$redrawOk = serialize($play) === $before;
			$play->setmGameEndSts(1);
			$continueOk = $continueOk && !$play->canContinue($base);
			$before = serialize($play);
			$events = array();
			$play->redraw();
			$results = $this->eventsOf($events, 'result');
			$redrawOk = $redrawOk && serialize($play) === $before && count($results) === 1;
			if ($continueOk && $redrawOk) { echo " - [OK] canContinue and redraw preserve game SUCCESS\n"; $curCnt++; }
			else echo " - [Error] continue fields or redraw state/result mismatch FAILUR\n";

			// 終了アニメーションの描画間隔は速度と盤面サイズから算出する。
			$allCnt++;
			$intervalOk = true;
			foreach (array(array(0, 6, 27), array(0, 8, 15), array(0, 16, 3), array(1, 6, 83), array(1, 8, 46), array(1, 16, 11), array(2, 6, 166), array(2, 8, 93), array(2, 16, 23)) as $case) {
				$speed = $case[0];
				$size = $case[1];
				$expectedInterval = $case[2];
				$events = array();
				$play = $this->newPlay($events, 1, 0, 1, 0, 1, $size);
				$setting = $play->getmSetting();
				$setting->setmGameSpd($speed);
				$setting->setmEndDrawInterVal(10000);
				$play->continueWith($setting);
				$setting->setmEndInterVal(77);
				for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) $play->getmReversi()->setMasuStsForcibly(1, $y, $x);
				$events = array();
				$play->gameEndAnimExec();
				$total = 0;
				foreach ($events as $event) if ($event[0] === 'wait') $total += $event[1];
				$limit = $speed === 0 ? 1000 : ($speed === 1 ? 3000 : 6000);
				$intervalOk = $intervalOk && $total - 77 > 0 && $total - 77 <= $limit && $setting->getmEndDrawInterVal() === $expectedInterval;
			}
			if ($intervalOk) { echo " - [OK] game end animation intervals scale by speed and board size SUCCESS\n"; $curCnt++; }
			else echo " - [Error] game end animation interval exceeded its speed limit FAILUR\n";

			// *** TEST CASE 42 *** //
			// 待ったは、直前に打つ前の盤、手番、置けるマスへ一手ずつ戻す。CPU の応手とパスも一緒に戻る。
			$allCnt++;
			$undoOk = array();
			foreach (array(array(1, 1), array(0, 1), array(0, 2)) as $config) {
				srand(62);
				$play = $this->newPlay($events, $config[0], 0, $config[1], 1, 0, 6);
				$states = array($this->undoState($play));
				$moves = array("31", "43", "54", "53", "44", "45", "24", "55");
				$passed = false;
				for ($i = 0; $i < 8; $i++) {
					if ($config[0] === 1) $move = array((int)$moves[$i][0], (int)$moves[$i][1]);
					else {
						$point = $play->getmReversi()->getPoint($config[1], 0);
						$move = array($point->gety(), $point->getx());
					}
					$events = array();
					$play->reversiPlay($move[0], $move[1]);
					if ($play->getmGameEndSts() != 0) break;
					$passed = $passed || in_array(array("dlg", "", "プレイヤー1はパスです。"), $events, true);
					$states[] = $this->undoState($play);
				}
				$ok = count($states) > 4 && ($config[0] === 0 || $passed) && $play->getmGameEndSts() == 0 && $play->getmUndone() === 0;
				array_pop($states);
				while (count($states) > 0) {
					$expected = array_pop($states);
					$events = array();
					$play->undo();
					$list = $this->eventsOf($events, "moves");
					$ok = $ok && $this->undoState($play) === $expected && $play->getmUndone() === 1 && count($list) === 1 && $list[0][2] === (count($states) > 0 ? 1 : 0);
				}
				// 白番の一手目は CPU の石で、戻せない。
				$before = serialize($play);
				$play->undo();
				$ok = $ok && serialize($play) === $before && $play->getmReversi()->getHistoryCnt() === ($config[1] === 2 ? 1 : 0);
				$play->reset();
				$undoOk[] = $ok && $play->getmUndone() === 0;
			}
			if ($undoOk === array(true, true, true)) {
				echo " - [OK] undo returns to the state before each move SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] undo returns to the state before each move ". json_encode($undoOk). " FAILUR\n";
			}

			// *** TEST CASE 43 *** //
			// 棋譜は毎回一度だけ通知する。終局後は戻せず、待ったを使った対局は戦績に数えない。
			$allCnt++;
			$events = array();
			$play = $this->newPlay($events, 1, 0, 1, 0, 0, 6);
			$got = array($this->eventsOf($events, "moves"));
			foreach (array(array(1, 3), array(1, 3), array(1, 2)) as $move) {
				$events = array();
				$play->reversiPlay($move[0], $move[1]);
				$got[] = $this->eventsOf($events, "moves");
			}
			$movesOk = $got === array(array(array("moves", "", 0)), array(array("moves", "1d2", 1)), array(array("moves", "1d2", 1)), array(array("moves", "1d2 2c2", 1)));
			$ends = array();
			foreach (array(0, 1) as $mode) {
				$play = $this->newPlay($events, $mode, 2, 1, 0, 0);
				$this->setBoardFromDiagram($play->getmReversi(), array_merge(array('.WBBBBBB'), array_fill(0, 7, 'BBBBBBBB')));
				$play->setmUndone(1);
				$play = unserialize(serialize($play));
				$this->attachEvents($play, $events);
				$events = array();
				$play->reversiPlay(0, 0);
				$dialogs = $this->eventsOf($events, "dlg");
				$ends[] = array($this->eventsOf($events, "moves"), $this->eventsOf($events, "result"), end($dialogs));
				$before = serialize($play);
				$play->undo();
				$movesOk = $movesOk && serialize($play) === $before;
			}
			$score = "プレイヤー1 = 64 プレイヤー2 = 0\n";
			$movesOk = $movesOk && $ends === array(
				array(array(array("moves", "1a1", 0)), array(array("result", 1, 0, 0)), array("dlg", "ゲーム終了", $score . "あなたの勝ちです。\n待ったを使ったので、戦績には数えません。")),
				array(array(array("moves", "1a1", 0)), array(array("result", 1, 0, 0)), array("dlg", "ゲーム終了", $score . "プレイヤー1の勝ちです。"))
			);
			if ($movesOk) {
				echo " - [OK] Moves and the result after an undo SUCCESS\n";
				$curCnt++;
			} else {
				echo " - [Error] Moves and the result after an undo ". json_encode(array($got, $ends), JSON_UNESCAPED_UNICODE). " FAILUR\n";
			}

		}else{
			echo " - [Error] Class Create FAILUR\n";
		}
		echo "**************************\n";
		$result = "FAILUR";

		if($curCnt == $allCnt) $result = "SUCCESS";
		echo "[TestReversiPlay] End $curCnt / $allCnt ". $result. "\n\n";
	}
	/// 待ったの前後で比べる対局の状態
	private function undoState($play)
	{
		$board = $play->getmReversi();
		$ena = array();
		foreach ($board->getmMasuSts() as $y => $row) {
			foreach ($row as $x => $status) $ena[] = array($board->getMasuStsEna(1, $y, $x), $board->getMasuStsEna(2, $y, $x));
		}
		return array($board->getmMasuSts(), $play->getmCurColor(), $board->getHistoryCnt(), $ena);
	}

	private function newPlay(&$events, $mode, $type, $player, $assist, $anim, $size = 8, $play = NULL)
	{
		if ($play === NULL) {
			$play = new ReversiPlay();
		}
		$setting = new ReversiSetting();
		$setting->setmMode($mode);$setting->setmType($type);$setting->setmPlayer($player);$setting->setmAssist($assist);$setting->setmMasuCnt($size);$setting->setmGameSpd(0);$setting->setmEndAnim($anim);
		$play->setmSetting($setting);
		$this->attachEvents($play, $events);
		$play->reset();
		return $play;
	}


	/// 解析済みの値が一つでも残っているか
	private function hasAnalysis($board)
	{
		foreach (array($board->getmMasuStsAnzB(), $board->getmMasuStsAnzW()) as $rows) {
			foreach ($rows as $row) {
				foreach ($row as $value) {
					if ($value->getGoodPoint() != 0 || $value->getBadPoint() != 0) {
						return true;
					}
				}
			}
		}
		return false;
	}

	private function setBoardFromDiagram($board, $diagram)
	{
		for ($y = 0; $y < 8; $y++) {
			for ($x = 0; $x < 8; $x++) {
				$cell = $diagram[$y][$x];
				$status = $cell === "B" ? 1 : ($cell === "W" ? 2 : 0);
				$board->setMasuStsForcibly($status, $y, $x);
			}
		}
		$board->AnalysisReversi(0, 0);
		$board->AnalysisReversi(0, 0);
	}

	private function attachEvents($play, &$events)
	{
		$play->setViewMsgDlg(new Delegate());$play->getViewMsgDlg()->add(function($title,$msg)use(&$events){$events[]=array("dlg",$title,$msg);});
		$play->setDrawSingle(new Delegate());$play->getDrawSingle()->add(function($y,$x,$sts,$bk,$text)use(&$events){$events[]=array("draw",$y,$x,$sts,$bk,$text);});
		$play->setCurColMsg(new Delegate());$play->getCurColMsg()->add(function($text)use(&$events){$events[]=array("col",$text);});
		$play->setCurStsMsg(new Delegate());$play->getCurStsMsg()->add(function($text)use(&$events){$events[]=array("sts",$text);});
		$play->setWait(new Delegate());$play->getWait()->add(function($time)use(&$events){$events[]=array("wait",$time);});
		$play->setLastMove(new Delegate());$play->getLastMove()->add(function($y,$x)use(&$events){$events[]=array("last",$y,$x);});
		$play->setGameResult(new Delegate());$play->getGameResult()->add(function($winner,$player,$level)use(&$events){$events[]=array("result",$winner,$player,$level);});
		$play->setMoves(new Delegate());$play->getMoves()->add(function($text,$canUndo)use(&$events){$events[]=array("moves",$text,$canUndo ? 1 : 0);});
	}

	/// 最後に置ける場所として描かれているマス
	private function hintsOf($events)
	{
		$last = array();
		foreach ($this->eventsOf($events, "draw") as $event) {
			$last[$event[1]. $event[2]] = $event[4];
		}
		$hints = array_map("strval", array_keys(array_filter($last)));
		sort($hints);
		return $hints;
	}

	private function eventsOf($events, $type)
	{
		return array_values(array_filter($events,function($event)use($type){return $event[0]==$type;}));
	}

}

////////////////////////////////////////////////////////////////////////////////
///	@class		RecordingReversiPlay
///	@brief		CPU が何手目として呼ばれたかを記録するテスト用クラス
///
////////////////////////////////////////////////////////////////////////////////
class RecordingReversiPlay extends ReversiPlay
{
	public $cpuMoves = array();

	public function reversiPlayCpu($color, $cpuEna, $move = 0)
	{
		if ($cpuEna == 1) {
			$this->cpuMoves[] = $move;
		}
		return parent::reversiPlayCpu($color, $cpuEna, $move);
	}
}

?>
