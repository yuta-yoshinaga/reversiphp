<?php

////////////////////////////////////////////////////////////////////////////////
///	@file			TestLayers.php
///	@brief			依存の向きのテスト実装ファイル
///	@author			Yuta Yoshinaga
///	@date			2026.12.28
///
/// Copyright (c) 2026 Yuta Yoshinaga.
///
/// This software is released under the MIT License. See LICENSE.
///
////////////////////////////////////////////////////////////////////////////////

////////////////////////////////////////////////////////////////////////////////
///	@class		TestLayers
///	@brief		ルールと対局の操作が HTTP やセッションに触れないことを確かめる
///
////////////////////////////////////////////////////////////////////////////////
class TestLayers
{
	private const SUPERGLOBALS = array('$_SESSION', '$_POST', '$_GET', '$_REQUEST', '$_COOKIE', '$_SERVER', '$_FILES', '$_ENV', '$GLOBALS');
	private const HTTP_FUNCTIONS = array('header', 'http_response_code', 'setcookie', 'setrawcookie');

	/// Controller の各ファイルが読み込んでよいファイル。ここに無いファイルは違反になる。
	private const CONTROLLER_REQUIRES = array(
		'index.php' => array('RequestOrigin.php', 'ReversiSession.php', 'ReversiWebController.php'),
		'RequestOrigin.php' => array(),
		'ReversiSession.php' => array('../Model/ReversiPlay.php', 'GameCookie.php'),
		'GameCookie.php' => array('../Model/ReversiPlay.php'),
		'ReversiWebController.php' => array('../Model/ReversiSetting.php', '../Model/ReversiPlay.php', 'ReversiInteractor.php', 'ReversiJsonPresenter.php'),
		'ReversiJsonPresenter.php' => array('ReversiOutput.php'),
		'ReversiInteractor.php' => array('../Model/ReversiPlay.php', 'ReversiOutput.php'),
		'ReversiOutput.php' => array(),
	);

	/// 名前を出してはいけないクラス。読み込まずに使っても検出する。
	private const FORBIDDEN_NAMES = array(
		'Model' => array('ReversiOutput', 'ReversiInteractor', 'ReversiJsonPresenter', 'ReversiSession', 'ReversiWebController'),
		'ReversiOutput.php' => array('ReversiInteractor', 'ReversiJsonPresenter', 'ReversiSession', 'ReversiWebController'),
		'ReversiInteractor.php' => array('ReversiJsonPresenter', 'ReversiSession', 'ReversiWebController'),
		'ReversiJsonPresenter.php' => array('ReversiInteractor', 'ReversiSession', 'ReversiWebController'),
		'ReversiWebController.php' => array('ReversiSession', 'GameCookie'),
		'GameCookie.php' => array('ReversiSession', 'ReversiWebController', 'ReversiInteractor', 'ReversiJsonPresenter', 'ReversiOutput'),
		'RequestOrigin.php' => array('ReversiSession', 'ReversiWebController', 'ReversiInteractor', 'ReversiJsonPresenter', 'ReversiOutput'),
	);

	private $_allCnt = 0;
	private $_curCnt = 0;

	////////////////////////////////////////////////////////////////////////////////
	///	@brief			テスト実行
	///	@fn				test_run()
	///	@return			ありません
	///	@author			Yuta Yoshinaga
	///	@date			2026.12.28
	///
	////////////////////////////////////////////////////////////////////////////////
	public function test_run()
	{
		$this->_allCnt = 0;
		$this->_curCnt = 0;
		echo "[TestLayers] Start\n";
		$this->testRules();
		$this->testSources();
		echo "**************************\n";
		$result = ($this->_allCnt === $this->_curCnt) ? "SUCCESS" : "FAILUR";
		echo "[TestLayers] End $this->_curCnt / $this->_allCnt $result\n\n";
	}

