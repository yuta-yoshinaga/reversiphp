<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiHistoryTest.php
///	@brief			リバーシ履歴クラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiHistory.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiHistoryTest
///	@brief			リバーシ履歴クラスのテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiHistoryTest extends TestCase
{
	private ReversiHistory $history;
	private ReversiPoint $point;

	/// 各テスト用に新しい履歴と座標を作る。
	protected function setUp(): void
	{
		$this->history = new ReversiHistory();
		$this->point = new ReversiPoint();
	}

	/// 初期値と getter の対応を返す。
	public static function getterCases(): array
	{
		return array('point' => array('getPoint', 'point'), 'color' => array('getColor', -1));
	}

	/// setter、getter、設定値の対応を返す。
	public static function setterCases(): array
	{
		return array('point' => array('setPoint', 'getPoint', 'point'), 'color' => array('setColor', 'getColor', 1));
	}

	/// 初期履歴の値が各 getter から返ることを確認する。
	#[DataProvider('getterCases')]
	public function testGetter(string $getter, $expected): void
	{
		if ($expected === 'point') {
			$actual = $this->history->$getter();
			self::assertInstanceOf(ReversiPoint::class, $actual);
			self::assertSame(-1, $actual->getx());
			self::assertSame(-1, $actual->gety());
			return;
		}
		self::assertSame($expected, $this->history->$getter());
	}

	/// 設定した履歴値を getter で取得できることを確認する。
	#[DataProvider('setterCases')]
	public function testSetter(string $setter, string $getter, $value): void
	{
		$actual = $value === 'point' ? $this->point : $value;
		$this->history->$setter($actual);
		self::assertSame($actual, $this->history->$getter());
	}

	/// reset が座標と色を初期値に戻すことを確認する。
	public function testReset(): void
	{
		$this->history->setPoint($this->point);
		$this->point->setx(5);
		$this->point->sety(6);
		$this->history->setColor(2);
		$this->history->reset();
		self::assertSame(-1, $this->history->getPoint()->getx());
		self::assertSame(-1, $this->history->getPoint()->gety());
		self::assertSame(-1, $this->history->getColor());
	}
}
