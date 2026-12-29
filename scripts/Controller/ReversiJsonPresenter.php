<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiJsonPresenter.php
///	@brief			JSON コールバック出力
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("ReversiOutput.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiJsonPresenter
///	@brief			描画通知を JSON 用配列に変換するクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiJsonPresenter implements ReversiOutput
{
	/// @brief JSON にして返す描画イベントの一覧
	private $_callbacks = array();

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ダイアログ通知を追加
	///	@fn				viewMsgDlg($title, $msg)
	///	@param[in]		$title			タイトル
	///	@param[in]		$msg				メッセージ
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function viewMsgDlg($title, $msg)
	{
		$this->_callbacks[] = array("func" => "ViewMsgDlg", "param1" => $title, "param2" => $msg);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マス描画通知を追加
	///	@fn				drawSingle($y, $x, $sts, $bk, $text)
	///	@param[in]		$y				縦の位置
	///	@param[in]		$x				横の位置
	///	@param[in]		$sts			マス状態
	///	@param[in]		$bk				背景
	///	@param[in]		$text			表示文字列
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function drawSingle($y, $x, $sts, $bk, $text)
	{
		$this->_callbacks[] = array(
			"func" => "DrawSingle", "param1" => $y, "param2" => $x,
			"param3" => $sts, "param4" => $bk, "param5" => $text
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			現在色通知を追加
	///	@fn				curColMsg($text)
	///	@param[in]		$text			表示文字列
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function curColMsg($text)
	{
		$this->_callbacks[] = array("func" => "CurColMsg", "param1" => $text);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			状態通知を追加
	///	@fn				curStsMsg($text)
	///	@param[in]		$text			表示文字列
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function curStsMsg($text)
	{
		$this->_callbacks[] = array("func" => "CurStsMsg", "param1" => $text);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			待機通知を追加
	///	@fn				wait($time)
	///	@param[in]		$time			待機時間
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function wait($time)
	{
		$this->_callbacks[] = array("func" => "Wait", "param1" => $time);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				最後の着手を追加
	///	@fn				lastMove($y, $x)
	///	@param[in]		$y			縦の位置
	///	@param[in]		$x			横の位置
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date				2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function lastMove($y, $x)
	{
		$this->_callbacks[] = array("func" => "LastMove", "param1" => $y, "param2" => $x);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				対局結果を追加
	///	@fn				gameResult($winner, $player, $level)
	///	@param[in]		$winner		勝者
	///	@param[in]		$player		プレイヤーの色
	///	@param[in]		$level		CPU の強さ
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date				2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function gameResult($winner, $player, $level)
	{
		$this->_callbacks[] = array("func" => "GameResult", "param1" => $winner, "param2" => $player, "param3" => $level);
	}

	/// @brief 棋譜通知を追加
	public function moves($text, $canUndo)
	{
		$this->_callbacks[] = array("func" => "Moves", "param1" => $text, "param2" => $canUndo ? "1" : "");
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			結果取得
	///	@fn				result()
	///	@return			API 応答配列
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function result()
	{
		$callbacks = array();
		if (count($this->_callbacks) !== 0) {
			$callbacks = array('funcs' => $this->_callbacks);
		}
		return array('auth' => '[SUCCESS]', 'callbacks' => $callbacks);
	}
}

?>
