# ReversiPHP

[![CI](https://github.com/yuta-yoshinaga/reversiphp/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/yuta-yoshinaga/reversiphp/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/yuta-yoshinaga/reversiphp)](https://github.com/yuta-yoshinaga/reversiphp/releases)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

ブラウザで遊べるリバーシです。ルールの判定と CPU の思考は、PHP で書いたサーバーが行います。

**[遊んでみる](https://reversiphp.onrender.com/)**（しばらくアクセスがないとサーバーが止まるため、最初の表示に時間がかかることがあります）

<img src="docs/images/board.png" alt="対局中の画面" width="480">

## できること

- CPU との対戦（弱い・普通・やや強い・強い、先手か後手を選択）と、1 台での二人対戦
- 6×6 から 16×16 までの盤
- 置ける場所と、裏返せる石の数の表示（アシストモード）
- キーボードでの操作。盤の上では矢印キーで動き、Enter で石を置きます
- ゲームの速さと、終了時のアニメーションの切り替え
- 再読み込み後も対局を続けられ、最後に置いた石がわかります
- 「待った」で手を戻せます
- 記録から棋譜を確認できます
- CPU 戦の勝敗を強さごとにブラウザへ記録します（「記録」ボタン）。待ったを使った対局は記録しません
- 石、マス、枠線の色と、17 種類のテーマの変更

設定はブラウザに保存されます。色・テーマ・アシスト・速さ・終了アニメーションは、対局を続けたまま変えられます。相手・強さ・手番・盤の大きさを変えると、新しい対局が始まります（対局中なら、先に確認します）。対局はブラウザに保存されるため、ページを再読み込みしても、サーバーの再起動後も続けられます。

### CPU の強さ

| 強さ | 手の選び方 |
|---|---|
| 弱い | 置ける場所からランダムに選びます |
| 普通 | 角を優先し、角の隣をなるべく避けます |
| やや強い | 先の手まで読みますが、強いほど深くは読みません |
| 強い | 先の手まで読んで選びます |

## 動かし方

```sh
git clone https://github.com/yuta-yoshinaga/reversiphp.git
cd reversiphp
```

PHP がある場合は、次のコマンドで起動します。動作は PHP 8.4 と 8.5 で確認しています。

```sh
php -S 127.0.0.1:8080
```

Docker を使う場合は、次のコマンドで起動します。

```sh
docker build -t reversiphp .
docker run --rm -p 127.0.0.1:8080:8080 reversiphp
```

どちらもリポジトリの直下で実行し、<http://127.0.0.1:8080/> を開きます。`php -S` は手元で遊ぶための起動方法です。

## 仕組み

ブラウザは、押されたマスの座標をサーバーに送ります。サーバーは石を置けるかを判定し、CPU の手まで進めて、描画の指示を JSON で返します。対局の状態は PHP のセッションに保存します。手順も Cookie に残し、セッションが消えたときはそこから対局を戻します。

| 場所 | 役割 |
|---|---|
| `index.html`、`manifest.json`、`js/`、`css/`、`images/`、`fonts/` | [reversigo](https://github.com/yuta-yoshinaga/reversigo) から取り込む画面 |
| `scripts/Controller/index.php` | リクエストの入口 |
| `scripts/Controller/` のほかのファイル | リクエストの解釈、対局の操作、JSON への変換、セッションの保存 |
| `scripts/Model/ReversiPlay.php` | 対局の進行と CPU |
| `scripts/Model/ReversiSearch.php` | 「やや強い」「強い」CPU の先読み |
| `scripts/Model/Reversi.php` | 盤とルール |
| `scripts/Test/` | テスト（PHPUnit） |

クラスと関数の説明は [API ドキュメント](https://yuta-yoshinaga.github.io/reversiphp/) で読めます。`develop` にマージするたびに更新されます。

## ほかの版

同じリバーシを、ほかの言語でも作っています。

[Go](https://github.com/yuta-yoshinaga/reversigo) ／ [Rust](https://github.com/yuta-yoshinaga/reversirust) ／ [Zig](https://github.com/yuta-yoshinaga/reversizig) ／ [Kotlin](https://github.com/yuta-yoshinaga/reversikotlin) ／ [Swift](https://github.com/yuta-yoshinaga/reversiswift) ／ [Haskell](https://github.com/yuta-yoshinaga/reversihaskell) ／ [Elixir](https://github.com/yuta-yoshinaga/reversielixir) ／ [Ruby](https://github.com/yuta-yoshinaga/reversiruby) ／ [Python](https://github.com/yuta-yoshinaga/ReversiPython) ／ [Java](https://github.com/yuta-yoshinaga/reversijava) ／ [Spring Boot](https://github.com/yuta-yoshinaga/reversispring) ／ [Node.js](https://github.com/yuta-yoshinaga/reversinodejs) ／ [ASP.NET Core](https://github.com/yuta-yoshinaga/ReversiAspDotNetCore) ／ [C](https://github.com/yuta-yoshinaga/reversic) ／ [C++](https://github.com/yuta-yoshinaga/reversicplusplus) ／ [D](https://github.com/yuta-yoshinaga/reversid) ／ [Objective-C](https://github.com/yuta-yoshinaga/reversiobjectivec) ／ [COBOL](https://github.com/yuta-yoshinaga/reversicobol)

4 色で遊ぶ版もあります: [Java](https://github.com/yuta-yoshinaga/reversi4colorjava) ／ [PHP](https://github.com/yuta-yoshinaga/reversi4colorphp)

PC に入れて遊ぶアプリもあります。

2 色: [Electron（Windows・Mac・Linux）](https://github.com/yuta-yoshinaga/electron_reversi) ／ [WPF（Windows）](https://github.com/yuta-yoshinaga/reversiwpf) ／ [Windows Forms（Windows）](https://github.com/yuta-yoshinaga/reversiform)

4 色: [Electron（Windows・Mac・Linux）](https://github.com/yuta-yoshinaga/electron_reversi4color) ／ [WPF（Windows）](https://github.com/yuta-yoshinaga/reversi4colorwpf) ／ [Windows Forms（Windows）](https://github.com/yuta-yoshinaga/reversi4colorform)

## 開発

| コマンド | 内容 |
|---|---|
| `bash .claude/scripts/composer.sh install` | PHPUnit のインストール（初回のみ） |
| `bash .claude/scripts/run-tests.sh` | テスト |
| `bash .claude/scripts/coverage.sh` | 行カバレッジ |
| `bash .claude/scripts/lint.sh` | PHP の構文チェック |
| `bash .claude/scripts/shared-page.sh check` | reversigo から取り込んだ画面の確認 |
| `bash .claude/scripts/container-test.sh` | コンテナの動作確認（Docker が必要） |

最初に一度 `bash .claude/scripts/composer.sh install` を実行してください。PHP と Composer がない環境では、先に `docker pull composer:2` が必要です。テストと構文チェックは、PHP がなければ Docker で動きます。その場合は、先に `docker pull php:8.5-cli-alpine` を実行してください。

1 ファイルだけなら `bash .claude/scripts/run-tests.sh ReversiPlayTest.php`、名前で選ぶなら `--filter` を付けます。新しいテストは `scripts/Test/XxxTest.php` に置けば自動で見つかります。

画面は [reversigo](https://github.com/yuta-yoshinaga/reversigo) のコピーです。修正は reversigo で行います。新しい版は週 1 回自動で Pull Request になり、人がマージします。詳しくは [CLAUDE.md](CLAUDE.md) を見てください。

変更は `develop` 向けの Pull Request で送ってください。

`master` に反映すると、[本番環境](https://reversiphp.onrender.com/) が更新され、タグと [Release](https://github.com/yuta-yoshinaga/reversiphp/releases) が自動で作られます。

## コントリビューション

コントリビューション歓迎です！手順は [CONTRIBUTING.md](CONTRIBUTING.md) を参照してください。

1. Fork する
2. `develop` からブランチを作る (`git switch -c feat/amazing-feature`)
3. コミットする (`git commit -m 'feat: add amazing feature'`)
4. push する (`git push origin feat/amazing-feature`)
5. `develop` へ Pull Request を送る

## ライセンス

[MIT](LICENSE)

同梱しているライブラリは、それぞれのライセンスに従います。
