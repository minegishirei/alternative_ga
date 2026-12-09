# Matomo ローカル試用

公式Matomo OSSイメージにMariaDBを同梱し、Docker Composeなしで動かすローカル検証用構成です。本番環境ではDBを別コンテナに分離してください。

## 起動

このディレクトリで実行します。

```sh
docker build -t matomo-local .
docker run \
  -p 127.0.0.1:8080:80 \
  -v ./matomo-html:/var/www/html \
  -v ./matomo-db:/var/lib/mysql \
  --rm \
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

## テストページで計測

別ターミナルで、このディレクトリからテストページを配信します。

```sh
python3 -m http.server 5500 --bind 127.0.0.1
```

Matomoに `http://127.0.0.1:5500` をサイトとして登録し、<http://127.0.0.1:5500/test.html> を開きます。ページビューはMatomoのサイトID `1`、`http://localhost:8080` に送信されます。

自動化ブラウザーなどボットと判定されるUser-Agentは、Matomoのレポートから除外されることがあります。通常のブラウザーで確認してください。

## 日本語ダッシュボードの販促ウィジェット

Matomo 6.0.0では、ProfessionalServicesプラグインの日本語翻訳 `plugins/ProfessionalServices/lang/ja.json` に書式指定子の誤記があり、ダッシュボードの販促ウィジェットが500エラーになる場合があります。この試用環境では `%1$` を `%1$s` に修正し、Matomoキャッシュをクリアしています。Matomoを再インストールしてこのファイルが置き換わった場合は、修正を再適用するか、修正済みのバージョンへ更新してください。このエラーは販促ウィジェット表示に限られ、ページビュー計測とは別です。

コンテナを停止するには `docker stop matomo-local`、再開するには `docker start matomo-local` を実行します。
