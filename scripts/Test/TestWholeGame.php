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
			foreach (array(array(1, 2, 2), array(0, 0, 1), array(0, 1, 1), array(0, 2, 1), array(0, 0, 2), array(0, 1, 2), array(0, 2, 2)) as $cfg) {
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
			$difference = $this->checkState($play, $screen, $assist, $mode, $player, $events, true);
			if ($difference !== '') return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, $difference));
		}
		if ($play->getmGameEndSts() == 0) return array('ok' => false, 'moves' => $moveNo, 'difference' => $this->where($size, $seed, $moveNo, 'game did not end within size*size moves'));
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
		if ($checkStatus) {
			$last = NULL;
			$endDialogs = 0;
			foreach ($events as $event) {
				if ($event['func'] === 'CurStsMsg') $last = $event['param1'];
				if ($event['func'] === 'ViewMsgDlg' && $event['param1'] === 'ゲーム終了') {
					$endDialogs++;
					if ($event['param2'] !== "プレイヤー1 = $black プレイヤー2 = $white" . $this->winnerSuffix($play, $black, $white)) return 'game-end dialog score differs from screen';
				}
			}
			if ($last !== NULL && $last !== "プレイヤー1 = $black プレイヤー2 = $white") return 'CurStsMsg differs from screen';
			if ($ended && $endDialogs !== 1) return 'game end dialog count=' . $endDialogs;
			if ($ended) for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) if ($screen[$y][$x][1] != 0) return "ended mark at $y,$x";
		}
		return '';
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
