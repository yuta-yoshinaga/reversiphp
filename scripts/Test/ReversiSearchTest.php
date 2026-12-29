<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSearchTest.php
///	@brief			リバーシ先読み探索テスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiSearch.php';
require_once __DIR__ . '/../Model/Reversi.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiSearchTest
///	@brief			リバーシ先読み探索を確認する
////////////////////////////////////////////////////////////////////////////////
final class ReversiSearchTest extends TestCase
{
	/// 評価関数の局面別最善手ケースを返す。
	public static function estimateCases(): array
	{
		$empty = "........";
		return array(
			// X 打ち (1,1) は -50+1+1 で残りの 1 対 1 と合わせて -48。(5,2) は 1+1+1+1-1 で 3。
			"avoids the X square" => array(array($empty, $empty, "..W.....", "...B....", $empty, "...WB...", $empty, $empty), array(5, 2)),
			// C 打ち (0,1) は -25+8+8 で -9。(4,2) は 1+1+1 に上辺の 8-8 を足して 3。
			"avoids the C square" => array(array("..WB....", $empty, $empty, $empty, "...WB...", $empty, $empty, $empty), array(4, 2)),
			// どちらも石の価値は 3-2 で 1、自分の次の手は 3。相手の次の手は (3,4) で 3、(5,4) で 2。
			"limits the replies" => array(array($empty, $empty, $empty, "..BW....", "...W....", ".....W..", $empty, $empty), array(5, 4))
		);
	}

