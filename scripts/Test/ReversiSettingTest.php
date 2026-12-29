<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSettingTest.php
///	@brief			アプリ設定クラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/ReversiSetting.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiSettingTest
///	@brief			アプリ設定クラスのテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiSettingTest extends TestCase
{
	private ReversiSetting $setting;

	/// 各テスト用に新しい設定を作る。
	protected function setUp(): void
	{
		$this->setting = new ReversiSetting();
	}

	/// 初期値と getter の対応を返す。
	public static function getterCases(): array
	{
		return array(
			'mMode' => array('getmMode', 0),
			'mType' => array('getmType', 2),
			'mPlayer' => array('getmPlayer', 1),
			'mAssist' => array('getmAssist', 1),
			'mGameSpd' => array('getmGameSpd', 1),
			'mEndAnim' => array('getmEndAnim', 1),
			'mMasuCntMenu' => array('getmMasuCntMenu', 1),
			'mMasuCnt' => array('getmMasuCnt', 8),
			'mPlayCpuInterVal' => array('getmPlayCpuInterVal', 500),
			'mPlayDrawInterVal' => array('getmPlayDrawInterVal', 50),
			'mEndDrawInterVal' => array('getmEndDrawInterVal', 100),
			'mEndInterVal' => array('getmEndInterVal', 500),
			'mTheme' => array('getmTheme', 'Darkly'),
			'mPlayerColor1' => array('getmPlayerColor1', '#FF0000'),
			'mPlayerColor2' => array('getmPlayerColor2', '#FFFFFF'),
			'mBackGroundColor' => array('getmBackGroundColor', '#FF00FF'),
			'mBorderColor' => array('getmBorderColor', '#FF0000'),
		);
	}

	/// setter、getter、設定値の対応を返す。
	public static function setterCases(): array
	{
		return array(
			'mMode' => array('setmMode', 'getmMode', 7),
			'mType' => array('setmType', 'getmType', 7),
			'mPlayer' => array('setmPlayer', 'getmPlayer', 7),
			'mAssist' => array('setmAssist', 'getmAssist', 7),
			'mGameSpd' => array('setmGameSpd', 'getmGameSpd', 7),
			'mEndAnim' => array('setmEndAnim', 'getmEndAnim', 7),
			'mMasuCntMenu' => array('setmMasuCntMenu', 'getmMasuCntMenu', 7),
			'mMasuCnt' => array('setmMasuCnt', 'getmMasuCnt', 7),
			'mPlayCpuInterVal' => array('setmPlayCpuInterVal', 'getmPlayCpuInterVal', 7),
			'mPlayDrawInterVal' => array('setmPlayDrawInterVal', 'getmPlayDrawInterVal', 7),
			'mEndDrawInterVal' => array('setmEndDrawInterVal', 'getmEndDrawInterVal', 7),
			'mEndInterVal' => array('setmEndInterVal', 'getmEndInterVal', 7),
			'mTheme' => array('setmTheme', 'getmTheme', 'TEST'),
			'mPlayerColor1' => array('setmPlayerColor1', 'getmPlayerColor1', 'TEST'),
			'mPlayerColor2' => array('setmPlayerColor2', 'getmPlayerColor2', 'TEST'),
			'mBackGroundColor' => array('setmBackGroundColor', 'getmBackGroundColor', 'TEST'),
			'mBorderColor' => array('setmBorderColor', 'getmBorderColor', 'TEST'),
		);
	}

	/// 初期値が各 getter から返ることを確認する。
	#[DataProvider('getterCases')]
	public function testGetter(string $getter, $expected): void
	{
		self::assertSame($expected, $this->setting->$getter());
	}

	/// setter で設定した値を getter で取得できることを確認する。
	#[DataProvider('setterCases')]
	public function testSetter(string $setter, string $getter, $value): void
	{
		$this->setting->$setter($value);
		self::assertSame($value, $this->setting->$getter());
	}

	/// reset がすべての設定を初期値に戻すことを確認する。
	public function testReset(): void
	{
		foreach (self::setterCases() as $case) {
			$this->setting->{$case[0]}(is_string($case[2]) ? 'changed' : 999);
		}
		$this->setting->reset();
		foreach (self::getterCases() as $case) {
			self::assertSame($case[1], $this->setting->{$case[0]}());
		}
	}

	/// 妥当な全項目と画面由来の文字列値を受理することを確認する。
	public function testFromRequestAcceptsValidValues(): void
	{
		$data = array('mMode' => 1, 'mType' => 1, 'mPlayer' => 2, 'mAssist' => 0, 'mGameSpd' => 2, 'mEndAnim' => 0, 'mMasuCntMenu' => 5, 'mMasuCnt' => 16, 'mPlayCpuInterVal' => 1000, 'mPlayDrawInterVal' => 10000, 'mEndDrawInterVal' => 0, 'mEndInterVal' => 9999, 'mTheme' => 'Cerulean', 'mPlayerColor1' => '#123', 'mPlayerColor2' => '#abcdef', 'mBackGroundColor' => '#ABCDEF', 'mBorderColor' => '#789');
		$setting = ReversiSetting::fromRequest($data);
		foreach (self::getterCases() as $name => $case) {
			self::assertSame($data[$name], $setting->{$case[0]}());
		}
		$stringSetting = ReversiSetting::fromRequest(array_map('strval', $data));
		foreach (self::getterCases() as $name => $case) {
			self::assertSame($data[$name], $stringSetting->{$case[0]}());
		}
	}

	/// 対応する盤面サイズだけを受理することを確認する。
	public function testFromRequestBoardSizes(): void
	{
		foreach (array(6, 8, 10, 12, 14, 16) as $size) {
			self::assertSame($size, ReversiSetting::fromRequest(array('mMasuCnt' => $size))->getmMasuCnt(), '盤面サイズ ' . $size);
		}
	}

	/// 不正な盤面サイズを既定値にすることを確認する。
	public function testFromRequestRejectsInvalidBoardSizes(): void
	{
		foreach (array(0, 1, 4, 7, 9, 17, 18, 20, 300, 1000, -1, 'abc', '8abc', ' 8', "8\n", array(8), NULL) as $size) {
			self::assertSame(8, ReversiSetting::fromRequest(array('mMasuCnt' => $size))->getmMasuCnt(), '不正な盤面サイズ');
		}
	}

	/// 整数項目の上下限と範囲外の既定値を確認する。
	public function testFromRequestIntegerBounds(): void
	{
		$bounds = array('mMode' => array(0, 1), 'mType' => array(0, 3), 'mPlayer' => array(1, 2), 'mAssist' => array(0, 1), 'mGameSpd' => array(0, 2), 'mEndAnim' => array(0, 1), 'mMasuCntMenu' => array(0, 5), 'mPlayCpuInterVal' => array(0, 10000), 'mPlayDrawInterVal' => array(0, 10000), 'mEndDrawInterVal' => array(0, 10000), 'mEndInterVal' => array(0, 10000));
		$defaults = array();
		foreach (self::getterCases() as $name => $case) $defaults[$name] = $case[1];
		foreach ($bounds as $name => $range) {
			$getter = self::getterCases()[$name][0];
			foreach (array($range[0], $range[1]) as $bound) self::assertSame($bound, ReversiSetting::fromRequest(array($name => $bound))->$getter(), $name . ' 境界値');
			foreach (array($range[0] - 1, $range[1] + 1) as $outside) self::assertSame($defaults[$name], ReversiSetting::fromRequest(array($name => $outside))->$getter(), $name . ' 範囲外');
		}
	}

	/// 不正な入力 container で全設定が既定値になることを確認する。
	public function testFromRequestRejectsInvalidContainers(): void
	{
		foreach (array('not an array', NULL, array()) as $data) {
			$setting = ReversiSetting::fromRequest($data);
			foreach (self::getterCases() as $case) self::assertSame($case[1], $setting->{$case[0]}());
		}
	}

	/// 不正なテーマと色の文字列を既定値に戻すことを確認する。
	public function testFromRequestRejectsInvalidStrings(): void
	{
		foreach (array('<script>', '#12', "#ffffff\n") as $value) {
			$setting = ReversiSetting::fromRequest(array('mTheme' => $value, 'mPlayerColor1' => $value, 'mPlayerColor2' => $value, 'mBackGroundColor' => $value, 'mBorderColor' => $value));
			foreach (array('mTheme', 'mPlayerColor1', 'mPlayerColor2', 'mBackGroundColor', 'mBorderColor') as $name) self::assertSame(self::getterCases()[$name][1], $setting->{'get' . $name}(), '不正な文字列 ' . $name);
		}
	}

	/// 不正な入力で PHP 警告を発生させないことを確認する。
	public function testFromRequestDoesNotRaiseWarnings(): void
	{
		$warningCount = 0;
		set_error_handler(function () use (&$warningCount) { $warningCount++; return true; });
		try {
			ReversiSetting::fromRequest(array('mMasuCnt' => array(8), 'mTheme' => array('x'), 'mPlayerColor1' => NULL));
			ReversiSetting::fromRequest('bad');
		} finally {
			restore_error_handler();
		}
		self::assertSame(0, $warningCount);
	}
}