	/// 検査そのものが違反を見つけることを確かめる。
	private function testRules()
	{
		$samples = array(
			'superglobal' => array('$x = $_POST["a"];', '$_POST'),
			'superglobal in a string' => array('$x = "a {$_GET["b"]}";', '$_GET'),
			'global statement' => array('function f() { global $x; }', 'global'),
			'echo' => array('echo 1;', 'echo'),
			'print' => array('print 1;', 'print'),
			'exit' => array('exit;', 'exit'),
			'text outside PHP' => array('?>text', 'inline text'),
			'header call' => array('header("A: b");', 'header()'),
			'header call in upper case' => array('HEADER ("A: b");', 'header()'),
			'session call' => array('session_start();', 'session_start()'),
		);
		foreach ($samples as $name => $sample) {
			$this->check("finds $name", array($sample[1]), $this->findOutsideAccess("<?php " . $sample[0]));
		}
		$clean = "<?php // \$_POST echo header()\n\$x = 'echo header() \$_SESSION'; \$y->header(1); \$header = 2;\n?>\n";
		$this->check('ignores comments, strings and methods', array(), $this->findOutsideAccess($clean));

		$this->check('finds require', array('../a.php', 'b.php'), $this->findRequires('<?php require_once("../a.php"); include "b.php"; // require "c.php"'));
		$this->check('finds a computed require', array('(computed)'), $this->findRequires('<?php require_once(__DIR__ . "/a.php");'));
		$this->check('finds a class name', array('ReversiSession'), $this->findNames('<?php $x = new ReversiSession(); // ReversiOutput', array('ReversiSession', 'ReversiOutput')));
	}

	/// 実際のファイルを検査する。
	private function testSources()
	{
		$models = $this->readSources('../Model/');
		$controllers = $this->readSources('../Controller/');
		$this->check('reads the game rules', true, isset($models['Reversi.php'], $models['ReversiPlay.php']));
		$this->check('knows every controller file', $this->sorted(array_keys(self::CONTROLLER_REQUIRES)), $this->sorted(array_keys($controllers)));

		foreach ($models as $file => $source) {
			$outside = array_values(array_diff($this->findRequires($source), array_keys($models)));
			$this->check("Model/$file reads only other models", array(), $outside);
			$this->check("Model/$file has no outside access", array(), $this->findOutsideAccess($source));
			$this->check("Model/$file does not know the controller", array(), $this->findNames($source, self::FORBIDDEN_NAMES['Model']));
		}
		foreach ($controllers as $file => $source) {
			$allowed = isset(self::CONTROLLER_REQUIRES[$file]) ? self::CONTROLLER_REQUIRES[$file] : array();
			$this->check("Controller/$file reads the expected files", $this->sorted($allowed), $this->sorted($this->findRequires($source)));
			if (isset(self::FORBIDDEN_NAMES[$file])) {
				$this->check("Controller/$file does not know the outer classes", array(), $this->findNames($source, self::FORBIDDEN_NAMES[$file]));
			}
			if ($file === 'index.php') {
				$expected = array('$_POST', '$_SERVER', 'echo', 'exit', 'header()', 'http_response_code()');
			} else if ($file === 'ReversiSession.php') {
				$expected = array('$_COOKIE', '$_SERVER', '$_SESSION', 'session_get_cookie_params()', 'session_set_cookie_params()', 'session_start()', 'session_write_close()', 'setcookie()');
			} else {
				$expected = array();
			}
			$this->check("Controller/$file has only the expected outside access", $expected, $this->findOutsideAccess($source));
		}
	}

