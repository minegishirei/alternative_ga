# Countly ローカル試用

Countly公式のCommunity Editionイメージを使う単一Dockerfile構成です。MongoDBも同じコンテナに含まれるため、Docker Composeは不要です。Countly公式イメージはamd64向けなので、Apple Siliconではエミュレーションで動作します。初回起動には数分かかることがあります。

## ビルドと起動

このフォルダーで実行します。

```sh
docker build --platform linux/amd64 -t countly-local .
docker run \
  --platform linux/amd64 \
  --restart unless-stopped \
  -p 127.0.0.1:8083:80 \
  -v ./countly-data:/var/lib/mongodb \
  countly-local
```

起動ログを確認します。

```sh
docker logs -f countly-local
```

ブラウザーで <http://localhost:8083> を開き、初期セットアップで管理者アカウントとアプリを作成します。アプリの設定画面からApp Keyを取得してください。

## 計測テスト

`test.html` の `REPLACE_WITH_APP_KEY` を作成したアプリのApp Keyに置き換えます。このフォルダーからテストページを配信します。

```sh
python3 -m http.server 5508 --bind 127.0.0.1
```

<http://localhost:5508/test.html> を開くとページビューを送信します。「サンプルイベントを送信」を押すとイベントも送信します。Countlyのダッシュボードでデータを確認してください。

## 停止とデータ

```sh
docker stop countly-local
docker start countly-local
```

MongoDBのデータは `countly-data` ボリュームに保存されます。コンテナを削除してもデータは残ります。データが不要になった場合のみ、コンテナを停止・削除した後に `docker volume rm countly-data` で削除してください。

この構成はローカル評価用です。本番環境では公式の複数サービス構成、永続ストレージ、バックアップ、HTTPS、リソース設定を使用してください。
