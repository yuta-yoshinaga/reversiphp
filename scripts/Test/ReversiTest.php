<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			ReversiTest.php
///	@brief			リバーシクラスのテスト
////////////////////////////////////////////////////////////////////////////////

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Model/Reversi.php';

////////////////////////////////////////////////////////////////////////////////
///	@class			ReversiTest
///	@brief			リバーシの盤面と状態を確認するテスト
////////////////////////////////////////////////////////////////////////////////
final class ReversiTest extends TestCase
{
	private Reversi $board;

	/// 各テスト用に初期盤を作る。
	protected function setUp(): void
	{
		$this->board = new Reversi(ReversiConst::$DEF_MASU_CNT_MAX_VAL, ReversiConst::$DEF_MASU_CNT_MAX_VAL);
	}

	/// getter と setter の初期値および変更値を返す。
	public static function propertyCases(): array
	{
		return array(
			'mMasuSts' => array('getmMasuSts', 'setmMasuSts', array(20, 20, 1, 2, 2, 1), array('changed')),
			'mMasuStsOld' => array('getmMasuStsOld', 'setmMasuStsOld', array(20, 20, 1, 2, 2, 1), array('changed')),
			'mMasuStsEnaB' => array('getmMasuStsEnaB', 'setmMasuStsEnaB', array(20, 20, 2, 2), array('changed')),
			'mMasuStsCntB' => array('getmMasuStsCntB', 'setmMasuStsCntB', array(20, 20, 1, 1), array('changed')),
			'mMasuStsPassB' => array('getmMasuStsPassB', 'setmMasuStsPassB', array(20, 20, 0), array('changed')),
			'mMasuStsAnzB' => array('getmMasuStsAnzB', 'setmMasuStsAnzB', array(20, 20, 'ReversiAnz'), array('changed')),
			'mMasuPointB' => array('getmMasuPointB', 'setmMasuPointB', array(400, 'ReversiPoint'), array('changed')),
			'mMasuPointCntB' => array('getmMasuPointCntB', 'setmMasuPointCntB', 4, 1),
			'mMasuBetCntB' => array('getmMasuBetCntB', 'setmMasuBetCntB', 2, 1),
			'mMasuStsEnaW' => array('getmMasuStsEnaW', 'setmMasuStsEnaW', array(20, 20, 2, 2), array('changed')),
			'mMasuStsCntW' => array('getmMasuStsCntW', 'setmMasuStsCntW', array(20, 20, 1, 1), array('changed')),
			'mMasuStsPassW' => array('getmMasuStsPassW', 'setmMasuStsPassW', array(20, 20, 0), array('changed')),
			'mMasuStsAnzW' => array('getmMasuStsAnzW', 'setmMasuStsAnzW', array(20, 20, 'ReversiAnz'), array('changed')),
			'mMasuPointW' => array('getmMasuPointW', 'setmMasuPointW', array(400, 'ReversiPoint'), array('changed')),
			'mMasuPointCntW' => array('getmMasuPointCntW', 'setmMasuPointCntW', 4, 1),
			'mMasuBetCntW' => array('getmMasuBetCntW', 'setmMasuBetCntW', 2, 1),
			'mMasuCnt' => array('getmMasuCnt', 'setmMasuCnt', 20, 1),
			'mMasuCntMax' => array('getmMasuCntMax', 'setmMasuCntMax', 20, 1),
			'mMasuHistCur' => array('getmMasuHistCur', 'setmMasuHistCur', 0, 1),
			'mMasuHist' => array('getmMasuHist', 'setmMasuHist', array(400, 'ReversiHistory'), array('changed')),
		);
	}

	/// 初期値がスカラーの getter を返すケースを返す。
	public static function scalarGetterCases(): array
	{
		return array(
			'black point count' => array('getmMasuPointCntB', 4),
			'black stone count' => array('getmMasuBetCntB', 2),
			'white point count' => array('getmMasuPointCntW', 4),
			'white stone count' => array('getmMasuBetCntW', 2),
			'board size' => array('getmMasuCnt', 20),
			'maximum board size' => array('getmMasuCntMax', 20),
			'current history index' => array('getmMasuHistCur', 0),
		);
	}

