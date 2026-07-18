# TechRead

TechRead は、技術記事を効率よく収集し、記事ごとに判断やメモを残すための個人向けWebアプリです。

RSS / Atom feed から取得した記事を一覧で確認し、気になった記事に対して「採用 / 保留 / 却下」などのステータスやメモを記録できます。

## 主な機能

- ユーザー登録 / ログイン / ログアウト
- パスワード再設定
- 技術記事の取得
- 記事一覧表示
- キーワード検索
- カテゴリ絞り込み
- ページネーション
- 記事詳細表示
- ステータス登録・更新
- メモ登録・更新
- 記事更新結果のメッセージ表示
- PC向けサイドバー表示
- モバイル向けハンバーガーメニュー

## 使用技術

- Laravel
- Livewire / Flux
- PostgreSQL
- React
- TypeScript
- React Router
- TanStack React Query
- axios
- Tailwind CSS
- lucide-react
- Laravel Sail

## アプリの特徴

TechRead は、単に記事を読むためのRSSリーダーではなく、読んだ記事を自分の意思決定と一緒に管理することを目的としています。

記事に対してステータスとメモを残せるため、あとから「なぜこの記事を採用したのか」「なぜ保留したのか」を振り返りやすくなります。

## MVPで実装している範囲

- 認証機能
- 記事取得機能
- 記事一覧機能
- 記事詳細機能
- ステータス・メモ保存機能
- レスポンシブ対応の基本レイアウト
- APIのFeature Test

## セットアップ概要

開発環境では Laravel Sail を利用します。

```bash
cd techread
composer install
npm install
cp .env.example .env
./vendor/bin/sail artisan key:generate
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate --seed
npm run dev
```

環境に応じて、`.env` のデータベース接続情報や記事取得元の設定を調整してください。

## テスト

TypeScript の型チェック:

```bash
npx tsc --noEmit
```

Laravel のテスト:

```bash
./vendor/bin/sail artisan test
```

## 今後の開発候補

- ブックマーク機能
- 未読 / 既読管理
- 意思決定済み記事専用画面
- 興味カテゴリ設定
- AI要約
- 通知機能
- 表示設定
- ダークモード

## 補足

このリポジトリはポートフォリオ用の開発プロジェクトです。
