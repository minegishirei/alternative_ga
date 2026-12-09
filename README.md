# GA代替OSSのローカル試用

OSSのGA代替をローカルで試し、テストページから計測するための環境です。Matomo、Umami、GoatCounter、Rybbitは単一Dockerfile・単一コンテナで起動できます。OpenPanelも試用用の単一Dockerfile構成です。いずれもローカル検証用で、本番運用向けではありません。

| OSS | 試用状況 | URL | 詳細 |
| --- | --- | --- | --- |
| Matomo | 起動・テストページ確認済み。自作Session Replay PoCを追加 | `http://localhost:8080` | [matomo/](./matomo/) |
| Umami | 起動・計測イベントをDBで確認済み | `http://localhost:3000` | [umami/](./umami/) |
| GoatCounter | 起動・計測イベントをDBで確認済み | `http://localhost:8081` | [goatcounter/](./goatcounter/) |
| Countly | 単一Dockerfileのローカル試用構成 | `http://localhost:8083` | [countly/](./countly/) |
| Rybbit | ローカル試用構成あり | `http://localhost:8090` | [rybbit/](./rybbit/) |
| OpenPanel | 単一Dockerfileのローカル試用構成 | `http://localhost:8082` | [openpanel/](./openpanel/) |

Umamiのテストページはポート `5501`、GoatCounterは `5502`、Countlyは `5508` で配信します。各ディレクトリのREADMEに起動・テスト手順があります。

## 複数コンテナで動かす候補

- **Plausible CE**: 公式セルフホスト構成がアプリ、PostgreSQL、ClickHouseを別サービスとして要求するため、単一コンテナにはまとめず未試用です。
- **PostHog**: 公式セルフホスト構成が複数のサービスを要求するため、単一コンテナにはまとめず未試用です。

OpenPanelは公式の公開版2.xイメージを同居させたローカル評価用構成です。詳細は[openpanel/](./openpanel/)を参照してください。