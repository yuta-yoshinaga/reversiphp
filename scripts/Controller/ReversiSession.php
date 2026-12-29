<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSession.php
///	@brief			セッション管理
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiPlay.php");
require_once("GameCookie.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiSession
///	@brief			ReversiPlay のセッション保存を管理するクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiSession
{
	////////////////////////////////////////////////////////////////////////////////
	///	@brief			セッション開始
	///	@fn				start()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function start()
	{
		if (!isset($_SESSION)) {
			$cookieParams = session_get_cookie_params();
			$cookieParams['secure'] = $this->isSecure();
			session_set_cookie_params($cookieParams);
			session_start();
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局取得
	///	@fn				load()
	///	@return			対局。保存されていない場合や対局でない場合は NULL
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function load()
	{
		if (isset($_SESSION['ReversiPlay']) && $_SESSION['ReversiPlay'] instanceof ReversiPlay) return $_SESSION['ReversiPlay'];
		if (isset($_COOKIE['reversi-game'])) return (new GameCookie())->decode($_COOKIE['reversi-game']);
		return NULL;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局保存
	///	@fn				save($reversiPlay)
	///	@param[in]		$reversiPlay	対局
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function save($reversiPlay)
	{
		$_SESSION['ReversiPlay'] = $reversiPlay;
		$value = (new GameCookie())->encode($reversiPlay);
		$path = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/scripts/Controller/index.php';
		$options = array('expires' => $value === '' ? time() - 3600 : time() + 30 * 24 * 60 * 60, 'path' => $path, 'secure' => $this->isSecure(), 'httponly' => true, 'samesite' => 'Lax');
		if ($value !== '') setcookie('reversi-game', $value, $options);
		else if (isset($_COOKIE['reversi-game'])) setcookie('reversi-game', '', $options);
	}

	/// @brief HTTPS 接続か判定
	private function isSecure()
	{
		$https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower($_SERVER['HTTPS']) !== 'off';
		$forwardedHttps = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https';
		return $https || $forwardedHttps;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			セッション終了
	///	@fn				close()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function close()
	{
		session_write_close();
	}
}

?>