	/// HTTP、セッション、出力に触れている箇所を、重複なしの名前順で返す。
	private function findOutsideAccess($source)
	{
		$found = array();
		$tokens = $this->codeTokens($source);
		foreach ($tokens as $i => $token) {
			list($id, $text) = $token;
			if ($id === T_VARIABLE && in_array($text, self::SUPERGLOBALS, true)) {
				$found[] = $text;
			} else if ($id === T_INLINE_HTML && trim($text) !== '') {
				$found[] = 'inline text';
			} else if (in_array($id, array(T_ECHO, T_OPEN_TAG_WITH_ECHO), true)) {
				$found[] = 'echo';
			} else if ($id === T_PRINT) {
				$found[] = 'print';
			} else if ($id === T_EXIT) {
				$found[] = 'exit';
			} else if ($id === T_GLOBAL) {
				$found[] = 'global';
			} else if ($this->isFunctionCall($tokens, $i)) {
				$name = strtolower(ltrim($text, '\\'));
				if (in_array($name, self::HTTP_FUNCTIONS, true) || strpos($name, 'session_') === 0) {
					$found[] = $name . '()';
				}
			}
		}
		return $this->sorted(array_unique($found));
	}

	/// 関数の呼び出しか。メソッドの呼び出しと関数の定義は含めない。
	private function isFunctionCall($tokens, $i)
	{
		if (!in_array($tokens[$i][0], array(T_STRING, T_NAME_FULLY_QUALIFIED), true)) return false;
		if (!isset($tokens[$i + 1]) || $tokens[$i + 1][1] !== '(') return false;
		$before = ($i > 0) ? $tokens[$i - 1][0] : NULL;
		return !in_array($before, array(T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW), true);
	}

	/// 読み込んでいるファイルを返す。文字列だけで書かれていなければ (computed) とする。
	private function findRequires($source)
	{
		$found = array();
		$tokens = $this->codeTokens($source);
		foreach ($tokens as $i => $token) {
			if (!in_array($token[0], array(T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE), true)) continue;
			$path = array();
			for ($j = $i + 1; isset($tokens[$j]) && $tokens[$j][1] !== ';'; $j++) {
				if ($tokens[$j][1] !== '(' && $tokens[$j][1] !== ')') $path[] = $tokens[$j];
			}
			$literal = (count($path) === 1 && $path[0][0] === T_CONSTANT_ENCAPSED_STRING);
			$found[] = $literal ? substr($path[0][1], 1, -1) : '(computed)';
		}
		return $found;
	}

	/// ソースに出てくるクラス名のうち、$names にあるものを返す。
	private function findNames($source, $names)
	{
		$found = array();
		foreach ($this->codeTokens($source) as $token) {
			$name = ltrim($token[1], '\\');
			if (in_array($token[0], array(T_STRING, T_NAME_FULLY_QUALIFIED), true) && in_array($name, $names, true)) $found[] = $name;
		}
		return $this->sorted(array_unique($found));
	}

	/// コメントと空白を除いたトークンを、すべて array(種類, 文字列) にして返す。
	private function codeTokens($source)
	{
		$tokens = array();
		foreach (token_get_all($source) as $token) {
			if (!is_array($token)) {
				$tokens[] = array(NULL, $token);
			} else if (!in_array($token[0], array(T_COMMENT, T_DOC_COMMENT, T_WHITESPACE), true)) {
				$tokens[] = array($token[0], $token[1]);
			}
		}
		return $tokens;
	}

	/// フォルダの PHP ファイルを、ファイル名 => ソース で返す。
	private function readSources($dir)
	{
		$sources = array();
		foreach (glob($dir . '*.php') as $path) {
			$sources[basename($path)] = file_get_contents($path);
		}
		return $sources;
	}

	/// 並べ替えた配列を返す。
	private function sorted($values)
	{
		sort($values);
		return $values;
	}

	/// 結果を記録する。
	private function check($name, $expected, $actual)
	{
		$this->_allCnt++;
		if ($expected === $actual) {
			$this->_curCnt++;
			echo " - [OK] $name SUCCESS\n";
		} else {
			echo " - [Error] $name expected " . json_encode($expected) . " got " . json_encode($actual) . " FAILUR\n";
		}
	}
}

?>
