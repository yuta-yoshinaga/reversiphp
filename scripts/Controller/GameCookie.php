<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			GameCookie.php
///	@brief			対局 Cookie の符号化
///	@author			Yuta Yoshinaga
///	@date			2026.12.29
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiPlay.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			GameCookie
///	@brief			対局を Cookie に保存する
///
////////////////////////////////////////////////////////////////////////////////
class GameCookie
{
	/// @brief 対局を文字列にする
	public function encode($play)
	{
		if (!($play instanceof ReversiPlay) || $play->getmGameEndSts() != 0) return '';
		$setting = $play->getmSetting();
		$fields = array($setting->getmMode(), $setting->getmType(), $setting->getmPlayer(), $setting->getmAssist(), $setting->getmGameSpd(), $setting->getmEndAnim(), $setting->getmMasuCnt(), $play->getmUndone());
		$moves = '';
		$board = $play->getmReversi();
		for ($i = 0; $i < $board->getHistoryCnt(); $i++) {
			$point = $board->getHistory($i)->getPoint();
			$moves .= base_convert((string)$point->gety(), 10, 36) . base_convert((string)$point->getx(), 10, 36);
		}
		return '2.' . implode('.', $fields) . '.' . $moves;
	}

	/// @brief Cookie 文字列から対局を復元
	public function decode($value)
	{
		if (!is_string($value) || strlen($value) > 64 + 2 * 16 * 16) return NULL;
		if (preg_match('/\A2\.([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+)\.([01])\.([0-9a-z]*)\z/', $value, $match) !== 1 || strlen($match[9]) % 2 != 0) return NULL;
		$keys = array('mMode', 'mType', 'mPlayer', 'mAssist', 'mGameSpd', 'mEndAnim', 'mMasuCnt');
		$data = array();
		foreach ($keys as $index => $key) $data[$key] = $match[$index + 1];
		$setting = ReversiSetting::fromRequest($data);
		foreach ($keys as $index => $key) {
			$getter = 'get' . $key;
			if ((string)$setting->$getter() !== $match[$index + 1]) return NULL;
		}
		$moves = array();
		for ($i = 0; $i < strlen($match[9]); $i += 2) {
			$moves[] = array((int)base_convert($match[9][$i], 36, 10), (int)base_convert($match[9][$i + 1], 36, 10));
		}
		return ReversiPlay::fromMoves($setting, $moves, (int)$match[8]);
	}
}

?>
