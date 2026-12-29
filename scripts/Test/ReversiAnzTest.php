<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiAnzTest.php
///	@brief			リバーシ分析結果クラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiAnz.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiAnzTest
///	@brief			リバーシ分析結果クラスのテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiAnzTest extends TestCase
{
	private ReversiAnz $analysis;

	/// 各テスト用に新しい分析結果を作る。
	protected function setUp(): void
	{
		$this->analysis = new ReversiAnz();
	}

	/// 初期値と getter の対応を返す。
	public static function getterCases(): array
	{
		return array(
			'Min' => array('getMin', 0),
			'Max' => array('getMax', 0),
			'Avg' => array('getAvg', 0.0),
			'PointCnt' => array('getPointCnt', 0),
			'EdgeCnt' => array('getEdgeCnt', 0),
			'EdgeSideOneCnt' => array('getEdgeSideOneCnt', 0),
			'EdgeSideTwoCnt' => array('getEdgeSideTwoCnt', 0),
			'EdgeSideThreeCnt' => array('getEdgeSideThreeCnt', 0),
			'EdgeSideOtherCnt' => array('getEdgeSideOtherCnt', 0),
			'OwnMin' => array('getOwnMin', 0),
			'OwnMax' => array('getOwnMax', 0),
			'OwnAvg' => array('getOwnAvg', 0.0),
			'OwnPointCnt' => array('getOwnPointCnt', 0),
			'OwnEdgeCnt' => array('getOwnEdgeCnt', 0),
			'OwnEdgeSideOneCnt' => array('getOwnEdgeSideOneCnt', 0),
			'OwnEdgeSideTwoCnt' => array('getOwnEdgeSideTwoCnt', 0),
			'OwnEdgeSideThreeCnt' => array('getOwnEdgeSideThreeCnt', 0),
			'OwnEdgeSideOtherCnt' => array('getOwnEdgeSideOtherCnt', 0),
			'BadPoint' => array('getBadPoint', 0),
			'GoodPoint' => array('getGoodPoint', 0),
		);
	}

	/// setter、getter、設定値の対応を返す。
	public static function setterCases(): array
	{
		return array(
			'Min' => array('setMin', 'getMin', 2),
			'Max' => array('setMax', 'getMax', 3),
			'Avg' => array('setAvg', 'getAvg', 2.5),
			'PointCnt' => array('setPointCnt', 'getPointCnt', 5),
			'EdgeCnt' => array('setEdgeCnt', 'getEdgeCnt', 6),
			'EdgeSideOneCnt' => array('setEdgeSideOneCnt', 'getEdgeSideOneCnt', 7),
			'EdgeSideTwoCnt' => array('setEdgeSideTwoCnt', 'getEdgeSideTwoCnt', 8),
			'EdgeSideThreeCnt' => array('setEdgeSideThreeCnt', 'getEdgeSideThreeCnt', 9),
			'EdgeSideOtherCnt' => array('setEdgeSideOtherCnt', 'getEdgeSideOtherCnt', 10),
			'OwnMin' => array('setOwnMin', 'getOwnMin', 11),
			'OwnMax' => array('setOwnMax', 'getOwnMax', 12),
			'OwnAvg' => array('setOwnAvg', 'getOwnAvg', 2.5),
			'OwnPointCnt' => array('setOwnPointCnt', 'getOwnPointCnt', 14),
			'OwnEdgeCnt' => array('setOwnEdgeCnt', 'getOwnEdgeCnt', 15),
			'OwnEdgeSideOneCnt' => array('setOwnEdgeSideOneCnt', 'getOwnEdgeSideOneCnt', 16),
			'OwnEdgeSideTwoCnt' => array('setOwnEdgeSideTwoCnt', 'getOwnEdgeSideTwoCnt', 17),
			'OwnEdgeSideThreeCnt' => array('setOwnEdgeSideThreeCnt', 'getOwnEdgeSideThreeCnt', 18),
			'OwnEdgeSideOtherCnt' => array('setOwnEdgeSideOtherCnt', 'getOwnEdgeSideOtherCnt', 19),
			'BadPoint' => array('setBadPoint', 'getBadPoint', 20),
			'GoodPoint' => array('setGoodPoint', 'getGoodPoint', 21),
		);
	}

	/// 初期値が各 getter から返ることを確認する。
	#[DataProvider('getterCases')]
	public function testGetter(string $getter, $expected): void
	{
		self::assertSame($expected, $this->analysis->$getter());
	}

	/// setter で設定した値を getter で取得できることを確認する。
	#[DataProvider('setterCases')]
	public function testSetter(string $setter, string $getter, $value): void
	{
		$this->analysis->$setter($value);
		self::assertSame($value, $this->analysis->$getter());
	}

	/// reset が全項目を初期値に戻すことを確認する。
	public function testReset(): void
	{
		foreach (self::setterCases() as $case) $this->analysis->{$case[0]}(is_float($case[2]) ? 2.5 : 99);
		$this->analysis->reset();
		foreach (self::getterCases() as $case) self::assertSame($case[1], $this->analysis->{$case[0]}());
	}
}
