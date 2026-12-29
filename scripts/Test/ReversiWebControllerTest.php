<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiWebControllerTest.php
///	@brief			WebController テスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/ReversiWebController.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiWebControllerTest
///	@brief			WebController の応答と出力通知を確認するクラス
////////////////////////////////////////////////////////////////////////////////
final class ReversiWebControllerTest extends TestCase
{
	/// JSON 応答のヘッダーを返す。
	private function jsonHeaders(): array
	{
		return array('Content-Type' => 'application/json');
	}

	/// JSON 応答本文を返す。
	private function emptyBody(): string
	{
		return '{"auth":"","callbacks":{}}';
	}

	/// 指定設定で新しい偽セッションを開始する。
	private function startedController(?array $para = NULL): array
	{
		$session = new FakeSession();
		$controller = new ReversiWebController($session);
		$controller->handle(array('func' => 'setSetting', 'para' => $para ?? array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)));
		return array($controller, $session);
	}

	/// func がない要求を正確な 400 応答にする。
	public function testMissingFunctionReturnsBadRequest(): void
	{
		$res = (new ReversiWebController(new FakeSession()))->handle(array());
		self::assertSame(400, $res['status']);
		self::assertSame(array('Content-Type' => 'text/plain; charset=UTF-8'), $res['headers']);
		self::assertSame('parameter error!', $res['body']);
	}

	/// 配列形式の func を拒否する。
	public function testNonStringFunctionReturnsBadRequest(): void
	{
		$res = (new ReversiWebController(new FakeSession()))->handle(array('func' => array('secret')));
		self::assertSame(400, $res['status']);
		self::assertSame(array('Content-Type' => 'text/plain; charset=UTF-8'), $res['headers']);
		self::assertSame('func 指定が不正です。', $res['body']);
	}

	/// 不正な func を応答本文へ反映しない。
	public function testInvalidFunctionDoesNotEchoInput(): void
	{
		$res = (new ReversiWebController(new FakeSession()))->handle(array('func' => '<script>secret</script>'));
		self::assertSame(400, $res['status']);
		self::assertSame(array('Content-Type' => 'text/plain; charset=UTF-8'), $res['headers']);
		self::assertSame(false, strpos($res['body'], 'script'));
		self::assertSame(false, strpos($res['body'], 'secret'));
	}

	/// 不正な着手パラメーターを正確な JSON で拒否する。
	public function testInvalidMoveParametersReturnExactJson(): void
	{
		$bad = array(array('func' => 'setSetting'), array('func' => 'reversiPlay', 'x' => '1'), array('func' => 'reversiPlay', 'y' => '1'), array('func' => 'reversiPlay', 'y' => array('1'), 'x' => '1'), array('func' => 'reversiPlay', 'y' => '-1', 'x' => '1'), array('func' => 'reversiPlay', 'y' => "1\n", 'x' => '1'), array('func' => 'reversiPlay', 'y' => '100', 'x' => '1'), array('func' => 'reversiPlay', 'y' => '1', 'x' => array('1')), array('func' => 'reversiPlay', 'y' => '1', 'x' => '-1'), array('func' => 'reversiPlay', 'y' => '1', 'x' => "1\n"), array('func' => 'reversiPlay', 'y' => '1', 'x' => '100'));
		$expected = '"\\u30d1\\u30e9\\u30e1\\u30fc\\u30bf\\u304c\\u4e0d\\u6b63\\u3067\\u3059\\u3002"';
		foreach ($bad as $post) {
			$session = new FakeSession();
			$res = (new ReversiWebController($session))->handle($post);
			self::assertSame(200, $res['status']);
			self::assertSame($this->jsonHeaders(), $res['headers']);
			self::assertSame($expected, $res['body']);
			self::assertSame(0, $session->saves);
		}
	}

	/// ゲームがない場合の全座標を拒否する。
	public function testMoveWithoutGameRejectsEveryCoordinate(): void
	{
		for ($y = 0; $y < 20; $y++) {
			for ($x = 0; $x < 20; $x++) {
				$session = new FakeSession();
				$res = (new ReversiWebController($session))->handle(array('func' => 'reversiPlay', 'y' => (string)$y, 'x' => (string)$x));
				$message = '座標 ' . $y . ',' . $x;
				self::assertSame(409, $res['status'], $message);
				self::assertSame($this->emptyBody(), $res['body'], $message);
				self::assertSame($this->jsonHeaders(), $res['headers'], $message);
				self::assertSame(0, $session->saves, $message);
				self::assertSame(NULL, $session->play, $message);
			}
		}
	}

	/// ゲームがない場合に undo を拒否する。
	public function testUndoWithoutGameReturnsConflict(): void
	{
		$session = new FakeSession();
		$res = (new ReversiWebController($session))->handle(array('func' => 'undo'));
		self::assertSame(409, $res['status']);
		self::assertSame(0, $session->saves);
	}

	/// ゲームがない場合に reset と redraw を拒否する。
	public function testResetAndRedrawWithoutGameReturnConflict(): void
	{
		foreach (array('reset', 'redraw') as $func) {
			$session = new FakeSession();
			$res = (new ReversiWebController($session))->handle(array('func' => $func));
			self::assertSame(409, $res['status']);
			self::assertSame($this->emptyBody(), $res['body']);
			self::assertSame(0, $session->saves);
			self::assertSame(NULL, $session->play);
		}
	}

	/// 新しい設定で setSetting と resume が同じ本文を返す。
	public function testFreshResumeMatchesSetSetting(): void
	{
		$para = array('mMode' => '0', 'mType' => '2', 'mPlayer' => '1', 'mAssist' => '1', 'mGameSpd' => '1', 'mEndAnim' => '1', 'mMasuCnt' => '8');
		$resume = (new ReversiWebController(new FakeSession()))->handle(array('func' => 'resume', 'para' => $para));
		$setting = (new ReversiWebController(new FakeSession()))->handle(array('func' => 'setSetting', 'para' => $para));
		self::assertSame($setting['body'], $resume['body']);
	}

	/// resume が新規対局を開始し、同じ設定なら盤面を続ける。
	public function testResumeStartsAndContinuesGame(): void
	{
		$session = new FakeSession();
		$controller = new ReversiWebController($session);
		$res = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6')));
		self::assertSame(200, $res['status']);
		self::assertInstanceOf(ReversiPlay::class, $session->play);
		$point = $session->play->getmReversi()->getPoint(1, 0);
		$controller->handle(array('func' => 'reversiPlay', 'y' => (string)$point->gety(), 'x' => (string)$point->getx()));
		$board = $session->play->getmReversi()->getmMasuSts();
		$resume = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6')));
		self::assertSame(200, $resume['status']);
		self::assertSame($board, $session->play->getmReversi()->getmMasuSts());
		self::assertSame($resume['body'], $controller->handle(array('func' => 'redraw'))['body']);
	}

	/// アシスト有効時に合法手マークを描画する。
	public function testResumeWithAssistDrawsLegalMark(): void
	{
		$para = array('mMode' => '1', 'mAssist' => '1', 'mMasuCnt' => '6');
		$controller = new ReversiWebController(new FakeSession());
		$res = $controller->handle(array('func' => 'resume', 'para' => $para));
		$reply = json_decode($res['body'], true);
		$marked = false;
		foreach ($reply['callbacks']['funcs'] as $event) if ($event['func'] === 'DrawSingle' && $event['param4'] > 0) $marked = true;
		self::assertSame(true, $marked);
	}

	/// アシスト無効時の再描画に合法手マークを残さない。
	public function testResumeWithoutAssistClearsLegalMarks(): void
	{
		$controller = new ReversiWebController(new FakeSession());
		$res = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6')));
		$events = json_decode($res['body'], true)['callbacks']['funcs'];
		$squares = array();
		foreach ($events as $event) if ($event['func'] === 'DrawSingle') $squares[$event['param1'] . ',' . $event['param2']] = $event['param4'];
		self::assertSame(36, count($squares));
		foreach ($squares as $mark) self::assertSame(0, $mark);
	}

	/// 継続可能な対局へ設定変更を反映して盤面を維持する。
	public function testResumeAppliesContinuationSettings(): void
	{
		$cases = array(array('mAssist', '0', 'getmAssist', 0, 50, 500, 83), array('mGameSpd', '0', 'getmGameSpd', 0, 0, 0, 27), array('mGameSpd', '2', 'getmGameSpd', 2, 100, 1000, 166), array('mEndAnim', '0', 'getmEndAnim', 0, 50, 500, 83), array('mPlayerColor1', '#123456', 'getmPlayerColor1', '#123456', 50, 500, 83));
		foreach ($cases as $case) {
			foreach (array(0, 1) as $undone) {
				$session = new FakeSession();
				$controller = new ReversiWebController($session);
				$para = array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6');
				$controller->handle(array('func' => 'resume', 'para' => $para));
				$play = $session->play;
				$point = $play->getmReversi()->getPoint(1, 0);
				$controller->handle(array('func' => 'reversiPlay', 'y' => (string)$point->gety(), 'x' => (string)$point->getx()));
				$play->setmUndone($undone);
				$before = array($play->getmReversi()->getmMasuSts(), $play->getmReversi()->getHistoryCnt(), $play->getmCurColor(), $play->getmUndone());
				$res = $controller->handle(array('func' => 'resume', 'para' => array_merge($para, array($case[0] => $case[1]))));
				self::assertSame(200, $res['status'], $case[0] . ' undone=' . $undone);
				self::assertSame($before, array($session->play->getmReversi()->getmMasuSts(), $session->play->getmReversi()->getHistoryCnt(), $session->play->getmCurColor(), $session->play->getmUndone()), $case[0] . ' undone=' . $undone);
				$setting = $session->play->getmSetting();
				self::assertSame($case[3], $setting->{$case[2]}(), $case[0] . ' undone=' . $undone);
				self::assertSame($case[4], $setting->getmPlayDrawInterVal(), $case[0] . ' undone=' . $undone);
				self::assertSame($case[5], $setting->getmPlayCpuInterVal(), $case[0] . ' undone=' . $undone);
				self::assertSame($case[6], $setting->getmEndDrawInterVal(), $case[0] . ' undone=' . $undone);
			}
		}
	}

	/// 履歴設定が変わる resume では新しい対局を開始する。
	public function testResumeRestartsWhenCoreSettingChanges(): void
	{
		foreach (array(array('mMode', '0', 'getmMode', 0), array('mType', '1', 'getmType', 1), array('mPlayer', '2', 'getmPlayer', 2), array('mMasuCnt', '8', 'getmMasuCnt', 8)) as $change) {
			$session = new FakeSession();
			$controller = new ReversiWebController($session);
			$para = array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6');
			$controller->handle(array('func' => 'resume', 'para' => $para));
			$point = $session->play->getmReversi()->getPoint(1, 0);
			$controller->handle(array('func' => 'reversiPlay', 'y' => (string)$point->gety(), 'x' => (string)$point->getx()));
			$res = $controller->handle(array('func' => 'resume', 'para' => array_merge($para, array($change[0] => $change[1]))));
			self::assertSame(200, $res['status'], $change[0]);
			self::assertSame(0, $session->play->getmReversi()->getHistoryCnt(), $change[0]);
			self::assertSame($change[3], $session->play->getmSetting()->{$change[2]}(), $change[0]);
		}
	}

	/// 直列化後のセッションを resume して一手の履歴を保つ。
	public function testResumeAfterSessionSerializationKeepsHistory(): void
	{
		$session = new FakeSession();
		$controller = new ReversiWebController($session);
		$para = array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6');
		$controller->handle(array('func' => 'resume', 'para' => $para));
		$point = $session->play->getmReversi()->getPoint(1, 0);
		$controller->handle(array('func' => 'reversiPlay', 'y' => (string)$point->gety(), 'x' => (string)$point->getx()));
		$session->play = unserialize(serialize($session->play));
		$res = $controller->handle(array('func' => 'resume', 'para' => array_merge($para, array('mAssist' => '0', 'mGameSpd' => '2'))));
		self::assertSame(200, $res['status']);
		self::assertSame(1, $session->play->getmReversi()->getHistoryCnt());
		self::assertSame(0, $session->play->getmSetting()->getmAssist());
		self::assertSame(2, $session->play->getmSetting()->getmGameSpd());
	}

	/// ゲーム終了後の resume で初期局へ戻す。
	public function testResumeAfterGameEndStartsNewGame(): void
	{
		list($controller, $session) = $this->startedController(array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6'));
		$session->play->setmGameEndSts(1);
		$res = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6')));
		self::assertSame(200, $res['status']);
		self::assertSame(0, $session->play->getmGameEndSts());
		self::assertSame(0, $session->play->getmReversi()->getHistoryCnt());
	}

	/// resume の設定差分があると初期設定で新しい盤を作る。
	public function testResumeWithDifferentSettingsStartsFreshGame(): void
	{
		list($controller, $session) = $this->startedController(array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6'));
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$res = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '8')));
		self::assertSame(200, $res['status']);
		self::assertSame(8, $session->play->getmSetting()->getmMasuCnt());
		self::assertSame(0, $session->play->getmReversi()->getHistoryCnt());
	}

	/// para なしの resume は setSetting と一致し保存対局を変えない。
	public function testResumeWithoutParametersPreservesStoredGame(): void
	{
		list($controller, $session) = $this->startedController();
		$before = serialize($session->play);
		$res = $controller->handle(array('func' => 'resume'));
		$fresh = (new ReversiWebController(new FakeSession()))->handle(array('func' => 'setSetting'));
		self::assertSame($fresh['status'], $res['status']);
		self::assertSame($fresh['body'], $res['body']);
		self::assertSame($before, serialize($session->play));
	}

	/// y がない着手は no-game 判定より先にパラメーターエラーにする。
	public function testMissingCoordinateReturnsParameterErrorBeforeGameCheck(): void
	{
		$session = new FakeSession();
		$res = (new ReversiWebController($session))->handle(array('func' => 'reversiPlay', 'x' => '1'));
		self::assertSame(200, $res['status']);
		self::assertSame('"\\u30d1\\u30e9\\u30e1\\u30fc\\u30bf\\u304c\\u4e0d\\u6b63\\u3067\\u3059\\u3002"', $res['body']);
		self::assertSame(0, $session->saves);
		self::assertSame(NULL, $session->play);
	}

	/// setSetting による開始後に合法手を処理する。
	public function testSetSettingStartsGameAndAcceptsLegalMove(): void
	{
		$session = new FakeSession();
		$controller = new ReversiWebController($session);
		$empty = $controller->handle(array('func' => 'reset'));
		$started = $controller->handle(array('func' => 'setSetting', 'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)));
		$moved = $controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		self::assertSame(409, $empty['status']);
		self::assertSame(200, $started['status']);
		self::assertInstanceOf(ReversiPlay::class, $session->play);
		self::assertSame(200, $moved['status']);
		self::assertSame(2, $session->saves);
	}

	/// 6x6 二人対戦の初期描画に36個の異なるマスを含める。
	public function testInitialDrawContainsEveryBoardCellOnce(): void
	{
		$res = (new ReversiWebController(new FakeSession()))->handle(array('func' => 'setSetting', 'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)));
		$cells = array();
		foreach (json_decode($res['body'], true)['callbacks']['funcs'] as $event) if ($event['func'] === 'DrawSingle') $cells[$event['param1'] . ',' . $event['param2']] = true;
		self::assertSame($this->jsonHeaders(), $res['headers']);
		self::assertSame(36, count($cells));
	}

	/// 合法手の後に通知する盤面を一致させる。
	public function testLegalMoveProducesExpectedBoard(): void
	{
		list($controller, $session) = $this->startedController();
		$res = $controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		self::assertSame(array(array(0, 0, 0, 0, 0, 0), array(0, 0, 0, 1, 0, 0), array(0, 0, 1, 1, 0, 0), array(0, 0, 2, 1, 0, 0), array(0, 0, 0, 0, 0, 0), array(0, 0, 0, 0, 0, 0)), $this->readBoard($session->play));
		self::assertSame($this->jsonHeaders(), $res['headers']);
		self::assertSame(2, $session->saves);
	}

	/// 不正な着手に正確なエラー通知を返す。
	public function testIllegalMoveReportsExactNotification(): void
	{
		list($controller) = $this->startedController();
		$res = $controller->handle(array('func' => 'reversiPlay', 'y' => '0', 'x' => '0'));
		$found = false;
		foreach (json_decode($res['body'], true)['callbacks']['funcs'] as $event) if ($event['func'] === 'ViewMsgDlg' && $event['param1'] === 'エラー' && $event['param2'] === 'そのマスには置けません。') $found = true;
		self::assertSame(true, $found);
		self::assertSame($this->jsonHeaders(), $res['headers']);
	}

	/// 不正な要求の後も合法着手を続ける。
	public function testInvalidRequestsDoNotChangeBoardOrBlockPlay(): void
	{
		list($controller, $session) = $this->startedController();
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$before = $this->readBoard($session->play);
		$controller->handle(array('func' => '<script>secret</script>', 'y' => '1', 'x' => '2'));
		$controller->handle(array('func' => 'reversiPlay', 'y' => array('1'), 'x' => '2'));
		self::assertSame($before, $this->readBoard($session->play));
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '2'));
		self::assertSame(2, $session->play->getmReversi()->getMasuSts(1, 2));
		self::assertSame(3, $session->saves);
	}

	/// reset と undo で盤面と保存回数を復元する。
	public function testResetAndUndoRestoreInitialBoard(): void
	{
		list($controller, $session) = $this->startedController();
		$initial = array(array(0, 0, 0, 0, 0, 0), array(0, 0, 0, 0, 0, 0), array(0, 0, 1, 2, 0, 0), array(0, 0, 2, 1, 0, 0), array(0, 0, 0, 0, 0, 0), array(0, 0, 0, 0, 0, 0));
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$controller->handle(array('func' => 'reset'));
		self::assertSame($initial, $this->readBoard($session->play));
		self::assertSame(3, $session->saves);
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$res = $controller->handle(array('func' => 'undo'));
		self::assertSame(200, $res['status']);
		self::assertSame($initial, $this->readBoard($session->play));
		self::assertSame(0, $session->play->getmReversi()->getHistoryCnt());
		self::assertSame(5, $session->saves);
	}

	/// 対局盤面を配列へ取り出す。
	private function readBoard($play): array
	{
		$board = array();
		for ($y = 0; $y < 6; $y++) {
			$row = array();
			for ($x = 0; $x < 6; $x++) $row[] = $play->getmReversi()->getMasuSts($y, $x);
			$board[] = $row;
		}
		return $board;
	}

	/// 不正なマス数を既定の 8 に補正する。
	public function testImpossibleBoardSizeFallsBackToEight(): void
	{
		list($controller, $session) = $this->startedController();
		$controller->handle(array('func' => 'setSetting', 'para' => array('mMasuCnt' => 1000)));
		self::assertSame(8, $session->play->getmSetting()->getmMasuCnt());
	}

	/// Presenter の空応答と通知の名前・引数順を確認する。
	public function testPresenterReturnsNotificationEvents(): void
	{
		$presenter = new ReversiJsonPresenter();
		self::assertSame(array('auth' => '[SUCCESS]', 'callbacks' => array()), $presenter->result());
		$presenter->viewMsgDlg('a', 'b');
		$presenter->drawSingle(1, 2, 3, 4, 't');
		$presenter->curColMsg('c');
		$presenter->curStsMsg('s');
		$presenter->wait(5);
		$presenter->moves('1e3', true);
		self::assertSame(array(array('func' => 'ViewMsgDlg', 'param1' => 'a', 'param2' => 'b'), array('func' => 'DrawSingle', 'param1' => 1, 'param2' => 2, 'param3' => 3, 'param4' => 4, 'param5' => 't'), array('func' => 'CurColMsg', 'param1' => 'c'), array('func' => 'CurStsMsg', 'param1' => 's'), array('func' => 'Wait', 'param1' => 5), array('func' => 'Moves', 'param1' => '1e3', 'param2' => '1')), $presenter->result()['callbacks']['funcs']);
	}

	/// Interactor 経由でも Delegate 通知の名前と引数順を保つ。
	public function testInteractorPassesAllNotifications(): void
	{
		$presenter = new ReversiJsonPresenter();
		$play = new FakePlay();
		new ReversiInteractor($play, $presenter);
		call_user_func($play->delegates['setViewMsgDlg'], 'a', 'b');
		call_user_func($play->delegates['setDrawSingle'], 1, 2, 3, 4, 't');
		call_user_func($play->delegates['setCurColMsg'], 'c');
		call_user_func($play->delegates['setCurStsMsg'], 's');
		call_user_func($play->delegates['setWait'], 5);
		call_user_func($play->delegates['setMoves'], '1e3', true);
		self::assertSame(array(array('func' => 'ViewMsgDlg', 'param1' => 'a', 'param2' => 'b'), array('func' => 'DrawSingle', 'param1' => 1, 'param2' => 2, 'param3' => 3, 'param4' => 4, 'param5' => 't'), array('func' => 'CurColMsg', 'param1' => 'c'), array('func' => 'CurStsMsg', 'param1' => 's'), array('func' => 'Wait', 'param1' => 5), array('func' => 'Moves', 'param1' => '1e3', 'param2' => '1')), $presenter->result()['callbacks']['funcs']);
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class			FakePlay
///	@brief			Delegate を記録する対局代替
////////////////////////////////////////////////////////////////////////////////
final class FakePlay
{
	public $delegates = array();

	/// setXxx に渡された Delegate を記録する。
	public function __call($name, $args): void
	{
		$this->delegates[$name] = $args[0];
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class			FakeSession
///	@brief			インメモリのセッション代替
////////////////////////////////////////////////////////////////////////////////
final class FakeSession
{
	public $play = NULL;
	public $saves = 0;

	/// 保存済み対局を返す。
	public function load()
	{
		return $this->play;
	}

	/// 対局を保存して保存回数を増やす。
	public function save($play): void
	{
		$this->play = $play;
		$this->saves++;
	}
}
