<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			GameCookieTest.php
///	@brief			対局 Cookie のテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Controller/GameCookie.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			GameCookieTest
///	@brief			対局 Cookie の符号化と復元を確認する
////////////////////////////////////////////////////////////////////////////////
final class GameCookieTest extends TestCase
{
	private GameCookie $codec;

	/// 各テスト用に新しい Cookie 符号化器を作る。
	protected function setUp(): void
	{
		$this->codec = new GameCookie();
	}

	/// 設定ごとの対局を再現するケースを返す。
	public static function gameConfigs(): array
	{
		return array(
			'two players' => array(array('mMode' => 1, 'mMasuCnt' => 6, 'mGameSpd' => 0, 'mAssist' => 0)),
			'black against the CPU' => array(array('mMode' => 0, 'mType' => 1, 'mPlayer' => 1, 'mMasuCnt' => 8, 'mGameSpd' => 1, 'mEndAnim' => 0)),
			'white against the CPU' => array(array('mMode' => 0, 'mType' => 3, 'mPlayer' => 2, 'mMasuCnt' => 8, 'mGameSpd' => 2, 'mAssist' => 1)),
			'16x16' => array(array('mMode' => 0, 'mType' => 0, 'mPlayer' => 1, 'mMasuCnt' => 16, 'mGameSpd' => 0)),
		);
	}

	/// Cookie の拒否対象を返す。
	public static function rejectedValues(): array
	{
		return array(
			'empty' => array(''), 'array' => array(array('2.1.2.1.1.1.1.6.0.13')), 'NULL' => array(NULL), 'other format' => array('1.1.2.1.1.1.1.6.0.13'),
			'missing field' => array('2.1.2.1.1.1.1.6.13'), 'extra field' => array('2.1.2.1.1.1.1.6.0.0.13'),
			'mode' => array('2.2.2.1.1.1.1.6.0.13'), 'type' => array('2.1.4.1.1.1.1.6.0.13'), 'player' => array('2.1.2.3.1.1.1.6.0.13'), 'player 0' => array('2.1.2.0.1.1.1.6.0.13'),
			'assist' => array('2.1.2.1.2.1.1.6.0.13'), 'speed' => array('2.1.2.1.1.3.1.6.0.13'), 'animation' => array('2.1.2.1.1.1.2.6.0.13'),
			'size' => array('2.1.2.1.1.1.1.7.0.13'), 'huge size' => array('2.1.2.1.1.1.1.99999999999999999999.0.13'), 'undone' => array('2.1.2.1.1.1.1.6.2.13'),
			'leading zero' => array('2.01.2.1.1.1.1.6.0.13'), 'sign' => array('2.+1.2.1.1.1.1.6.0.13'), 'upper case' => array('2.1.2.1.1.1.1.6.0.1A'),
			'odd digits' => array('2.1.2.1.1.1.1.6.0.131'), 'line feed' => array("2.1.2.1.1.1.1.6.0.13\n"), 'outside the board' => array('2.1.2.1.1.1.1.6.0.zz'),
			'occupied square' => array('2.1.2.1.1.1.1.6.0.22'), 'illegal move' => array('2.1.2.1.1.1.1.6.0.12'), 'same move twice' => array('2.1.2.1.1.1.1.6.0.1313'),
			'turn of the CPU' => array('2.0.2.1.1.1.1.6.0.13'), 'opening stone of the CPU missing' => array('2.0.2.2.1.1.1.6.0.'),
			'too long' => array('2.1.2.1.1.1.1.6.0.' . str_repeat('13', 300)),
		);
	}

	/// 初期対局が記録済みの Cookie 文字列になることを確認する。
	public function testEncodesNewGame(): void
	{
		$play = $this->newGame(array('mMode' => 1, 'mType' => 2, 'mMasuCnt' => 6, 'mAssist' => 1, 'mGameSpd' => 2, 'mEndAnim' => 0));
		self::assertSame('2.1.2.1.1.2.0.6.0.', $this->codec->encode($play));
	}

	/// 着手位置を y と x の順で Cookie に記録することを確認する。
	public function testEncodesMoveAsYThenX(): void
	{
		$play = $this->newGame(array('mMode' => 1, 'mType' => 2, 'mMasuCnt' => 6, 'mAssist' => 1, 'mGameSpd' => 2, 'mEndAnim' => 0));
		$play->reversiPlay(1, 3);
		self::assertSame('2.1.2.1.1.2.0.6.0.13', $this->codec->encode($play));
	}

	/// 各設定の対局状態が Cookie 復元後も一致することを確認する。
	#[DataProvider('gameConfigs')]
	public function testRoundTripPreservesGameState(array $data): void
	{
		$play = $this->playEightMovesWithUndo($data);
		$copy = $this->codec->decode($this->codec->encode($play));
		self::assertSame($this->state($play), $this->state($copy));
	}

	/// 復元した対局に取り消し状態が記録されていることを確認する。
	#[DataProvider('gameConfigs')]
	public function testRoundTripPreservesUndoFlag(array $data): void
	{
		$play = $this->playEightMovesWithUndo($data);
		$copy = $this->codec->decode($this->codec->encode($play));
		self::assertSame(1, $copy->getmUndone());
	}

	/// 復元した対局が元の対局と同じように続くことを確認する。
	#[DataProvider('gameConfigs')]
	public function testRoundTripCanContinueTheSameGame(array $data): void
	{
		$play = $this->playEightMovesWithUndo($data);
		$copy = $this->codec->decode($this->codec->encode($play));
		self::assertSame($this->playOn($play), $this->playOn($copy));
	}

