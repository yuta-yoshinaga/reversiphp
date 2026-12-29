<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestReversiWebController.php
///	@brief			WebController テスト
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Controller/ReversiWebController.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			TestReversiWebController
///	@brief			WebController の応答と出力通知を確認するクラス
///
////////////////////////////////////////////////////////////////////////////////
class TestReversiWebController
{
	private $allCnt = 0;
	private $curCnt = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			全ケース実行
	///	@fn				test_run()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->allCnt = 0;
		$this->curCnt = 0;
		echo "[TestReversiWebController] Start\n";
		$this->runCases();
		$result = $this->allCnt === $this->curCnt ? "SUCCESS" : "FAILUR";
		echo "[TestReversiWebController] End $this->curCnt / $this->allCnt $result\n\n";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			応答と通知のケース実行
	///	@fn				runCases()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function runCases()
	{
		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array());
		$this->check(
			$res['status'] === 400 &&
			$res['headers'] === array('Content-Type' => 'text/plain; charset=UTF-8') &&
			$res['body'] === 'parameter error!',
			'no func returns exact 400'
		);

		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => array('secret')));
		$this->check(
			$res['status'] === 400 &&
			$res['headers'] === array('Content-Type' => 'text/plain; charset=UTF-8') &&
			$res['body'] === 'func 指定が不正です。',
			'non-string func returns exact 400'
		);

		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => '<script>secret</script>'));
		$this->check(
			$res['status'] === 400 &&
			$res['headers'] === array('Content-Type' => 'text/plain; charset=UTF-8') &&
			strpos($res['body'], 'script') === false &&
			strpos($res['body'], 'secret') === false,
			'bad func does not echo input'
		);

		$bad = array(
			array('func' => 'setSetting'),
			array('func' => 'reversiPlay', 'x' => '1'),
			array('func' => 'reversiPlay', 'y' => '1'),
			array('func' => 'reversiPlay', 'y' => array('1'), 'x' => '1'),
			array('func' => 'reversiPlay', 'y' => '-1', 'x' => '1'),
			array('func' => 'reversiPlay', 'y' => "1\n", 'x' => '1'),
			array('func' => 'reversiPlay', 'y' => '100', 'x' => '1'),
			array('func' => 'reversiPlay', 'y' => '1', 'x' => array('1')),
			array('func' => 'reversiPlay', 'y' => '1', 'x' => '-1'),
			array('func' => 'reversiPlay', 'y' => '1', 'x' => "1\n"),
			array('func' => 'reversiPlay', 'y' => '1', 'x' => '100')
		);
		$expected = '"\\u30d1\\u30e9\\u30e1\\u30fc\\u30bf\\u304c\\u4e0d\\u6b63\\u3067\\u3059\\u3002"';
		foreach ($bad as $post) {
			$fake = new TestFakeSession();
			$res = (new ReversiWebController($fake))->handle($post);
			$this->check(
				$res['status'] === 200 &&
				$res['headers'] === $this->jsonHeaders() &&
				$res['body'] === $expected &&
				$fake->saves === 0,
				'bad parameters exact JSON and no save'
			);
		}

		$emptyBody = '{"auth":"","callbacks":{}}';
		for ($y = 0; $y < 20; $y++) {
			for ($x = 0; $x < 20; $x++) {
				$fake = new TestFakeSession();
				$res = (new ReversiWebController($fake))->handle(array('func' => 'reversiPlay', 'y' => (string)$y, 'x' => (string)$x));
				$this->check($res['status'] === 409 && $res['body'] === $emptyBody && $res['headers'] === $this->jsonHeaders() && $fake->saves === 0 && $fake->play === NULL, 'no-game reversiPlay rejects coordinate ' . $y . ',' . $x);
			}
		}

		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => 'undo'));
		$this->check($res['status'] === 409 && $fake->saves === 0, 'undo without a game returns 409');

		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => 'reset'));
		$this->check($res['status'] === 409 && $res['body'] === $emptyBody && $res['headers'] === $this->jsonHeaders() && $fake->saves === 0 && $fake->play === NULL, 'no-game reset returns exact 409 without saving');
		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => 'redraw'));
		$this->check($res['status'] === 409 && $res['body'] === $emptyBody && $fake->saves === 0, 'no-game redraw returns reset 409');
		$controller = new ReversiWebController($fake);
		$para = array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '6');
		$defaultPara = array('mMode' => '0', 'mType' => '2', 'mPlayer' => '1', 'mAssist' => '1', 'mGameSpd' => '1', 'mEndAnim' => '1', 'mMasuCnt' => '8');
		$resumeFresh = (new ReversiWebController(new TestFakeSession()))->handle(array('func' => 'resume', 'para' => $defaultPara));
		$setFresh = (new ReversiWebController(new TestFakeSession()))->handle(array('func' => 'setSetting', 'para' => $defaultPara));
		$this->check($resumeFresh['body'] === $setFresh['body'], 'resume without stored game matches setSetting for fresh settings');
		$res = $controller->handle(array('func' => 'resume', 'para' => $para));
		$this->check($res['status'] === 200 && $fake->play instanceof ReversiPlay, 'resume without a game starts a game');
		$play = $fake->play;
		$legal = $play->getmReversi()->getPoint(1, 0);
		$controller->handle(array('func' => 'reversiPlay', 'y' => (string)$legal->gety(), 'x' => (string)$legal->getx()));
		$before = $fake->play->getmReversi()->getmMasuSts();
		$res = $controller->handle(array('func' => 'resume', 'para' => $para));
		$resumeBody = $res['body'];
		$this->check($res['status'] === 200 && $fake->play->getmReversi()->getmMasuSts() === $before, 'resume with matching settings continues the board');
		$res = $controller->handle(array('func' => 'redraw'));
		$this->check($res['status'] === 200 && $res['body'] === $resumeBody, 'resume after a move matches redraw response');
		$continuationCases = array(
			array('mAssist', '0', 'getmAssist', 0, 50, 500, 83),
			array('mGameSpd', '0', 'getmGameSpd', 0, 0, 0, 27),
			array('mGameSpd', '2', 'getmGameSpd', 2, 100, 1000, 166),
			array('mEndAnim', '0', 'getmEndAnim', 0, 50, 500, 83),
			array('mPlayerColor1', '#123456', 'getmPlayerColor1', '#123456', 50, 500, 83)
		);
		foreach ($continuationCases as $case) {
			foreach (array(0, 1) as $undone) {
				$checkFake = new TestFakeSession();
				$checkController = new ReversiWebController($checkFake);
				$checkController->handle(array('func' => 'resume', 'para' => $para));
				$checkPlay = $checkFake->play;
				$checkLegal = $checkPlay->getmReversi()->getPoint(1, 0);
				$checkController->handle(array('func' => 'reversiPlay', 'y' => (string)$checkLegal->gety(), 'x' => (string)$checkLegal->getx()));
				$checkPlay->setmUndone($undone);
				$stateBefore = array($checkPlay->getmReversi()->getmMasuSts(), $checkPlay->getmReversi()->getHistoryCnt(), $checkPlay->getmCurColor(), $checkPlay->getmUndone());
				$changedPara = array_merge($para, array($case[0] => $case[1]));
				$resumeResult = $checkController->handle(array('func' => 'resume', 'para' => $changedPara));
				$setting = $checkFake->play->getmSetting();
				$stateUnchanged = $stateBefore === array($checkFake->play->getmReversi()->getmMasuSts(), $checkFake->play->getmReversi()->getHistoryCnt(), $checkFake->play->getmCurColor(), $checkFake->play->getmUndone());
				$this->check($resumeResult['status'] === 200 && $stateUnchanged && $setting->{$case[2]}() === $case[3], 'resume preserves game state and applies ' . $case[0] . ' with undone ' . $undone);
				$this->check($setting->getmPlayDrawInterVal() === $case[4] && $setting->getmPlayCpuInterVal() === $case[5] && $setting->getmEndDrawInterVal() === $case[6], 'resume applies literal speed intervals for ' . $case[0] . ' with undone ' . $undone);
			}
		}
		$assistFake = new TestFakeSession();
		$assistController = new ReversiWebController($assistFake);
		$assistController->handle(array('func' => 'resume', 'para' => array_merge($para, array('mAssist' => '1'))));
		$assistLegal = $assistFake->play->getmReversi()->getPoint(1, 0);
		$assistController->handle(array('func' => 'reversiPlay', 'y' => (string)$assistLegal->gety(), 'x' => (string)$assistLegal->getx()));
		$assistReply = json_decode($assistController->handle(array('func' => 'resume', 'para' => array_merge($para, array('mAssist' => '1'))))['body'], true);
		$assistHasMark = false;
		foreach ($assistReply['callbacks']['funcs'] as $event) if ($event['func'] === 'DrawSingle' && $event['param4'] > 0) $assistHasMark = true;
		$this->check($assistHasMark, 'resume with assist draws at least one legal square mark');
		$noAssistReply = json_decode($checkController->handle(array('func' => 'resume', 'para' => array_merge($para, array('mAssist' => '0'))))['body'], true);
		$finalSquares = array();
		foreach ($noAssistReply['callbacks']['funcs'] as $event) if ($event['func'] === 'DrawSingle') $finalSquares[$event['param1'] . ',' . $event['param2']] = $event['param4'];
		$noAssistHasMark = false;
		foreach ($finalSquares as $mark) if ($mark > 0) $noAssistHasMark = true;
		$this->check(count($finalSquares) === 36 && !$noAssistHasMark, 'resume without assist leaves no legal square marks in final draw state');
		foreach (array(array('mMode', '0', 'getmMode', 0), array('mType', '1', 'getmType', 1), array('mPlayer', '2', 'getmPlayer', 2), array('mMasuCnt', '8', 'getmMasuCnt', 8)) as $change) {
			$restartFake = new TestFakeSession();
			$restartController = new ReversiWebController($restartFake);
			$restartController->handle(array('func' => 'resume', 'para' => $para));
			$restartLegal = $restartFake->play->getmReversi()->getPoint(1, 0);
			$restartController->handle(array('func' => 'reversiPlay', 'y' => (string)$restartLegal->gety(), 'x' => (string)$restartLegal->getx()));
			$newPara = array_merge($para, array($change[0] => $change[1]));
			$restartResult = $restartController->handle(array('func' => 'resume', 'para' => $newPara));
			$this->check($restartResult['status'] === 200 && $restartFake->play->getmReversi()->getHistoryCnt() === 0 && $restartFake->play->getmSetting()->{$change[2]}() === $change[3], 'resume starts a fresh game and stores changed ' . $change[0]);
		}
		$restoredFake = new TestFakeSession();
		$restoredController = new ReversiWebController($restoredFake);
		$restoredController->handle(array('func' => 'resume', 'para' => $para));
		$restoredLegal = $restoredFake->play->getmReversi()->getPoint(1, 0);
		$restoredController->handle(array('func' => 'reversiPlay', 'y' => (string)$restoredLegal->gety(), 'x' => (string)$restoredLegal->getx()));
		$restoredFake->play = unserialize(serialize($restoredFake->play));
		$restoredResult = $restoredController->handle(array('func' => 'resume', 'para' => array_merge($para, array('mAssist' => '0', 'mGameSpd' => '2'))));
		$this->check($restoredResult['status'] === 200 && $restoredFake->play->getmReversi()->getHistoryCnt() === 1 && $restoredFake->play->getmSetting()->getmAssist() === 0 && $restoredFake->play->getmSetting()->getmGameSpd() === 2, 'resume after session serialization preserves one move and applies settings');
		$res = $controller->handle(array('func' => 'resume', 'para' => array('mMode' => '1', 'mAssist' => '0', 'mMasuCnt' => '8')));
		$this->check($res['status'] === 200 && $fake->play->getmSetting()->getmMasuCnt() === 8 && $fake->play->getmReversi()->getHistoryCnt() === 0, 'resume with different settings starts a new game');
		$storedBefore = serialize($fake->play);
		$res = $controller->handle(array('func' => 'resume'));
		$setNoPara = (new ReversiWebController(new TestFakeSession()))->handle(array('func' => 'setSetting'));
		$this->check($res['status'] === $setNoPara['status'] && $res['body'] === $setNoPara['body'] && serialize($fake->play) === $storedBefore, 'resume without para matches setSetting and preserves stored game');
		$fake->play->setmGameEndSts(1);
		$res = $controller->handle(array('func' => 'resume', 'para' => $para));
		$this->check($res['status'] === 200 && $fake->play->getmGameEndSts() === 0 && $fake->play->getmReversi()->getHistoryCnt() === 0, 'resume after end starts a new game');
		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array('func' => 'reversiPlay', 'x' => '1'));
		$this->check($res['status'] === 200 && $res['body'] === $expected && $fake->saves === 0 && $fake->play === NULL, 'missing y is parameter error before no-game check');

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$res = $controller->handle(array('func' => 'reset'));
		$started = $controller->handle(array('func' => 'setSetting', 'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)));
		$moved = $controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$this->check($res['status'] === 409 && $started['status'] === 200 && $fake->play instanceof ReversiPlay && $moved['status'] === 200 && $fake->saves === 2, 'setSetting starts a game after 409 and legal play succeeds');

		$fake = new TestFakeSession();
		$res = (new ReversiWebController($fake))->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$coordinates = array();
		$events = json_decode($res['body'], true)['callbacks']['funcs'];
		foreach ($events as $event) {
			if ($event['func'] === 'DrawSingle') {
				$coordinates[$event['param1'] . ',' . $event['param2']] = true;
			}
		}
		$this->check(
			$res['headers'] === $this->jsonHeaders() &&
			count($coordinates) === 36,
			'two player 6x6 draws 36 distinct cells'
		);

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$controller->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$res = $controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$expectedBoard = array(
			array(0, 0, 0, 0, 0, 0),
			array(0, 0, 0, 1, 0, 0),
			array(0, 0, 1, 1, 0, 0),
			array(0, 0, 2, 1, 0, 0),
			array(0, 0, 0, 0, 0, 0),
			array(0, 0, 0, 0, 0, 0)
		);
		$actualBoard = array();
		for ($y = 0; $y < 6; $y++) {
			$row = array();
			for ($x = 0; $x < 6; $x++) {
				$row[] = $fake->play->getmReversi()->getMasuSts($y, $x);
			}
			$actualBoard[] = $row;
		}
		$this->check(
			$fake->saves === 2 &&
			$actualBoard === $expectedBoard &&
			$res['headers'] === $this->jsonHeaders(),
			'legal move matches expected 6x6 board'
		);

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$controller->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$res = $controller->handle(array('func' => 'reversiPlay', 'y' => '0', 'x' => '0'));
		$callbacks = json_decode($res['body'], true)['callbacks']['funcs'];
		$found = false;
		foreach ($callbacks as $event) {
			if ($event['func'] === 'ViewMsgDlg' &&
				$event['param1'] === 'エラー' &&
				$event['param2'] === 'そのマスには置けません。') {
				$found = true;
			}
		}
		$this->check($found && $res['headers'] === $this->jsonHeaders(), 'illegal move reports exact notification');

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$controller->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$boardBefore = $this->readBoard($fake->play);
		$controller->handle(array('func' => '<script>secret</script>', 'y' => '1', 'x' => '2'));
		$controller->handle(array('func' => 'reversiPlay', 'y' => array('1'), 'x' => '2'));
		$boardAfterInvalid = $this->readBoard($fake->play);
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '2'));
		$this->check(
			$boardBefore === $boardAfterInvalid &&
			$fake->play->getmReversi()->getMasuSts(1, 2) === 2 &&
			$fake->saves === 3,
			'play continues after invalid requests without changing board'
		);

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$controller->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$controller->handle(array('func' => 'setSetting', 'para' => array('mMasuCnt' => 1000)));
		$this->check($fake->play->getmSetting()->getmMasuCnt() === 8, 'an impossible board size falls back to eight');

		$presenter = new ReversiJsonPresenter();
		$this->check(
			$presenter->result() === array('auth' => '[SUCCESS]', 'callbacks' => array()),
			'empty callbacks JSON shape'
		);

		$presenter = new ReversiJsonPresenter();
		$presenter->viewMsgDlg('a', 'b');
		$presenter->drawSingle(1, 2, 3, 4, 't');
		$presenter->curColMsg('c');
		$presenter->curStsMsg('s');
		$presenter->wait(5);
		$presenter->moves('1e3', true);
		$got = $presenter->result()['callbacks']['funcs'];
		$expectedEvents = array(
			array('func' => 'ViewMsgDlg', 'param1' => 'a', 'param2' => 'b'),
			array('func' => 'DrawSingle', 'param1' => 1, 'param2' => 2, 'param3' => 3, 'param4' => 4, 'param5' => 't'),
			array('func' => 'CurColMsg', 'param1' => 'c'),
			array('func' => 'CurStsMsg', 'param1' => 's'),
			array('func' => 'Wait', 'param1' => 5),
			array('func' => 'Moves', 'param1' => '1e3', 'param2' => '1')
		);
		$this->check($got === $expectedEvents, 'notification names and parameter order including Moves');

		$presenter = new ReversiJsonPresenter();
		$play = new TestFakePlay();
		new ReversiInteractor($play, $presenter);
		call_user_func($play->delegates['setViewMsgDlg'], 'a', 'b');
		call_user_func($play->delegates['setDrawSingle'], 1, 2, 3, 4, 't');
		call_user_func($play->delegates['setCurColMsg'], 'c');
		call_user_func($play->delegates['setCurStsMsg'], 's');
		call_user_func($play->delegates['setWait'], 5);
		call_user_func($play->delegates['setMoves'], '1e3', true);
		$got = $presenter->result()['callbacks']['funcs'];
		$this->check($got === $expectedEvents, 'the interactor passes all notifications including Moves');

		$fake = new TestFakeSession();
		$controller = new ReversiWebController($fake);
		$controller->handle(array(
			'func' => 'setSetting',
			'para' => array('mMode' => 1, 'mType' => 0, 'mPlayer' => 2, 'mMasuCnt' => 6)
		));
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$controller->handle(array('func' => 'reset'));
		$expectedBoard = array(
			array(0, 0, 0, 0, 0, 0),
			array(0, 0, 0, 0, 0, 0),
			array(0, 0, 1, 2, 0, 0),
			array(0, 0, 2, 1, 0, 0),
			array(0, 0, 0, 0, 0, 0),
			array(0, 0, 0, 0, 0, 0)
		);
		$this->check(
			$this->readBoard($fake->play) === $expectedBoard && $fake->saves === 3,
			'reset returns to the first position and saves'
		);
		$controller->handle(array('func' => 'reversiPlay', 'y' => '1', 'x' => '3'));
		$res = $controller->handle(array('func' => 'undo'));
		$this->check($res['status'] === 200 && $this->readBoard($fake->play) === $expectedBoard && $fake->play->getmReversi()->getHistoryCnt() === 0 && $fake->saves === 5, 'undo restores board and stores changed game');
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			6x6 盤面を取得
	///	@fn				readBoard($play)
	///	@param[in]		$play			対局
	///	@return			6x6 盤面
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function readBoard($play)
	{
		$board = array();
		for ($y = 0; $y < 6; $y++) {
			$row = array();
			for ($x = 0; $x < 6; $x++) {
				$row[] = $play->getmReversi()->getMasuSts($y, $x);
			}
			$board[] = $row;
		}
		return $board;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			JSON 応答ヘッダー取得
	///	@fn				jsonHeaders()
	///	@return			JSON 応答ヘッダー
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function jsonHeaders()
	{
		return array(
			'Content-Type' => 'application/json'
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ケース結果を記録
	///	@fn				check($ok, $name)
	///	@param[in]		$ok				判定結果
	///	@param[in]		$name			ケース名
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function check($ok, $name)
	{
		$this->allCnt++;
		if ($ok) {
			$this->curCnt++;
			echo " - [OK] $name SUCCESS\n";
		} else {
			echo " - [Error] $name FAILUR\n";
		}
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class			TestFakeSession
///	@brief			インメモリのセッション代替
///
////////////////////////////////////////////////////////////////////////////////
class TestFakeSession
{
	public $play = null;
	public $saves = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局を取得
	///	@fn				load()
	///	@return			対局
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function load()
	{
		return $this->play;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局を保存
	///	@fn				save($play)
	///	@param[in]		$play			対局
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function save($play)
	{
		$this->play = $play;
		$this->saves++;
	}
}

////////////////////////////////////////////////////////////////////////////////
///	@class			TestFakePlay
///	@brief			設定された Delegate を記録する対局の代替
///
////////////////////////////////////////////////////////////////////////////////
class TestFakePlay
{
	public $delegates = array();

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			setXxx に渡された Delegate を記録
	///	@fn				__call($name, $args)
	///	@param[in]		$name			メソッド名
	///	@param[in]		$args			引数
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __call($name, $args)
	{
		$this->delegates[$name] = $args[0];
	}
}

?>
