<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlay.php
///	@brief			リバーシプレイクラス実装ファイル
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

require_once("Reversi.php");
require_once("Delegate.php");
require_once("ReversiSetting.php");
require_once("ReversiSearch.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiPlay
///	@brief		リバーシプレイクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiPlay
{
	// 1 手で調べるマス数の上限。時間でなく作業量で数えるので、どの環境でも同じ手になる。
	/// @brief CPU の探索作業量の上限（1 回の要求で続けて打つたびに半分にする）。reversigo は 30 万だが、PHP で測った応答の時間から 10 万にした。20 万にしても勝率はほぼ同じで、時間は約 2 倍になる
	private const CPU_SEARCH_BUDGET = 100000;
	/// @brief 「やや強い」の探索作業量の上限（盤の 1 マスあたり）
	private const FAIR_BUDGET_PER_SQUARE = 100;
	// #region メンバ変数
	private $_mReversi;										//!< リバーシクラス
	private $_mSetting;										//!< リバーシ設定クラス
	private $_mCurColor;									//!< 現在の色
	private $_mCpu;											//!< CPU用ワーク
	private $_mEdge;										//!< CPU用角マスワーク
	private $_mPassEnaB;									//!< 黒のパス有効フラグ
	private $_mPassEnaW;									//!< 白のパス有効フラグ
	private $_mGameEndSts;									//!< ゲーム終了ステータス
	private $_mPlayLock;									//!< プレイロック
	private $_mUndone = 0;									//!< 待った使用フラグ
	private $_viewMsgDlg;									//!< メッセージコールバック
	private $_drawSingle;									//!< 描画コールバック
	private $_curColMsg;									//!< 現在の色メッセージコールバック
	private $_curStsMsg;									//!< 現在のステータスメッセージコールバック
	private $_wait;											//!< ウェイトコールバック
	private $_lastMove;										//!< 最後の着手コールバック
	private $_gameResult;									//!< 対局結果コールバック
	private $_moves;										//!< 棋譜コールバック
	// #endregion

	// #region プロパティ
	/// @brief リバーシクラスを返す
	public function getmReversi(){ return $this->_mReversi; }
	/// @brief リバーシクラスを設定する
	public function setmReversi($_mReversi){ $this->_mReversi = $_mReversi; }

	/// @brief リバーシ設定クラスを返す
	public function getmSetting(){ return $this->_mSetting; }
	/// @brief リバーシ設定クラスを設定する
	public function setmSetting($_mSetting){ $this->_mSetting = $_mSetting; }

	/// @brief 現在の色を返す
	public function getmCurColor(){ return $this->_mCurColor; }
	/// @brief 現在の色を設定する
	public function setmCurColor($_mCurColor){ $this->_mCurColor = $_mCurColor; }

	/// @brief CPU用ワークを返す
	public function getmCpu(){ return $this->_mCpu; }
	/// @brief CPU用ワークを設定する
	public function setmCpu($_mCpu){ $this->_mCpu = $_mCpu; }

	/// @brief CPU用角マスワークを返す
	public function getmEdge(){ return $this->_mEdge; }
	/// @brief CPU用角マスワークを設定する
	public function setmEdge($_mEdge){ $this->_mEdge = $_mEdge; }

	/// @brief 黒のパス有効フラグを返す
	public function getmPassEnaB(){ return $this->_mPassEnaB; }
	/// @brief 黒のパス有効フラグを設定する
	public function setmPassEnaB($_mPassEnaB){ $this->_mPassEnaB = $_mPassEnaB; }

	/// @brief 白のパス有効フラグを返す
	public function getmPassEnaW(){ return $this->_mPassEnaW; }
	/// @brief 白のパス有効フラグを設定する
	public function setmPassEnaW($_mPassEnaW){ $this->_mPassEnaW = $_mPassEnaW; }

	/// @brief ゲーム終了ステータスを返す
	public function getmGameEndSts(){ return $this->_mGameEndSts; }
	/// @brief ゲーム終了ステータスを設定する
	public function setmGameEndSts($_mGameEndSts){ $this->_mGameEndSts = $_mGameEndSts; }

	/// @brief プレイロックを返す
	public function getmPlayLock(){ return $this->_mPlayLock; }
	/// @brief プレイロックを設定する
	public function setmPlayLock($_mPlayLock){ $this->_mPlayLock = $_mPlayLock; }
	/// @brief 待った使用フラグを返す
	public function getmUndone(){ return $this->_mUndone; }
	/// @brief 待った使用フラグを設定する
	public function setmUndone($_mUndone){ $this->_mUndone = $_mUndone; }

	/// @brief メッセージコールバックを返す
	public function getViewMsgDlg(){ return $this->_viewMsgDlg; }
	/// @brief メッセージコールバックを設定する
	public function setViewMsgDlg($_viewMsgDlg){ $this->_viewMsgDlg = $_viewMsgDlg; }

	/// @brief 描画コールバックを返す
	public function getDrawSingle(){ return $this->_drawSingle; }
	/// @brief 描画コールバックを設定する
	public function setDrawSingle($_drawSingle){ $this->_drawSingle = $_drawSingle; }

	/// @brief 現在の色メッセージコールバックを返す
	public function getCurColMsg(){ return $this->_curColMsg; }
	/// @brief 現在の色メッセージコールバックを設定する
	public function setCurColMsg($_curColMsg){ $this->_curColMsg = $_curColMsg; }

	/// @brief 現在のステータスメッセージコールバックを返す
	public function getCurStsMsg(){ return $this->_curStsMsg; }
	/// @brief 現在のステータスメッセージコールバックを設定する
	public function setCurStsMsg($_curStsMsg){ $this->_curStsMsg = $_curStsMsg; }

	/// @brief ウェイトコールバックを返す
	public function getWait(){ return $this->_wait; }
	/// @brief ウェイトコールバックを設定する
	public function setWait($_wait){ $this->_wait = $_wait; }
	/// @brief 最後の着手コールバックを返す
	public function getLastMove(){ return $this->_lastMove; }
	/// @brief 最後の着手コールバックを設定する
	public function setLastMove($_lastMove){ $this->_lastMove = $_lastMove; }
	/// @brief 対局結果コールバックを返す
	public function getGameResult(){ return $this->_gameResult; }
	/// @brief 対局結果コールバックを設定する
	public function setGameResult($_gameResult){ $this->_gameResult = $_gameResult; }
	/// @brief 棋譜コールバックを返す
	public function getMoves(){ return $this->_moves; }
	/// @brief 棋譜コールバックを設定する
	public function setMoves($_moves){ $this->_moves = $_moves; }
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
		$this->_mCurColor		= 0;
		$this->_mPassEnaB		= 0;
		$this->_mPassEnaW		= 0;
		$this->_mGameEndSts		= 0;
		$this->_mPlayLock		= 0;
		$this->_mUndone			= 0;

		$this->_viewMsgDlg		= new Delegate();
		$callback1				= function($title , $msg){};
		$this->_viewMsgDlg->add($callback1);

		$this->_drawSingle		= new Delegate();
		$callback2				= function($y, $x, $sts, $bk, $text){};
		$this->_drawSingle->add($callback2);

		$this->_curColMsg		= new Delegate();
		$callback3				= function($text){};
		$this->_curColMsg->add($callback3);

		$this->_curStsMsg		= new Delegate();
		$callback4				= function($text){};
		$this->_curStsMsg->add($callback4);

		$this->_wait			= new Delegate();
		$callback5				= function($time){};
		$this->_wait->add($callback5);
		$this->_lastMove = new Delegate();
		$this->_lastMove->add(function($y, $x){});
		$this->_gameResult = new Delegate();
		$this->_gameResult->add(function($winner, $player, $level){});
		$this->_moves = new Delegate();
		$this->_moves->add(function($text, $canUndo){});

		$this->_mReversi		= new Reversi(ReversiConst::$DEF_MASU_CNT_MAX_VAL, ReversiConst::$DEF_MASU_CNT_MAX_VAL);
		$this->_mSetting		= new ReversiSetting();
		$this->_mCpu			= array();
		$this->_mEdge			= array();
		for ($i = 0; $i < (ReversiConst::$DEF_MASU_CNT_MAX_VAL * ReversiConst::$DEF_MASU_CNT_MAX_VAL); $i++) {
			$this->_mCpu[$i]	= new ReversiPoint();
			$this->_mEdge[$i]	= new ReversiPoint();
		}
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
	///	@brief			シリアライズ
	///	@fn				__sleep()
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __sleep()
	{
		return array(
			'_mReversi'
			,'_mSetting'
			,'_mCurColor'
			,'_mCpu'
			,'_mEdge'
			,'_mPassEnaB'
			,'_mPassEnaW'
			,'_mGameEndSts'
			,'_mPlayLock'
			,'_mUndone'
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイ
	///	@fn				reversiPlay($y, $x)
	///	@param[in]		$y			$y座標
	///	@param[in]		$x			$x座標
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlay($y, $x)
	{
		$update = 0;
		$cpuEna = 0;
		$tmpCol = $this->_mCurColor;
		$pass = 0;

		if($this->_mPlayLock == 1) {
			$this->sendMoves();
			return;
		}
		$this->_mPlayLock = 1;
		if ($this->_mReversi->getColorEna($this->_mCurColor) == 0) {
			if ($this->_mReversi->setMasuSts($this->_mCurColor, $y, $x) == 0) {
				if ($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
					// *** メッセージ送信 *** //
					$this->execMessage(ReversiConst::$LC_MSG_ERASE_INFO_ALL, NULL);
				}
				$this->sendDrawMsg($y, $x);									// 描画
				$this->sendLastMove();
				$this->drawUpdate(ReversiConst::$DEF_ASSIST_OFF);							// その他コマ描画
				if ($this->_mReversi->getGameEndSts() == 0) {
					if ($tmpCol == ReversiConst::$REVERSI_STS_BLACK) $tmpCol = ReversiConst::$REVERSI_STS_WHITE;
					else $tmpCol = ReversiConst::$REVERSI_STS_BLACK;
					if ($this->_mReversi->getColorEna($tmpCol) == 0) {
						if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {	// CPU対戦
							$cpuEna = 1;
						} else {															// 二人対戦
							$this->_mCurColor = $tmpCol;
							$this->drawUpdate($this->_mSetting->getmAssist());				// 次のプレイヤーコマ描画
						}
					} else {
						// *** パスメッセージ *** //
						$this->reversiPlayPass($tmpCol);
						$pass = 1;
					}
				} else {
					// *** ゲーム終了メッセージ *** //
					$this->reversiPlayEnd();
				}
				$update = 1;
			} else {
				// *** エラーメッセージ *** //
				$this->ViewMsgDlgLocal("エラー", "そのマスには置けません。");
			}
		} else {
			if ($this->_mReversi->getGameEndSts() == 0) {
				if ($tmpCol == ReversiConst::$REVERSI_STS_BLACK) $tmpCol = ReversiConst::$REVERSI_STS_WHITE;
				else $tmpCol = ReversiConst::$REVERSI_STS_BLACK;
				if ($this->_mReversi->getColorEna($tmpCol) == 0) {
					if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {		// CPU対戦
						$update = 1;
						$cpuEna = 1;
					} else {																// 二人対戦
						$this->_mCurColor = $tmpCol;
					}
				} else {
					// *** パスメッセージ *** //
					$this->reversiPlayPass($tmpCol);
					$pass = 1;
				}
			} else {
				// *** ゲーム終了メッセージ *** //
				$this->reversiPlayEnd();
			}
		}
		// 同じプレイヤーが続けて打つので、置ける場所を描き直す
		if ($pass == 1 && $this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
		}
		if ($update == 1) {
			$waitTime = 0;
			if ($cpuEna == 1) {
				$waitTime = $this->_mSetting->getmPlayCpuInterVal();
			}
			$this->WaitLocal($waitTime);
			$this->reversiPlaySub($cpuEna, $tmpCol);
			$this->_mPlayLock = 0;
		}else{
			$this->_mPlayLock = 0;
		}
		$this->sendMoves();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイサブ
	///	@fn				reversiPlaySub($cpuEna, $tmpCol)
	///	@param[in]		$cpuEna
	///	@param[in]		$tmpCol
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlaySub($cpuEna, $tmpCol)
	{
		$ret;
		$move = 0;
		for (; ;) {
			$ret = $this->reversiPlayCpu($tmpCol, $cpuEna, $move);
			$move++;
			$cpuEna = 0;
			if ($ret == 1) {
				if ($this->_mReversi->getGameEndSts() == 0) {
					if ($this->_mReversi->getColorEna($this->_mCurColor) != 0) {
						// *** パスメッセージ *** //
						$this->reversiPlayPass($this->_mCurColor);
						$cpuEna = 1;
					}
				} else {
					// *** ゲーム終了メッセージ *** //
					$this->reversiPlayEnd();
				}
			}
			if ($cpuEna == 0) break;
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイ終了
	///	@fn				reversiPlayEnd()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayEnd()
	{
		if ($this->_mGameEndSts == 0) {
			$this->_mGameEndSts = 1;
			$waitTime = $this->gameEndAnimExec();					// 終了アニメ実行
			$this->_mPlayLock = 1;
			$this->WaitLocal($waitTime);
			$this->sendResult();

			if ($this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON) {
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
			}
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			最後の着手を通知
	///	@fn				sendLastMove()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function sendLastMove()
	{
		$y = -1;
		$x = -1;
		$count = $this->_mReversi->getHistoryCnt();
		if ($count > 0 && !($this->_mGameEndSts != 0 && $this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON)) {
			$point = $this->_mReversi->getHistory($count - 1)->getPoint();
			$y = $point->gety();
			$x = $point->getx();
		}
		if ($this->_lastMove != NULL) {
			$callback = $this->_lastMove;
			$callback($y, $x);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				対局結果を通知
	///	@fn				sendResult()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function sendResult()
	{
		$black = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLACK);
		$white = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_WHITE);
		$winner = $black == $white ? ReversiConst::$REVERSI_STS_NONE : ($black > $white ? ReversiConst::$REVERSI_STS_BLACK : ReversiConst::$REVERSI_STS_WHITE);
		$player = $this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE ? $this->_mSetting->getmPlayer() : 0;
		if ($winner == ReversiConst::$REVERSI_STS_NONE) $text = "引き分けです。";
		else if ($player == 0) $text = "プレイヤー" . $winner . "の勝ちです。";
		else $text = $winner == $player ? "あなたの勝ちです。" : "あなたの負けです。";
		$level = $player == 0 ? 0 : $this->_mSetting->getmType();
		if ($this->_mUndone != 0) {
			$player = 0;
			$level = 0;
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) $text .= "\n待ったを使ったので、戦績には数えません。";
		}
		if ($this->_gameResult != NULL) {
			$callback = $this->_gameResult;
			$callback($winner, $player, $level);
		}
		$this->ViewMsgDlgLocal("ゲーム終了", "プレイヤー1 = " . $black . " プレイヤー2 = " . $white . "\n" . $text);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				同じ相手・強さ・手番・盤の大きさの未終了対局か確認
	///	@fn				canContinue($setting)
	///	@param[in]		$setting	対局設定
	///	@return			続行可能か
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function canContinue(ReversiSetting $setting)
	{
		$current = $this->_mSetting;
		return $this->_mGameEndSts == 0 && $current->getmMode() == $setting->getmMode() && $current->getmType() == $setting->getmType() && $current->getmPlayer() == $setting->getmPlayer() && $current->getmMasuCnt() == $setting->getmMasuCnt();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				対局設定を変更して対局画面を再描画
	///	@fn				continueWith($setting)
	///	@param[in]		$setting	対局設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function continueWith(ReversiSetting $setting)
	{
		$this->_mSetting = $setting;
		$this->setIntervals();
		$this->redraw();
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				対局画面を再描画
	///	@fn				redraw()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public function redraw()
	{
		if ($this->_mGameEndSts == 0) $this->drawUpdateForcibly($this->_mSetting->getmAssist());
		else {
			$this->drawUpdateForcibly(ReversiConst::$DEF_ASSIST_OFF);
			$this->sendResult();
		}
	}

	/// @brief 取り消せる履歴の末尾位置を取得
	public function movesToKeep()
	{
		if ($this->_mGameEndSts != 0) return -1;
		$count = $this->_mReversi->getHistoryCnt();
		if ($count == 0) return -1;
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_TWO) return $count - 1;
		$player = $this->_mSetting->getmPlayer();
		for ($i = $count - 1; $i >= 0; $i--) {
			if ($this->_mReversi->getHistory($i)->getColor() == $player) return $i;
		}
		return -1;
	}

	/// @brief 棋譜から対局を復元
	public static function fromMoves(ReversiSetting $setting, $moves, $undone)
	{
		if ($undone !== 0 && $undone !== 1) return NULL;
		$play = new ReversiPlay();
		$play->_mSetting = $setting;
		$play->setIntervals();
		$play->_mReversi->setMasuCnt($setting->getmMasuCnt());
		$play->_mReversi->reset();
		$play->_mPassEnaB = 0;
		$play->_mPassEnaW = 0;
		$play->_mGameEndSts = 0;
		$play->_mPlayLock = 0;
		$color = $play->replay($moves);
		if ($color == 0 || $play->_mReversi->getGameEndSts() != 0 || $play->_mReversi->getColorEna($color) != 0) return NULL;
		if ($setting->getmMode() == ReversiConst::$DEF_MODE_ONE && $color != $setting->getmPlayer()) return NULL;
		$play->_mCurColor = $color;
		$play->_mUndone = $undone;
		return $play;
	}

	/// @brief 棋譜を再生し、次の色を返す。拒否された手は 0 を返す。
	private function replay($moves)
	{
		$this->_mReversi->reset();
		$this->_mPassEnaB = 0;
		$this->_mPassEnaW = 0;
		$color = ReversiConst::$REVERSI_STS_BLACK;
		foreach ($moves as $move) {
			if ($this->_mReversi->getColorEna($color) != 0) $color = $color == ReversiConst::$REVERSI_STS_BLACK ? ReversiConst::$REVERSI_STS_WHITE : ReversiConst::$REVERSI_STS_BLACK;
			if ($this->_mReversi->getColorEna($color) != 0 || $this->_mReversi->setMasuSts($color, $move[0], $move[1]) != 0) return 0;
			$color = $color == ReversiConst::$REVERSI_STS_BLACK ? ReversiConst::$REVERSI_STS_WHITE : ReversiConst::$REVERSI_STS_BLACK;
		}
		if ($this->_mReversi->getColorEna($color) != 0) $color = $color == ReversiConst::$REVERSI_STS_BLACK ? ReversiConst::$REVERSI_STS_WHITE : ReversiConst::$REVERSI_STS_BLACK;
		return $color;
	}

	/// @brief 速度設定から描画と CPU の間隔を設定
	private function setIntervals()
	{
		if ($this->_mSetting->getmGameSpd() == ReversiConst::$DEF_GAME_SPD_FAST) {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_FAST_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_FAST_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_FAST_END;
		} else if ($this->_mSetting->getmGameSpd() == ReversiConst::$DEF_GAME_SPD_MID) {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_MID_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_MID_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_MID_END;
		} else {
			$this->_mSetting->setmPlayDrawInterVal(ReversiConst::$DEF_GAME_SPD_SLOW_VAL);
			$this->_mSetting->setmPlayCpuInterVal(ReversiConst::$DEF_GAME_SPD_SLOW_VAL2);
			$limit = ReversiConst::$DEF_GAME_SPD_SLOW_END;
		}
		$size = $this->_mSetting->getmMasuCnt();
		$this->_mSetting->setmEndDrawInterVal(intdiv($limit, $size * $size));
	}

	/// @brief 一手戻す
	public function undo()
	{
		$keep = $this->movesToKeep();
		if ($keep >= 0) {
			$moves = array();
			for ($i = 0; $i < $keep; $i++) {
				$history = $this->_mReversi->getHistory($i);
				$point = $history->getPoint();
				$moves[] = array($history->getColor(), $point->gety(), $point->getx());
			}
			$replayMoves = array();
			foreach ($moves as $move) $replayMoves[] = array($move[1], $move[2]);
			$color = $this->replay($replayMoves);
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) $color = $this->_mSetting->getmPlayer();
			$this->_mCurColor = $color;
			$this->_mUndone = 1;
		}
		$this->redraw();
	}

	/// @brief 棋譜を通知
	public function sendMoves()
	{
		$text = array();
		for ($i = 0; $i < $this->_mReversi->getHistoryCnt(); $i++) {
			$history = $this->_mReversi->getHistory($i);
			$point = $history->getPoint();
			$text[] = $history->getColor() . chr(ord('a') + $point->getx()) . ($point->gety() + 1);
		}
		if ($this->_moves != NULL) {
			$callback = $this->_moves;
			$callback(implode(' ', $text), $this->movesToKeep() >= 0);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief				リバーシプレイパス
	///	@fn				reversiPlayPass($color)
	///	@param[in]		$color		パス色
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date				2018.03.02
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayPass($color)
	{
		// *** パスメッセージ *** //
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
			if ($color == $this->_mCurColor) $this->ViewMsgDlgLocal("", "あなたはパスです。");
			else $this->ViewMsgDlgLocal("", "CPUはパスです。");
		} else {
			if ($color == ReversiConst::$REVERSI_STS_BLACK) $this->ViewMsgDlgLocal("", "プレイヤー1はパスです。");
			else $this->ViewMsgDlgLocal("", "プレイヤー2はパスです。");
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リバーシプレイコンピューター
	///	@fn				reversiPlayCpu($color, $cpuEna, $move = 0)
	///	@param[in]		$color		CPU色
	///	@param[in]		$cpuEna		CPU有効フラグ
	///	@param[in]		$move		探索手数
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reversiPlayCpu($color, $cpuEna, $move = 0)
	{
		$update = 0;
		$setY;
		$setX;

		for (; ;) {
			if ($cpuEna == 1) {
				$cpuEna = 0;
				// *** CPU対戦 *** //
				if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_HARD) {
					$cpuPos = $this->searchCpuMove($color, $move);
				} else if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_FAIR) {
					$cpuPos = $this->searchCpuMove($color, $move, $this->levelBudget($move, $this->_mSetting->getmMasuCnt()));
				} else {
					$pCnt = $this->_mReversi->getPointCnt($color);
					$pInfo = $this->_mReversi->getPoint($color, rand(0,$pCnt - 1));
					$cpuPos = ($pInfo != NULL) ? array($pInfo->gety(), $pInfo->getx()) : NULL;
				}
				if ($cpuPos != NULL) {
					list($setY, $setX) = $cpuPos;
					if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_NOR) {	// 普通のコンピューター
						$cpuflg0 = 0;
						$cpuflg1 = 0;
						$cpuflg2 = 0;
						$cpuflg3 = 0;
						$mem = -1;
						$rcnt1 = 0;
						$rcnt2 = 0;
						$kadocnt = 0;
						$loop = $this->_mSetting->getmMasuCnt() * $this->_mSetting->getmMasuCnt();
						$pCnt = 0;
						$passCnt = 0;
						if ($color == ReversiConst::$REVERSI_STS_BLACK) $othColor = ReversiConst::$REVERSI_STS_WHITE;
						else $othColor = ReversiConst::$REVERSI_STS_BLACK;
						$othBet = $this->_mReversi->getBetCnt($othColor);			// 対戦相手のコマ数
						for ($i = 0; $i < $loop; $i++) {
							$this->_mCpu[$i]->setx(0);
							$this->_mCpu[$i]->sety(0);
							$this->_mEdge[$i]->setx(0);
							$this->_mEdge[$i]->sety(0);
						}

						for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
							for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
								if ($this->_mReversi->getMasuStsEna($color, $i, $j) != 0) {
									// *** 角の一つ手前なら別のとこに格納 *** //
									if ($this->_mReversi->getEdgeSideOne($i, $j) == 0) {
										$this->_mEdge[$kadocnt]->setx($j);
										$this->_mEdge[$kadocnt]->sety($i);
										$kadocnt++;
									} else {
										$this->_mCpu[$rcnt1]->setx($j);
										$this->_mCpu[$rcnt1]->sety($i);
										$rcnt1++;
									}
									if ($this->_mSetting->getmType() == ReversiConst::$DEF_TYPE_NOR) {
										// *** 角に置けるなら優先的にとらせるため場所を記憶させる *** //
										if ($this->_mReversi->getEdgeSideZero($i, $j) == 0) {
											$cpuflg1 = 1;
											$rcnt2 = ($rcnt1 - 1);
										}
										// *** 角の二つ手前も優先的にとらせるため場所を記憶させる *** //
										if ($cpuflg1 == 0) {
											if ($this->_mReversi->getEdgeSideTwo($i, $j) == 0) {
												$cpuflg2 = 1;
												$rcnt2 = ($rcnt1 - 1);
											}
										}
										// *** 角の三つ手前も優先的にとらせるため場所を記憶させる *** //
										if ($cpuflg1 == 0 && $cpuflg2 == 0) {
											if ($this->_mReversi->getEdgeSideThree($i, $j) == 0) {
												$cpuflg0 = 1;
												$rcnt2 = ($rcnt1 - 1);
											}
										}
									}
									// *** パーフェクトゲームなら *** //
									if ($this->_mReversi->getMasuStsCnt($color, $i, $j) == $othBet) {
										$setY = $i;
										$setX = $j;
										$pCnt = 1;
									}
									// *** 相手をパスさせるなら *** //
									if ($pCnt == 0) {
										if ($this->_mReversi->getPassEna($color, $i, $j) != 0) {
											$setY = $i;
											$setX = $j;
											$passCnt = 1;
										}
									}
								}
							}
						}

						if ($pCnt == 0 && $passCnt == 0) {
							if ($rcnt1 != 0) {
								for ($i = 0; $i < $rcnt1; $i++) {
									if ($this->_mReversi->getMasuStsEna($color, $this->_mCpu[$i]->gety(), $this->_mCpu[$i]->getx()) == 2) {
										$mem = $i;
									}
								}
								if ($mem == -1) $mem = rand(0,$rcnt1 - 1);
							} else if ($kadocnt != 0) {
								for ($i = 0; $i < $kadocnt; $i++) {
									if ($this->_mReversi->getMasuStsEna($color, $this->_mEdge[$i]->gety(), $this->_mEdge[$i]->getx()) == 2) {
										$mem = $i;
									}
								}
								if ($mem == -1) $mem = rand(0,$kadocnt - 1);
								// *** 置いても平気な角があればそこに置く*** //
								for ($i = 0; $i < $kadocnt; $i++) {
									if ($this->_mReversi->checkEdge($color, $this->_mEdge[$i]->gety(), $this->_mEdge[$i]->getx()) != 0) {
										if (($cpuflg0 == 0) && ($cpuflg1 == 0) && ($cpuflg2 == 0)) {
											$cpuflg3 = 1;
											$rcnt2 = $i;
										}
									}
								}
							}
							if (($cpuflg1 == 0) && ($cpuflg2 == 0) && ($cpuflg0 == 0) && ($cpuflg3 == 0)) {
								$rcnt2 = $mem;
							}
							if ($rcnt1 != 0) {
								$setY = $this->_mCpu[$rcnt2]->gety();
								$setX = $this->_mCpu[$rcnt2]->getx();
							} else if ($kadocnt != 0) {
								$setY = $this->_mEdge[$rcnt2]->gety();
								$setX = $this->_mEdge[$rcnt2]->getx();
							}
						}
					}

					if ($this->_mReversi->setMasuSts($color, $setY, $setX) == 0) {
						$this->sendDrawMsg($setY, $setX);							// 描画
						$this->sendLastMove();
						$update = 1;
					}
				}
			} else {
				break;
			}
		}
		if ($update == 1) {
			$this->drawUpdate(ReversiConst::$DEF_ASSIST_OFF);
			if ($this->_mSetting->getmAssist() == ReversiConst::$DEF_ASSIST_ON) {
				// *** メッセージ送信 *** //
				$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
			}
		}

		return $update;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			CPU 探索予算を取得
	///	@fn				cpuBudget($move)
	///	@param[in]		$move		探索手数
	///	@return			探索予算
	////////////////////////////////////////////////////////////////////////////////
	private function cpuBudget($move)
	{
		return self::CPU_SEARCH_BUDGET >> min($move, 62);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			やや強い CPU の探索予算を取得
	///	@fn				levelBudget($move, $size)
	///	@param[in]		$move		探索手数
	///	@param[in]		$size		盤面サイズ
	///	@return		探索予算
	////////////////////////////////////////////////////////////////////////////////
	private function levelBudget($move, $size)
	{
		return min($this->cpuBudget($move), self::FAIR_BUDGET_PER_SQUARE * $size * $size);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			CPU の最善手を探索
	///	@fn				searchCpuMove($color, $move)
	///	@param[in]		$color		CPU 色
	///	@param[in]		$move		探索手数
	///	@param[in]		$budget		探索作業量の上限（省略時は cpuBudget() の値）
	///	@return			着手座標 [y, x] または NULL
	////////////////////////////////////////////////////////////////////////////////
	private function searchCpuMove($color, $move, $budget = NULL)
	{
		$moves = array();
		$size = $this->_mSetting->getmMasuCnt();
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($this->_mReversi->getMasuStsEna($color, $y, $x) != 0) {
					$moves[] = array($y, $x);
				}
			}
		}
		if (count($moves) == 0) {
			return NULL;
		}
		$search = new ReversiSearch($this->_mReversi->getmMasuSts(), $size, $budget === NULL ? $this->cpuBudget($move) : $budget);
		$best = $search->best($moves, $color);
		return $moves[$best[rand(0, count($best) - 1)]];
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マス描画更新
	///	@fn				drawUpdate($assist)
	///	@param[in]		$assist	アシスト設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function drawUpdate($assist)
	{
		if ($assist == ReversiConst::$DEF_ASSIST_ON) {
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->sendDrawInfoMsg($i, $j);
				}
			}
		}
		$waitTime = $this->_mSetting->getmPlayDrawInterVal();
		for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
			for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
				if($this->_mReversi->getMasuSts($i,$j) != $this->_mReversi->getMasuStsOld($i,$j)){
					$this->WaitLocal($waitTime);
					$this->sendDrawMsg($i, $j);
				}
			}
		}
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マス描画強制更新
	///	@fn				drawUpdateForcibly($assist)
	///	@param[in]		$assist	アシスト設定
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function drawUpdateForcibly($assist)
	{
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_ALL, NULL);
		if ($assist == ReversiConst::$DEF_ASSIST_ON) {
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO_ALL, NULL);
		} else {
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_ERASE_INFO_ALL, NULL);
		}
		$this->sendLastMove();
		$this->sendMoves();
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_COL, NULL);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_CUR_STS, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リセット処理
	///	@fn				reset()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function reset()
	{
		$this->_mUndone = 0;
		$this->_mPassEnaB = 0;
		$this->_mPassEnaW = 0;
		$this->setIntervals();

		$this->_mCurColor = $this->_mSetting->getmPlayer();
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_TWO) $this->_mCurColor = ReversiConst::$REVERSI_STS_BLACK;

		$this->_mReversi->setMasuCnt($this->_mSetting->getmMasuCnt());									// マスの数設定

		$this->_mReversi->reset();
		if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
			if ($this->_mCurColor == ReversiConst::$REVERSI_STS_WHITE) {
				$pCnt = $this->_mReversi->getPointCnt(ReversiConst::$REVERSI_STS_BLACK);
				$pInfo = $this->_mReversi->getPoint(ReversiConst::$REVERSI_STS_BLACK, rand(0,$pCnt - 1));
				if ($pInfo != NULL) {
					$this->_mReversi->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, $pInfo->gety(), $pInfo->getx());
				}
			}
		}

		$this->_mPlayLock = 1;
		$this->_mGameEndSts = 0;

		$this->drawUpdateForcibly($this->_mSetting->getmAssist());

		// *** 終了通知 *** //
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_END, NULL);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ゲーム終了アニメーション
	///	@fn				gameEndAnimExec()
	///	@return			ウェイト時間
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function gameEndAnimExec()
	{
		$ret = 0;
		if ($this->_mSetting->getmEndAnim() == ReversiConst::$DEF_END_ANIM_ON) {
			$bCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLACK);
			$wCnt = $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_WHITE);

			// *** 色、コマ数表示消去 *** //
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_CUR_COL_ERASE, NULL);
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_CUR_STS_ERASE, NULL);

			$this->WaitLocal($this->_mSetting->getmEndInterVal());
			// *** マス消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_NONE, $i, $j);
				}
			}
			// *** メッセージ送信 *** //
			$this->execMessage(ReversiConst::$LC_MSG_ERASE_ALL, NULL);
			$this->sendLastMove();

			// *** マス描画 *** //
			$bCnt2 = 0;
			$wCnt2 = 0;
			$bEnd = 0;
			$wEnd = 0;
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					if ($bCnt2 < $bCnt) {
						$bCnt2++;
						$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_BLACK, $i, $j);
						$this->sendDrawMsg($i, $j);
					} else {
						$bEnd = 1;
					}
					if ($wCnt2 < $wCnt) {
						$wCnt2++;
						$this->_mReversi->setMasuStsForcibly(ReversiConst::$REVERSI_STS_WHITE, ($this->_mSetting->getmMasuCnt() - 1) - $i, ($this->_mSetting->getmMasuCnt() - 1) - $j);
						$this->sendDrawMsg(($this->_mSetting->getmMasuCnt() - 1) - $i, ($this->_mSetting->getmMasuCnt() - 1) - $j);
					} else {
						$wEnd = 1;
					}
					if ($bEnd == 1 && $wEnd == 1) {
						break;
					}else{
						$this->WaitLocal($this->_mSetting->getmEndDrawInterVal());
					}
				}
			}
			$ret = 0;
		}
		return $ret;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			描画メッセージ送信
	///	@fn				sendDrawMsg($y, $x)
	///	@param[in]		$y			Y座標
	///	@param[in]		$x			X座標
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendDrawMsg($y, $x)
	{
		$mTmpPoint = new ReversiPoint();
		$mTmpPoint->sety($y);
		$mTmpPoint->setx($x);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW, $mTmpPoint);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			情報描画メッセージ送信
	///	@fn				sendDrawInfoMsg($y, $x)
	///	@param[in]		$y			Y座標
	///	@param[in]		$x			X座標
	///	@return			ありません
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	public function sendDrawInfoMsg($y, $x)
	{
		$mTmpPoint = new ReversiPoint();
		$mTmpPoint->sety($y);
		$mTmpPoint->setx($x);
		// *** メッセージ送信 *** //
		$this->execMessage(ReversiConst::$LC_MSG_DRAW_INFO, $mTmpPoint);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			メッセージ
	///	@fn				execMessage($what, $obj)
	///	@param[in]		$what
	///	@param[in]		$obj
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function execMessage($what, $obj)
	{
		if ($what == ReversiConst::$LC_MSG_DRAW) {
			// *** マス描画 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, $dBack, $dCnt);
		} else if ($what == ReversiConst::$LC_MSG_ERASE) {
			// *** マス消去 *** //
			$msgPoint = $obj;
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), 0, 0, "0");
		} else if ($what == ReversiConst::$LC_MSG_DRAW_INFO) {
			// *** マス情報描画 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, $dBack, $dCnt);
		} else if ($what == ReversiConst::$LC_MSG_ERASE_INFO) {
			// *** マス情報消去 *** //
			$msgPoint = $obj;
			$dMode = $this->_mReversi->getMasuSts($msgPoint->gety(), $msgPoint->getx());
			$this->DrawSingleLocal($msgPoint->gety(), $msgPoint->getx(), $dMode, 0, "0");
		} else if ($what == ReversiConst::$LC_MSG_DRAW_ALL) {
			// *** 全マス描画 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $i, $j);
					$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, $dBack, $dCnt);
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_ERASE_ALL) {
			// *** 全マス消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$this->DrawSingleLocal($i, $j, 0, 0, "0");
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_DRAW_INFO_ALL) {
			// *** 全マス情報描画 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$dBack = $this->_mReversi->getMasuStsEna($this->_mCurColor, $i, $j);
					$dCnt = $this->_mReversi->getMasuStsCnt($this->_mCurColor, $i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, $dBack, $dCnt);
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_ERASE_INFO_ALL) {
			// *** 全マス情報消去 *** //
			for ($i = 0; $i < $this->_mSetting->getmMasuCnt(); $i++) {
				for ($j = 0; $j < $this->_mSetting->getmMasuCnt(); $j++) {
					$dMode = $this->_mReversi->getMasuSts($i, $j);
					$this->DrawSingleLocal($i, $j, $dMode, 0, "0");
				}
			}
		} else if ($what == ReversiConst::$LC_MSG_DRAW_END) {
			$this->_mPlayLock = 0;
		} else if ($what == ReversiConst::$LC_MSG_CUR_COL) {
			$tmpStr = "";
			if ($this->_mSetting->getmMode() == ReversiConst::$DEF_MODE_ONE) {
				if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLACK) $tmpStr = "あなたはプレイヤー1です ";
				else $tmpStr = "あなたはプレイヤー2です ";
			} else {
				if ($this->_mCurColor == ReversiConst::$REVERSI_STS_BLACK) $tmpStr = "プレイヤー1の番です ";
				else $tmpStr = "プレイヤー2の番です ";
			}
			$this->CurColMsgLocal($tmpStr);
		} else if ($what == ReversiConst::$LC_MSG_CUR_COL_ERASE) {
			$this->CurColMsgLocal("");
		} else if ($what == ReversiConst::$LC_MSG_CUR_STS) {
			$tmpStr = "プレイヤー1 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_BLACK) . " プレイヤー2 = " . $this->_mReversi->getBetCnt(ReversiConst::$REVERSI_STS_WHITE);
			$this->CurStsMsgLocal($tmpStr);
		} else if ($what == ReversiConst::$LC_MSG_CUR_STS_ERASE) {
			$this->CurStsMsgLocal("");
		} else if ($what == ReversiConst::$LC_MSG_MSG_DLG) {
		} else if ($what == ReversiConst::$LC_MSG_DRAW_ALL_RESET) {
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			メッセージダイアログ
	///	@fn				ViewMsgDlgLocal($title , $msg)
	///	@param[in]		$title	タイトル
	///	@param[in]		$msg	メッセージ
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function ViewMsgDlgLocal($title , $msg)
	{
		if($this->_viewMsgDlg != NULL){
			$callback = $this->_viewMsgDlg;
			$callback($title, $msg);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			1マス描画
	///	@fn				DrawSingleLocal($y, $x, $sts, $bk, $text)
	///	@param[in]		$y		Y座標
	///	@param[in]		$x		X座標
	///	@param[in]		$sts	ステータス
	///	@param[in]		$bk		背景
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function DrawSingleLocal($y, $x, $sts, $bk, $text)
	{
		if($this->_drawSingle != NULL){
			$callback = $this->_drawSingle;
			$callback($y, $x, $sts, $bk, $text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			現在の色メッセージ
	///	@fn				CurColMsgLocal($text)
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function CurColMsgLocal($text)
	{
		if($this->_curColMsg != NULL){
			$callback = $this->_curColMsg;
			$callback($text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			現在のステータスメッセージ
	///	@fn				CurStsMsgLocal($text)
	///	@param[in]		$text	テキスト
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function CurStsMsgLocal($text)
	{
		if($this->_curStsMsg != NULL){
			$callback = $this->_curStsMsg;
			$callback($text);
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			ウェイト
	///	@fn				WaitLocal($time)
	///	@param[in]		$time	ウェイト時間(msec)
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2018.03.02
	///
	////////////////////////////////////////////////////////////////////////////////
	private function WaitLocal($time)
	{
		if($this->_wait != NULL){
			$callback = $this->_wait;
			$callback($time);
		}
	}
}

?>