	/// 8 手目後のパスで手番が白に移ることを確認する。
	public function testPassChangesTurnToWhite(): void
	{
		$play = $this->playUntilPass();
		$copy = $this->codec->decode($this->codec->encode($play));
		self::assertSame(2, $copy->getmCurColor());
	}

	/// パスを含む着手列を復元しても盤面と履歴が一致することを確認する。
	public function testRoundTripPreservesPassInsideMoves(): void
	{
		$play = $this->playUntilPass();
		$point = $play->getmReversi()->getPoint(2, 0);
		$play->reversiPlay($point->gety(), $point->getx());
		$copy = $this->codec->decode($this->codec->encode($play));
		self::assertSame($this->state($play), $this->state($copy));
	}

	/// 妥当な Cookie から対局オブジェクトを復元できることを確認する。
	public function testDecodesValidGame(): void
	{
		$copy = $this->codec->decode('2.1.2.1.1.1.1.6.0.13');
		self::assertInstanceOf(ReversiPlay::class, $copy);
		self::assertSame(2, $copy->getmCurColor());
	}

	/// 不正な Cookie 値をすべて拒否することを確認する。
	#[DataProvider('rejectedValues')]
	public function testRejectsInvalidCookie($value): void
	{
		self::assertSame(NULL, $this->codec->decode($value));
	}

	/// 終局した対局は Cookie に書かれないことを確認する。
	public function testDoesNotEncodeEndedGame(): void
	{
		list($play) = $this->playToTheEnd();
		self::assertSame('', $this->codec->encode($play));
	}

	/// 終局直前の Cookie は有効な対局として復元できることを確認する。
	public function testDecodesGameBeforeFinalMove(): void
	{
		list(, $before, $lastMove) = $this->playToTheEnd();
		self::assertInstanceOf(ReversiPlay::class, $this->codec->decode($before));
	}

	/// 終局する最後の着手を Cookie に追加すると拒否されることを確認する。
	public function testRejectsMoveThatEndsGame(): void
	{
		list(, $before, $lastMove) = $this->playToTheEnd();
		self::assertSame(NULL, $this->codec->decode($before . $lastMove));
	}

	/// 指定設定で初期化した新しい対局を作る。
	private function newGame(array $data): ReversiPlay
	{
		$play = new ReversiPlay();
		$play->setmSetting(ReversiSetting::fromRequest($data));
		$play->reset();
		return $play;
	}

	/// 8 手打ち、6 手目のあとで一度取り消した対局を作る。
	private function playEightMovesWithUndo(array $data): ReversiPlay
	{
		srand(63);
		$play = $this->newGame($data);
		for ($i = 0; $i < 8 && $play->getmGameEndSts() == 0; $i++) {
			$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
			$play->reversiPlay($point->gety(), $point->getx());
			if ($i === 5) $play->undo();
		}
		return $play;
	}

	/// 8 手目のあとプレイヤー1がパスし、プレイヤー2が続けて打つ対局を作る。
	private function playUntilPass(): ReversiPlay
	{
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 6));
		foreach (array('31', '43', '54', '53', '44', '45', '24', '55') as $move) $play->reversiPlay((int)$move[0], (int)$move[1]);
		return $play;
	}

	/// 終局まで打ち、対局、最後の一手の前の Cookie、最後の一手を返す。
	private function playToTheEnd(): array
	{
		srand(6);
		$play = $this->newGame(array('mMode' => 1, 'mMasuCnt' => 6));
		$before = '';
		while ($play->getmGameEndSts() == 0) {
			$before = $this->codec->encode($play);
			$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
			$play->reversiPlay($point->gety(), $point->getx());
		}
		return array($play, $before, $point->gety() . $point->getx());
	}

	/// 対局継続に必要な盤面、履歴、設定を配列にまとめる。
	private function state($play): ?array
	{
		if (!($play instanceof ReversiPlay)) return NULL;
		$board = $play->getmReversi();
		$history = array();
		for ($i = 0; $i < $board->getHistoryCnt(); $i++) {
			$move = $board->getHistory($i);
			$history[] = array($move->getColor(), $move->getPoint()->gety(), $move->getPoint()->getx());
		}
		$legal = array();
		foreach ($board->getmMasuSts() as $y => $row) {
			foreach ($row as $x => $status) $legal[] = array($board->getMasuStsEna(1, $y, $x), $board->getMasuStsEna(2, $y, $x), $board->getMasuStsCnt(1, $y, $x), $board->getMasuStsCnt(2, $y, $x));
		}
		$setting = $play->getmSetting();
		return array($board->getmMasuSts(), $legal, $history, $play->getmCurColor(), $play->getmUndone(), $play->getmPlayLock(), $play->getmGameEndSts(),
			$play->canContinue($setting), $setting->getmMode(), $setting->getmType(), $setting->getmPlayer(), $setting->getmAssist(), $setting->getmGameSpd(),
			$setting->getmEndAnim(), $setting->getmMasuCnt(), $setting->getmPlayDrawInterVal(), $setting->getmPlayCpuInterVal(), $setting->getmEndDrawInterVal());
	}

	/// 同じ乱数で三手進めた後の対局状態を返す。
	private function playOn($play): ?array
	{
		if (!($play instanceof ReversiPlay)) return NULL;
		srand(64);
		for ($i = 0; $i < 3 && $play->getmGameEndSts() == 0; $i++) {
			$point = $play->getmReversi()->getPoint($play->getmCurColor(), 0);
			$play->reversiPlay($point->gety(), $point->getx());
		}
		return $this->state($play);
	}
}
