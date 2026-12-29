<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			RequestOrigin.php
///	@brief			リクエスト元の判定
///	@author			Yuta Yoshinaga
///	@date			2026.12.29
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////////
///	@class			RequestOrigin
///	@brief			リクエストが他サイトからのものか判定するクラス
///
////////////////////////////////////////////////////////////////////////////////
class RequestOrigin
{
	////////////////////////////////////////////////////////////////////////////////
	///	@brief			他サイトからのリクエストか判定
	///	@fn				isCrossSite($server)
	///	@param[in]		$server	サーバー変数
	///	@return			他サイトからの場合は true
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.29
	////////////////////////////////////////////////////////////////////////////////
	public static function isCrossSite($server)
	{
		if (isset($server['HTTP_SEC_FETCH_SITE']) && $server['HTTP_SEC_FETCH_SITE'] !== '') {
			return !in_array($server['HTTP_SEC_FETCH_SITE'], array('same-origin', 'none'), true);
		}
		if (!isset($server['HTTP_ORIGIN']) || $server['HTTP_ORIGIN'] === '') {
			return false;
		}
		if (!isset($server['HTTP_HOST']) || $server['HTTP_ORIGIN'] === 'null') {
			return true;
		}
		$origin = parse_url($server['HTTP_ORIGIN']);
		if ($origin === false || !isset($origin['scheme'], $origin['host']) || isset($origin['user']) || isset($origin['pass']) || isset($origin['path']) && $origin['path'] !== '' || isset($origin['query']) || isset($origin['fragment'])) {
			return true;
		}
		$originHost = strtolower($origin['host']);
		if (isset($origin['port'])) {
			$originHost .= ':' . $origin['port'];
		}
		return $originHost !== strtolower($server['HTTP_HOST']);
	}
}

?>
