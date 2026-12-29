<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestGameCookie.php
///	@brief			対局 Cookie のテスト
///	@author			Yuta Yoshinaga
///	@date			2026.12.29
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Controller/GameCookie.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			TestGameCookie
///	@brief			対局 Cookie の符号化と復元を確認する
///
////////////////////////////////////////////////////////////////////////////////
class TestGameCookie
{
	private $_allCnt = 0;
	private $_curCnt = 0;

	/// @brief テスト実行
	public function test_run()
	{
		$this->_allCnt = 0;
		$this->_curCnt = 0;
		echo "[TestGameCookie] Start\n";
		$this->roundTrips();
		$this->rejected();
		echo "[TestGameCookie] End $this->_curCnt / $this->_allCnt " . ($this->_curCnt === $this->_allCnt ? "SUCCESS" : "FAILUR") . "\n\n";
	}

	/// 実際に打った対局を文字列にして戻し、続きも同じように打てることを確認する
	private function roundTrips()
	{
		$codec = new GameCookie();
		$play = $this->newGame(array('mMode' => 1, 'mType' => 2, 'mMasuCnt' => 6, 'mAssist' => 1, 'mGameSpd' => 2, 'mEndAnim' => 0));
		$this->check('new game is written without moves', '2.1.2.1.1.2.0.6.0.', $codec->encode($play));
		$play->reversiPlay(1, 3);
		$this->check('a move is written as y and x', '2.1.2.1.1.2.0.6.0.13', $codec->encode($play));

		$configs = array(
			'two players' => array('mMode' => 1, 'mMasuCnt' => 6, 'mGameSpd' => 0, 'mAssist' => 0),
			'black against the CPU' => array('mMode' => 0, 'mType' => 1, 'mPlayer' => 1, 'mMasuCnt' => 8, 'mGameSpd' => 1, 'mEndAnim' => 0),
			'white against the CPU' => array('mMode' => 0, 'mType' => 3, 'mPlayer' => 2, 'mMasuCnt' => 8, 'mGameSpd' => 2, 'mAssist' => 1),
			'16x16' => array('mMode' => 0, 'mType' => 0, 'mPlayer' => 1, 'mMasuCnt' => 16, 'mGameSpd' => 0)
		);
		foreach ($configs as $name => $data) {
			srand(63);
			$play = $this->newGame($data);
			for ($i = 0; $i < 8 && $play->getmGameEndSts() == 0; $i++) {
				$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
				$play->reversiPlay($point->gety(), $point->getx());
				if ($i === 5) $play->undo();
			}
			$copy = $codec->decode($codec->encode($play));
			$this->check("$name: same game", $this->state($play), $this->state($copy));
			$this->check("$name: undo is remembered", 1, $copy instanceof ReversiPlay ? $copy->getmUndone() : NULL);
			$this->check("$name: goes on like the original", $this->playOn($play), $this->playOn($copy));
		}

		// 8 手目のあとプレイヤー1がパスし、プレイヤー2が続けて打つ。
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 6));
		foreach (array('31', '43', '54', '53', '44', '45', '24', '55') as $move) $play->reversiPlay((int)$move[0], (int)$move[1]);
		$copy = $codec->decode($codec->encode($play));
		$this->check('after a pass: player 2 is to move', 2, $copy instanceof ReversiPlay ? $copy->getmCurColor() : NULL);
		$point = $play->getmReversi()->getPoint(2, 0);
		$play->reversiPlay($point->gety(), $point->getx());
		$copy = $codec->decode($codec->encode($play));
		$this->check('a pass inside the moves: same game', $this->state($play), $this->state($copy));
	}

	/// ブラウザで書き換えられる値なので、対局として成り立たないものはすべて断る
	private function rejected()
	{
		$codec = new GameCookie();
		$this->check('the base of the bad values is good', true, $codec->decode('2.1.2.1.1.1.1.6.0.13') instanceof ReversiPlay);
		$bad = array(
			'empty' => '', 'array' => array('2.1.2.1.1.1.1.6.0.13'), 'NULL' => NULL, 'other format' => '1.1.2.1.1.1.1.6.0.13',
			'missing field' => '2.1.2.1.1.1.1.6.13', 'extra field' => '2.1.2.1.1.1.1.6.0.0.13',
			'mode' => '2.2.2.1.1.1.1.6.0.13', 'type' => '2.1.4.1.1.1.1.6.0.13', 'player' => '2.1.2.3.1.1.1.6.0.13', 'player 0' => '2.1.2.0.1.1.1.6.0.13',
			'assist' => '2.1.2.1.2.1.1.6.0.13', 'speed' => '2.1.2.1.1.3.1.6.0.13', 'animation' => '2.1.2.1.1.1.2.6.0.13',
			'size' => '2.1.2.1.1.1.1.7.0.13', 'huge size' => '2.1.2.1.1.1.1.99999999999999999999.0.13', 'undone' => '2.1.2.1.1.1.1.6.2.13',
			'leading zero' => '2.01.2.1.1.1.1.6.0.13', 'sign' => '2.+1.2.1.1.1.1.6.0.13', 'upper case' => '2.1.2.1.1.1.1.6.0.1A',
			'odd digits' => '2.1.2.1.1.1.1.6.0.131', 'line feed' => "2.1.2.1.1.1.1.6.0.13\n", 'outside the board' => '2.1.2.1.1.1.1.6.0.zz',
			'occupied square' => '2.1.2.1.1.1.1.6.0.22', 'illegal move' => '2.1.2.1.1.1.1.6.0.12', 'same move twice' => '2.1.2.1.1.1.1.6.0.1313',
			'turn of the CPU' => '2.0.2.1.1.1.1.6.0.13', 'opening stone of the CPU missing' => '2.0.2.2.1.1.1.6.0.',
			'too long' => '2.1.2.1.1.1.1.6.0.' . str_repeat('13', 300)
		);
		foreach ($bad as $name => $value) $this->check("refuses $name", NULL, $codec->decode($value));

		srand(6);
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 6));
		$before = '';
		while ($play->getmGameEndSts() == 0) {
			$before = $codec->encode($play);
			$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
			$play->reversiPlay($point->gety(), $point->getx());
		}
		$this->check('an ended game is not written', '', $codec->encode($play));
		$this->check('one move before the end is good', true, $codec->decode($before) instanceof ReversiPlay);
		$this->check('refuses moves that end the game', NULL, $codec->decode($before . $point->gety() . $point->getx()));
	}

	private function newGame($data)
	{
		$play = new ReversiPlay();
		$play->setmSetting(ReversiSetting::fromRequest($data));
		$play->reset();
		return $play;
	}

	/// 対局を続けるために必要な状態
	private function state($play)
	{
		if (!($play instanceof ReversiPlay)) return NULL;
		$board = $play->getmReversi();
		$history = array();
		for ($i = 0; $i < $board->getHistoryCnt(); $i++) {
			$move = $board->getHistory($i);
			$history[] = array($move->getColor(), $move->getPoint()->gety(), $move->getPoint()->getx());
		}
		$legal = array();
		foreach ($board->getmMasuSts() as $y => $row) {
			foreach ($row as $x => $status) $legal[] = array($board->getMasuStsEna(1, $y, $x), $board->getMasuStsEna(2, $y, $x), $board->getMasuStsCnt(1, $y, $x), $board->getMasuStsCnt(2, $y, $x));
		}
		$setting = $play->getmSetting();
		return array($board->getmMasuSts(), $legal, $history, $play->getmCurColor(), $play->getmUndone(), $play->getmPlayLock(), $play->getmGameEndSts(),
			$play->canContinue($setting), $setting->getmMode(), $setting->getmType(), $setting->getmPlayer(), $setting->getmAssist(), $setting->getmGameSpd(),
			$setting->getmEndAnim(), $setting->getmMasuCnt(), $setting->getmPlayDrawInterVal(), $setting->getmPlayCpuInterVal(), $setting->getmEndDrawInterVal());
	}

	/// 同じ乱数で三手続けた後の状態
	private function playOn($play)
	{
		if (!($play instanceof ReversiPlay)) return NULL;
		srand(64);
		for ($i = 0; $i < 3 && $play->getmGameEndSts() == 0; $i++) {
			$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
			$play->reversiPlay($point->gety(), $point->getx());
		}
		return $this->state($play);
	}


	/// @brief 結果を記録
	private function check($name, $expected, $actual)
	{
		$this->_allCnt++;
		if ($expected === $actual) {
			$this->_curCnt++;
			echo " - [OK] $name SUCCESS\n";
		} else {
			echo " - [Error] $name FAILUR\n";
		}
	}
}

?>
