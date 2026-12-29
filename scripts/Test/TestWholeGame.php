<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestWholeGame.php
///	@brief			対局全体の画面通知テスト
///	@author			Yuta Yoshinaga
///	@date			2026.12.29
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Controller/ReversiWebController.php");
require_once("../Controller/GameCookie.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			TestWholeGame
///	@brief			画面通知を追跡して対局全体を確認するクラス
///
////////////////////////////////////////////////////////////////////////////////
class TestWholeGame
{
	private $allCnt = 0;
	private $curCnt = 0;
	private $passCovered = false;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			全ケース実行
	///	@fn				test_run()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->allCnt = 0;
		$this->curCnt = 0;
		$this->passCovered = false;
		echo "[TestWholeGame] Start\n";
		$groups = array();
		foreach (array(6, 8) as $size) {
			foreach (array(array(1, 2, 2), array(0, 0, 1), array(0, 1, 1), array(0, 2, 1), array(0, 3, 1), array(0, 0, 2), array(0, 1, 2), array(0, 2, 2), array(0, 3, 2)) as $cfg) {
				list($mode, $type, $player) = $cfg;
				$key = $mode . '/' . $type . '/' . $player;
				if (!isset($groups[$key])) $groups[$key] = array('games' => 0, 'moves' => 0, 'ok' => true, 'difference' => '');
				for ($assist = 0; $assist <= 1; $assist++) {
					// 二人対戦はパスを通すため数を増やす。ほかは、大きさ、色、アシストで終了アニメーションを交互にする。
					for ($seedNo = 0; $seedNo < ($mode == 1 && $size == 6 ? 3 : 1); $seedNo++) {
						$endAnim = ($size / 2 + $player + $assist + $seedNo) % 2;
						// 3、101、201 は、6x6 の二人対戦でパスが起きる種。
						$seed = $mode == 1 ? array(3, 101, 201)[$seedNo] : 5700 + $size * 100 + $type * 10 + $player + $assist * 3;
						$game = $this->playGame($size, $mode, $type, $player, $assist, $endAnim, $seed);
						$groups[$key]['games']++;
						$groups[$key]['moves'] += $game['moves'];
						if (!$game['ok']) {
							$groups[$key]['ok'] = false;
							if ($groups[$key]['difference'] === '') $groups[$key]['difference'] = $game['difference'];
						}
					}
				}
			}
		}
		$game = $this->playGame(16, 0, 1, 1, 1, 0, 57161601);
		$key = '0/1/1';
		$groups[$key]['games']++;
		$groups[$key]['moves'] += $game['moves'];
		if (!$game['ok']) {
			$groups[$key]['ok'] = false;
			if ($groups[$key]['difference'] === '') $groups[$key]['difference'] = $game['difference'];
		}
		foreach ($groups as $key => $group) {
			$this->check($group['ok'], $key . ' games=' . $group['games'] . ' moves=' . $group['moves'] . ($group['difference'] === '' ? '' : ' ' . $group['difference']));
		}
		$this->check($this->passCovered, 'two-player assist-on games contain a pass');
		$result = $this->allCnt === $this->curCnt ? "SUCCESS" : "FAILUR";
		echo "[TestWholeGame] End $this->curCnt / $this->allCnt $result\n\n";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			設定から終局までの画面を確認
	///	@fn				playGame($size, $mode, $type, $player, $assist, $endAnim, $seed)
	///	@return			結果
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function playGame($size, $mode, $type, $player, $assist, $endAnim, $seed)
	{
		srand($seed);
		$session = new TestWholeGameSession();
		$controller = new ReversiWebController($session);
		$screen = array();
		$moveNo = 0;
		$undoCount = 0;
		$difference = '';
		$setting = array('func' => 'setSetting', 'para' => array(
			'mMode' => (string)$mode, 'mType' => (string)$type, 'mPlayer' => (string)$player,
			'mAssist' => (string)$assist, 'mEndAnim' => (string)$endAnim,
			'mGameSpd' => '0', 'mMasuCnt' => (string)$size
		));
		$res = $controller->handle($setting);
		$events = json_decode($res['body'], true)['callbacks']['funcs'];
		$this->applyEvents($events, $screen);
		$difference = $this->checkState($session->load(), $screen, $assist, $mode, $player, $events, true);
		if ($difference !== '') return array('ok' => false, 'moves' => 0, 'difference' => $this->where($size, $seed, 0, $difference));

		$play = $session->load();
		while ($play->getmGameEndSts() == 0 && $moveNo < $size * $size) {
			$reversi = $play->getmReversi();
			$color = $play->getmCurColor();
			$legal = array();
			foreach ($screen as $y => $row) {
				foreach ($row as $x => $cell) {
					if ($assist == 1 ? $cell[1] != 0 : $reversi->getMasuStsEna($color, $y, $x) != 0) $legal[] = array($y, $x);
				}
			}
			if (count($legal) === 0) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'no legal move for current color'));
			$chosen = $legal[array_rand($legal)];
			$res = $controller->handle(array('func' => 'reversiPlay', 'y' => (string)$chosen[0], 'x' => (string)$chosen[1]));
			$moveNo++;
			$events = json_decode($res['body'], true)['callbacks']['funcs'];
			foreach ($events as $event) if ($event['func'] === 'ViewMsgDlg' && $event['param1'] === 'エラー') return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'legal move emitted error dialog'));
			$hadPass = false;
			foreach ($events as $event) if ($event['func'] === 'ViewMsgDlg' && $event['param2'] !== '' && strpos($event['param2'], 'パスです。') !== false) $hadPass = true;
			if ($hadPass && $mode == 1 && $assist == 1) $this->passCovered = true;
			$this->applyEvents($events, $screen);
			$play = $session->load();
			if ($moveNo % 5 === 0 && $play->getmGameEndSts() == 0) {
				$restored = (new GameCookie())->decode((new GameCookie())->encode($play));
				if (!($restored instanceof ReversiPlay) || $restored->getmCurColor() !== $play->getmCurColor() || $restored->getmReversi()->getmMasuSts() !== $play->getmReversi()->getmMasuSts() || $restored->getmReversi()->getHistoryCnt() !== $play->getmReversi()->getHistoryCnt()) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'game cookie round trip differs'));
				for ($historyNo = 0; $restored instanceof ReversiPlay && $historyNo < $play->getmReversi()->getHistoryCnt(); $historyNo++) {
					$originalHistory = $play->getmReversi()->getHistory($historyNo);
					$restoredHistory = $restored->getmReversi()->getHistory($historyNo);
					$originalPoint = $originalHistory->getPoint();
					$restoredPoint = $restoredHistory->getPoint();
					if ($originalHistory->getColor() !== $restoredHistory->getColor() || $originalPoint->gety() !== $restoredPoint->gety() || $originalPoint->getx() !== $restoredPoint->getx()) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'game cookie history differs'));
				}
				$redraw = $controller->handle(array('func' => 'redraw'));
				$redrawnScreen = array();
				$this->applyEvents(json_decode($redraw['body'], true)['callbacks']['funcs'], $redrawnScreen);
				if (!$this->sameScreen($redrawnScreen, $screen, $size)) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'redraw differs from ongoing screen'));
			}
			$difference = $this->checkState($play, $screen, $assist, $mode, $player, $events, true);
			if ($difference !== '') return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, $difference));
			if ($assist == 1 && $moveNo % 7 === 0 && $undoCount < 3 && $play->getmGameEndSts() == 0 && $play->movesToKeep() >= 0) {
				$historyCnt = $play->getmReversi()->getHistoryCnt();
				$undo = $controller->handle(array('func' => 'undo'));
				$undoEvents = json_decode($undo['body'], true)['callbacks']['funcs'];
				$undoScreen = array();
				$this->applyEvents($undoEvents, $undoScreen);
				$play = $session->load();
				if ($play->getmReversi()->getHistoryCnt() >= $historyCnt) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'undo took nothing back'));
				$difference = $this->checkState($play, $undoScreen, $assist, $mode, $player, $undoEvents, true);
				if ($difference !== '') return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'undo ' . $difference));
				$screen = $undoScreen;
				$undoCount++;
			}
		}
		if ($play->getmGameEndSts() == 0) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'game did not end within size*size moves'));
		$storedEnded = serialize($play);
		$endedEvents = $events;
		$redraw = $controller->handle(array('func' => 'redraw'));
		$redrawEvents = json_decode($redraw['body'], true)['callbacks']['funcs'];
		if (serialize($session->load()) !== $storedEnded) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'ended redraw changed stored game'));
		if ($this->selectedEndEvents($endedEvents) !== $this->selectedEndEvents($redrawEvents)) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'ended redraw result/dialog differs'));
		if (!$this->sameScreen($screen, $this->screenFromEvents($redrawEvents), $size)) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'ended redraw screen differs'));
		return array('ok' => true, 'moves' => $moveNo, 'difference' => '');
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			描画イベントを画面モデルへ適用
	///	@fn				applyEvents($events, &$screen)
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function applyEvents($events, &$screen)
	{
		foreach ($events as $event) {
			if ($event['func'] === 'DrawSingle') $screen[$event['param1']][$event['param2']] = array($event['param3'], $event['param4'], (string)$event['param5']);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			画面と保存対局を比較
	///	@fn				checkState($play, $screen, $assist, $mode, $player, $events, $checkStatus)
	///	@return			最初の差分
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function checkState($play, $screen, $assist, $mode, $player, $events, $checkStatus)
	{
		$rev = $play->getmReversi();
		$size = $play->getmSetting()->getmMasuCnt();
		$ended = $play->getmGameEndSts() != 0;
		$black = 0;
		$white = 0;
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if (!isset($screen[$y][$x])) return "screen missing square $y,$x";
				$cell = $screen[$y][$x];
				$stone = $rev->getMasuSts($y, $x);
				if ($cell[0] !== $stone) return "stone at $y,$x screen={$cell[0]} board=$stone";
				if ($stone == 1) $black++;
				if ($stone == 2) $white++;
				if (!$ended) {
					$ena = $rev->getMasuStsEna($play->getmCurColor(), $y, $x);
					$cnt = (string)$rev->getMasuStsCnt($play->getmCurColor(), $y, $x);
					if ($assist == 1 && (($cell[1] != 0) !== ($ena != 0) || $cell[2] !== $cnt)) return "assist at $y,$x screen={$cell[1]}/{$cell[2]} expected=" . $ena . "/" . $cnt;
					if ($assist == 0 && ($cell[1] != 0 || $cell[2] !== '0')) return "assist-off mark at $y,$x";
				}
			}
		}
		if (!$ended) {
			if ($rev->getColorEna($play->getmCurColor()) != 0) return 'current color has no legal move';
			if ($mode == 0 && $play->getmCurColor() != ($player == 1 ? 1 : 2)) return 'CPU turn is not player color';
		}
		$moveEvents = array_values(array_filter($events, function($event) { return $event['func'] === 'Moves'; }));
		if (count($moveEvents) !== 1) return 'reply Moves count=' . count($moveEvents);
		$lastMoveEvent = $moveEvents[count($moveEvents) - 1];
		if ($lastMoveEvent['param2'] !== ($play->movesToKeep() >= 0 ? '1' : '')) return 'Moves undo flag differs';
		$expectedMoves = array();
		for ($i = 0; $i < $rev->getHistoryCnt(); $i++) {
			$history = $rev->getHistory($i);
			$point = $history->getPoint();
			$expectedMoves[] = $history->getColor() . chr(ord('a') + $point->getx()) . ($point->gety() + 1);
		}
		if ($lastMoveEvent['param1'] !== implode(' ', $expectedMoves)) return 'Moves differs from history';
		$lastMoves = array();
		foreach ($events as $event) if ($event['func'] === 'LastMove') $lastMoves[] = array((int)$event['param1'], (int)$event['param2']);
		if (count($lastMoves) === 0) return 'reply has no LastMove';
		$lastMove = $lastMoves[count($lastMoves) - 1];
		{
			$count = $rev->getHistoryCnt();
			$expected = array(-1, -1);
			if ($count > 0 && !($ended && $play->getmSetting()->getmEndAnim() == 1)) {
				$point = $rev->getHistory($count - 1)->getPoint();
				$expected = array($point->gety(), $point->getx());
			}
			if ($lastMove !== $expected) return 'LastMove differs from history';
		}
		if ($checkStatus) {
			$last = NULL;
			$endDialogs = 0;
			$results = array();
			$resultIndex = -1;
			$dialogIndex = -1;
			foreach ($events as $index => $event) {
				if ($event['func'] === 'GameResult') { $results[] = array((int)$event['param1'], (int)$event['param2'], (int)$event['param3']); $resultIndex = $index; }
				if ($event['func'] === 'CurStsMsg') $last = $event['param1'];
				if ($event['func'] === 'ViewMsgDlg' && $event['param1'] === 'ゲーム終了') {
					$endDialogs++;
					$dialogIndex = $index;
					if ($event['param2'] !== "プレイヤー1 = $black プレイヤー2 = $white\n" . $this->winnerSuffix($play, $black, $white) . ($play->getmUndone() != 0 && $mode == 0 ? "\n待ったを使ったので、戦績には数えません。" : '')) return 'game-end dialog score differs from screen';
				}
			}
			if ($last !== NULL && $last !== "プレイヤー1 = $black プレイヤー2 = $white") return 'CurStsMsg differs from screen';
			if ($ended && $endDialogs !== 1) return 'game end dialog count=' . $endDialogs;
			if ($ended) {
				$expectedPlayer = $play->getmUndone() != 0 ? 0 : ($mode == 0 ? $play->getmSetting()->getmPlayer() : 0);
				$expectedLevel = $expectedPlayer == 0 ? 0 : $play->getmSetting()->getmType();
				if ($results !== array(array($black == $white ? 0 : ($black > $white ? 1 : 2), $expectedPlayer, $expectedLevel))) return 'game result differs from screen or is not exactly once';
				if ($resultIndex < 0 || $dialogIndex < 0 || $resultIndex >= $dialogIndex) return 'game result must precede game end dialog';
			} else if (count($results) !== 0) return 'game result sent before game end';
			if ($ended) for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) if ($screen[$y][$x][1] != 0) return "ended mark at $y,$x";
		}
		return '';
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			終局通知を選ぶ
	///	@fn				selectedEndEvents($events)
	///	@return			終局通知
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function selectedEndEvents($events)
	{
		$selected = array();
		foreach ($events as $event) if ($event['func'] === 'GameResult' || ($event['func'] === 'ViewMsgDlg' && $event['param1'] === 'ゲーム終了')) $selected[] = $event;
		return $selected;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			描画イベントから画面を作る
	///	@fn				screenFromEvents($events)
	///	@return			画面
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function screenFromEvents($events)
	{
		$screen = array();
		$this->applyEvents($events, $screen);
		return $screen;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			画面をマスごとに比較
	///	@fn				sameScreen($left, $right, $size)
	///	@return			一致するか
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function sameScreen($left, $right, $size)
	{
		if (count($left) !== $size || count($right) !== $size) return false;
		for ($y = 0; $y < $size; $y++) {
			if (!isset($left[$y], $right[$y]) || count($left[$y]) !== $size || count($right[$y]) !== $size) return false;
			for ($x = 0; $x < $size; $x++) if (!isset($left[$y][$x], $right[$y][$x]) || $left[$y][$x] !== $right[$y][$x]) return false;
		}
		return true;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			終局メッセージの勝敗文を取得
	///	@fn				winnerSuffix($play, $black, $white)
	///	@return			勝敗文
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function winnerSuffix($play, $black, $white)
	{
		$setting = $play->getmSetting();
		if ($black == $white) return '引き分けです。';
		if ($setting->getmMode() == 1) return $black > $white ? 'プレイヤー1の勝ちです。' : 'プレイヤー2の勝ちです。';
		$you = $setting->getmPlayer() == 1 ? $black : $white;
		$cpu = $setting->getmPlayer() == 1 ? $white : $black;
		return $you > $cpu ? 'あなたの勝ちです。' : 'あなたの負けです。';
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			失敗位置を作成
	///	@fn				where($size, $seed, $move, $difference)
	///	@return			位置情報
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	private function where($size, $seed, $move, $difference)
	{
		return "size=$size seed=$seed move=$move first difference=$difference";
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ケース結果を記録
	///	@fn				check($ok, $name)
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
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
///	@class			TestWholeGameSession
///	@brief			直列化を行う対局セッション代替
///
////////////////////////////////////////////////////////////////////////////////
class TestWholeGameSession
{
	private $serialized = NULL;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			保存対局を読み込み
	///	@fn				load()
	///	@return			対局
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function load()
	{
		return $this->serialized === NULL ? NULL : unserialize($this->serialized);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局を保存
	///	@fn				save($play)
	///	@param[in]		$play			対局
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function save($play)
	{
		$this->serialized = serialize($play);
	}
}

?>
