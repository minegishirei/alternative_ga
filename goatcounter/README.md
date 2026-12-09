# GoatCounter ローカル試用

公式GoatCounterイメージを使う単一コンテナ構成です。標準のSQLiteデータベースを名前付きボリュームに保存します。

## 起動

```sh
docker build -t goatcounter-local .
docker run --name goatcounter-local \
  -p 127.0.0.1:8081:8080 \
  -v goatcounter-data:/home/goatcounter/goatcounter-data \
  goatcounter-local
```

この試用インスタンスにはサイト `127.0.0.1` とユーザー `trial@example.invalid` を作成済みです。新しいDBでサイトを作る場合は、以下を実行し、パスワードをローカル用に変更してください。

```sh
docker exec goatcounter-local goatcounter db create site \
  -vhost=127.0.0.1 \
  -user.email=trial@example.invalid \
  -user.password=replace-with-a-local-password
```

ローカル試用環境では、ホスト名にポート番号を含めません。

別ターミナルで、このディレクトリからテストページを配信します。

```sh
python3 -m http.server 5502 --bind 127.0.0.1
```

<http://127.0.0.1:5502/test.html> を開くと、GoatCounterの `/count` にページビューを送信します。
このテストページは、ループバックアドレスも計測できるよう `allow_local` を有効にしています。本番サイトでは有効にしないでください。

コンテナ停止後もデータは `goatcounter-data` ボリュームに残ります。ローカル試用専用のため、外部ネットワークには公開しないでください。
