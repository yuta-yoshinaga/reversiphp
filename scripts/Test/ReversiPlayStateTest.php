<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlayStateTest.php
///	@brief			対局状態のテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPlay.php';
require_once __DIR__ . "/ReversiPlayEvents.php";

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiPlayStateTest
///	@brief			対局状態と進行通知を確認する
////////////////////////////////////////////////////////////////////////////////
final class ReversiPlayStateTest extends TestCase
{
	use ReversiPlayEvents;

	private ReversiPlay $play;
	private array $events;

	/// 各テスト用に新しい対局を作る。
	protected function setUp(): void
	{
		$this->events = array();
		$this->play = $this->newPlay($this->events, 1, 2, 1, 0, 0);
	}

	/// セッション復元後も設定・盤・手番が保たれ、次の合法手を通知することを確認する。
	public function testSessionSerializationAndResumedMove(): void
	{
		$this->play->reversiPlay(2, 4);
		$board = $this->play->getmReversi();
		$history = $board->getHistoryCnt();
		$copy = unserialize(serialize($this->play));
		self::assertSame($this->play->getmCurColor(), $copy->getmCurColor());
		self::assertSame(2, $copy->getmSetting()->getmType());
		self::assertSame($board->getmMasuSts(), $copy->getmReversi()->getmMasuSts());
		self::assertSame($history, $copy->getmReversi()->getHistoryCnt());
		$events = array();
		$this->attachEvents($copy, $events);
		$point = $copy->getmReversi()->getPoint(2, 0);
		$copy->reversiPlay($point->gety(), $point->getx());
		self::assertSame($history + 1, $copy->getmReversi()->getHistoryCnt());
		self::assertSame(true, count($this->eventsOf($events, "draw")) > 0);
	}

	/// 続行条件が指定項目だけを比較し、再描画で対局状態を変えないことを確認する。
	public function testCanContinueAndRedrawPreserveGame(): void
	{
		$this->play = $this->newPlay($this->events, 1, 0, 1, 0, 0, 6);
		$base = $this->play->getmSetting();
		self::assertSame(true, $this->play->canContinue(clone $base));
		foreach (array('setmMode' => 0, 'setmType' => 1, 'setmPlayer' => 2, 'setmMasuCnt' => 8) as $setter => $value) {
			$changed = clone $base;
			$changed->$setter($value);
			self::assertSame(false, $this->play->canContinue($changed), $setter);
		}
		foreach (array('setmAssist' => 1, 'setmGameSpd' => 2, 'setmEndAnim' => 1) as $setter => $value) {
			$changed = clone $base;
			$changed->$setter($value);
			self::assertSame(true, $this->play->canContinue($changed), $setter);
		}
		$before = serialize($this->play);
		$this->play->redraw();
		self::assertSame($before, serialize($this->play));
		$this->play->setmGameEndSts(1);
		self::assertSame(false, $this->play->canContinue($base));
		$before = serialize($this->play);
		$this->events = array();
		$this->play->redraw();
		self::assertSame($before, serialize($this->play));
		self::assertSame(1, count($this->eventsOf($this->events, 'result')));
	}

