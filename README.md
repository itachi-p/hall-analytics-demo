# hall-analytics-demo

[![Tests](https://github.com/itachi-p/hall-analytics-demo/actions/workflows/tests.yml/badge.svg)](https://github.com/itachi-p/hall-analytics-demo/actions/workflows/tests.yml)

> **Work in progress** — 設計・実装ともに進行中です。

## これは何か

遊技場（パチンコ・パチスロホール）向けWebシステムの**ドメイン理解を目的とした学習用デモ**です。
実務システムのふりをしません。実在の店舗・企業とは関係ありません。

## 題材

- 台別の成績管理（アウト・差玉・稼働・粗利など）
- 会員の貯玉・ポイント管理（店舗スコープ／法人スコープの非対称）

## 技術選定

| 技術 | 選定理由 |
|---|---|
| PHP 8.3 + Laravel | → [docs/technical-decisions.md](docs/technical-decisions.md) |
| PostgreSQL | → [docs/technical-decisions.md](docs/technical-decisions.md) |
| Render (Docker) | → [docs/technical-decisions.md](docs/technical-decisions.md) |

## ドメイン知識

計数管理・会員管理の用語は [docs/domain-knowledge.md](docs/domain-knowledge.md) を参照。

## ディレクトリ構成（予定）

[docs/directory-structure.md](docs/directory-structure.md) を参照。
