<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlayCpuTest.php
///	@brief			CPU 対局のテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPlay.php';
require_once __DIR__ . "/ReversiPlayEvents.php";

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiPlayCpuTest
///	@brief			CPU 対局の着手と探索を確認する
////////////////////////////////////////////////////////////////////////////////
final class ReversiPlayCpuTest extends TestCase
{
	use ReversiPlayEvents;

	private ReversiPlay $play;
	private array $events;

	/// 各テスト用に新しい対局と通知記録を用意する。
	protected function setUp(): void
	{
		$this->play = new ReversiPlay();
		$this->events = array();
	}

	/// 決定的なシードで CPU 対局がすべて終局することを確認する。
	public function testReversiPlayCpuDeterministicSeeds(): void
	{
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
							if ($board->getMasuStsEna(1, $y, $x) !== 0) $legal[] = array($y, $x);
						}
					}
					if (count($legal) === 0) {
						$play->reversiPlay(0, 0);
						continue;
					}
					$history = $board->getHistoryCnt();
					$eventStart = count($events);
					$play->reversiPlay($legal[0][0], $legal[0][1]);
					$turns++;
					if ($board->getHistoryCnt() < $history + 2) {
						$passOrEnd = $play->getmGameEndSts() === 1;
						foreach (array_slice($events, $eventStart) as $event) {
							if ($event[0] === "dlg" && $event[2] === "CPUはパスです。") $passOrEnd = true;
						}
						if (!$passOrEnd) $violations++;
					}
				}
				if ($play->getmGameEndSts() === 1) $finished++;
				$games++;
			}
		}
		self::assertSame(0, $violations, '各着手後に CPU のパス通知または終局があること');
		self::assertSame(true, $turns > 0, 'CPU 着手が発生すること');
		self::assertSame(48, $games);
		self::assertSame($games, $finished, '全ゲームが終局すること');
	}

	/// 人間が白番の新規対局で CPU が黒の初手を打つことを確認する。
	public function testResetMakesCpuOpeningMove(): void
	{
		$openings = 0;
		for ($seed = 0; $seed < 100; $seed++) {
			srand($seed);
			$events = array();
			$play = $this->newPlay($events, 0, 0, 2, 0, 0);
			if ($play->getmReversi()->getHistoryCnt() === 1) $openings++;
		}
		self::assertSame(100, $openings);
	}

	/// CPU 着手後に設定した思考待ち時間が通知されることを確認する。
	public function testCpuWaitNotification(): void
	{
		$play = $this->newPlay($this->events, 0, 0, 1, 0, 0, 8, $this->play);
		$play->getmSetting()->setmPlayCpuInterVal(321);
		$this->events = array();
		$play->reversiPlay(2, 4);
		self::assertContains(array("wait", 321), $this->events);
	}

	/// 強い CPU が探索の最善手集合から走査先頭以外を選ぶことを確認する。
	public function testHardCpuUsesSearchBestSet(): void
	{
		for ($seed = 0; $seed < 5; $seed++) {
			srand($seed);
			$events = array();
			$play = $this->newPlay($events, 0, 2, 1, 0, 0);
			$this->setBoardFromDiagram($play->getmReversi(), array("........", "........", "..WB....", "...BW...", "....WB..", ".....BW.", "........", "....BW.."));
			$board = $play->getmReversi();
			$moves = array();
			for ($y = 0; $y < 8; $y++) {
				for ($x = 0; $x < 8; $x++) if ($board->getMasuStsEna(1, $y, $x) != 0) $moves[] = array($y, $x);
			}
			$search = new ReversiSearch($board->getmMasuSts(), 8, 100000);
			$best = $search->best($moves, 1);
			$play->reversiPlayCpu(1, 1);
			$last = $board->getHistory($board->getHistoryCnt() - 1)->getPoint();
			$chosen = array($last->gety(), $last->getx());
			self::assertSame(false, $chosen === $moves[0], '走査順の先頭を選ばないこと');
			self::assertSame(true, in_array(array_search($chosen, $moves, true), $best, true), '探索最善手集合に含まれること');
		}
	}

	/// 実戦局面でも強い CPU が盤面サイズと色ごとの探索最善手を選ぶことを確認する。
	public function testHardCpuFollowsSearchInRealPositions(): void
	{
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
				foreach ($search->best($moves, $side) as $index) $best[] = $moves[$index];
				$play->reversiPlayCpu($side, 1);
				$point = $board->getHistory($board->getHistoryCnt() - 1)->getPoint();
				$chosen = array($point->gety(), $point->getx());
				if (count($best) < count($moves)) $checked[$side]++;
				if (!in_array($chosen, $best, true)) $wrongMoves[] = array($size, $side, $best, $chosen);
			}
		}
		self::assertSame(array(), $wrongMoves);
		self::assertSame(true, $checked[1] >= 4, '黒で最善手が絞られる局面を4回以上確認すること');
		self::assertSame(true, $checked[2] >= 4, '白で最善手が絞られる局面を4回以上確認すること');
	}

	/// 強い CPU の探索予算が着手ごとに半減することを確認する。
	public function testHardCpuBudgetShrinksPerMove(): void
	{
		$budgetMethod = new ReflectionMethod("ReversiPlay", "cpuBudget");
		$budgets = array();
		foreach (array(0, 1, 2) as $move) $budgets[] = $budgetMethod->invoke(new ReversiPlay(), $move);
		$farBudget = $budgetMethod->invoke(new ReversiPlay(), 70);
		$events = array();
		$play = $this->newPlay($events, 0, 2, 1, 0, 0, 8, new FakeRecordingReversiPlay());
		$row = ".BWWWWWW";
		$empty = "........";
		$this->setBoardFromDiagram($play->getmReversi(), array($row, $empty, $empty, $row, $empty, $empty, $row, $empty));
		$play->reversiPlaySub(1, 2);
		self::assertSame(array(100000, 50000, 25000), $budgets);
		self::assertSame(true, $farBudget >= 0);
		self::assertSame(array(0, 1, 2), $play->cpuMoves);
	}

	/// やや強い CPU の予算上限が盤面サイズと着手数で変わることを確認する。
	public function testFairCpuBudgetCapsByBoardSizeAndMove(): void
	{
		$levelBudgetMethod = new ReflectionMethod("ReversiPlay", "levelBudget");
		$budgetMethod = new ReflectionMethod("ReversiPlay", "cpuBudget");
		$levelBudgets = array();
		foreach (array(6, 8, 16) as $size) $levelBudgets[] = $levelBudgetMethod->invoke(new ReversiPlay(), 0, $size);
		$shrunkLevelBudget = $levelBudgetMethod->invoke(new ReversiPlay(), 4, 8);
		self::assertSame(array(3600, 6400, 25600), $levelBudgets);
		self::assertSame(6250, $shrunkLevelBudget);
		self::assertSame(100000, $budgetMethod->invoke(new ReversiPlay(), 0));
	}

	/// やや強い CPU が強い CPU より浅い読みの手を選ぶ局面を確認する。
	public function testFairCpuLooksLessFarAheadThanStrongCpu(): void
	{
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
		self::assertSame(array(array(15, 0, 5), array(15, 4, 3)), $chosen);
	}

	/// 普通 CPU の10局の着手列が記録済みハッシュと一致することを確認する。
	public function testNormalCpuPlaysAsBefore(): void
	{
		// 82beb43 からの違いは、角の隣の判断を直した2局だけ (#79)。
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
		self::assertSame("66a2810deca7d287f7c921f4fb15bb87", md5($record));
	}

	/// 強い CPU の各着手で未使用の盤面解析が実行されないことを確認する。
	public function testHardLevelSkipsUnusedAnalysis(): void
	{
		$cases = array(array("two players", 1, 1, 1), array("CPU reply", 0, 1, 1), array("CPU opening", 0, 2, 0));
		foreach ($cases as $case) {
			$events = array();
			$play = $this->newPlay($events, $case[1], 2, $case[2], 0, 0);
			if ($case[3]) $play->reversiPlay(2, 4);
			$board = $play->getmReversi();
			$copy = unserialize(serialize($board));
			$copy->AnalysisReversi(0, 0);
			self::assertSame(true, $board->getHistoryCnt() > 0, $case[0] . ' で対局履歴があること');
			self::assertSame(false, $this->hasAnalysis($board), $case[0] . ' で解析値が残らないこと');
			self::assertSame(true, $this->hasAnalysis($copy), $case[0] . ' の比較用解析が値を作ること');
		}
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class			FakeRecordingReversiPlay
///	@brief			CPU が何手目として呼ばれたかを記録するテスト用クラス
////////////////////////////////////////////////////////////////////////////////
final class FakeRecordingReversiPlay extends ReversiPlay
{
	public array $cpuMoves = array();

	/// CPU の探索手数を記録して通常の CPU 着手を行う。
	public function reversiPlayCpu($color, $cpuEna, $move = 0)
	{
		if ($cpuEna == 1) $this->cpuMoves[] = $move;
		return parent::reversiPlayCpu($color, $cpuEna, $move);
	}
}
