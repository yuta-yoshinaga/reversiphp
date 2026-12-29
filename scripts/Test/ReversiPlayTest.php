<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlayTest.php
///	@brief			リバーシプレイのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPlay.php';
require_once __DIR__ . "/ReversiPlayEvents.php";

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiPlayTest
///	@brief			リバーシプレイの動作を確認する
////////////////////////////////////////////////////////////////////////////////
final class ReversiPlayTest extends TestCase
{
	use ReversiPlayEvents;
	private ReversiPlay $play;

	/// 各テスト用に新しいプレイを作る。
	protected function setUp(): void
	{
		$this->play = new ReversiPlay();
	}

	/// 新しいプレイを生成できることを確認する。
	public function testConstructsPlay(): void
	{
		self::assertInstanceOf(ReversiPlay::class, $this->play);
	}

	/// 各プロパティの初期値を確認する。
	public function testInitialScalarProperties(): void
	{
		self::assertInstanceOf(Reversi::class, $this->play->getmReversi());
		self::assertSame(20, $this->play->getmReversi()->getmMasuCnt());
		self::assertInstanceOf(ReversiSetting::class, $this->play->getmSetting());
		self::assertSame(8, $this->play->getmSetting()->getmMasuCnt());
		self::assertSame(400, count($this->play->getmCpu()));
		self::assertInstanceOf(ReversiPoint::class, $this->play->getmCpu()[0]);
		self::assertSame(400, count($this->play->getmEdge()));
		self::assertInstanceOf(ReversiPoint::class, $this->play->getmEdge()[0]);
		self::assertInstanceOf(Delegate::class, $this->play->getViewMsgDlg());
		self::assertInstanceOf(Delegate::class, $this->play->getDrawSingle());
		self::assertInstanceOf(Delegate::class, $this->play->getCurColMsg());
		self::assertInstanceOf(Delegate::class, $this->play->getCurStsMsg());
		self::assertSame(0, $this->play->getmCurColor());
		self::assertSame(0, $this->play->getmPassEnaB());
		self::assertSame(0, $this->play->getmPassEnaW());
		self::assertSame(0, $this->play->getmGameEndSts());
		self::assertSame(0, $this->play->getmPlayLock());
	}

	/// オブジェクトのプロパティを別の値に設定して取得する。
	public function testObjectPropertiesCanBeChanged(): void
	{
		$board = new Reversi(8, 8);
		$setting = new ReversiSetting();
		$cpu = array(new ReversiPoint());
		$edge = array(new ReversiPoint());
		$this->play->setmReversi($board);
		$this->play->setmSetting($setting);
		$this->play->setmCpu($cpu);
		$this->play->setmEdge($edge);
		self::assertSame($board, $this->play->getmReversi());
		self::assertSame($setting, $this->play->getmSetting());
		self::assertSame($cpu, $this->play->getmCpu());
		self::assertSame($edge, $this->play->getmEdge());
	}

	/// スカラーのプロパティを別の値に設定して取得する。
	public function testScalarPropertiesCanBeChanged(): void
	{
		$this->play->setmCurColor(2);
		$this->play->setmPassEnaB(1);
		$this->play->setmPassEnaW(1);
		$this->play->setmGameEndSts(1);
		$this->play->setmPlayLock(1);
		self::assertSame(2, $this->play->getmCurColor());
		self::assertSame(1, $this->play->getmPassEnaB());
		self::assertSame(1, $this->play->getmPassEnaW());
		self::assertSame(1, $this->play->getmGameEndSts());
		self::assertSame(1, $this->play->getmPlayLock());
	}

	/// コールバックを設定して取得する。
	public function testDelegatePropertiesCanBeChanged(): void
	{
		$dialog = new Delegate();
		$draw = new Delegate();
		$col = new Delegate();
		$status = new Delegate();
		$this->play->setViewMsgDlg($dialog);
		$this->play->setDrawSingle($draw);
		$this->play->setCurColMsg($col);
		$this->play->setCurStsMsg($status);
		self::assertSame($dialog, $this->play->getViewMsgDlg());
		self::assertSame($draw, $this->play->getDrawSingle());
		self::assertSame($col, $this->play->getCurColMsg());
		self::assertSame($status, $this->play->getCurStsMsg());
	}

