<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiPointTest.php
///	@brief			リバーシポイントクラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiPoint.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiPointTest
///	@brief			リバーシポイントクラスのテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiPointTest extends TestCase
{
	private ReversiPoint $point;

	/// 各テスト用に新しい座標を作る。
	protected function setUp(): void
	{
		$this->point = new ReversiPoint();
	}

	/// 初期値と getter の対応を返す。
	public static function getterCases(): array
	{
		return array('x' => array('getx', 0), 'y' => array('gety', 0));
	}

	/// setter、getter、設定値の対応を返す。
	public static function setterCases(): array
	{
		return array('x' => array('setx', 'getx', 1), 'y' => array('sety', 'gety', 1));
	}

	/// 初期座標が各 getter から返ることを確認する。
	#[DataProvider('getterCases')]
	public function testGetter(string $getter, int $expected): void
	{
		self::assertSame($expected, $this->point->$getter());
	}

	/// 設定した座標を getter で取得できることを確認する。
	#[DataProvider('setterCases')]
	public function testSetter(string $setter, string $getter, int $value): void
	{
		$this->point->$setter($value);
		self::assertSame($value, $this->point->$getter());
	}
}
