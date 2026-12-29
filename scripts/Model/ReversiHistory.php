<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiHistory.php
///	@brief			リバーシ履歴クラス実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2018.03.02
///	$Version:		$
///	$Revision:		$
///
/// Copyright (c) 2018 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("ReversiPoint.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiHistory
///	@brief		リバーシ履歴クラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiHistory
{
	// #region メンバ変数
	private $_point;								//!< ポイント
	private $_color;								//!< 色
	// #endregion

	// #region プロパティ
	/// @brief 履歴の位置を返す
	public function getPoint(){ return $this->_point; }
	/// @brief 履歴の位置を設定する
	public function setPoint($_point){ $this->_point = $_point; }

	/// @brief 履歴の色を返す
	public function getColor(){ return $this->_color; }
	/// @brief 履歴の色を設定する
	public function setColor($_color){ $this->_color = $_color; }
	// #endregion

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct()
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __construct()
	{
		$this->_point = new ReversiPoint();
		$this->reset();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			デストラクタ
	///	@fn				__destruct()
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __destruct()
	{
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リセット
	///	@fn				reset()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_point->setx(-1);
		$this->_point->sety(-1);
		$this->_color = -1;
	}
}

?>
