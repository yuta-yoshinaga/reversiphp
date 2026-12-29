<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPoint.php
///	@brief			リバーシポイントクラス実装ファイル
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

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiPoint
///	@brief		リバーシポイント
///
////////////////////////////////////////////////////////////////////////////////
class ReversiPoint
{
	// #region メンバ変数
	private $_x;								//!< X
	private $_y;								//!< Y
	// #endregion

	// #region プロパティ
	/// @brief X 座標を返す
	public function getx(){ return $this->_x; }
	/// @brief X 座標を設定する
	public function setx($_x){ $this->_x = $_x; }

	/// @brief Y 座標を返す
	public function gety(){ return $this->_y; }
	/// @brief Y 座標を設定する
	public function sety($_y){ $this->_y = $_y; }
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
		$this->_x = 0;
		$this->_y = 0;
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
}

?>
