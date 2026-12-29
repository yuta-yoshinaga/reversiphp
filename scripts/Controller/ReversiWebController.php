<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiWebController.php
///	@brief			HTTP リクエスト制御
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

require_once("../Model/ReversiSetting.php");
require_once("../Model/ReversiPlay.php");
require_once("ReversiInteractor.php");
require_once("ReversiJsonPresenter.php");

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiWebController
///	@brief			POST データを解釈し HTTP 応答を作るクラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiWebController
{
	/// @brief 対局状態を保存するセッション
	private $_session;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct($session)
	///	@param[in]		$session		セッション管理
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function __construct($session)
	{
		$this->_session = $session;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			リクエスト処理
	///	@fn				handle($post)
	///	@param[in]		$post			POST データ
	///	@return			status, headers, body を含む応答
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	public function handle($post)
	{
		if (!array_key_exists('func', $post)) {
			return $this->error('parameter error!');
		}
		$func = $post['func'];
		if (!is_string($func)) {
			return $this->error('func 指定が不正です。');
		}

		if ($func === 'setSetting') {
			if (!isset($post['para'])) {
				return $this->json('パラメータが不正です。');
			}
			$play = $this->_session->load();
			if ($play === NULL) {
				$play = new ReversiPlay();
			}
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			$interactor->setSetting(ReversiSetting::fromRequest($post['para']));
		} else if ($func === 'resume') {
			if (!isset($post['para'])) return $this->json('パラメータが不正です。');
			$play = $this->_session->load();
			$hasGame = $play !== NULL;
			$setting = ReversiSetting::fromRequest($post['para']);
			if (!$hasGame) $play = new ReversiPlay();
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			if (!$hasGame) $interactor->setSetting($setting);
			else $interactor->resume($setting);
		} else if ($func === 'redraw') {
			$play = $this->_session->load();
			if ($play === NULL) return $this->noGame();
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			$interactor->redraw();
		} else if ($func === 'undo') {
			$play = $this->_session->load();
			if ($play === NULL) return $this->noGame();
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			$interactor->undo();
		} else if ($func === 'reset') {
			$play = $this->_session->load();
			if ($play === NULL) {
				return $this->noGame();
			}
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			$interactor->reset();
		} else if ($func === 'reversiPlay') {
			if (!isset($post['y']) || !isset($post['x'])) {
				return $this->json('パラメータが不正です。');
			}
			$y = $post['y'];
			$x = $post['x'];
			if (!is_string($y) || preg_match('/\A[0-9]{1,2}\z/', $y) !== 1) {
				return $this->json('パラメータが不正です。');
			}
			if (!is_string($x) || preg_match('/\A[0-9]{1,2}\z/', $x) !== 1) {
				return $this->json('パラメータが不正です。');
			}
			$play = $this->_session->load();
			if ($play === NULL) {
				return $this->noGame();
			}
			$presenter = new ReversiJsonPresenter();
			$interactor = new ReversiInteractor($play, $presenter);
			$interactor->reversiPlay((int)$y, (int)$x);
		} else {
			return $this->error('func 指定が不正です。');
		}

		$this->_session->save($play);
		return $this->json($presenter->result());
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			対局なし応答作成
	///	@fn				noGame()
	///	@return			HTTP 応答配列
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function noGame()
	{
		return array(
			'status' => 409,
			'headers' => array('Content-Type' => 'application/json'),
			'body' => '{"auth":"","callbacks":{}}'
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			JSON 応答作成
	///	@fn				json($result)
	///	@param[in]		$result		応答データ
	///	@return			HTTP 応答配列
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function json($result)
	{
		return array(
			'status' => 200,
			'headers' => array(
				'Content-Type' => 'application/json'
			),
			'body' => json_encode($result)
		);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			エラー応答作成
	///	@fn				error($message)
	///	@param[in]		$message		エラーメッセージ
	///	@return			HTTP 応答配列
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	////////////////////////////////////////////////////////////////////////////////
	private function error($message)
	{
		return array(
			'status' => 400,
			'headers' => array('Content-Type' => 'text/plain; charset=UTF-8'),
			'body' => $message
		);
	}
}

?>
