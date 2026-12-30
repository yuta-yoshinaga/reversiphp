<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPlayEvents.php
///	@brief			対局のテストで共通に使う準備と通知の記録
////////////////////////////////////////////////////////////////////////////////

require_once __DIR__ . '/../Model/ReversiPlay.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiPlayEvents
///	@brief			対局のテストで共通に使う準備と通知の記録
////////////////////////////////////////////////////////////////////////////////
trait ReversiPlayEvents
{
	/// 取り消しで戻るべき状態
	private function undoState($play)
	{
		$board = $play->getmReversi();
		$ena = array();
		foreach ($board->getmMasuSts() as $y => $row) {
			foreach ($row as $x => $status) $ena[] = array($board->getMasuStsEna(1, $y, $x), $board->getMasuStsEna(2, $y, $x));
		}
		return array($board->getmMasuSts(), $play->getmCurColor(), $board->getHistoryCnt(), $ena);
	}

	/// 設定した対局を始め、通知を $events に記録する
	private function newPlay(&$events, $mode, $type, $player, $assist, $anim, $size = 8, $play = NULL)
	{
		if ($play === NULL) {
			$play = new ReversiPlay();
		}
		$setting = new ReversiSetting();
		$setting->setmMode($mode);$setting->setmType($type);$setting->setmPlayer($player);$setting->setmAssist($assist);$setting->setmMasuCnt($size);$setting->setmGameSpd(0);$setting->setmEndAnim($anim);
		$play->setmSetting($setting);
		$this->attachEvents($play, $events);
		$play->reset();
		return $play;
	}

	/// 解析済みの値が一つでも残っているか
	private function hasAnalysis($board)
	{
		foreach (array($board->getmMasuStsAnzB(), $board->getmMasuStsAnzW()) as $rows) {
			foreach ($rows as $row) {
				foreach ($row as $value) {
					if ($value->getGoodPoint() != 0 || $value->getBadPoint() != 0) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/// 8x8 の図のとおりに石を置いて解析する
	private function setBoardFromDiagram($board, $diagram)
	{
		for ($y = 0; $y < 8; $y++) {
			for ($x = 0; $x < 8; $x++) {
				$cell = $diagram[$y][$x];
				$status = $cell === "B" ? 1 : ($cell === "W" ? 2 : 0);
				$board->setMasuStsForcibly($status, $y, $x);
			}
		}
		$board->AnalysisReversi(0, 0);
		$board->AnalysisReversi(0, 0);
	}

	/// 画面への通知をすべて $events に記録する
	private function attachEvents($play, &$events)
	{
		$play->setViewMsgDlg(new Delegate());$play->getViewMsgDlg()->add(function($title,$msg)use(&$events){$events[]=array("dlg",$title,$msg);});
		$play->setDrawSingle(new Delegate());$play->getDrawSingle()->add(function($y,$x,$sts,$bk,$text)use(&$events){$events[]=array("draw",$y,$x,$sts,$bk,$text);});
		$play->setCurColMsg(new Delegate());$play->getCurColMsg()->add(function($text)use(&$events){$events[]=array("col",$text);});
		$play->setCurStsMsg(new Delegate());$play->getCurStsMsg()->add(function($text)use(&$events){$events[]=array("sts",$text);});
		$play->setWait(new Delegate());$play->getWait()->add(function($time)use(&$events){$events[]=array("wait",$time);});
		$play->setLastMove(new Delegate());$play->getLastMove()->add(function($y,$x)use(&$events){$events[]=array("last",$y,$x);});
		$play->setGameResult(new Delegate());$play->getGameResult()->add(function($winner,$player,$level)use(&$events){$events[]=array("result",$winner,$player,$level);});
		$play->setMoves(new Delegate());$play->getMoves()->add(function($text,$canUndo)use(&$events){$events[]=array("moves",$text,$canUndo ? 1 : 0);});
	}

	/// 最後に置ける場所として描かれているマス
	private function hintsOf($events)
	{
		$last = array();
		foreach ($this->eventsOf($events, "draw") as $event) {
			$last[$event[1]. $event[2]] = $event[4];
		}
		$hints = array_map("strval", array_keys(array_filter($last)));
		sort($hints);
		return $hints;
	}

	/// 指定した種類の通知だけを取り出す
	private function eventsOf($events, $type)
	{
		return array_values(array_filter($events,function($event)use($type){return $event[0]==$type;}));
	}
}
