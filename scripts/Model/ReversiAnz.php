<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiAnz.php
///	@brief			リバーシ解析クラス実装ファイル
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
///	@class		ReversiAnz
///	@brief		リバーシ解析クラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiAnz
{
	// #region メンバ変数
	private $_min;														//!< 最小値
	private $_max;														//!< 最大値
	private $_avg;														//!< 平均
	private $_pointCnt;													//!< 置けるポイント数
	private $_edgeCnt;													//!< 角を取れるポイント数
	private $_edgeSideOneCnt;											//!< 角一つ前を取れるポイント数
	private $_edgeSideTwoCnt;											//!< 角二つ前を取れるポイント数
	private $_edgeSideThreeCnt;											//!< 角三つ前を取れるポイント数
	private $_edgeSideOtherCnt;											//!< それ以外を取れるポイント数
	private $_ownMin;													//!< 最小値
	private $_ownMax;													//!< 最大値
	private $_ownAvg;													//!< 平均
	private $_ownPointCnt;												//!< 置けるポイント数
	private $_ownEdgeCnt;												//!< 角を取れるポイント数
	private $_ownEdgeSideOneCnt;										//!< 角一つ前を取れるポイント数
	private $_ownEdgeSideTwoCnt;										//!< 角二つ前を取れるポイント数
	private $_ownEdgeSideThreeCnt;										//!< 角三つ前を取れるポイント数
	private $_ownEdgeSideOtherCnt;										//!< それ以外を取れるポイント数
	private $_badPoint;													//!< 悪手ポイント
	private $_goodPoint;												//!< 良手ポイント
	// #endregion

	// #region プロパティ
	/// @brief 相手の最小値を返す
	public function getMin(){ return $this->_min; }
	/// @brief 相手の最小値を設定する
	public function setMin($_min){ $this->_min = $_min; }

	/// @brief 相手の最大値を返す
	public function getMax(){ return $this->_max; }
	/// @brief 相手の最大値を設定する
	public function setMax($_max){ $this->_max = $_max; }

	/// @brief 相手の平均を返す
	public function getAvg(){ return $this->_avg; }
	/// @brief 相手の平均を設定する
	public function setAvg($_avg){ $this->_avg = $_avg; }

	/// @brief 相手の置けるポイント数を返す
	public function getPointCnt(){ return $this->_pointCnt; }
	/// @brief 相手の置けるポイント数を設定する
	public function setPointCnt($_pointCnt){ $this->_pointCnt = $_pointCnt; }

	/// @brief 相手の角を取れるポイント数を返す
	public function getEdgeCnt(){ return $this->_edgeCnt; }
	/// @brief 相手の角を取れるポイント数を設定する
	public function setEdgeCnt($_edgeCnt){ $this->_edgeCnt = $_edgeCnt; }

	/// @brief 相手の角一つ前を取れるポイント数を返す
	public function getEdgeSideOneCnt(){ return $this->_edgeSideOneCnt; }
	/// @brief 相手の角一つ前を取れるポイント数を設定する
	public function setEdgeSideOneCnt($_edgeSideOneCnt){ $this->_edgeSideOneCnt = $_edgeSideOneCnt; }

	/// @brief 相手の角二つ前を取れるポイント数を返す
	public function getEdgeSideTwoCnt(){ return $this->_edgeSideTwoCnt; }
	/// @brief 相手の角二つ前を取れるポイント数を設定する
	public function setEdgeSideTwoCnt($_edgeSideTwoCnt){ $this->_edgeSideTwoCnt = $_edgeSideTwoCnt; }

	/// @brief 相手の角三つ前を取れるポイント数を返す
	public function getEdgeSideThreeCnt(){ return $this->_edgeSideThreeCnt; }
	/// @brief 相手の角三つ前を取れるポイント数を設定する
	public function setEdgeSideThreeCnt($_edgeSideThreeCnt){ $this->_edgeSideThreeCnt = $_edgeSideThreeCnt; }

	/// @brief 相手のそれ以外を取れるポイント数を返す
	public function getEdgeSideOtherCnt(){ return $this->_edgeSideOtherCnt; }
	/// @brief 相手のそれ以外を取れるポイント数を設定する
	public function setEdgeSideOtherCnt($_edgeSideOtherCnt){ $this->_edgeSideOtherCnt = $_edgeSideOtherCnt; }

	/// @brief 自分の最小値を返す
	public function getOwnMin(){ return $this->_ownMin; }
	/// @brief 自分の最小値を設定する
	public function setOwnMin($_ownMin){ $this->_ownMin = $_ownMin; }

	/// @brief 自分の最大値を返す
	public function getOwnMax(){ return $this->_ownMax; }
	/// @brief 自分の最大値を設定する
	public function setOwnMax($_ownMax){ $this->_ownMax = $_ownMax; }

	/// @brief 自分の平均を返す
	public function getOwnAvg(){ return $this->_ownAvg; }
	/// @brief 自分の平均を設定する
	public function setOwnAvg($_ownAvg){ $this->_ownAvg = $_ownAvg; }

	/// @brief 自分の置けるポイント数を返す
	public function getOwnPointCnt(){ return $this->_ownPointCnt; }
	/// @brief 自分の置けるポイント数を設定する
	public function setOwnPointCnt($_ownPointCnt){ $this->_ownPointCnt = $_ownPointCnt; }

	/// @brief 自分の角を取れるポイント数を返す
	public function getOwnEdgeCnt(){ return $this->_ownEdgeCnt; }
	/// @brief 自分の角を取れるポイント数を設定する
	public function setOwnEdgeCnt($_ownEdgeCnt){ $this->_ownEdgeCnt = $_ownEdgeCnt; }

	/// @brief 自分の角一つ前を取れるポイント数を返す
	public function getOwnEdgeSideOneCnt(){ return $this->_ownEdgeSideOneCnt; }
	/// @brief 自分の角一つ前を取れるポイント数を設定する
	public function setOwnEdgeSideOneCnt($_ownEdgeSideOneCnt){ $this->_ownEdgeSideOneCnt = $_ownEdgeSideOneCnt; }

	/// @brief 自分の角二つ前を取れるポイント数を返す
	public function getOwnEdgeSideTwoCnt(){ return $this->_ownEdgeSideTwoCnt; }
	/// @brief 自分の角二つ前を取れるポイント数を設定する
	public function setOwnEdgeSideTwoCnt($_ownEdgeSideTwoCnt){ $this->_ownEdgeSideTwoCnt = $_ownEdgeSideTwoCnt; }

	/// @brief 自分の角三つ前を取れるポイント数を返す
	public function getOwnEdgeSideThreeCnt(){ return $this->_ownEdgeSideThreeCnt; }
	/// @brief 自分の角三つ前を取れるポイント数を設定する
	public function setOwnEdgeSideThreeCnt($_ownEdgeSideThreeCnt){ $this->_ownEdgeSideThreeCnt = $_ownEdgeSideThreeCnt; }

	/// @brief 自分のそれ以外を取れるポイント数を返す
	public function getOwnEdgeSideOtherCnt(){ return $this->_ownEdgeSideOtherCnt; }
	/// @brief 自分のそれ以外を取れるポイント数を設定する
	public function setOwnEdgeSideOtherCnt($_ownEdgeSideOtherCnt){ $this->_ownEdgeSideOtherCnt = $_ownEdgeSideOtherCnt; }

	/// @brief 悪手ポイントを返す
	public function getBadPoint(){ return $this->_badPoint; }
	/// @brief 悪手ポイントを設定する
	public function setBadPoint($_badPoint){ $this->_badPoint = $_badPoint; }

	/// @brief 良手ポイントを返す
	public function getGoodPoint(){ return $this->_goodPoint; }
	/// @brief 良手ポイントを設定する
	public function setGoodPoint($_goodPoint){ $this->_goodPoint = $_goodPoint; }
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
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_min					= 0;
		$this->_max					= 0;
		$this->_avg					= 0.0;
		$this->_pointCnt			= 0;
		$this->_edgeCnt				= 0;
		$this->_edgeSideOneCnt		= 0;
		$this->_edgeSideTwoCnt		= 0;
		$this->_edgeSideThreeCnt	= 0;
		$this->_edgeSideOtherCnt	= 0;
		$this->_ownMin				= 0;
		$this->_ownMax				= 0;
		$this->_ownAvg				= 0.0;
		$this->_ownPointCnt			= 0;
		$this->_ownEdgeCnt			= 0;
		$this->_ownEdgeSideOneCnt	= 0;
		$this->_ownEdgeSideTwoCnt	= 0;
		$this->_ownEdgeSideThreeCnt	= 0;
		$this->_ownEdgeSideOtherCnt	= 0;
		$this->_badPoint			= 0;
		$this->_goodPoint			= 0;
	}
}

?>
