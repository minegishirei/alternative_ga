# GA代替OSSのローカル試用

各OSSをDocker Composeなしで動かし、テストページからアクセスするための試用環境です。Matomo、Umami、GoatCounterは、それぞれ単一Dockerfile・単一コンテナで起動できます。いずれもローカル検証用の構成で、本番運用向けではありません。

| OSS | 試用状況 | URL | 詳細 |
| --- | --- | --- | --- |
| Matomo | 起動・テストページ確認済み | `http://localhost:8080` | [matomo/](./matomo/) |
| Umami | 起動・計測イベントをDBで確認済み | `http://localhost:3000` | [umami/](./umami/) |
| GoatCounter | 起動・計測イベントをDBで確認済み | `http://localhost:8081` | [goatcounter/](./goatcounter/) |

Umamiのテストページはポート `5501`、GoatCounterは `5502` で配信します。各ディレクトリのREADMEに起動・テスト手順があります。

## 単一コンテナで未試用

- **Plausible CE**: 公式セルフホスト構成がアプリ、PostgreSQL、ClickHouseを別サービスとして要求するため、単一コンテナにはまとめず未試用です。
- **PostHog**: 公式セルフホスト構成が複数のサービスを要求するため、単一コンテナにはまとめず未試用です。

これらも試す場合は、複数コンテナ構成を許可する必要があります。