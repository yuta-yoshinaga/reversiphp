<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestReversiSearch.php
///	@brief			リバーシ先読み探索テストドライバー
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiSearch.php");
require_once("../Model/Reversi.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		TestReversiSearch
///	@brief		リバーシ先読み探索テストドライバー
///
////////////////////////////////////////////////////////////////////////////////
class TestReversiSearch
{
	private $_passed = 0;
	private $_total = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			全検査を実行
	///	@fn				test_run()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->_passed = 0;
		$this->_total = 0;
		echo "[TestReversiSearch] Start\n";
		$this->testRules();
		$this->testEndgame();
		$this->testCorners();
		$this->testBudget();
		$this->testOpening();
		$this->testEstimate();
		$this->testFirstMoveExclusion();
		$this->testBoardPreserved();
		$result = ($this->_passed == $this->_total) ? "SUCCESS" : "FAILUR";
		echo "[TestReversiSearch] End $this->_passed / $this->_total $result\n\n";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			Reversi クラスと合法手・着手結果・違法手拒否が一致することを守る
	///	@fn				testRules()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testRules()
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$none = ReversiConst::$REVERSI_STS_NONE;
		$checked = 0;
		$legalMismatches = 0;
		$boardMismatches = 0;
		$emptyChecked = 0;
		$emptyFailed = 0;
		$occupiedChecked = 0;
		$occupiedFailed = 0;
		$legalDetail = null;
		$boardDetail = null;
		$emptyDetail = null;
		$occupiedDetail = null;

		// 盤サイズ 6 (3局), 8 (3局), 20 (1局) を種固定で終局まで照合する
		foreach (array(6 => 3, 8 => 3, 20 => 1) as $size => $games) {
			for ($gameIndex = 0; $gameIndex < $games; $gameIndex++) {
				srand(41000 + $size * 100 + $gameIndex);
				$game = new Reversi($size, 20);
				$game->reset();
				$color = $black;
				while ($game->getGameEndSts() === 0) {
					$fullBoard = $game->getmMasuSts();
					$board = $this->cropBoard($fullBoard, $size);
					$search = new ReversiSearch($fullBoard, $size, 1);

					// 毎手、両色の合法手一覧が Reversi と完全一致することを守る
					$expectedBySide = array();
					foreach (array($black, $white) as $side) {
						$expected = $this->reversiLegalMoves($game, $side, $size);
						$expectedBySide[$side] = $expected;
						$actual = $search->legalMoves($side);
						if ($actual !== $expected) {
							$legalMismatches++;
							if ($legalDetail === null) {
								$legalDetail = array(
									'size' => $size,
									'side' => $side,
									'expected' => $expected,
									'actual' => $actual
								);
							}
						}
					}
					$checked++;

					$side = $color;
					if ($game->getColorEna($side) !== 0) {
						$side = $this->opponent($side);
					}
					$legal = $expectedBySide[$side];

					// 合法手でない空きマスで playMove が false を返し盤が変わらないことを守る
					$emptyCell = $this->findCell($board, $none, $legal, true);
					if ($emptyCell !== null) {
						$emptyChecked++;
						$failure = $this->checkInvalidMove($search, $size, $emptyCell, $side);
						if ($failure !== null) {
							$emptyFailed++;
							if ($emptyDetail === null) {
								$emptyDetail = $failure;
							}
							$search = new ReversiSearch($fullBoard, $size, 1);
						}
					}

					// 駒のあるマスで playMove が false を返し盤が変わらないことを守る
					$occupiedCell = $this->findCell($board, $none, $legal, false);
					if ($occupiedCell !== null) {
						$occupiedChecked++;
						$failure = $this->checkInvalidMove($search, $size, $occupiedCell, $side);
						if ($failure !== null) {
							$occupiedFailed++;
							if ($occupiedDetail === null) {
								$occupiedDetail = $failure;
							}
							$search = new ReversiSearch($fullBoard, $size, 1);
						}
					}

					// 合法手を着手した後の盤面が Reversi と全マス一致することを守る
					$move = $legal[array_rand($legal)];
					$moved = $search->playMove($move[0], $move[1], $side);
					$game->setMasuSts($side, $move[0], $move[1]);
					$actualBoard = $search->board();
					$expectedBoard = $this->cropBoard($game->getmMasuSts(), $size);
					if (!$moved || $actualBoard !== $expectedBoard) {
						$boardMismatches++;
						if ($boardDetail === null) {
							$boardDetail = array(
								'size' => $size,
								'move' => $move,
								'moved' => $moved,
								'expected' => $expectedBoard,
								'actual' => $actualBoard
							);
						}
					}
					$color = $this->opponent($side);
				}
			}
		}

		$this->record("rules legal moves match", $legalMismatches === 0, 0,
			array('mismatches' => $legalMismatches, 'first' => $legalDetail));
		$this->record("rules played boards match", $boardMismatches === 0, 0,
			array('mismatches' => $boardMismatches, 'first' => $boardDetail));
		$this->record("rules invalid empty rejected", $emptyFailed === 0 && $emptyChecked > 0,
			array('failures' => 0, 'minChecks' => 1),
			array('failures' => $emptyFailed, 'checks' => $emptyChecked, 'first' => $emptyDetail));
		$this->record("rules invalid occupied rejected", $occupiedFailed === 0 && $occupiedChecked > 0,
			array('failures' => 0, 'minChecks' => 1),
			array('failures' => $occupiedFailed, 'checks' => $occupiedChecked, 'first' => $occupiedDetail));
		$this->record("rules position coverage", $checked > 100, "> 100", $checked);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			終盤探索の最善手集合が素朴な総当たりと完全一致することを守る
	///	@fn				testEndgame()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testEndgame()
	{
		$states = $this->collectEndgameStates(20, 51000);
		$this->record("endgame state count", count($states) === 20, 20, count($states));
		$nonTies = 0;

		foreach ($states as $index => $state) {
			list($board, $size, $color) = $state;
			$expected = $this->referenceBest($board, $size, $color);
			$search = new ReversiSearch($board, $size, PHP_INT_MAX);
			$moves = $search->legalMoves($color);
			$actualIndexes = $search->best($moves, $color);
			$actual = array();
			foreach ($actualIndexes as $moveIndex) {
				$actual[] = $moves[$moveIndex];
			}
			sort($expected);
			sort($actual);
			$this->record("endgame best set #$index", $actual === $expected, $expected, $actual);
			if (count($actual) < count($moves)) {
				$nonTies++;
			}
		}

		// 全部同点の局面だけでは探索の正しさを守れないため非同点局面を確認する
		$this->record("endgame non-tie coverage", $nonTies > 0, "> 0", $nonTies);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			角を含む複数合法手の局面で最善手が角だけになることを守る
	///	@fn				testCorners()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testCorners()
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$corners = array(array(0, 0), array(0, 7), array(7, 0), array(7, 7));

		foreach (array($black, $white) as $color) {
			foreach ($corners as $corner) {
				list($y, $x) = $corner;
				$dy = ($y === 0) ? 1 : -1;
				$dx = ($x === 0) ? 1 : -1;
				$board = array_fill(0, 8, array_fill(0, 8, $none));
				$board[$y + $dy][$x + $dx] = $this->opponent($color);
				$board[$y + 2 * $dy][$x + 2 * $dx] = $color;
				// 角以外の合法手 (3, 3) を必ず生み、合法手 2 つ以上を保証する
				$board[3][4] = $this->opponent($color);
				$board[3][5] = $color;

				$search = new ReversiSearch($board, 8, 1000, 1);
				$moves = $search->legalMoves($color);
				$bestIndexes = $search->best($moves, $color);
				$bestMoves = array();
				foreach ($bestIndexes as $moveIndex) {
					$bestMoves[] = $moves[$moveIndex];
				}
				$legalCount = count($moves);
				$expected = array('minLegal' => 2, 'bestMoves' => array($corner));
				$actual = array('legalCount' => $legalCount, 'bestMoves' => $bestMoves);
				$ok = $legalCount >= 2 && $bestMoves === array($corner);
				$this->record("corner ($y,$x) color $color", $ok, $expected, $actual);
			}
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			評価関数の局面別最善手を守る
	///	@fn				testEstimate()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testEstimate()
	{
		$empty = "........";
		$cases = array(
			// X 打ち (1,1) は -50+1+1 で残りの 1 対 1 と合わせて -48。(5,2) は 1+1+1+1-1 で 3。
			"avoids the X square" => array(
				array($empty, $empty, "..W.....", "...B....", $empty, "...WB...", $empty, $empty), array(5, 2)),
			// C 打ち (0,1) は -25+8+8 で -9。(4,2) は 1+1+1 に上辺の 8-8 を足して 3。
			"avoids the C square" => array(
				array("..WB....", $empty, $empty, $empty, "...WB...", $empty, $empty, $empty), array(4, 2)),
			// どちらも石の価値は 3-2 で 1、自分の次の手は 3。相手の次の手は (3,4) で 3、(5,4) で 2。
			"limits the replies" => array(
				array($empty, $empty, $empty, "..BW....", "...W....", ".....W..", $empty, $empty), array(5, 4))
		);
		$stones = array("." => ReversiConst::$REVERSI_STS_NONE, "B" => ReversiConst::$REVERSI_STS_BLACK,
			"W" => ReversiConst::$REVERSI_STS_WHITE);
		$black = ReversiConst::$REVERSI_STS_BLACK;
		foreach ($cases as $name => $case) {
			$board = array();
			foreach ($case[0] as $row) {
				$board[] = array_map(function($cell) use ($stones) {
					return $stones[$cell];
				}, str_split($row));
			}
			$search = new ReversiSearch($board, 8, PHP_INT_MAX, 1);
			$moves = $search->legalMoves($black);
			$best = array();
			foreach ($search->best($moves, $black) as $index) {
				$best[] = $moves[$index];
			}
			$ok = count($moves) === 2 && $best === array($case[1]);
			$this->record("estimate $name", $ok, array($case[1]), array('moves' => $moves, 'best' => $best));
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			探索予算が上限を守り、予算拡大で探索量が増えることを守る
	///	@fn				testBudget()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testBudget()
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$game = new Reversi(8, 20);
		$game->reset();
		$board = $game->getmMasuSts();
		$moves = (new ReversiSearch($board, 8, 1))->legalMoves($black);

		// 予算 1 でも最低 1 手は返すことを守る
		$tiny = new ReversiSearch($board, 8, 1);
		$tinyBest = $tiny->best($moves, $black);
		$this->record("budget 1 returns move", count($tinyBest) > 0, "> 0 moves", $tinyBest);

		// 予算 3000 と 100000 の消費量が予算 + 盤のマス数以下に収まることを守る
		$spent = array();
		foreach (array(3000, 100000) as $budget) {
			$search = new ReversiSearch($board, 8, $budget);
			$search->best($moves, $black);
			$spent[$budget] = $search->getSpent();
			$cap = $budget + 64;
			$this->record("budget cap $budget", $spent[$budget] <= $cap, "<= $cap", $spent[$budget]);
		}

		// 大きい予算の方が多くのノードを探索することを守る
		$this->record("larger budget spends more", $spent[100000] > $spent[3000],
			"> " . $spent[3000], $spent[100000]);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			初期盤の黒4手が同点で全部返り、空入力が空配列になることを守る
	///	@fn				testOpening()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testOpening()
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$game = new Reversi(8, 20);
		$game->reset();
		$search = new ReversiSearch($game->getmMasuSts(), 8, 1000);
		$moves = $search->legalMoves($black);
		$best = $search->best($moves, $black);
		$expectedOpening = array(0, 1, 2, 3);
		$this->record("opening all ties", $best === $expectedOpening, $expectedOpening, $best);

		$emptyBest = $search->best(array(), $black);
		$expectedEmpty = array();
		$this->record("empty moves returns empty", $emptyBest === $expectedEmpty, $expectedEmpty, $emptyBest);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			先頭合法手がX打ちでも先頭添字0を返さないことを守る
	///	@fn				testFirstMoveExclusion()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testFirstMoveExclusion()
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$board = array_fill(0, 8, array_fill(0, 8, $none));
		// (1,1) の X打ち (角 (0,0) が空き) が走査順の先頭になり、他の手が勝る盤面
		$board[2][2] = $white;
		$board[3][3] = $black;
		$board[4][4] = $white;
		$board[5][5] = $black;
		$board[6][6] = $white;
		$board[7][4] = $black;
		$board[7][5] = $white;

		$probe = new ReversiSearch($board, 8, 1);
		$moves = $probe->legalMoves($black);
		$firstIsX = count($moves) >= 2 && $moves[0] === array(1, 1) && $board[0][0] === $none;
		$this->record("first legal move is X square", $firstIsX,
			array('minLegal' => 2, 'first' => array(1, 1), 'corner00' => $none),
			array('legalCount' => count($moves), 'moves' => $moves, 'corner00' => $board[0][0]));

		foreach (array(1, 3) as $depth) {
			$search = new ReversiSearch($board, 8, PHP_INT_MAX, $depth);
			$best = $search->best($moves, $black);
			$ok = count($best) > 0 && !in_array(0, $best, true);
			$this->record("best excludes index 0 at depth $depth", $ok,
				"non-empty without index 0", $best);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			予算切れと無制限終盤のどちらでも best 前後で盤面が変わらないことを守る
	///	@fn				testBoardPreserved()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function testBoardPreserved()
	{
		// 予算切れを確実に起こす初期盤面 (予算 3000) で盤面の保存を確認する
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$opening = new Reversi(8, 20);
		$opening->reset();
		$openingBoard = $opening->getmMasuSts();
		$openingSearch = new ReversiSearch($openingBoard, 8, 3000);
		$openingMoves = $openingSearch->legalMoves($black);
		$openingBefore = $openingSearch->board();
		$openingSearch->best($openingMoves, $black);
		$openingSpent = $openingSearch->getSpent();
		$this->record("budget 3000 actually exhausts", $openingSpent > 3000, "> 3000", $openingSpent);
		$openingAfter = $openingSearch->board();
		$this->record("best preserves board on budget cutoff", $openingAfter === $openingBefore,
			$openingBefore, $openingAfter);

		// 無制限の終盤探索 (空き 6 以下) で盤面の保存を確認する
		$states = $this->collectEndgameStates(1, 72001, 8);
		list($endBoard, $size, $color) = $states[0];
		$endSearch = new ReversiSearch($endBoard, $size, PHP_INT_MAX);
		$endMoves = $endSearch->legalMoves($color);
		$endBefore = $endSearch->board();
		$endSearch->best($endMoves, $color);
		$endAfter = $endSearch->board();
		$this->record("best preserves board on endgame", $endAfter === $endBefore,
			$endBefore, $endAfter);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			Reversi クラスから合法手座標一覧を収集
	///	@fn				reversiLegalMoves($game, $color, $size)
	///	@param[in]		$game			Reversi インスタンス
	///	@param[in]		$color			石色
	///	@param[in]		$size			盤の大きさ
	///	@return			合法手の [y, x] 配列一覧
	///
	////////////////////////////////////////////////////////////////////////////////
	private function reversiLegalMoves($game, $color, $size)
	{
		$moves = array();
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($game->getMasuStsEna($color, $y, $x) !== 0) {
					$moves[] = array($y, $x);
				}
			}
		}
		return $moves;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			違法手で playMove が false を返し盤が変わらないことを検査
	///	@fn				checkInvalidMove($search, $size, $cell, $color)
	///	@param[in]		$search			ReversiSearch インスタンス
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$cell			違法手座標 [y, x]
	///	@param[in]		$color			石色
	///	@return			失敗詳細配列、成功時は null
	///
	////////////////////////////////////////////////////////////////////////////////
	private function checkInvalidMove($search, $size, $cell, $color)
	{
		$before = $search->board();
		$result = $search->playMove($cell[0], $cell[1], $color);
		$after = $search->board();
		if ($result === false && $after === $before) {
			return null;
		}
		return array(
			'size' => $size,
			'cell' => $cell,
			'color' => $color,
			'expectedResult' => false,
			'actualResult' => $result,
			'boardChanged' => ($after !== $before)
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			空き 6 以下で手番が打てる終盤局面を乱数対局から収集
	///	@fn				collectEndgameStates($target, $startSeed, $fixedSize = 0)
	///	@param[in]		$target			必要局面数
	///	@param[in]		$startSeed		開始乱数種
	///	@param[in]		$fixedSize		盤サイズ固定値 (0 で 6 と 8 を交互)
	///	@return			[盤面, サイズ, 手番] の配列一覧
	///
	////////////////////////////////////////////////////////////////////////////////
	private function collectEndgameStates($target, $startSeed, $fixedSize = 0)
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$states = array();
		$seed = $startSeed;

		while (count($states) < $target) {
			srand($seed++);
			$size = ($fixedSize > 0) ? $fixedSize : ((count($states) % 2 === 0) ? 6 : 8);
			$game = new Reversi($size, 20);
			$game->reset();
			$color = $black;

			while ($game->getGameEndSts() === 0) {
				$board = $this->cropBoard($game->getmMasuSts(), $size);
				$emptyCount = $this->countEmpty($board, $none);
				if ($emptyCount <= 6) {
					// 手番が打てない局面や終局局面は採用せず種を進める
					if ($game->getColorEna($color) === 0) {
						$states[] = array($board, $size, $color);
					}
					break;
				}
				if ($game->getColorEna($color) !== 0) {
					$color = $this->opponent($color);
					continue;
				}
				$moves = $this->reversiLegalMoves($game, $color, $size);
				$move = $moves[array_rand($moves)];
				$game->setMasuSts($color, $move[0], $move[1]);
				$color = $this->opponent($color);
			}
		}

		return $states;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			盤面内の空きマス数を数える
	///	@fn				countEmpty($board, $none)
	///	@param[in]		$board			盤面
	///	@param[in]		$none			空きマス値
	///	@return			空きマス数
	///
	////////////////////////////////////////////////////////////////////////////////
	private function countEmpty($board, $none)
	{
		$count = 0;
		foreach ($board as $row) {
			foreach ($row as $stone) {
				if ($stone === $none) {
					$count++;
				}
			}
		}
		return $count;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			素朴な合法手を列挙
	///	@fn				referenceMoves($board, $size, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$color			手番
	///	@return			合法手一覧
	///
	////////////////////////////////////////////////////////////////////////////////
	private function referenceMoves($board, $size, $color)
	{
		$result = array();
		$none = ReversiConst::$REVERSI_STS_NONE;
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($board[$y][$x] === $none && count($this->referenceFlips($board, $size, $y, $x, $color)) > 0) {
					$result[] = array($y, $x);
				}
			}
		}
		return $result;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			素朴な 8 方向の裏返し位置を列挙
	///	@fn				referenceFlips($board, $size, $y, $x, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$y				行座標
	///	@param[in]		$x				列座標
	///	@param[in]		$color			手番
	///	@return			裏返す座標一覧
	///
	////////////////////////////////////////////////////////////////////////////////
	private function referenceFlips($board, $size, $y, $x, $color)
	{
		$flips = array();
		$other = $this->opponent($color);
		for ($dy = -1; $dy <= 1; $dy++) {
			for ($dx = -1; $dx <= 1; $dx++) {
				if ($dy === 0 && $dx === 0) {
					continue;
				}
				$line = array();
				$ny = $y + $dy;
				$nx = $x + $dx;
				while ($ny >= 0 && $ny < $size && $nx >= 0 && $nx < $size && $board[$ny][$nx] === $other) {
					$line[] = array($ny, $nx);
					$ny += $dy;
					$nx += $dx;
				}
				$inBounds = $ny >= 0 && $ny < $size && $nx >= 0 && $nx < $size;
				if (count($line) > 0 && $inBounds && $board[$ny][$nx] === $color) {
					$flips = array_merge($flips, $line);
				}
			}
		}
		return $flips;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			終局までの最善手を総当たりで取得
	///	@fn				referenceBest($board, $size, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$color			手番
	///	@return			最善手座標の集合
	///
	////////////////////////////////////////////////////////////////////////////////
	private function referenceBest($board, $size, $color)
	{
		$moves = $this->referenceMoves($board, $size, $color);
		if (count($moves) === 0) {
			if (count($this->referenceMoves($board, $size, $this->opponent($color))) === 0) {
				return array();
			}
			return $this->referenceBest($board, $size, $this->opponent($color));
		}
		$bestScore = -PHP_INT_MAX;
		$bestMoves = array();
		foreach ($moves as $move) {
			$next = $this->applyReferenceMove($board, $size, $move, $color);
			$score = -$this->referenceScore($next, $size, $this->opponent($color));
			if ($score > $bestScore) {
				$bestScore = $score;
				$bestMoves = array($move);
			} elseif ($score === $bestScore) {
				$bestMoves[] = $move;
			}
		}
		return $bestMoves;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			総当たり終局値 (手番から見た石数差) を計算
	///	@fn				referenceScore($board, $size, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$color			手番
	///	@return			手番から見た石数差
	///
	////////////////////////////////////////////////////////////////////////////////
	private function referenceScore($board, $size, $color)
	{
		$moves = $this->referenceMoves($board, $size, $color);
		if (count($moves) === 0) {
			if (count($this->referenceMoves($board, $size, $this->opponent($color))) === 0) {
				return $this->referenceStoneDiff($board, $size, $color);
			}
			return -$this->referenceScore($board, $size, $this->opponent($color));
		}
		$best = -PHP_INT_MAX;
		foreach ($moves as $move) {
			$next = $this->applyReferenceMove($board, $size, $move, $color);
			$best = max($best, -$this->referenceScore($next, $size, $this->opponent($color)));
		}
		return $best;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			参照盤に合法手を適用
	///	@fn				applyReferenceMove($board, $size, $move, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$move			着手位置
	///	@param[in]		$color			手番
	///	@return			更新後の盤面
	///
	////////////////////////////////////////////////////////////////////////////////
	private function applyReferenceMove($board, $size, $move, $color)
	{
		$flips = $this->referenceFlips($board, $size, $move[0], $move[1], $color);
		$board[$move[0]][$move[1]] = $color;
		foreach ($flips as $cell) {
			$board[$cell[0]][$cell[1]] = $color;
		}
		return $board;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			参照盤の石数差を取得 (空きマスは数えない)
	///	@fn				referenceStoneDiff($board, $size, $color)
	///	@param[in]		$board			盤面
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$color			手番
	///	@return			手番から見た石数差
	///
	////////////////////////////////////////////////////////////////////////////////
	private function referenceStoneDiff($board, $size, $color)
	{
		$other = $this->opponent($color);
		$score = 0;
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($board[$y][$x] === $color) {
					$score++;
				} elseif ($board[$y][$x] === $other) {
					$score--;
				}
			}
		}
		return $score;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			指定範囲の盤面を切り出す
	///	@fn				cropBoard($board, $size)
	///	@param[in]		$board			元盤面
	///	@param[in]		$size			盤の大きさ
	///	@return			切り出した盤面
	///
	////////////////////////////////////////////////////////////////////////////////
	private function cropBoard($board, $size)
	{
		return array_map(function($row) use ($size) {
			return array_slice($row, 0, $size);
		}, array_slice($board, 0, $size));
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			盤面から違法な空きマスまたは駒のあるマスを探す
	///	@fn				findCell($board, $none, $legal, $wantEmpty)
	///	@param[in]		$board			盤面
	///	@param[in]		$none			空きマス値
	///	@param[in]		$legal			合法手一覧
	///	@param[in]		$wantEmpty		空きマスを探すなら true
	///	@return			対象座標または null
	///
	////////////////////////////////////////////////////////////////////////////////
	private function findCell($board, $none, $legal, $wantEmpty)
	{
		$legalMap = array();
		foreach ($legal as $move) {
			$legalMap[$move[0] . "," . $move[1]] = true;
		}
		$size = count($board);
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				$isEmpty = $board[$y][$x] === $none;
				$isLegal = isset($legalMap[$y . "," . $x]);
				if ($wantEmpty && $isEmpty && !$isLegal) {
					return array($y, $x);
				}
				if (!$wantEmpty && !$isEmpty) {
					return array($y, $x);
				}
			}
		}
		return null;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			相手色を返す
	///	@fn				opponent($color)
	///	@param[in]		$color			石色
	///	@return			相手色
	///
	////////////////////////////////////////////////////////////////////////////////
	private function opponent($color)
	{
		if ($color == ReversiConst::$REVERSI_STS_BLACK) {
			return ReversiConst::$REVERSI_STS_WHITE;
		}
		return ReversiConst::$REVERSI_STS_BLACK;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			検査結果を集計して表示
	///	@fn				record($name, $ok, $expected, $actual)
	///	@param[in]		$name			検査名
	///	@param[in]		$ok				成功判定
	///	@param[in]		$expected		期待値
	///	@param[in]		$actual			実測値
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function record($name, $ok, $expected, $actual)
	{
		$this->_total++;
		if ($ok) {
			$this->_passed++;
			echo " - [OK] $name SUCCESS\n";
			return;
		}
		echo " - [Error] $name FAILUR expected=" . json_encode($expected) .
			" actual=" . json_encode($actual) . "\n";
	}
}

?>
