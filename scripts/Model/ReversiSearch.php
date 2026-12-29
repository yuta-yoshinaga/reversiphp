<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiSearch.php
///	@brief			リバーシ先読み探索クラス実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2026.12.27
///
////////////////////////////////////////////////////////////////////////////////

require_once("ReversiConst.php");

////////////////////////////////////////////////////////////////////////////////
///	@class		ReversiSearch
///	@brief		リバーシ先読み探索クラス
///
////////////////////////////////////////////////////////////////////////////////
class ReversiSearch
{
	/// @brief 探索で最小値として使う評価値
	private const NEGATIVE_INFINITY = -1073741824;
	/// @brief 終局時の石数差に掛ける評価値
	private const STONE_SCORE = 100000;
	/// @brief 合法手数差に掛ける評価係数
	private const MOBILITY_WEIGHT = 6;
	/// @brief 辺のマスの評価値（角が埋まったあとは、その隣のマスにも使う）
	private const CORNER_ADJACENT_VALUE = 8;

	/// @brief 探索盤面を保持する配列
	private $_board;
	/// @brief 盤面の一辺のマス数
	private $_size;
	/// @brief 評価順に並べた盤上マス情報
	private $_squares;
	/// @brief 探索中に反転した石の位置履歴
	private $_flipped;
	/// @brief 調べるマス数の上限
	private $_budget;
	/// @brief これまでに調べたマス数
	private $_spent;
	/// @brief 探索予算を使い切ったかどうか
	private $_exhausted;
	/// @brief 探索する深さの上限
	private $_maxDepth;
	/// @brief 隣接マスを示す八方向の添字差
	private $_directions;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			コンストラクタ
	///	@fn				__construct($board, $size, $budget, $maxDepth = 0)
	///	@param[in]		$board			盤面配列
	///	@param[in]		$size			盤の大きさ
	///	@param[in]		$budget			探索予算
	///	@param[in]		$maxDepth		探索深さ上限 (0 で終局まで)
	///
	////////////////////////////////////////////////////////////////////////////////
	public function __construct($board, $size, $budget, $maxDepth = 0)
	{
		$this->_size = $size;
		$this->_budget = $budget;
		$this->_spent = 0;
		$this->_exhausted = false;
		$this->_maxDepth = $maxDepth;
		$width = $size + 2;
		$this->_directions = array(-$width - 1, -$width, -$width + 1, -1, 1, $width - 1, $width, $width + 1);
		$this->_board = array_fill(0, $width * $width, -1);
		$this->_squares = array();
		$this->_flipped = array();
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				$at = ($y + 1) * $width + $x + 1;
				$this->_board[$at] = $board[$y][$x];
				$dy = min($y, $size - 1 - $y);
				$dx = min($x, $size - 1 - $x);
				$near = min($dy, $dx);
				$far = max($dy, $dx);
				$value = 1;
				$corner = -1;
				if ($far == 0) {
					$value = 100;
				} elseif ($far == 1) {
					$value = ($near == 1) ? -50 : -25;
					$cy = ($y > $dy) ? $size - 1 : 0;
					$cx = ($x > $dx) ? $size - 1 : 0;
					$corner = ($cy + 1) * $width + $cx + 1;
				} elseif ($near == 0) {
					$value = self::CORNER_ADJACENT_VALUE;
				} elseif ($near == 1) {
					$value = -2;
				}
				$this->_squares[] = array('at' => $at, 'value' => $value, 'corner' => $corner);
			}
		}
		usort($this->_squares, function($a, $b) {
			return $b['value'] - $a['value'];
		});
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			盤面を取得
	///	@fn				board()
	///	@return			二次元配列の盤面
	///
	////////////////////////////////////////////////////////////////////////////////
	public function board()
	{
		$result = array();
		$width = $this->_size + 2;
		for ($y = 0; $y < $this->_size; $y++) {
			$row = array();
			for ($x = 0; $x < $this->_size; $x++) {
				$row[] = $this->_board[($y + 1) * $width + $x + 1];
			}
			$result[] = $row;
		}
		return $result;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			探索予算の消費量を取得
	///	@fn				getSpent()
	///	@return			消費した予算数
	///
	////////////////////////////////////////////////////////////////////////////////
	public function getSpent()
	{
		return $this->_spent;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			合法手一覧を取得
	///	@fn				legalMoves($color)
	///	@param[in]		$color			石色
	///	@return			合法手の [y, x] 配列一覧
	///
	////////////////////////////////////////////////////////////////////////////////
	public function legalMoves($color)
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		$result = array();
		foreach ($this->_squares as $square) {
			if ($this->_board[$square['at']] == $none && $this->legal($square['at'], $color)) {
				$index = $square['at'];
				$width = $this->_size + 2;
				$result[] = array(intdiv($index, $width) - 1, $index % $width - 1);
			}
		}
		usort($result, function($a, $b) {
			return ($a[0] == $b[0]) ? $a[1] - $b[1] : $a[0] - $b[0];
		});
		return $result;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			指定位置に着手
	///	@fn				playMove($y, $x, $color)
	///	@param[in]		$y				行座標
	///	@param[in]		$x				列座標
	///	@param[in]		$color			石色
	///	@return			着手できたら true、それ以外は false
	///
	////////////////////////////////////////////////////////////////////////////////
	public function playMove($y, $x, $color)
	{
		$width = $this->_size + 2;
		return $this->play(($y + 1) * $width + $x + 1, $color);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			最善手の添字一覧を取得
	///	@fn				best($moves, $color)
	///	@param[in]		$moves			候補手一覧
	///	@param[in]		$color			石色
	///	@return			最善手の添字配列
	///
	////////////////////////////////////////////////////////////////////////////////
	public function best($moves, $color)
	{
		if (count($moves) == 0) {
			return array();
		}
		$order = array_keys($moves);
		$best = array();
		$empty = 0;
		foreach ($this->_squares as $square) {
			if ($this->_board[$square['at']] == ReversiConst::$REVERSI_STS_NONE) {
				$empty++;
			}
		}
		$limit = ($this->_maxDepth > 0) ? min($empty, $this->_maxDepth) : $empty;
		for ($depth = 0; $depth < $limit; $depth++) {
			$equal = array();
			$value = self::NEGATIVE_INFINITY;
			foreach ($order as $i) {
				$mark = count($this->_flipped);
				$this->play($this->at($moves[$i][0], $moves[$i][1]), $color);
				$v = -$this->search($this->opponent($color), $depth, self::NEGATIVE_INFINITY, -($value - 1));
				$this->undo($this->at($moves[$i][0], $moves[$i][1]), $color, $mark);
				if ($this->_exhausted && $depth > 0) {
					return $best;
				}
				if ($v > $value) {
					$value = $v;
					$equal = array();
				}
				if ($v == $value) {
					$equal[] = $i;
				}
			}
			$best = $equal;
			$order = array_merge($best, array_values(array_diff($order, $best)));
			if ($this->_exhausted) {
				break;
			}
		}
		return $best;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			座標を盤面添字に変換
	///	@fn				at($y, $x)
	///	@param[in]		$y				行座標
	///	@param[in]		$x				列座標
	///	@return			番兵付き盤面の添字
	///
	////////////////////////////////////////////////////////////////////////////////
	private function at($y, $x)
	{
		return ($y + 1) * ($this->_size + 2) + $x + 1;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			相手色を取得
	///	@fn				opponent($color)
	///	@param[in]		$color			石色
	///	@return			相手の石色
	///
	////////////////////////////////////////////////////////////////////////////////
	private function opponent($color)
	{
		if ($color == ReversiConst::$REVERSI_STS_BLACK) {
			return ReversiConst::$REVERSI_STS_WHITE;
		}
		return ReversiConst::$REVERSI_STS_BLACK;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			先読み探索
	///	@fn				search($color, $depth, $alpha, $beta)
	///	@param[in]		$color			手番の石色
	///	@param[in]		$depth			残り深さ
	///	@param[in]		$alpha			下限値
	///	@param[in]		$beta			上限値
	///	@return			手番から見た評価値
	///
	////////////////////////////////////////////////////////////////////////////////
	private function search($color, $depth, $alpha, $beta)
	{
		if ($depth == 0) {
			return $this->estimate($color);
		}
		$this->spend();
		if ($this->_exhausted) {
			return 0;
		}
		$value = self::NEGATIVE_INFINITY;
		$moved = false;
		$none = ReversiConst::$REVERSI_STS_NONE;
		foreach ($this->_squares as $square) {
			$mark = count($this->_flipped);
			if ($this->_board[$square['at']] != $none || !$this->play($square['at'], $color)) {
				continue;
			}
			$moved = true;
			$value = max($value, -$this->search($this->opponent($color), $depth - 1, -$beta, -$alpha));
			$this->undo($square['at'], $color, $mark);
			if ($this->_exhausted) {
				return 0;
			}
			$alpha = max($alpha, $value);
			if ($alpha >= $beta) {
				break;
			}
		}
		if ($moved) {
			return $value;
		}
		if ($this->canMove($this->opponent($color))) {
			return -$this->search($this->opponent($color), $depth, -$beta, -$alpha);
		}
		return $this->stones($color) * self::STONE_SCORE;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			探索予算を消費
	///	@fn				spend()
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function spend()
	{
		$this->_spent += count($this->_squares);
		if ($this->_spent > $this->_budget) {
			$this->_exhausted = true;
		}
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			盤面を評価
	///	@fn				estimate($color)
	///	@param[in]		$color			手番の石色
	///	@return			手番から見た評価値
	///
	////////////////////////////////////////////////////////////////////////////////
	private function estimate($color)
	{
		$this->spend();
		$value = 0;
		$own = 0;
		$other = 0;
		$none = ReversiConst::$REVERSI_STS_NONE;
		$opponent = $this->opponent($color);
		foreach ($this->_squares as $square) {
			$stone = $this->_board[$square['at']];
			if ($stone == $none) {
				if ($this->legal($square['at'], $color)) {
					$own++;
				}
				if ($this->legal($square['at'], $opponent)) {
					$other++;
				}
			} elseif ($stone == $color) {
				$value += $this->squareValue($square);
			} else {
				$value -= $this->squareValue($square);
			}
		}
		if ($own == 0 && $other == 0) {
			return $this->stones($color) * self::STONE_SCORE;
		}
		return $value + self::MOBILITY_WEIGHT * ($own - $other);
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			マスの評価値を取得
	///	@fn				squareValue($square)
	///	@param[in]		$square			マス情報
	///	@return			マスの評価値
	///
	////////////////////////////////////////////////////////////////////////////////
	private function squareValue($square)
	{
		if ($square['corner'] >= 0 && $this->_board[$square['corner']] != ReversiConst::$REVERSI_STS_NONE) {
			return self::CORNER_ADJACENT_VALUE;
		}
		return $square['value'];
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			石数差を取得
	///	@fn				stones($color)
	///	@param[in]		$color			手番の石色
	///	@return			手番から見た石数差
	///
	////////////////////////////////////////////////////////////////////////////////
	private function stones($color)
	{
		$difference = 0;
		foreach ($this->_squares as $square) {
			$stone = $this->_board[$square['at']];
			if ($stone == ReversiConst::$REVERSI_STS_NONE) {
				continue;
			}
			$difference += ($stone == $color) ? 1 : -1;
		}
		return $difference;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			合法手の有無を取得
	///	@fn				canMove($color)
	///	@param[in]		$color			石色
	///	@return			合法手があれば true、なければ false
	///
	////////////////////////////////////////////////////////////////////////////////
	private function canMove($color)
	{
		$none = ReversiConst::$REVERSI_STS_NONE;
		foreach ($this->_squares as $square) {
			if ($this->_board[$square['at']] == $none && $this->legal($square['at'], $color)) {
				return true;
			}
		}
		return false;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			指定位置が合法か判定
	///	@fn				legal($at, $color)
	///	@param[in]		$at				番兵付き盤面の添字
	///	@param[in]		$color			石色
	///	@return			合法なら true、そうでなければ false
	///
	////////////////////////////////////////////////////////////////////////////////
	private function legal($at, $color)
	{
		$other = $this->opponent($color);
		$board = $this->_board;
		foreach ($this->_directions as $step) {
			$i = $at + $step;
			if ($board[$i] != $other) {
				continue;
			}
			while ($board[$i] == $other) {
				$i += $step;
			}
			if ($board[$i] == $color) {
				return true;
			}
		}
		return false;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			指定位置に着手
	///	@fn				play($at, $color)
	///	@param[in]		$at				番兵付き盤面の添字
	///	@param[in]		$color			石色
	///	@return			着手できたら true、それ以外は false
	///
	////////////////////////////////////////////////////////////////////////////////
	private function play($at, $color)
	{
		$other = $this->opponent($color);
		$mark = count($this->_flipped);
		$board =& $this->_board;
		if ($board[$at] != ReversiConst::$REVERSI_STS_NONE) {
			return false;
		}
		foreach ($this->_directions as $step) {
			$i = $at + $step;
			while ($board[$i] == $other) {
				$i += $step;
			}
			if ($board[$i] != $color) {
				continue;
			}
			for ($i -= $step; $i != $at; $i -= $step) {
				$board[$i] = $color;
				$this->_flipped[] = $i;
			}
		}
		if (count($this->_flipped) == $mark) {
			return false;
		}
		$board[$at] = $color;
		return true;
	}

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			着手を取り消す
	///	@fn				undo($at, $color, $mark)
	///	@param[in]		$at				番兵付き盤面の添字
	///	@param[in]		$color			着手した石色
	///	@param[in]		$mark			反転履歴の復元位置
	///	@return			ありません
	///
	////////////////////////////////////////////////////////////////////////////////
	private function undo($at, $color, $mark)
	{
		$board =& $this->_board;
		$other = $this->opponent($color);
		for ($i = $mark; $i < count($this->_flipped); $i++) {
			$board[$this->_flipped[$i]] = $other;
		}
		while (count($this->_flipped) > $mark) {
			array_pop($this->_flipped);
		}
		$board[$at] = ReversiConst::$REVERSI_STS_NONE;
	}
}

?>
