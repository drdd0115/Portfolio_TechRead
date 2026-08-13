# TechRead

TechReadは、複数の技術系メディアから記事を収集し、自分の判断やメモと一緒に管理する個人向けWebアプリです。

Qiita・ZennのRSS / Atom feedから取得した記事をまとめて確認し、記事ごとに「未判断 / 採用 / 保留 / 却下」のステータスを記録できます。記事を読んで終わりにせず、学習や開発で再利用できる情報として残すことを目的としています。

> 現在はポートフォリオ完成版に向けて開発中です。本番URL、画面画像、ブックマークなどの未実装項目は、今後追加する予定です。

## 解決したい課題

- 複数の技術系メディアを個別に巡回する手間を減らす
- 必要な記事をカテゴリ・キーワード・公開日から短時間で探す
- 記事に対する判断と理由を残し、後から学習や開発に活用する

主な対象ユーザーは、技術学習中の初学者や、日常的に技術情報を収集しているエンジニアです。

## 実装済みの機能

### 認証・アカウント設定

- ユーザー登録、ログイン、ログアウト
- パスワード再設定
- プロフィール更新
- パスワード変更
- パスワード再確認
- アカウント削除

認証とアカウント操作はLaravel Fortifyを利用し、画面とフォームはReactで実装しています。ログイン後にメールアドレス確認を要求せず、記事一覧へ遷移する仕様です。

### 記事の閲覧・検索

- 記事一覧、記事詳細、ページネーション
- キーワード検索
- カテゴリ絞り込み
- ステータス絞り込み
- 公開日の開始日・終了日による絞り込み
- 「すべて / 今日 / 直近7日 / 直近30日」の期間ショートカット
- 複数条件のAND検索
- 検索条件のURLクエリ保持

### ユーザーごとの記事管理

- 「未判断 / 採用 / 保留 / 却下」の登録・更新
- メモの登録・更新
- ステータスだけ、またはメモだけを変更する部分更新

記事情報は全ユーザーで共有し、ステータスとメモはユーザー単位で分離して保存します。

### 記事取得

- Qiita・ZennのRSS / Atom feed取得
- URL単位の重複登録防止
- Job・データベースキューによる非同期実行
- 実行状態と取得件数のDB保存
- 実行中の重複登録防止
- 完了までの限定ポーリング
- 完了時のReact Queryキャッシュ無効化
- 画面再読み込み後の実行状態復元
- 取得開始API・状態確認APIのレート制限
- 完了から30日経過した実行履歴の定期削除

## システム構成

```mermaid
flowchart LR
    U[ブラウザ] -->|画面・フォーム| R[React / TypeScript]
    R -->|Axios / JSON| L[Laravel / Fortify]
    L --> P[(PostgreSQL)]
    L -->|Jobを登録| Q[(Database Queue)]
    W[Queue Worker] -->|Jobを取得| Q
    W --> F[Qiita / Zenn Feed]
    W --> P
    R -->|実行状態を限定ポーリング| L
```

Laravelは認証、API、DB、キュー、スケジュール処理を担当し、Reactは画面表示とフォーム操作を担当します。画面起動用として最小限のBladeテンプレートを1つ使用していますが、LivewireとFlux UIには依存していません。

## 記事更新の流れ

1. ユーザーが記事一覧の「記事更新」を押す
2. Laravelが実行履歴を作成し、記事取得Jobをキューへ登録する
3. キューワーカーがQiita・Zennのfeedを取得して記事を保存する
4. Reactが実行状態を限定的にポーリングする
5. 完了時に記事一覧のキャッシュを無効化し、保存された最新記事を再取得する

外部feedへのアクセスを画面表示から切り離しているため、feed取得に失敗した場合でも保存済みの記事は閲覧できます。

## 使用技術

| 分類                 | 技術                                       |
| -------------------- | ------------------------------------------ |
| バックエンド         | PHP 8.3以上、Laravel 13、Laravel Fortify   |
| フロントエンド       | React 19、TypeScript、React Router         |
| データ取得・状態管理 | TanStack React Query、Axios                |
| UI                   | Tailwind CSS 4、sanitize.css、lucide-react |
| データベース         | PostgreSQL 18                              |
| 非同期処理           | Laravel Queue（database driver）           |
| 開発・ビルド環境     | Docker、Laravel Sail、Vite                 |
| 品質管理             | Pest、PHPStan / Larastan、Laravel Pint     |

## 設計・品質上の工夫

- Controllerへ処理を集中させず、Actions・Services・hooks・componentsへ責務を分離
- Laravel API Resourceを利用してレスポンス形式を統一
- CSRF対策、認証ミドルウェア、入力値検証、アカウント削除のレート制限を適用
- 記事取得Jobのリトライとタイムアウトを設定
- 1つのfeed取得失敗で他の取得元まで停止しないよう、取得元単位で障害を分離

## セットアップ概要

開発環境ではLaravel Sailを利用します。

```bash
cd techread
composer install
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

環境に応じて、ローカルの`.env`へデータベース接続情報や記事取得元を設定してください。

## キューとスケジューラ

記事更新処理を実行するには、Webコンテナとは別のターミナルでキューワーカーを起動します。

```bash
./vendor/bin/sail artisan queue:work --queue=default
```

記事取得の完了履歴は30日間保持されます。ローカルで定期削除を動かす場合は、別のターミナルでスケジューラを起動します。

```bash
./vendor/bin/sail artisan schedule:work
```

## テスト・品質チェック

Pint、PHPStan、Pestをまとめて実行します。

```bash
./vendor/bin/sail composer test
```

フロントエンドの型チェックは、次のコマンドで実行します。

```bash
./vendor/bin/sail npm exec tsc -- --noEmit
```

プロダクションビルドは、次のコマンドで確認します。

```bash
./vendor/bin/sail npm run build
```

直近の確認結果は、Pest 98テスト・326アサーション、Pint、PHPStan、Viteビルドのすべてが成功しています。

## 現在の制約と今後の予定

ポートフォリオ完成版に向けて、次の順に対応する予定です。

- ブックマーク機能
- 未読 / 既読管理
- モバイル表示と画面状態の改善
- フロントエンドテストとアクセシビリティの強化
- 記事取得元とfeed取得処理の強化
- 記事の定期取得
- Fly.ioへのWeb・キューワーカー・スケジューラのデプロイ
- 画面画像、構成図、ER図、提出用動画の整備

2要素認証、Passkey、外観設定、AI要約、通知機能は、完成版公開後の追加候補としています。

## 補足

このリポジトリは、学習とポートフォリオ制作を目的とした開発プロジェクトです。
