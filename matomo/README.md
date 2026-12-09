# Matomo ローカル試用

公式Matomo OSSイメージにMariaDBを同梱し、Docker Composeなしで動かすローカル検証用構成です。rrwebを使った独自Session Replayプラグインも同じDockerfileから組み込みます。本番環境ではDBを別コンテナに分離してください。

## 起動

このディレクトリで実行します。

```sh
docker build -t matomo-local .
docker run \
  --name matomo-local \
  -p 127.0.0.1:8080:80 \
  -v ./matomo-html:/var/www/html \
  -v ./matomo-db:/var/lib/mysql \
  matomo-local
```

<http://localhost:8080> を開いて初期セットアップします。DB設定は以下です。

| 項目 | 値 |
| --- | --- |
| DBサーバー | `127.0.0.1` |
| DB名 | `matomo` |
| ユーザー | `matomo` |
| パスワード | `matomo-local-only` |

DBパスワードはローカル試用専用です。コンテナを外部ネットワークへ公開しないでください。

## 独自Session Replayプラグイン

ビルド時に[rrweb](https://github.com/rrweb-io/rrweb)の録画・再生コードをローカルにバンドルします。外部CDNへ録画データやページ内容を送信しません。プラグインのPHPコードとアセットはコンテナ起動時にMatomoの`plugins/SessionReplay`へコピーされます。

Matomoの初期セットアップ後、プラグインを有効化します。

```sh
docker exec matomo-local php console plugin:activate SessionReplay
docker exec matomo-local php console core:update --yes
```

Dockerfileやプラグインを変更した場合は、イメージを再ビルドしてコンテナを作り直してください。バージョンアップ時は`core:update --yes`がプラグインのDB更新も適用します。

サイトIDが`1`の場合、録画一覧は <http://localhost:8080/index.php?module=SessionReplay&action=index&idSite=1> で開けます。録画は7日間保持され、各セッションの保存量は最大60チャンク（およそ3MB）です。

## テストページで録画

テストページは`http://localhost:5505`で配信し、同じURLをMatomoのサイト設定に登録します。`test.html`には`enableSessionReplay`を追加してあり、ページを開いて5秒以上待つと録画チャンクが送信されます。確認ページは上記の録画一覧です。

この試作は同意管理を自動では行いません。テストページでは明示的に録画を有効化しています。本番で使う場合は、利用者の同意を得た後にのみ`_paq.push(['enableSessionReplay'])`を実行してください。フォーム入力はマスクしますが、通常のページテキストを含むDOMは録画されます。機微な領域には`session-replay-mask`（文字マスク）、`session-replay-block`（録画しない）、`session-replay-ignore`（操作を記録しない）を指定してください。ログイン後ページなどへの導入は、この試作のままでは推奨しません。

`SessionReplay`プラグインはローカルPoCです。データ削除、個人情報保護、負荷、認証、Matomo更新互換性を十分検証した本番製品ではありません。

## テストページで計測

別ターミナルで、このディレクトリからテストページを配信します。

```sh
python3 -m http.server 5505 --bind 127.0.0.1
```

Matomoに `http://localhost:5505` をサイトとして登録し、<http://localhost:5505/test.html> を開きます。ページビューはMatomoのサイトID `1`、`http://localhost:8080` に送信されます。

自動化ブラウザーなどボットと判定されるUser-Agentは、Matomoのレポートから除外されることがあります。通常のブラウザーで確認してください。

## 日本語ダッシュボードの販促ウィジェット

Matomo 6.0.0では、ProfessionalServicesプラグインの日本語翻訳 `plugins/ProfessionalServices/lang/ja.json` に書式指定子の誤記があり、ダッシュボードの販促ウィジェットが500エラーになる場合があります。この試用環境では `%1$` を `%1$s` に修正し、Matomoキャッシュをクリアしています。Matomoを再インストールしてこのファイルが置き換わった場合は、修正を再適用するか、修正済みのバージョンへ更新してください。このエラーは販促ウィジェット表示に限られ、ページビュー計測とは別です。

コンテナを停止するには `docker stop matomo-local`、再開するには `docker start matomo-local` を実行します。
