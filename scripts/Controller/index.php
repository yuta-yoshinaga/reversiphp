<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			index.php
///	@brief			コントローラー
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

require_once("RequestOrigin.php");
require_once("ReversiSession.php");
require_once("ReversiWebController.php");

/// @cond
// *** PHP 警告表示 OFF *** //
ini_set("display_errors", "Off");
// *** 内部文字エンコーディングを *** //
// *** UTF-8 で統一する *** //
mb_internal_encoding('UTF-8');
mb_regex_encoding('UTF-8');

if (RequestOrigin::isCrossSite($_SERVER)) {
	http_response_code(403);
	header("Content-Type: text/plain; charset=UTF-8");
	echo "ほかのサイトからは操作できません。";
	exit;
}

$session = new ReversiSession();
$session->start();
$response = (new ReversiWebController($session))->handle($_POST);
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
	header($name . ': ' . $value);
}
echo $response['body'];
$session->close();
/// @endcond

?>
