# Umami ローカル試用

公式UmamiイメージにPostgreSQLを同梱した、Docker Composeを使わない単一コンテナ構成です。ローカル検証用であり、本番環境ではアプリとDBを分離してください。

## 起動

このディレクトリで実行します。

```sh
docker build -t umami-local .
docker run --name umami-local \
  -p 127.0.0.1:3000:3000 \
  -v umami-trial-db:/var/lib/postgresql/data \
  -e APP_SECRET="$(openssl rand -hex 32)" \
  umami-local
```

初回ログインは <http://localhost:3000> から行います。Umamiの初期アカウントは `admin` / `umami` です。ログイン後、パスワードを変更してください。

## テストページ

現在の試用DBには `Umami Test`（ドメイン `localhost`）を登録済みで、Website IDは `47282a5b-879d-41e3-a20a-fd4468e61f97` です。DBを作り直した場合は、管理画面でWebsiteを追加し、新しいIDを `test.html` の `data-website-id` に設定してください。別ターミナルで、このディレクトリからテストページを配信します。

```sh
python3 -m http.server 5501 --bind 127.0.0.1
```

Websiteのドメインには `localhost` を設定し、<http://localhost:5501/test.html> を開きます。

DBパスワードは試用専用の固定値です。`APP_SECRET` は起動時にランダム生成します。コンテナを外部ネットワークへ公開しないでください。
