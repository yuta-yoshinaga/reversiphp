<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiInteractor.php
///	@brief			対局操作クラス
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiPlay.php");
require_once("ReversiOutput.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiInteractor
///	@brief			出力先を接続して対局を操作するクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiInteractor
{
	/// @brief 操作対象の対局モデル
	private $_reversiPlay;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct($reversiPlay, $output)
	///	@param[in]		$reversiPlay	対局
	///	@param[in]		$output			出力先
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function __construct($reversiPlay, ReversiOutput $output)
	{
		$this->_reversiPlay = $reversiPlay;

		$viewMsgDlg = new Delegate();
		$viewMsgDlg->add(function($title, $msg) use ($output) {
			$output->viewMsgDlg($title, $msg);
		});
		$reversiPlay->setViewMsgDlg($viewMsgDlg);

		$drawSingle = new Delegate();
		$drawSingle->add(function($y, $x, $sts, $bk, $text) use ($output) {
			$output->drawSingle($y, $x, $sts, $bk, $text);
		});
		$reversiPlay->setDrawSingle($drawSingle);

		$curColMsg = new Delegate();
		$curColMsg->add(function($text) use ($output) {
			$output->curColMsg($text);
		});
		$reversiPlay->setCurColMsg($curColMsg);

		$curStsMsg = new Delegate();
		$curStsMsg->add(function($text) use ($output) {
			$output->curStsMsg($text);
		});
		$reversiPlay->setCurStsMsg($curStsMsg);

		$wait = new Delegate();
		$wait->add(function($time) use ($output) {
			$output->wait($time);
		});
		$reversiPlay->setWait($wait);

		$lastMove = new Delegate();
		$lastMove->add(function($y, $x) use ($output) {
			$output->lastMove($y, $x);
		});
		$reversiPlay->setLastMove($lastMove);

		$gameResult = new Delegate();
		$gameResult->add(function($winner, $player, $level) use ($output) {
			$output->gameResult($winner, $player, $level);
		});
		$reversiPlay->setGameResult($gameResult);

		$moves = new Delegate();
		$moves->add(function($text, $canUndo) use ($output) {
			$output->moves($text, $canUndo);
		});
		$reversiPlay->setMoves($moves);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			設定反映
	///	@fn				setSetting($setting)
	///	@param[in]		$setting		対局設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function setSetting(ReversiSetting $setting)
	{
		$this->_reversiPlay->setmSetting($setting);
		$this->_reversiPlay->reset();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リセット
	///	@fn				reset()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_reversiPlay->reset();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイ
	///	@fn				reversiPlay($y, $x)
	///	@param[in]		$y				縦の位置
	///	@param[in]		$x				横の位置
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlay($y, $x)
	{
		$this->_reversiPlay->reversiPlay($y, $x);
	}

	/// @brief 対局を続けられる場合は設定だけ変え、それ以外は新しい対局を始める
	public function resume(ReversiSetting $setting)
	{
		if ($this->_reversiPlay->canContinue($setting)) $this->_reversiPlay->continueWith($setting);
		else $this->setSetting($setting);
	}

	/// @brief 対局画面を再描画
	public function redraw()
	{
		$this->_reversiPlay->redraw();
	}

	/// @brief 一手戻す
	public function undo()
	{
		$this->_reversiPlay->undo();
	}
}

?>
