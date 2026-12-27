<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			index.php
///	@brief			コントローラー入口
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("ReversiSession.php");
require_once("ReversiWebController.php");

////////////////////////////////////////////////////////////////////////////////
///	@brief			HTTP 入出力の入口
///	@fn				index.php
///	@return			HTTP 応答
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
////////////////////////////////////////////////////////////////////////////////

// *** PHP 警告表示 OFF *** //
ini_set("display_errors", "Off");
// *** 内部文字エンコーディングを *** //
// *** UTF-8 で統一する *** //
mb_internal_encoding('UTF-8');
mb_regex_encoding('UTF-8');

$session = new ReversiSession();
$session->start();
$response = (new ReversiWebController($session))->handle($_POST);
http_response_code($response['status']);
foreach ($response['headers'] as $name => $value) {
	header($name . ': ' . $value);
}
echo $response['body'];
$session->close();

?>