	/// 速度と盤面サイズに応じた終了アニメーションの描画間隔を確認する。
	#[DataProvider('endAnimationIntervals')]
	public function testGameEndAnimationIntervalsScaleBySpeedAndBoardSize(int $speed, int $size, int $expectedInterval): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 1, $size);
		$setting = $play->getmSetting();
		$setting->setmGameSpd($speed);
		$setting->setmEndDrawInterVal(10000);
		$play->continueWith($setting);
		$setting->setmEndInterVal(77);
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) $play->getmReversi()->setMasuStsForcibly(1, $y, $x);
		}
		$events = array();
		$play->gameEndAnimExec();
		$total = 0;
		foreach ($events as $event) if ($event[0] === 'wait') $total += $event[1];
		$limit = $speed === 0 ? 1000 : ($speed === 1 ? 3000 : 6000);
		self::assertSame(true, $total - 77 > 0, 'animation duration is positive');
		self::assertSame(true, $total - 77 <= $limit, 'animation duration stays within speed limit');
		self::assertSame($expectedInterval, $setting->getmEndDrawInterVal());
	}

	/// 終了アニメーションの速度と盤面サイズごとの期待間隔を返す。
	public static function endAnimationIntervals(): array
	{
		return array(
			'speed 0 size 6' => array(0, 6, 27),
			'speed 0 size 8' => array(0, 8, 15),
			'speed 0 size 16' => array(0, 16, 3),
			'speed 1 size 6' => array(1, 6, 83),
			'speed 1 size 8' => array(1, 8, 46),
			'speed 1 size 16' => array(1, 16, 11),
			'speed 2 size 6' => array(2, 6, 166),
			'speed 2 size 8' => array(2, 8, 93),
			'speed 2 size 16' => array(2, 16, 23),
		);
	}

	/// 待ったで各手の直前の盤、手番、合法手へ戻ることを確認する。
	public function testUndoReturnsToStateBeforeEachMove(): void
	{
		$undoResults = array();
		foreach (array(array(1, 1), array(0, 1), array(0, 2)) as $config) {
			srand(62);
			$events = array();
			$play = $this->newPlay($events, $config[0], 0, $config[1], 1, 0, 6);
			$states = array($this->undoState($play));
			$moves = array("31", "43", "54", "53", "44", "45", "24", "55");
			$passEvents = array();
			for ($i = 0; $i < 8; $i++) {
				if ($config[0] === 1) $move = array((int)$moves[$i][0], (int)$moves[$i][1]);
				else {
					$point = $play->getmReversi()->getPoint($config[1], 0);
					$move = array($point->gety(), $point->getx());
				}
				$events = array();
				$play->reversiPlay($move[0], $move[1]);
				if ($play->getmGameEndSts() != 0) break;
				$passEvents = array_merge($passEvents, $events);
				$states[] = $this->undoState($play);
			}
			$ok = count($states) > 4;
			self::assertSame(true, $ok, 'move count for config ' . json_encode($config));
			if ($config[0] === 1) self::assertContains(array("dlg", "", "プレイヤー1はパスです。"), $passEvents);
			self::assertSame(0, $play->getmGameEndSts());
			self::assertSame(0, $play->getmUndone());
			array_pop($states);
			while (count($states) > 0) {
				$expected = array_pop($states);
				$events = array();
				$play->undo();
				$list = $this->eventsOf($events, "moves");
				self::assertSame($expected, $this->undoState($play));
				self::assertSame(1, $play->getmUndone());
				self::assertSame(1, count($list));
				self::assertSame(count($states) > 0 ? 1 : 0, $list[0][2]);
			}
			// 白番の一手目は CPU の石で、戻せない。
			$before = serialize($play);
			$play->undo();
			self::assertSame($before, serialize($play));
			self::assertSame($config[1] === 2 ? 1 : 0, $play->getmReversi()->getHistoryCnt());
			$play->reset();
			$undoResults[] = $play->getmUndone();
		}
		self::assertSame(array(0, 0, 0), $undoResults);
	}

	/// 棋譜通知と待った後の対局結果を確認する。
	public function testMovesAndResultAfterUndo(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0, 6);
		$got = array($this->eventsOf($events, "moves"));
		foreach (array(array(1, 3), array(1, 3), array(1, 2)) as $move) {
			$events = array();
			$play->reversiPlay($move[0], $move[1]);
			$got[] = $this->eventsOf($events, "moves");
		}
		self::assertSame(array(array(array("moves", "", 0)), array(array("moves", "1d2", 1)), array(array("moves", "1d2", 1)), array(array("moves", "1d2 2c2", 1))), $got);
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
			self::assertSame($before, serialize($play));
		}
		$score = "プレイヤー1 = 64 プレイヤー2 = 0\n";
		self::assertSame(array(
			array(array(array("moves", "1a1", 0)), array(array("result", 1, 0, 0)), array("dlg", "ゲーム終了", $score . "あなたの勝ちです。\n待ったを使ったので、戦績には数えません。")),
			array(array(array("moves", "1a1", 0)), array(array("result", 1, 0, 0)), array("dlg", "ゲーム終了", $score . "プレイヤー1の勝ちです。"))
		), $ends);
	}
}