	/// 初期化で盤面を二周描画し黒番にすることを確認する。
	public function testResetDrawsBoardAndStartsBlack(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$draws = $this->eventsOf($events, 'draw');
		$coordinates = array();
		foreach ($draws as $event) $coordinates[$event[1] . ',' . $event[2]] = true;
		self::assertSame(128, count($draws));
		self::assertSame(64, count($coordinates));
		self::assertSame(1, $play->getmCurColor());
		self::assertSame(0, $play->getmPlayLock());
		self::assertContains(array('sts', 'プレイヤー1 = 2 プレイヤー2 = 2'), $this->eventsOf($events, 'sts'));
	}

	/// 初期盤で合法手を打つと石を置いて裏返すことを確認する。
	public function testLegalMovePlacesAndFlipsStones(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$board = $play->getmReversi();
		$before = $board->getHistoryCnt();
		$events = array();
		$play->reversiPlay(2, 4);
		self::assertSame($before + 1, $board->getHistoryCnt());
		self::assertSame(2, $play->getmCurColor());
		self::assertSame(true, $this->hasDraw($events, 2, 4, 1));
		self::assertSame(true, $this->hasDraw($events, 3, 4, 1));
	}

	/// 違法手は盤面、手番、履歴を変えずエラーを通知する。
	public function testIllegalMoveDoesNotChangeGame(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$board = $play->getmReversi();
		$snapshot = $board->getmMasuSts();
		$history = $board->getHistoryCnt();
		$events = array();
		$play->reversiPlay(0, 0);
		self::assertSame($snapshot, $board->getmMasuSts());
		self::assertSame($history, $board->getHistoryCnt());
		self::assertSame(1, $play->getmCurColor());
		self::assertContains(array('dlg', 'エラー', 'そのマスには置けません。'), $events);
	}

