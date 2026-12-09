# Rybbit ローカル試用（単一コンテナ）

公式Rybbitの画面/APIとPostgreSQL、ClickHouse、Redisを1つのDockerイメージにまとめた試用専用構成です。Docker Composeを使いません。複数プロセスを同居させる非公式構成のため、本番運用には使用しないでください。

公式ソースのコミット `333fd111385d265c6cc7784b97a0aa3aa3e39f45`（v2.10.0）をビルド時に取得します。Dockerビルドにはネットワーク接続と、依存取得・Next.jsビルドのためのメモリが必要です。

## ビルドと起動

このフォルダーで実行します。

```sh
docker build -t rybbit-local .
docker run --name rybbit-local \
  -p 127.0.0.1:8090:3000 \
  --memory=1g \
  --cpus=1 \
  -v rybbit-postgres:/var/lib/postgresql/data \
  -v rybbit-clickhouse:/var/lib/clickhouse \
  -v rybbit-redis:/var/lib/redis \
  -e TRIAL_DB_PASSWORD="$(openssl rand -hex 32)" \
  -e BETTER_AUTH_SECRET="$(openssl rand -hex 32)" \
  rybbit-local
```

初回起動後、<http://localhost:8090/signup> でローカル管理者を作成します。アカウント作成後は公開範囲をローカルに限定してください。ホスト側ポートはループバックアドレスにのみ公開しています。DBのパスワードも試用専用です。
コンテナを作り直して既存ボリュームを再利用する場合は、最初に指定した `TRIAL_DB_PASSWORD` と `BETTER_AUTH_SECRET` を再利用してください。

## テストページとリプレイ

別ターミナルでこのフォルダーから配信します。

```sh
python3 -m http.server 5506 --bind 127.0.0.1
```

<http://localhost:5506/test.html> を開きます。ページはサイトID `1` のスクリプトを読み込みます。管理画面で作成したサイトIDが異なる場合は、`test.html` の `siteId` を変更してください。サイトのURLには `localhost` を登録してください。

セッションリプレイを確認する場合は、サイト設定で記録を有効にしてからテストページを操作します。テストには実データや個人情報を入力しないでください。

## 注意事項

- 公式のセルフホスト構成は複数サービスを個別に起動します。このDockerfileはローカル評価のために一つのコンテナへまとめています。
- DBとRedisのデータは名前付きボリュームに保存されます。コンテナを作り直しても保持されます。
- `docker stop rybbit-local` で停止できます。ホストのRAMが限られる場合、他の試用コンテナと同時に起動すると重くなることがあります。
- 外部ネットワークへポートを公開しないでください。