	/// 初期局面から種固定の対局で合法手と着手結果が一致することを確認する。
	public function testRules(): void
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$none = ReversiConst::$REVERSI_STS_NONE;
		$checked = 0;
		$emptyChecked = 0;
		$occupiedChecked = 0;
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
					$expectedBySide = array();
					foreach (array($black, $white) as $side) {
						$expected = $this->reversiLegalMoves($game, $side, $size);
						$expectedBySide[$side] = $expected;
						self::assertSame($expected, $search->legalMoves($side), "合法手 size=$size game=$gameIndex side=$side");
					}
					$checked++;
					$side = $color;
					if ($game->getColorEna($side) !== 0) $side = $this->opponent($side);
					$legal = $expectedBySide[$side];
					$emptyCell = $this->findCell($board, $none, $legal, true);
					if ($emptyCell !== null) {
						$emptyChecked++;
						$before = $search->board();
						self::assertSame(false, $search->playMove($emptyCell[0], $emptyCell[1], $side), "空き違法手拒否 size=$size game=$gameIndex move=" . implode(',', $emptyCell));
						self::assertSame($before, $search->board(), "空き違法手後の盤面 size=$size game=$gameIndex move=" . implode(',', $emptyCell));
					}
					$occupiedCell = $this->findCell($board, $none, $legal, false);
					if ($occupiedCell !== null) {
						$occupiedChecked++;
						$before = $search->board();
						self::assertSame(false, $search->playMove($occupiedCell[0], $occupiedCell[1], $side), "駒あり違法手拒否 size=$size game=$gameIndex move=" . implode(',', $occupiedCell));
						self::assertSame($before, $search->board(), "駒あり違法手後の盤面 size=$size game=$gameIndex move=" . implode(',', $occupiedCell));
					}
					$move = $legal[array_rand($legal)];
					$moved = $search->playMove($move[0], $move[1], $side);
					$game->setMasuSts($side, $move[0], $move[1]);
					self::assertSame(true, $moved, "合法手受理 size=$size game=$gameIndex move=" . implode(',', $move));
					self::assertSame($this->cropBoard($game->getmMasuSts(), $size), $search->board(), "着手後盤面 size=$size game=$gameIndex move=" . implode(',', $move));
					$color = $this->opponent($side);
				}
			}
		}
		self::assertGreaterThan(100, $checked, '照合局面数');
		self::assertGreaterThan(0, $emptyChecked, '空き違法手の確認数');
		self::assertGreaterThan(0, $occupiedChecked, '駒あり違法手の確認数');
	}

	/// 終盤の最善手集合を総当たり結果と照合する。
	public function testEndgame(): void
	{
		$states = $this->collectEndgameStates(20, 51000);
		self::assertSame(20, count($states), '終盤局面数');
		$nonTies = 0;
		foreach ($states as $index => $state) {
			list($board, $size, $color) = $state;
			$expected = $this->referenceBest($board, $size, $color);
			$search = new ReversiSearch($board, $size, PHP_INT_MAX);
			$moves = $search->legalMoves($color);
			$actual = array();
			foreach ($search->best($moves, $color) as $moveIndex) $actual[] = $moves[$moveIndex];
			sort($expected);
			sort($actual);
			self::assertSame($expected, $actual, "終盤最善手集合局面=$index size=$size");
			if (count($actual) < count($moves)) $nonTies++;
		}
		// 全部同点の局面だけでは探索の正しさを守れないため非同点局面を確認する
		self::assertGreaterThan(0, $nonTies, '非同点終盤局面数');
	}

	/// 複数合法手の局面で角だけが最善手になることを確認する。
	public function testCorners(): void
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		foreach (array(ReversiConst::$REVERSI_STS_BLACK, ReversiConst::$REVERSI_STS_WHITE) as $color) {
			foreach (array(array(0, 0), array(0, 7), array(7, 0), array(7, 7)) as $corner) {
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
				$bestMoves = array();
				foreach ($search->best($moves, $color) as $index) $bestMoves[] = $moves[$index];
				self::assertGreaterThanOrEqual(2, count($moves), "角局面の合法手数 corner=$y,$x color=$color");
				self::assertSame(array($corner), $bestMoves, "角だけが最善手 corner=$y,$x color=$color");
			}
		}
	}

	/// 評価関数の各局面で期待した手だけを最善手にすることを確認する。
	#[DataProvider('estimateCases')]
	public function testEstimate(array $rows, array $expected): void
	{
		$stones = array("." => ReversiConst::$REVERSI_STS_NONE, "B" => ReversiConst::$REVERSI_STS_BLACK, "W" => ReversiConst::$REVERSI_STS_WHITE);
		$board = array();
		foreach ($rows as $row) $board[] = array_map(function($cell) use ($stones) { return $stones[$cell]; }, str_split($row));
		$search = new ReversiSearch($board, 8, PHP_INT_MAX, 1);
		$moves = $search->legalMoves(ReversiConst::$REVERSI_STS_BLACK);
		$best = array();
		foreach ($search->best($moves, ReversiConst::$REVERSI_STS_BLACK) as $index) $best[] = $moves[$index];
		self::assertSame(2, count($moves), '評価局面の合法手数');
		self::assertSame(array($expected), $best, '評価局面の最善手');
	}

	/// 探索予算の最低手・上限・拡大時の探索量を確認する。
	public function testBudget(): void
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$game = new Reversi(8, 20);
		$game->reset();
		$board = $game->getmMasuSts();
		$moves = (new ReversiSearch($board, 8, 1))->legalMoves($black);
		$tinyBest = (new ReversiSearch($board, 8, 1))->best($moves, $black);
		self::assertGreaterThan(0, count($tinyBest), '予算 1 の返却手数');
		$spent = array();
		foreach (array(3000, 100000) as $budget) {
			$search = new ReversiSearch($board, 8, $budget);
			$search->best($moves, $black);
			$spent[$budget] = $search->getSpent();
			self::assertLessThanOrEqual($budget + 64, $spent[$budget], "予算上限 budget=$budget");
		}
		self::assertGreaterThan($spent[3000], $spent[100000], '大予算と小予算の探索量');
	}

	/// 初期局面の同点手と空の手一覧を確認する。
	public function testOpening(): void
	{
		$game = new Reversi(8, 20);
		$game->reset();
		$search = new ReversiSearch($game->getmMasuSts(), 8, 1000);
		$moves = $search->legalMoves(ReversiConst::$REVERSI_STS_BLACK);
		self::assertSame(array(0, 1, 2, 3), $search->best($moves, ReversiConst::$REVERSI_STS_BLACK), '初期盤の同点手');
		self::assertSame(array(), $search->best(array(), ReversiConst::$REVERSI_STS_BLACK), '空の手一覧');
	}

	/// 先頭が X 打ちの局面で添字 0 を最善手から除外することを確認する。
	public function testFirstMoveExclusion(): void
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$board = array_fill(0, 8, array_fill(0, 8, $none));
		// (1,1) の X打ち (角 (0,0) が空き) が走査順の先頭になり、他の手が勝る盤面
		$board[2][2] = ReversiConst::$REVERSI_STS_WHITE;
		$board[3][3] = $black;
		$board[4][4] = ReversiConst::$REVERSI_STS_WHITE;
		$board[5][5] = $black;
		$board[6][6] = ReversiConst::$REVERSI_STS_WHITE;
		$board[7][4] = $black;
		$board[7][5] = ReversiConst::$REVERSI_STS_WHITE;
		$moves = (new ReversiSearch($board, 8, 1))->legalMoves($black);
		self::assertGreaterThanOrEqual(2, count($moves), 'X打ち局面の合法手数');
		self::assertSame(array(1, 1), $moves[0], '先頭の X 打ち');
		self::assertSame($none, $board[0][0], 'X 打ちの角の空き');
		foreach (array(1, 3) as $depth) {
			$best = (new ReversiSearch($board, 8, PHP_INT_MAX, $depth))->best($moves, $black);
			self::assertGreaterThan(0, count($best), "最善手数 depth=$depth");
			self::assertSame(false, in_array(0, $best, true), "先頭添字の除外 depth=$depth");
		}
	}

	/// 予算切れと無制限終盤探索の前後で盤面が保存されることを確認する。
	public function testBoardPreserved(): void
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		// 予算切れを確実に起こす初期盤面 (予算 3000) で盤面の保存を確認する
		$opening = new Reversi(8, 20);
		$opening->reset();
		$openingSearch = new ReversiSearch($opening->getmMasuSts(), 8, 3000);
		$openingMoves = $openingSearch->legalMoves($black);
		$openingBefore = $openingSearch->board();
		$openingSearch->best($openingMoves, $black);
		$openingSpent = $openingSearch->getSpent();
		self::assertGreaterThan(3000, $openingSpent, '予算 3000 の実消費');
		self::assertSame($openingBefore, $openingSearch->board(), '予算切れ時の盤面');
		// 無制限の終盤探索 (空き 6 以下) で盤面の保存を確認する
		$states = $this->collectEndgameStates(1, 72001, 8);
		list($endBoard, $size, $color) = $states[0];
		$endSearch = new ReversiSearch($endBoard, $size, PHP_INT_MAX);
		$endMoves = $endSearch->legalMoves($color);
		$endBefore = $endSearch->board();
		$endSearch->best($endMoves, $color);
		self::assertSame($endBefore, $endSearch->board(), '終盤探索後の盤面');
	}

	/// Reversi から指定色の合法手を列挙する。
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

	/// 乱数対局から終盤の探索局面を集める。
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

	/// 盤面の空きマス数を数える。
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

	/// 参照盤で素朴な合法手一覧を作る。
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

	/// 参照盤で裏返す石の座標を列挙する。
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

	/// 総当たりで終局までの最善手集合を返す。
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

	/// 総当たりで終局時の石数差を計算する。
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

	/// 参照盤に合法手と反転を適用する。
	private function applyReferenceMove($board, $size, $move, $color)
	{
		$flips = $this->referenceFlips($board, $size, $move[0], $move[1], $color);
		$board[$move[0]][$move[1]] = $color;
		foreach ($flips as $cell) {
			$board[$cell[0]][$cell[1]] = $color;
		}
		return $board;
	}

	/// 参照盤の石数差を数える。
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

	/// 指定した大きさの盤面を切り出す。
	private function cropBoard($board, $size)
	{
		return array_map(function($row) use ($size) {
			return array_slice($row, 0, $size);
		}, array_slice($board, 0, $size));
	}

	/// 盤面から条件に合うマスを探す。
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

	/// 指定色の相手色を返す。
	private function opponent($color)
	{
		if ($color == ReversiConst::$REVERSI_STS_BLACK) {
			return ReversiConst::$REVERSI_STS_WHITE;
		}
		return ReversiConst::$REVERSI_STS_BLACK;
	}
}