	/// 盤状態配列の初期値を確認するケースを返す。
	public static function boardGetterCases(): array
	{
		return array(
			'current board' => array('getmMasuSts', array(array(9, 9, 1), array(9, 10, 2), array(10, 9, 2), array(10, 10, 1))),
			'previous board' => array('getmMasuStsOld', array(array(9, 9, 1), array(9, 10, 2), array(10, 9, 2), array(10, 10, 1))),
			'black enabled moves' => array('getmMasuStsEnaB', array(array(8, 10, 2), array(9, 11, 2))),
			'black move counts' => array('getmMasuStsCntB', array(array(8, 10, 1), array(9, 11, 1))),
			'black pass flags' => array('getmMasuStsPassB', array(array(9, 9, 0))),
			'white enabled moves' => array('getmMasuStsEnaW', array(array(8, 9, 2), array(9, 8, 2))),
			'white move counts' => array('getmMasuStsCntW', array(array(8, 9, 1), array(9, 8, 1))),
			'white pass flags' => array('getmMasuStsPassW', array(array(9, 9, 0))),
		);
	}

	/// 解析配列の初期値を確認する getter を返す。
	public static function analysisGetterCases(): array
	{
		return array(
			'black analysis' => array('getmMasuStsAnzB'),
			'white analysis' => array('getmMasuStsAnzW'),
		);
	}

	/// 候補配列と先頭の合法手を確認する getter を返す。
	public static function candidateGetterCases(): array
	{
		return array(
			'black candidates' => array('getmMasuPointB', 8, 10),
			'white candidates' => array('getmMasuPointW', 8, 9),
		);
	}

	/// 履歴配列の初期値を確認する getter を返す。
	public static function historyGetterCases(): array
	{
		return array('history' => array('getmMasuHist'));
	}

	/// 初期盤のスカラー getter が具体的な値を返すことを確認する。
	#[DataProvider('scalarGetterCases')]
	public function testScalarGettersReturnInitialValues(string $getter, int $expected): void
	{
		self::assertSame($expected, $this->board->$getter());
	}

	/// 初期盤と各状態配列の代表値を確認する。
	#[DataProvider('boardGetterCases')]
	public function testBoardArrayGettersReturnInitialValues(string $getter, array $expectedCells): void
	{
		$value = $this->board->$getter();
		self::assertSame(20, count($value));
		self::assertSame(20, count($value[0]));
		foreach ($expectedCells as $cell) self::assertSame($cell[2], $value[$cell[0]][$cell[1]]);
	}

	/// 初期盤の解析配列が ReversiAnz の二次元配列であることを確認する。
	#[DataProvider('analysisGetterCases')]
	public function testAnalysisArrayGettersReturnInitialValues(string $getter): void
	{
		$value = $this->board->$getter();
		self::assertSame(20, count($value));
		self::assertSame(20, count($value[0]));
		self::assertInstanceOf('ReversiAnz', $value[0][0]);
	}

	/// 初期盤の候補配列と先頭候補の座標を確認する。
	#[DataProvider('candidateGetterCases')]
	public function testCandidateArrayGettersReturnInitialValues(string $getter, int $expectedY, int $expectedX): void
	{
		$value = $this->board->$getter();
		self::assertSame(400, count($value));
		self::assertInstanceOf('ReversiPoint', $value[0]);
		self::assertSame($expectedY, $value[0]->gety());
		self::assertSame($expectedX, $value[0]->getx());
	}

	/// 初期盤の履歴配列が履歴要素を持つことを確認する。
	#[DataProvider('historyGetterCases')]
	public function testHistoryArrayGetterReturnsInitialValues(string $getter): void
	{
		$value = $this->board->$getter();
		self::assertSame(400, count($value));
		self::assertInstanceOf('ReversiHistory', $value[0]);
	}

	/// 各 setter が初期値と異なる値を保存することを確認する。
	#[DataProvider('propertyCases')]
	public function testSettersStoreChangedValues(string $getter, string $setter, array|int $expected, mixed $changed): void
	{
		$this->board->$setter($changed);
		self::assertSame($changed, $this->board->$getter());
	}

	/// 初期盤の黒白合法手を座標図どおり返すことを確認する。
	public function testInitialLegalMoves(): void
	{
		$board = $this->boardFromDiagram(array('........', '........', '........', '...BW...', '...WB...', '........', '........', '........'));
		self::assertSame(array('2,4', '3,5', '4,2', '5,3'), $this->legalMoves($board, ReversiConst::$REVERSI_STS_BLACK));
		self::assertSame(array('2,3', '3,2', '4,5', '5,4'), $this->legalMoves($board, ReversiConst::$REVERSI_STS_WHITE));
	}

