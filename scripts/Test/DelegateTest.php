<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			DelegateTest.php
///	@brief			デリゲートのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/Delegate.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			DelegateTest
///	@brief			デリゲートの登録・呼び出し・削除を確認する
////////////////////////////////////////////////////////////////////////////////
final class DelegateTest extends TestCase
{
	private Delegate $delegate;

	/// 各テスト用に新しいデリゲートを作る。
	protected function setUp(): void
	{
		$this->delegate = new Delegate();
	}

	/// 登録順に呼び出し、最後の戻り値を返し、削除した関数を呼ばないことを確認する。
	public function testAddInvokeAndRemove(): void
	{
		$seen = array();
		$one = function($value) use (&$seen) {
			$seen[] = "a" . $value;
			return "first";
		};
		$two = function($value) use (&$seen) {
			$seen[] = "b" . $value;
			return "last";
		};
		$this->delegate->add($one)->add($two);
		$returned = ($this->delegate)("!");
		self::assertSame("last", $returned);
		self::assertSame(array("a!", "b!"), $seen);
		$this->delegate->remove($one);
		($this->delegate)("?");
		self::assertSame(array("a!", "b!", "b?"), $seen);
	}
}