	/// アシスト消去が全座標で着手描画より先に届くことを確認する。
	public function testAssistErasePrecedesMoveDrawing(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 1, 0);
		$events = array();
		$play->reversiPlay(2, 4);
		$erasures = array();
		$moveIndex = false;
		foreach ($events as $index => $event) {
			if ($event[0] === 'draw' && $event[5] === '0') $erasures[] = $index;
			if ($event[0] === 'draw' && $event[1] === 2 && $event[2] === 4 && is_int($event[5])) $moveIndex = $index;
		}
		self::assertSame(64, count($erasures));
		self::assertSame(true, is_int($moveIndex));
		self::assertSame(true, max($erasures) < $moveIndex);
	}

	/// アシスト無効時に消去描画が発生しないことを確認する。
	public function testAssistOffDoesNotEraseHints(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$events = array();
		$play->reversiPlay(2, 4);
		foreach ($events as $event) self::assertSame(false, $event[0] === 'draw' && $event[5] === '0');
	}

	/// 黒の着手後に白または CPU のパス文言を確認する。
	public function testOpponentPassMessages(): void
	{
		$diagram = array('.WB.....', '........', '........', '........', '........', '........', '........', '.WBBBBBB');
		foreach (array(1 => 'プレイヤー2はパスです。', 0 => 'CPUはパスです。') as $mode => $message) {
			$events = array();
			$play = $this->newPlay($events, $mode, 0, 1, 0, 0);
			$this->setBoardFromDiagram($play->getmReversi(), $diagram);
			$events = array();
			$play->reversiPlay(0, 0);
			self::assertContains(array('dlg', '', $message), $events);
		}
	}

	/// reversiPlayPass が人のパス文言を通知することを確認する。
	public function testHumanPassMessage(): void
	{
		$events = array();
		$play = $this->newPlay($events, 0, 0, 2, 0, 0);
		$play->reversiPlayPass(2);
		self::assertContains(array('dlg', '', 'あなたはパスです。'), $events);
	}

	/// 終局時の勝ち負けと引き分けの全文を確認する。
	public function testReversiPlayEndResults(): void
	{
		$cases = array(
			array(1, array_merge(array('.WBBBBBB'), array_fill(0, 7, 'BBBBBBBB')), true, "プレイヤー1 = 64 プレイヤー2 = 0\nプレイヤー1の勝ちです。"),
			array(0, array_merge(array('.WBBBBBB'), array_fill(0, 7, 'BBBBBBBB')), true, "プレイヤー1 = 64 プレイヤー2 = 0\nあなたの勝ちです。"),
			array(0, array('WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'BWWWWWWW'), false, "プレイヤー1 = 1 プレイヤー2 = 63\nあなたの負けです。"),
			array(1, array('BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW'), false, "プレイヤー1 = 32 プレイヤー2 = 32\n引き分けです。")
		);
		foreach ($cases as $case) {
			$events = array();
			$play = $this->newPlay($events, $case[0], 0, 1, 0, 0);
			$this->setBoardFromDiagram($play->getmReversi(), $case[1]);
			$events = array();
			// 最後の一手を打って終局させる場合と、終局の処理だけを呼ぶ場合がある。
			if ($case[2]) $play->reversiPlay(0, 0);
			else $play->reversiPlayEnd();
			self::assertContains(array('dlg', 'ゲーム終了', $case[3]), $events);
			self::assertSame(1, $play->getmGameEndSts());
		}
	}

	/// 終了アニメーション後も石数と消去後の再表示を確認する。
	public function testGameEndAnimationCountsAndRedisplay(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 1);
		$this->setBoardFromDiagram($play->getmReversi(), array('WBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB'));
		$events = array();
		$play->reversiPlayEnd();
		self::assertSame(63, $play->getmReversi()->getBetCnt(1));
		self::assertSame(1, $play->getmReversi()->getBetCnt(2));
		$this->assertRedisplayedAfterErase($events, 'col');
		$this->assertRedisplayedAfterErase($events, 'sts');
	}

	/// 強制再描画が全座標を二周通知することを確認する。
	public function testForcedDrawingDispatchesTwoPasses(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$events = array();
		$play->drawUpdateForcibly(0);
		$draws = $this->eventsOf($events, 'draw');
		$coordinates = array();
		foreach ($draws as $event) $coordinates[$event[1] . ',' . $event[2]] = true;
		self::assertSame(128, count($draws));
		self::assertSame(64, count($coordinates));
	}

	/// 単一マスの通常描画通知を確認する。
	public function testSingleDrawingDispatchesOneEvent(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$events = array();
		$play->sendDrawMsg(0, 0);
		self::assertSame(1, count($this->eventsOf($events, 'draw')));
	}

	/// 単一マスの情報描画通知を確認する。
	public function testInfoDrawingDispatchesOneEvent(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$events = array();
		$play->sendDrawInfoMsg(0, 0);
		self::assertSame(1, count($this->eventsOf($events, 'draw')));
	}

	/// 再描画時に手番と枚数のメッセージを通知することを確認する。
	public function testDrawingUpdateDispatchesMessages(): void
	{
		$events = array();
		$play = $this->newPlay($events, 1, 0, 1, 0, 0);
		$events = array();
		$play->drawUpdate(0);
		self::assertGreaterThan(0, count($this->eventsOf($events, 'col')));
		self::assertGreaterThan(0, count($this->eventsOf($events, 'sts')));
	}

	/// パス後の合法手表示が旧記録の座標と一致することを確認する。
	public function testLegalMovesAfterPass(): void
	{
		$hints = array();
		foreach (array(1, 0) as $assist) {
			$events = array();
			$play = $this->newPlay($events, 1, 2, 1, $assist, 0, 6);
			foreach (array('31', '43', '54', '53', '44', '45', '24', '55') as $move) { $events = array(); $play->reversiPlay((int)$move[0], (int)$move[1]); }
			self::assertContains(array('dlg', '', 'プレイヤー1はパスです。'), $events);
			self::assertSame(2, $play->getmCurColor());
			$hints[] = $this->hintsOf($events);
			$events = array();
			$play = $this->newPlay($events, 0, 0, 1, $assist, 0);
			$this->setBoardFromDiagram($play->getmReversi(), array('.WB.....', '........', '........', '........', '........', '........', '........', '.WBBBBBB'));
			$events = array(); $play->reversiPlay(0, 0);
			self::assertContains(array('dlg', '', 'CPUはパスです。'), $events);
			$hints[] = $this->hintsOf($events);
		}
		self::assertSame(array(array('11', '13', '21'), array('70'), array(), array()), $hints);
	}

	/// 初手・着手・終局の LastMove と GameResult 通知を確認する。
	public function testLastMoveAndGameResultExactEvents(): void
	{
		$events = array();
		$this->newPlay($events, 0, 2, 1, 0, 0, 6);
		self::assertContains(array('last', -1, -1), $events);
		$events = array();
		$white = $this->newPlay($events, 0, 2, 2, 0, 0, 6);
		$count = $white->getmReversi()->getHistoryCnt();
		$point = $white->getmReversi()->getHistory($count - 1)->getPoint();
		self::assertContains(array('last', $point->gety(), $point->getx()), $events);
		$events = array();
		$play = $this->newPlay($events, 0, 2, 1, 0, 0, 6);
		$events = array(); $play->reversiPlay(1, 3);
		$cpuPoint = $play->getmReversi()->getHistory($play->getmReversi()->getHistoryCnt() - 1)->getPoint();
		self::assertSame(array(array('last', 1, 3), array('last', $cpuPoint->gety(), $cpuPoint->getx())), $this->eventsOf($events, 'last'));
		$afterDraw = 0;
		foreach ($events as $index => $event) {
			if ($event[0] === 'last' && $index > 0 && $events[$index - 1][0] === 'draw' && array_slice($events[$index - 1], 1, 2) === array_slice($event, 1)) $afterDraw++;
		}
		self::assertSame(2, $afterDraw);
		self::assertSame(2, $play->getmReversi()->getHistoryCnt());
		$full = array_merge(array('.WBBBBBB'), array_fill(0, 7, 'BBBBBBBB'));
		foreach (array(0 => array('last', 0, 0), 1 => array('last', -1, -1)) as $anim => $expected) {
			$end = $this->newPlay($events, 1, 0, 1, 0, $anim);
			$this->setBoardFromDiagram($end->getmReversi(), $full);
			$events = array(); $end->reversiPlay(0, 0);
			self::assertSame(1, $end->getmGameEndSts());
			$lasts = $this->eventsOf($events, 'last');
			self::assertSame(array('last', 0, 0), $lasts[0]);
			self::assertSame($expected, end($lasts));
		}
		$configs = array(
			array(0, 2, 1, array_fill(0, 8, 'BBBBBBBB'), array(1, 1, 2), "プレイヤー1 = 64 プレイヤー2 = 0\nあなたの勝ちです。"),
			array(0, 1, 2, array_fill(0, 8, 'BBBBBBBB'), array(1, 2, 1), "プレイヤー1 = 64 プレイヤー2 = 0\nあなたの負けです。"),
			array(0, 2, 2, array_merge(array_fill(0, 4, 'BBBBBBBB'), array_fill(0, 4, 'WWWWWWWW')), array(0, 2, 2), "プレイヤー1 = 32 プレイヤー2 = 32\n引き分けです。"),
			array(1, 2, 2, array_fill(0, 8, 'BBBBBBBB'), array(1, 0, 0), "プレイヤー1 = 64 プレイヤー2 = 0\nプレイヤー1の勝ちです。"),
			array(1, 0, 1, array_merge(array_fill(0, 4, 'BBBBBBBB'), array_fill(0, 4, 'WWWWWWWW')), array(0, 0, 0), "プレイヤー1 = 32 プレイヤー2 = 32\n引き分けです。")
		);
		foreach ($configs as $config) {
			$events = array(); $resultPlay = $this->newPlay($events, $config[0], $config[1], $config[2], 0, 0);
			$this->setBoardFromDiagram($resultPlay->getmReversi(), $config[3]);
			$events = array(); $resultPlay->reversiPlayEnd();
			$resultEvents = $this->eventsOf($events, 'result');
			self::assertCount(1, $resultEvents);
			self::assertSame(array('result', $config[4][0], $config[4][1], $config[4][2]), $resultEvents[0]);
			self::assertSame(array('dlg', 'ゲーム終了', $config[5]), $events[array_search($resultEvents[0], $events, true) + 1]);
		}
	}

	/// 指定座標と色の描画イベントがあるか返す。
	private function hasDraw(array $events, int $y, int $x, int $color): bool
	{
		foreach ($this->eventsOf($events, 'draw') as $event) {
			if ($event[1] === $y && $event[2] === $x && $event[3] === $color) return true;
		}
		return false;
	}

	/// 消去通知の後に同種の表示通知が再び届くことを確認する。
	private function assertRedisplayedAfterErase(array $events, string $type): void
	{
		$erase = array_search(array($type, ''), $events, true);
		self::assertSame(true, is_int($erase));
		$redisplayed = false;
		foreach ($events as $index => $event) if ($event[0] === $type && $event[1] !== '' && $index > $erase) $redisplayed = true;
		self::assertSame(true, $redisplayed);
	}
}