	/// 黒の初手が石を反転し盤面と白の合法手を更新することを確認する。
	public function testFirstMoveFlipsStoneAndUpdatesBoard(): void
	{
		$board = $this->boardFromDiagram(array('........', '........', '........', '...BW...', '...WB...', '........', '........', '........'));
		self::assertSame(0, $board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 2, 4));
		self::assertSame(array('........', '........', '....B...', '...BB...', '...WB...', '........', '........', '........'), $this->boardToDiagram($board));
		self::assertSame(array('2,3', '2,5', '4,5'), $this->legalMoves($board, ReversiConst::$REVERSI_STS_WHITE));
		self::assertSame(3, $board->getPointCnt(ReversiConst::$REVERSI_STS_WHITE));
		self::assertSame(4, $board->getBetCnt(ReversiConst::$REVERSI_STS_BLACK));
		self::assertSame(1, $board->getBetCnt(ReversiConst::$REVERSI_STS_WHITE));
		self::assertSame(ReversiConst::$REVERSI_STS_NONE, $board->getMasuStsOld(2, 4));
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $board->getMasuStsOld(3, 4));
		self::assertSame(ReversiConst::$REVERSI_STS_BLACK, $board->getMasuSts(3, 4));
	}

	/// 8方向の相手石を一手で反転し無関係な石を保つことを確認する。
	public function testMoveFlipsAllEightDirections(): void
	{
		$directions = array(array(-1, -1), array(-1, 0), array(-1, 1), array(0, -1), array(0, 1), array(1, -1), array(1, 0), array(1, 1));
		foreach ($directions as $direction) {
			$grid = array_fill(0, 8, array_fill(0, 8, '.'));
			$grid[0][7] = 'W';
			for ($i = 1; $i <= 2; $i++) $grid[3 + $direction[0] * $i][3 + $direction[1] * $i] = 'W';
			$grid[3 + $direction[0] * 3][3 + $direction[1] * 3] = 'B';
			$grid[3][3] = '.';
			$rows = array_map('implode', $grid);
			$board = $this->boardFromDiagram($rows);
			self::assertSame(0, $board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 3, 3));
			for ($i = 0; $i <= 2; $i++) $grid[3 + $direction[0] * $i][3 + $direction[1] * $i] = 'B';
			self::assertSame(array_map('implode', $grid), $this->boardToDiagram($board));
		}
	}

	/// 強制配置後に再解析すると白の着手が有効になることを確認する。
	public function testForcedPlacementCanBeReanalysed(): void
	{
		$board = $this->boardFromDiagram($this->emptyDiagram());
		$board->setMasuStsForcibly(ReversiConst::$REVERSI_STS_BLACK, 1, 1);
		$board->setMasuStsForcibly(ReversiConst::$REVERSI_STS_WHITE, 1, 2);
		self::assertSame(0, $board->getMasuStsEna(ReversiConst::$REVERSI_STS_WHITE, 1, 0));
		self::assertSame(-1, $board->setMasuSts(ReversiConst::$REVERSI_STS_WHITE, 1, 0));
		$board->AnalysisReversi(0, 0);
		$board->AnalysisReversi(0, 0);
		self::assertSame(0, $board->setMasuSts(ReversiConst::$REVERSI_STS_WHITE, 1, 0));
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $board->getMasuSts(1, 1));
	}

	/// 二手の色と座標が履歴に記録され反転することを確認する。
	public function testHistoryRecordsTwoMoves(): void
	{
		$board = $this->boardFromDiagram(array('........', '........', '........', '...BW...', '...WB...', '........', '........', '........'));
		$board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 2, 4);
		$board->setMasuSts(ReversiConst::$REVERSI_STS_WHITE, 2, 3);
		$first = $board->getHistory(0);
		$second = $board->getHistory(1);
		self::assertSame(2, $board->getHistoryCnt());
		self::assertSame(ReversiConst::$REVERSI_STS_BLACK, $first->getColor());
		self::assertSame(2, $first->getPoint()->gety());
		self::assertSame(4, $first->getPoint()->getx());
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $second->getColor());
		self::assertSame(2, $second->getPoint()->gety());
		self::assertSame(3, $second->getPoint()->getx());
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $board->getMasuSts(3, 3));
	}

	/// 片側だけに合法手がある盤を終局扱いせず相手をパスにすることを確認する。
	public function testOneColorWithoutMovesIsPassed(): void
	{
		$blackOnly = $this->boardFromDiagram(array('.WBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB', 'BBBBBBBB'));
		self::assertSame(0, $blackOnly->getGameEndSts());
		self::assertSame(0, $blackOnly->getColorEna(ReversiConst::$REVERSI_STS_BLACK));
		self::assertSame(-1, $blackOnly->getColorEna(ReversiConst::$REVERSI_STS_WHITE));
		$whiteOnly = $this->boardFromDiagram(array('.BWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW', 'WWWWWWWW'));
		self::assertSame(0, $whiteOnly->getGameEndSts());
		self::assertSame(-1, $whiteOnly->getColorEna(ReversiConst::$REVERSI_STS_BLACK));
		self::assertSame(0, $whiteOnly->getColorEna(ReversiConst::$REVERSI_STS_WHITE));
	}

	/// パス解析だけが相手をパスさせる着手を示すことを確認する。
	public function testPassAnalysisMarksPassingMove(): void
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$board = $this->boardFromDiagram(array('.WB.....', '........', '........', '........', '........', '........', '........', '........'));
		self::assertSame(1, $board->getPassEna($black, 0, 0));
		$board->AnalysisReversi(1, 0);
		self::assertSame(3, $board->getMasuStsEna($black, 0, 0));
		$board->AnalysisReversi(0, 0);
		self::assertSame(2, $board->getMasuStsEna($black, 0, 0));
		$board = $this->boardFromDiagram(array('.BW.....', '........', '........', '........', '........', '........', '........', '........'));
		self::assertSame(1, $board->getPassEna($white, 0, 0));
		$board->AnalysisReversi(0, 1);
		self::assertSame(3, $board->getMasuStsEna($white, 0, 0));
		$board->AnalysisReversi(0, 0);
		self::assertSame(2, $board->getMasuStsEna($white, 0, 0));
	}

	/// 初期盤の通常手では相手がパスしないことを確認する。
	public function testInitialMoveDoesNotCausePass(): void
	{
		$board = $this->boardFromDiagram(array('........', '........', '........', '...BW...', '...WB...', '........', '........', '........'));
		self::assertSame(0, $board->getPassEna(ReversiConst::$REVERSI_STS_BLACK, 2, 4));
	}

	/// 角隣の危険手を黒白で評価し解析が盤面を変更しないことを確認する。
	public function testCornerAdjacentMoveIsRiskyWithoutChangingBoard(): void
	{
		$cases = array(
			array(ReversiConst::$REVERSI_STS_BLACK, array('..W.....', '.W......', '.B......', '........', '........', '........', '........', '........')),
			array(ReversiConst::$REVERSI_STS_WHITE, array('..B.....', '.B......', '.W......', '........', '........', '........', '........', '........')),
		);
		foreach ($cases as $case) {
			$board = $this->boardFromDiagram($case[1]);
			self::assertGreaterThanOrEqual(100000, $board->getPointAnz($case[0], 0, 1)->getBadPoint());
			self::assertSame($case[1], $this->boardToDiagram($board));
		}
	}

	/// 盤サイズ・色・位置・並び・鏡像の144組で角隣の安全判定を確認する。
	public function testCheckEdgeCases(): void
	{
		$black = ReversiConst::$REVERSI_STS_BLACK;
		$white = ReversiConst::$REVERSI_STS_WHITE;
		$none = ReversiConst::$REVERSI_STS_NONE;
		$edgeSquares = array(array(0, 1), array(1, 0), array(1, 1));
		$mirrors = array(array(0, 0), array(1, 0), array(0, 1), array(1, 1));
		$patterns = array(array('far-own', 1), array('far-opponent', 0), array('far-empty', 1));
		foreach (array(6, 8) as $size) {
			foreach (array($black, $white) as $color) {
				$opponent = $color === $black ? $white : $black;
				foreach ($edgeSquares as $edge) {
					$dy = $edge[0] === 0 ? 0 : 1;
					$dx = $edge[1] === 0 ? 0 : 1;
					foreach ($patterns as $pattern) {
						foreach ($mirrors as $mirror) {
							$board = new Reversi($size, 20);
							$board->reset();
							for ($step = 0; $step < $size - 1; $step++) {
								$lineY = $edge[0] + ($dy * $step);
								$lineX = $edge[1] + ($dx * $step);
								$stone = $color;
								if ($step === $size - 2 && $pattern[0] === 'far-opponent') $stone = $opponent;
								if ($step === $size - 2 && $pattern[0] === 'far-empty') $stone = $none;
								$mirrorY = $mirror[1] ? $size - 1 - $lineY : $lineY;
								$mirrorX = $mirror[0] ? $size - 1 - $lineX : $lineX;
								$board->setMasuStsForcibly($stone, $mirrorY, $mirrorX);
							}
							$checkY = $mirror[1] ? $size - 1 - $edge[0] : $edge[0];
							$checkX = $mirror[0] ? $size - 1 - $edge[1] : $edge[1];
							$name = 'checkEdge '.$size.' '.$pattern[0].' '.$checkY.','.$checkX.' '.$color;
							self::assertSame($pattern[1], $board->checkEdge($color, $checkY, $checkX), $name);
						}
					}
				}
			}
		}
	}

	/// 違法手が盤面と履歴を変更しないことを確認する。
	public function testIllegalMovesDoNotChangeBoardOrHistory(): void
	{
		$board = $this->boardFromDiagram(array('........', '........', '........', '...BW...', '...WB...', '........', '........', '........'));
		$before = $this->boardToDiagram($board);
		self::assertSame(-1, $board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 3, 3));
		self::assertSame(-1, $board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 0, 0));
		self::assertSame(0, $board->getHistoryCnt());
		self::assertSame($before, $this->boardToDiagram($board));
	}

	/// 盤端まで続く相手石は挟めず他方向だけ反転することを確認する。
	public function testBoardEdgeDoesNotCloseFlipLine(): void
	{
		$board = $this->boardFromDiagram(array('........', '...B....', '...W....', '....WWWW', '........', '........', '........', '........'));
		$board->setMasuSts(ReversiConst::$REVERSI_STS_BLACK, 3, 3);
		self::assertSame(array('........', '...B....', '...B....', '...BWWWW', '........', '........', '........', '........'), $this->boardToDiagram($board));
	}

	/// 両者に合法手がなければ終局し初期盤は継続することを確認する。
	public function testGameEndStatus(): void
	{
		$ended = $this->boardFromDiagram(array_fill(0, 8, 'BBBBBBBB'));
		self::assertSame(1, $ended->getGameEndSts());
		self::assertSame(0, $this->board->getGameEndSts());
	}

	/// 盤サイズ変更で中央を再配置し上限超過を拒否することを確認する。
	public function testBoardSizeCanChangeWithinMaximum(): void
	{
		self::assertSame(0, $this->board->setMasuCnt(6));
		self::assertSame(6, $this->board->getmMasuCnt());
		self::assertSame(ReversiConst::$REVERSI_STS_BLACK, $this->board->getMasuSts(2, 2));
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $this->board->getMasuSts(2, 3));
		self::assertSame(ReversiConst::$REVERSI_STS_WHITE, $this->board->getMasuSts(3, 2));
		self::assertSame(ReversiConst::$REVERSI_STS_BLACK, $this->board->getMasuSts(3, 3));
		self::assertSame(-1, $this->board->setMasuCnt(21));
		self::assertSame(6, $this->board->getmMasuCnt());
	}

	/// 指定図の全64マスで辺分類を照合する。
	public function testAllEdgeCategories(): void
	{
		$board = new Reversi(8, 20);
		$board->reset();
		$maps = array('01233210', '11....11', '2.2..2.2', '3......3', '3......3', '2.2..2.2', '11....11', '01233210');
		for ($y = 0; $y < 8; $y++) {
			for ($x = 0; $x < 8; $x++) {
				$category = $maps[$y][$x] === '.' ? -1 : (int)$maps[$y][$x];
				self::assertSame($category === 0 ? 0 : -1, $board->getEdgeSideZero($y, $x), "$y,$x side zero");
				self::assertSame($category === 1 ? 0 : -1, $board->getEdgeSideOne($y, $x), "$y,$x side one");
				self::assertSame($category === 2 ? 0 : -1, $board->getEdgeSideTwo($y, $x), "$y,$x side two");
				self::assertSame($category === 3 ? 0 : -1, $board->getEdgeSideThree($y, $x), "$y,$x side three");
			}
		}
	}

	/// 負の座標で盤状態と着手情報を読めないことを確認する。
	public function testNegativeCoordinatesAreOutOfRange(): void
	{
		self::assertSame(-1, $this->board->getMasuSts(-1, 0));
		self::assertSame(-1, $this->board->getMasuSts(0, -1));
		self::assertSame(-1, $this->board->getMasuStsCnt(ReversiConst::$REVERSI_STS_BLACK, -1, 0));
		self::assertSame(-1, $this->board->getMasuStsCnt(ReversiConst::$REVERSI_STS_WHITE, 0, -1));
	}

	/// 盤外の参照が規定値を返し警告を出さないことを確認する。
	public function testCoordinatesBeyondBoardAreSafe(): void
	{
		$expected = array(-1, -1, -1, -1, 0, 0, -1, -1, 0, 0, null, null, null, null);
		foreach (array(8, 20) as $size) {
			$board = new Reversi($size, 20);
			$board->reset();
			$actual = array(
				$board->getMasuSts($size, 0), $board->getMasuSts(0, $size),
				$board->getMasuStsOld($size, 0), $board->getMasuStsOld(0, $size),
				$board->getMasuStsEna(ReversiConst::$REVERSI_STS_BLACK, $size, 0), $board->getMasuStsEna(ReversiConst::$REVERSI_STS_BLACK, 0, $size),
				$board->getMasuStsCnt(ReversiConst::$REVERSI_STS_BLACK, $size, 0), $board->getMasuStsCnt(ReversiConst::$REVERSI_STS_BLACK, 0, $size),
				$board->getPassEna(ReversiConst::$REVERSI_STS_BLACK, $size, 0), $board->getPassEna(ReversiConst::$REVERSI_STS_BLACK, 0, $size),
				$board->getPointAnz(ReversiConst::$REVERSI_STS_BLACK, $size, 0), $board->getPointAnz(ReversiConst::$REVERSI_STS_BLACK, 0, $size),
				$board->getPoint(ReversiConst::$REVERSI_STS_BLACK, $size * $size), $board->getHistory($size * $size)
			);
			self::assertSame($expected, $actual, "$size マス盤の範囲外参照");
		}
	}

	/// 有効な右下角と最後の point・履歴番号を読み取れることを確認する。
	public function testLastBoardPositionsAreReadable(): void
	{
		$board = new Reversi(8, 20);
		$board->reset();
		$board->setMasuStsForcibly(ReversiConst::$REVERSI_STS_BLACK, 7, 7);
		self::assertSame(ReversiConst::$REVERSI_STS_BLACK, $board->getMasuSts(7, 7));
		self::assertInstanceOf('ReversiPoint', $board->getPoint(ReversiConst::$REVERSI_STS_BLACK, 63));
		self::assertInstanceOf('ReversiHistory', $board->getHistory(63));
	}

	/// 図から解析済みの8x8盤面を作る。
	private function boardFromDiagram(array $rows): Reversi
	{
		$board = new Reversi(8, 20);
		$values = array('.' => ReversiConst::$REVERSI_STS_NONE, 'B' => ReversiConst::$REVERSI_STS_BLACK, 'W' => ReversiConst::$REVERSI_STS_WHITE);
		for ($y = 0; $y < 8; $y++) {
			for ($x = 0; $x < 8; $x++) $board->setMasuStsForcibly($values[$rows[$y][$x]], $y, $x);
		}
		$board->AnalysisReversi(0, 0);
		$board->AnalysisReversi(0, 0);
		return $board;
	}

	/// 空の8x8盤面図を返す。
	private function emptyDiagram(): array
	{
		return array_fill(0, 8, '........');
	}

	/// 盤面を8x8の文字列図に変換する。
	private function boardToDiagram(Reversi $board): array
	{
		$values = array(ReversiConst::$REVERSI_STS_NONE => '.', ReversiConst::$REVERSI_STS_BLACK => 'B', ReversiConst::$REVERSI_STS_WHITE => 'W');
		$rows = array();
		for ($y = 0; $y < 8; $y++) {
			$row = '';
			for ($x = 0; $x < 8; $x++) $row .= $values[$board->getMasuSts($y, $x)];
			$rows[] = $row;
		}
		return $rows;
	}

	/// 指定色の合法手を座標文字列の昇順で返す。
	private function legalMoves(Reversi $board, int $color): array
	{
		$moves = array();
		for ($y = 0; $y < $board->getmMasuCnt(); $y++) {
			for ($x = 0; $x < $board->getmMasuCnt(); $x++) {
				if ($board->getMasuStsEna($color, $y, $x) !== 0) $moves[] = "$y,$x";
			}
		}
		sort($moves);
		return $moves;
	}
}
