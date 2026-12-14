#!/usr/bin/env python3
"""Convert メグルメ_操作説明書.md into print-ready HTML (and optionally PDF).

Standard library only (Python 3.9+).

Usage:
    python build_manual.py          # Generate メグルメ_操作説明書.html
    python build_manual.py --pdf    # Generate HTML and export メグルメ_操作説明書.pdf via Chrome/Edge
"""

from __future__ import annotations

import argparse
import html
import os
import re
import shutil
import subprocess
import sys
from pathlib import Path

CSS = """  @page {
    size: A4 portrait;
    margin: 16mm 14mm 17mm 14mm;
    @top-right {
      content: "グルメ情報Webシステム「メグルメ」操作説明書";
      font-family: "Yu Gothic UI", "Yu Gothic", "Meiryo", sans-serif;
      font-size: 7.5pt;
      color: #71717a;
      border-bottom: 0.5pt solid #e4e4e7;
      padding-bottom: 2mm;
      margin-bottom: 3mm;
    }
    @bottom-center {
      content: "— " counter(page) " —";
      font-family: "Yu Gothic UI", "Meiryo", sans-serif;
      font-size: 8.5pt;
      color: #52525b;
    }
  }
  @page :first {
    margin: 22mm 20mm 20mm 20mm;
    @top-right { content: none; }
    @bottom-center { content: none; }
  }

  * { box-sizing: border-box; }
  body {
    font-family: "Yu Gothic UI", "Yu Gothic", "Meiryo", sans-serif;
    font-size: 9.4pt;
    line-height: 1.6;
    color: #18181b;
    margin: 0;
    padding: 0;
    background: #ffffff;
  }

  /* Cover Page */
  .cover-page {
    height: 252mm;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    page-break-after: always;
    break-after: page;
  }
  .cover-org {
    font-size: 10pt;
    letter-spacing: 0.12em;
    color: #52525b;
    margin-bottom: 6px;
  }
  .cover-rule {
    height: 2px;
    background: #18181b;
    width: 100%;
  }
  .cover-center {
    padding: 28mm 0 18mm 0;
  }
  .cover-kicker {
    font-size: 12pt;
    font-weight: 600;
    letter-spacing: 0.18em;
    color: #52525b;
    margin-bottom: 10px;
  }
  .cover-title {
    font-size: 34pt;
    font-weight: 700;
    letter-spacing: 0.08em;
    color: #111827;
    margin: 0 0 14px 0;
    line-height: 1.2;
  }
  .cover-sub {
    font-size: 12pt;
    color: #3f3f46;
    margin: 0;
    padding-left: 12px;
    border-left: 2.5px solid #18181b;
  }
  .meta-table {
    width: 68%;
    margin: 0 0 0 auto;
    border-collapse: collapse;
    font-size: 9pt;
  }
  .meta-table th {
    width: 34%;
    background: #f4f4f5;
    color: #27272a;
    font-weight: 600;
    padding: 6px 10px;
    border: 0.75pt solid #d4d4d8;
    text-align: left;
  }
  .meta-table td {
    background: #ffffff;
    color: #18181b;
    padding: 6px 10px;
    border: 0.75pt solid #d4d4d8;
  }

  /* TOC Page */
  .toc-page {
    page-break-after: always;
    break-after: page;
  }
  h2.toc-title {
    font-size: 15pt;
    font-weight: 700;
    color: #111827;
    border-bottom: 1.5pt solid #18181b;
    padding-bottom: 6px;
    margin: 0 0 14px 0;
    letter-spacing: 0.1em;
  }
  .toc-list ul {
    list-style: none;
    padding-left: 0;
    margin: 0;
  }
  .toc-list > ul > li {
    font-weight: 700;
    font-size: 10pt;
    margin-top: 10px;
    padding-bottom: 3px;
    border-bottom: 0.5pt solid #e4e4e7;
    color: #111827;
  }
  .toc-list li.sub-item {
    font-weight: 400;
    font-size: 9.2pt;
    margin: 3.5px 0 3.5px 18px;
    padding-bottom: 0;
    border-bottom: none;
    color: #3f3f46;
  }
  .toc-list a {
    color: inherit;
    text-decoration: none;
  }

  /* Editorial Headings */
  .page-break {
    page-break-before: always;
    break-before: page;
  }
  .keep {
    page-break-inside: avoid;
    break-inside: avoid;
  }
  .chapter-head {
    page-break-inside: avoid;
    break-inside: avoid;
  }
  .chapter-header {
    margin: 0 0 10px 0;
    padding-bottom: 6px;
    border-bottom: 1.8pt solid #18181b;
    page-break-after: avoid;
    break-after: avoid;
  }
  .chapter-kicker {
    font-size: 8.5pt;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: #71717a;
    margin-bottom: 2px;
  }
  .chapter-header h2 {
    font-size: 15pt;
    font-weight: 700;
    color: #111827;
    margin: 0;
    padding: 0;
    border: none;
    background: none;
  }
  h3 {
    font-size: 11.2pt;
    font-weight: 700;
    color: #111827;
    border-bottom: 0.75pt solid #a1a1aa;
    padding-bottom: 3px;
    margin: 12px 0 7px 0;
    page-break-after: avoid;
    break-after: avoid;
  }
  .page-break h3 { margin-top: 0; }
  .sec-num {
    display: inline-block;
    font-family: "Segoe UI", "Yu Gothic UI", sans-serif;
    font-size: 9.5pt;
    font-weight: 700;
    color: #ffffff;
    background: #27272a;
    padding: 0 6px;
    margin-right: 7px;
    border-radius: 2px;
    vertical-align: 0.5px;
  }
  h4 {
    font-size: 9.6pt;
    font-weight: 700;
    color: #27272a;
    margin: 9px 0 4px 0;
    padding-left: 7px;
    border-left: 2pt solid #52525b;
    page-break-after: avoid;
    break-after: avoid;
  }

  p { margin: 4px 0 6px 0; }
  ul, ol { margin: 3px 0 7px 0; padding-left: 20px; }
  li { margin: 2px 0; }
  li.sub-item { margin-left: 14px; list-style-type: circle; }
  .sub-li { margin: 1.5px 0 3px 8px; font-size: 8.9pt; color: #3f3f46; }
  hr { border: none; border-top: 0.5pt solid #d4d4d8; margin: 10px 0; }
  a { color: #18181b; text-decoration: underline; text-underline-offset: 2px; }

  /* Subtle inline code (no bright red pills) */
  code {
    font-family: "Yu Gothic UI", "Meiryo", sans-serif;
    font-size: 8.8pt;
    background: #f4f4f5;
    border: 0.5pt solid #d4d4d8;
    border-radius: 2px;
    padding: 0 4px;
    color: #18181b;
  }
  pre {
    background: #f4f4f5;
    border: 0.6pt solid #d4d4d8;
    padding: 8px 10px;
    font-size: 8.3pt;
    overflow-x: auto;
    white-space: pre-wrap;
  }
  pre code {
    background: none;
    border: none;
    padding: 0;
  }

  /* Clean Business Tables */
  table {
    width: 100%;
    border-collapse: collapse;
    margin: 4px 0 8px 0;
    font-size: 8.0pt;
    page-break-inside: auto;
  }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; break-inside: avoid; }
  th {
    background: #f4f4f5;
    color: #18181b;
    font-weight: 700;
    padding: 3.5px 6px;
    border-top: 1.2pt solid #18181b;
    border-bottom: 0.9pt solid #52525b;
    border-left: 0.5pt solid #d4d4d8;
    border-right: 0.5pt solid #d4d4d8;
    text-align: left;
  }
  td {
    padding: 2.0px 6px;
    border: 0.5pt solid #d4d4d8;
    vertical-align: top;
    line-height: 1.35;
  }

  /* Restrained Callout Box (no yellow fill) */
  aside.callout {
    margin: 7px 0 9px 0;
    padding: 7px 11px;
    background: #fafafa;
    border: 0.6pt solid #d4d4d8;
    border-left: 2.5pt solid #27272a;
    font-size: 8.8pt;
    color: #27272a;
    page-break-inside: avoid;
    break-inside: avoid;
  }
  .callout-title {
    font-weight: 700;
    color: #111827;
    margin-bottom: 3px;
    font-size: 8.9pt;
  }
  aside.callout p { margin: 2px 0; }
  .bq-item { margin: 1.5px 0 1.5px 2px; }

  /* Clean Bordered Figures with Numbered Captions */
  figure.shot {
    margin: 7px auto 9px auto;
    padding: 0;
    text-align: center;
    page-break-inside: avoid;
    break-inside: avoid;
  }
  figure.shot.compact-shot {
    max-width: 76%;
  }
  figure.shot img {
    max-width: 100%;
    max-height: 69mm;
    width: auto;
    height: auto;
    border: 0.6pt solid #a1a1aa;
    display: block;
    margin: 0 auto;
  }
  figure.shot figcaption {
    margin-top: 4px;
    font-size: 8.1pt;
    color: #52525b;
    font-weight: 500;
    letter-spacing: 0.02em;
  }

  /* Monochrome Technical Diagram */
  .flow-grid {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin: 6px 0 8px 0;
  }
  .flow-card {
    border: 0.6pt solid #a1a1aa;
    padding: 8px 11px;
    background: #ffffff;
  }
  .flow-title {
    font-weight: 700;
    color: #111827;
    margin-bottom: 5px;
    font-size: 8.8pt;
    padding-bottom: 3px;
    border-bottom: 0.5pt solid #e4e4e7;
  }
  .flow-steps { margin-bottom: 5px; font-size: 8.3pt; }
  .flow-branches { font-size: 8.1pt; line-height: 1.85; padding-left: 6px; color: #3f3f46; }
  .arrow { color: #71717a; margin: 0 2px; }
  .note { font-size: 7.8pt; color: #71717a; margin-left: 2px; }
  .node {
    display: inline-block;
    padding: 0.5px 6px;
    border: 0.6pt solid #71717a;
    background: #ffffff;
    font-weight: 500;
    color: #18181b;
  }
  .node.solid {
    background: #27272a;
    border-color: #27272a;
    color: #ffffff;
    font-weight: 600;
  }"""

FLOW_DIAGRAM_HTML = """
<div class="flow-grid keep">
  <div class="flow-card">
    <div class="flow-title">社員（一般ユーザー）の画面構成</div>
    <div class="flow-steps">
      <span class="node solid">ログイン</span>
      <span class="arrow">→</span>
      <span class="node">初回ユーザー登録</span><span class="note">（初回のみ）</span>
      <span class="arrow">→</span>
      <span class="node solid">社員ホーム</span>
    </div>
    <div class="flow-branches">
      <div>├ <span class="node">店舗情報詳細</span> <span class="arrow">→</span> <span class="node">店舗編集・削除</span> / <span class="node">口コミ登録・編集・削除</span> / <span class="node">領収書提出</span></div>
      <div>├ <span class="node">店舗情報登録</span> <span class="arrow">→</span> <span class="node">登録確認</span></div>
      <div>├ <span class="node">領収書提出一覧</span> <span class="arrow">→</span> <span class="node">新規提出</span> / <span class="node">提出領収書確認</span></div>
      <div>└ <span class="node">マイページ</span> <span class="arrow">→</span> <span class="node">ユーザー情報・パスワード編集</span></div>
    </div>
  </div>
  <div class="flow-card">
    <div class="flow-title">システム管理者の画面構成</div>
    <div class="flow-steps">
      <span class="node solid">ログイン</span>
      <span class="arrow">→</span>
      <span class="node solid">管理者ホーム</span>
    </div>
    <div class="flow-branches">
      <div>├ <span class="node">店舗情報詳細</span> <span class="arrow">→</span> <span class="node">口コミ削除</span> / <span class="node">店舗編集・削除・健康ランチ対象設定</span></div>
      <div>├ <span class="node">領収書提出一覧（管理者）</span> <span class="arrow">→</span> <span class="node">領収書確認</span> <span class="arrow">→</span> <span class="node">承認確認</span> / <span class="node">却下確認</span></div>
      <div>└ <span class="node">ユーザー一覧</span> <span class="arrow">→</span> <span class="node">登録</span> / <span class="node">参照</span> / <span class="node">編集</span> / <span class="node">PWリセット</span> / <span class="node">削除</span></div>
    </div>
  </div>
</div>
"""

SUBSECTION_PAGE_BREAKS = {
    "店舗の編集",
    "口コミの削除と再投稿",
    "承認する場合の手順",
    "却下する場合の手順",
}

NO_SECTION_PAGE_BREAKS = {"4.2", "4.3"}

COMPACT_IMAGES = {"01_login.png"}


def slugify(text: str) -> str:
    """Create GitHub-compatible heading anchor IDs for Japanese and ASCII headings."""
    s = text.strip().lower()
    s = re.sub(r"[・（）()「」『』／/・、。.,:：!！?？\s]+", lambda m: "-" if m.group(0).isspace() else "", s)
    s = re.sub(r"-+", "-", s).strip("-")
    return s


def render_inline(text: str) -> str:
    """Render inline Markdown (code, bold, links, and explicit <br>)."""
    placeholders: list[str] = []

    def stash(fragment: str) -> str:
        idx = len(placeholders)
        placeholders.append(fragment)
        return f"\x00PH{idx}\x00"

    # Protect explicit <br> tags before escaping HTML
    text = re.sub(r"<br\s*/?>", lambda _: stash("<br>"), text, flags=re.IGNORECASE)

    # Inline code spans
    text = re.sub(
        r"`([^`]+)`",
        lambda m: stash(f"<code>{html.escape(m.group(1))}</code>"),
        text,
    )

    # Escape remaining HTML
    text = html.escape(text)

    # Links [label](href)
    text = re.sub(
        r"\[([^\]]+)\]\(([^)]+)\)",
        lambda m: f'<a href="{html.escape(m.group(2), quote=True)}">{m.group(1)}</a>',
        text,
    )

    # Bold **text**
    text = re.sub(r"\*\*([^*]+)\*\*", r"<strong>\1</strong>", text)

    # Restore placeholders
    for idx, fragment in enumerate(placeholders):
        text = text.replace(f"\x00PH{idx}\x00", fragment)

    return text


def parse_table(lines: list[str], start: int) -> tuple[list[str], list[list[str]], int]:
    """Parse a pipe-delimited Markdown table starting at `start`."""
    header = [c.strip() for c in lines[start].strip().strip("|").split("|")]
    idx = start + 2  # skip separator row
    rows: list[list[str]] = []
    while idx < len(lines) and lines[idx].strip().startswith("|"):
        cells = [c.strip() for c in lines[idx].strip().strip("|").split("|")]
        rows.append(cells)
        idx += 1
    return header, rows, idx


def render_table(header: list[str], rows: list[list[str]]) -> str:
    th = "".join(f"<th>{render_inline(c)}</th>" for c in header)
    body_rows = []
    for row in rows:
        tds = "".join(f"<td>{render_inline(c)}</td>" for c in row)
        body_rows.append(f"<tr>{tds}</tr>")
    return f"<table><thead><tr>{th}</tr></thead><tbody>{''.join(body_rows)}</tbody></table>"


def render_cover(doc_title: str, meta: dict[str, str]) -> str:
    org = meta.get("案件名称", "グルメ情報Webシステム")
    sys_name = meta.get("システム名称", "メグルメ")
    kicker = "操作説明書"
    sub = "社員・システム管理者向け ユーザーマニュアル"

    meta_order = ["案件名称", "システム名称", "対象利用者", "版数", "作成日"]
    keys = [k for k in meta_order if k in meta] + [k for k in meta if k not in meta_order]
    rows_html = "\n".join(
        f"        <tr><th>{html.escape(k)}</th><td>{render_inline(meta[k])}</td></tr>"
        for k in keys
    )

    return f"""<section class="cover-page">
  <div class="cover-top">
    <div class="cover-org">{html.escape(org)}</div>
    <div class="cover-rule"></div>
  </div>
  <div class="cover-center">
    <div class="cover-kicker">{html.escape(kicker)}</div>
    <h1 class="cover-title">{html.escape(sys_name)}</h1>
    <p class="cover-sub">{html.escape(sub)}</p>
  </div>
  <div class="cover-bottom">
    <table class="meta-table">
      <tbody>
{rows_html}
      </tbody>
    </table>
  </div>
</section>"""


def render_toc(toc_entries: list[tuple[int, str, str]]) -> str:
    items = []
    for level, title, anchor in toc_entries:
        cls = ' class="sub-item"' if level == 3 else ""
        items.append(f'<li{cls}><a href="#{anchor}">{html.escape(title)}</a></li>')
    return (
        '<section class="toc-page">\n'
        '<h2 id="目次" class="toc-title">目次</h2>\n'
        f'<div class="toc-list"><ul>{"".join(items)}</ul></div>\n'
        "</section>"
    )


def convert_markdown_to_html(md_text: str) -> str:
    lines = md_text.replace("\r\n", "\n").replace("\r", "\n").split("\n")

    doc_title = "グルメ情報Webシステム「メグルメ」操作説明書"
    meta: dict[str, str] = {}
    toc_entries: list[tuple[int, str, str]] = []

    # First pass: extract title, cover metadata, TOC entries, and body start line
    idx = 0
    body_start = 0
    while idx < len(lines):
        stripped = lines[idx].strip()
        if stripped.startswith("# ") and idx < 5:
            doc_title = stripped[2:].strip()
            idx += 1
            continue
        if not meta and stripped.startswith("|") and idx + 1 < len(lines) and "---" in lines[idx + 1]:
            _, rows, idx = parse_table(lines, idx)
            for row in rows:
                if len(row) >= 2:
                    meta[row[0]] = row[1]
            continue
        if stripped == "## 目次":
            idx += 1
            while idx < len(lines) and lines[idx].strip() != "---":
                idx += 1
            if idx < len(lines) and lines[idx].strip() == "---":
                idx += 1
            body_start = idx
            break
        if stripped.startswith("## "):
            body_start = idx
            break
        idx += 1

    # Collect TOC entries (chapters ## and sections ###)
    for line in lines[body_start:]:
        s = line.strip()
        if s.startswith("## "):
            title = s[3:].strip()
            toc_entries.append((2, title, slugify(title)))
        elif s.startswith("### "):
            title = s[4:].strip()
            toc_entries.append((3, title, slugify(title)))

    # Parse body into typed blocks
    blocks: list[tuple[str, object]] = []
    i = body_start
    n = len(lines)
    chapter_num = 0
    fig_in_chapter = 0

    while i < n:
        line = lines[i]
        s = line.strip()

        if not s or s == "---":
            i += 1
            continue

        # Chapter heading ##
        if s.startswith("## "):
            title = s[3:].strip()
            m_ch = re.match(r"^(第\d+章)\s+(.+)$", title)
            chapter_num += 1
            fig_in_chapter = 0
            anchor = slugify(title)
            if m_ch:
                kicker, heading_text = m_ch.group(1), m_ch.group(2)
                blocks.append((
                    "h2",
                    f'<div class="chapter-header"><div class="chapter-kicker">{html.escape(kicker)}</div>'
                    f'<h2 id="{anchor}">{html.escape(heading_text)}</h2></div>',
                ))
            else:
                blocks.append((
                    "h2",
                    f'<div class="chapter-header"><h2 id="{anchor}">{html.escape(title)}</h2></div>',
                ))
            i += 1
            continue

        # Section heading ###
        if s.startswith("### "):
            title = s[4:].strip()
            anchor = slugify(title)
            m_sec = re.match(r"^(\d+\.\d+)\s+(.+)$", title)
            if m_sec:
                sec_num, sec_title = m_sec.group(1), m_sec.group(2)
                h3_html = f'<h3 id="{anchor}"><span class="sec-num">{html.escape(sec_num)}</span>{html.escape(sec_title)}</h3>'
                blocks.append(("h3", (sec_num, h3_html)))
            else:
                blocks.append(("h3", ("", f'<h3 id="{anchor}">{html.escape(title)}</h3>')))
            i += 1
            continue

        # Subsection heading ####
        if s.startswith("#### "):
            title = s[5:].strip()
            anchor = slugify(title)
            blocks.append(("h4", (title, f'<h4 id="{anchor}">{html.escape(title)}</h4>')))
            i += 1
            continue

        # Fenced code block (mermaid or generic)
        if s.startswith("```"):
            lang = s[3:].strip().lower()
            code_lines = []
            i += 1
            while i < n and not lines[i].strip().startswith("```"):
                code_lines.append(lines[i])
                i += 1
            if i < n:
                i += 1
            if lang == "mermaid":
                blocks.append(("flow", FLOW_DIAGRAM_HTML))
            else:
                blocks.append(("code", f"<pre><code>{html.escape(chr(10).join(code_lines))}</code></pre>"))
            continue

        # Standalone image ![alt](src)
        m_img = re.match(r"^!\[([^\]]*)\]\(([^)]+)\)$", s)
        if m_img:
            alt, src = m_img.group(1), m_img.group(2)
            fig_in_chapter += 1
            img_name = os.path.basename(src)
            if img_name in COMPACT_IMAGES:
                fig_html = (
                    f'<figure class="shot compact-shot">'
                    f'<img style="max-height:46mm" src="{html.escape(src, quote=True)}" alt="{html.escape(alt, quote=True)}">'
                    f"<figcaption>図 {chapter_num}-{fig_in_chapter}　{html.escape(alt)}</figcaption>"
                    f"</figure>"
                )
            else:
                fig_html = (
                    f'<figure class="shot">'
                    f'<img src="{html.escape(src, quote=True)}" alt="{html.escape(alt, quote=True)}">'
                    f"<figcaption>図 {chapter_num}-{fig_in_chapter}　{html.escape(alt)}</figcaption>"
                    f"</figure>"
                )
            blocks.append(("figure", fig_html))
            i += 1
            continue

        # Pipe table
        if s.startswith("|") and i + 1 < n and re.match(r"^\|[\s:\-|]+\|$", lines[i + 1].strip()):
            header, rows, i = parse_table(lines, i)
            blocks.append(("table", render_table(header, rows)))
            continue

        # Blockquote / Callout
        if s.startswith(">"):
            bq_lines = []
            while i < n and lines[i].strip().startswith(">"):
                content = lines[i].strip()[1:].lstrip()
                bq_lines.append(content)
                i += 1
            parts = []
            for bi, bl in enumerate(bq_lines):
                if not bl:
                    continue
                m_title = re.match(r"^\*\*([^*]+)\*\*$", bl) if bi == 0 else None
                if m_title:
                    parts.append(f'<div class="callout-title">{html.escape(m_title.group(1))}</div>')
                elif bl.startswith("- "):
                    parts.append(f'<div class="bq-item">・{render_inline(bl[2:].strip())}</div>')
                elif re.match(r"^\d+\.\s+", bl):
                    parts.append(f'<div class="bq-item">{render_inline(bl)}</div>')
                else:
                    parts.append(f"<p>{render_inline(bl)}</p>")
            blocks.append(("callout", f'<aside class="callout">{"".join(parts)}</aside>'))
            continue

        # Ordered list (may include indented sub-bullets `   - ...`)
        m_ol = re.match(r"^(\d+)\.\s+(.*)$", s)
        if m_ol:
            start_num = int(m_ol.group(1))
            items_html: list[str] = []
            while i < n:
                cur = lines[i]
                cur_s = cur.strip()
                if not cur_s:
                    break
                m_item = re.match(r"^(\d+)\.\s+(.*)$", cur_s)
                m_sub = re.match(r"^\s+-\s+(.*)$", cur)
                if m_item:
                    items_html.append(f"<li>{render_inline(m_item.group(2))}</li>")
                    i += 1
                elif m_sub:
                    items_html.append(f'<div class="sub-li">－ {render_inline(m_sub.group(1))}</div>')
                    i += 1
                else:
                    break
            start_attr = f' start="{start_num}"' if start_num != 1 else ""
            blocks.append(("ol", f"<ol{start_attr}>{''.join(items_html)}</ol>"))
            continue

        # Unordered list (may include indented `  - ...` sub-items)
        if s.startswith("- "):
            items_html = []
            while i < n:
                cur = lines[i]
                cur_s = cur.strip()
                if not cur_s:
                    break
                m_sub = re.match(r"^\s+-\s+(.*)$", cur)
                if m_sub:
                    items_html.append(f'<li class="sub-item">{render_inline(m_sub.group(1))}</li>')
                    i += 1
                elif cur_s.startswith("- "):
                    items_html.append(f"<li>{render_inline(cur_s[2:])}</li>")
                    i += 1
                else:
                    break
            blocks.append(("ul", f"<ul>{''.join(items_html)}</ul>"))
            continue

        # Plain paragraph
        para_lines = [s]
        i += 1
        while i < n:
            nxt = lines[i].strip()
            if (
                not nxt
                or nxt == "---"
                or nxt.startswith(("#", ">", "|", "```", "![", "- "))
                or re.match(r"^\d+\.\s+", nxt)
            ):
                break
            para_lines.append(nxt)
            i += 1
        blocks.append(("p", f"<p>{render_inline(' '.join(para_lines))}</p>"))

    # Group blocks into print-friendly keep/page-break containers
    html_parts: list[str] = []
    bi = 0
    nb = len(blocks)

    while bi < nb:
        kind, payload = blocks[bi]

        if kind == "h2":
            chunk = [str(payload)]
            bi += 1
            if bi < nb and blocks[bi][0] == "h3":
                _, h3_html = blocks[bi][1]  # type: ignore[misc]
                chunk.append(h3_html)
                bi += 1
                while bi < nb and blocks[bi][0] in ("p", "figure"):
                    chunk.append(str(blocks[bi][1]))
                    bi += 1
                    if chunk[-1].startswith("<figure"):
                        break
            html_parts.append('<div class="chapter-head page-break">\n' + "\n".join(chunk) + "\n</div>")
            continue

        if kind == "h3":
            sec_num, h3_html = payload  # type: ignore[misc]
            pb = "" if sec_num in NO_SECTION_PAGE_BREAKS else " page-break"
            chunk = [h3_html]
            bi += 1
            if bi < nb and blocks[bi][0] == "p":
                chunk.append(str(blocks[bi][1]))
                bi += 1
            if bi < nb and blocks[bi][0] == "figure":
                chunk.append(str(blocks[bi][1]))
                bi += 1
            elif bi < nb and blocks[bi][0] == "h4":
                # Keep first subsection lead together with section heading when no figure intervened
                _, h4_html = blocks[bi][1]  # type: ignore[misc]
                chunk.append(h4_html)
                bi += 1
                if bi < nb and blocks[bi][0] in ("p", "ol", "ul"):
                    chunk.append(str(blocks[bi][1]))
                    bi += 1
                    if bi < nb and blocks[bi][0] == "figure":
                        chunk.append(str(blocks[bi][1]))
                        bi += 1
            html_parts.append(f'<div class="sec-lead keep{pb}">\n' + "\n".join(chunk) + "\n</div>")
            continue

        if kind == "h4":
            h4_title, h4_html = payload  # type: ignore[misc]
            pb = " page-break" if h4_title in SUBSECTION_PAGE_BREAKS else ""
            chunk = [h4_html]
            bi += 1
            if bi < nb and blocks[bi][0] in ("p", "ol", "ul", "callout", "flow"):
                chunk.append(str(blocks[bi][1]))
                bi += 1
                if bi < nb and blocks[bi][0] == "figure" and not chunk[-1].startswith("<aside"):
                    chunk.append(str(blocks[bi][1]))
                    bi += 1
            html_parts.append(f'<div class="sub-block keep{pb}">\n' + "\n".join(chunk) + "\n</div>")
            continue

        if kind in ("ol", "ul", "callout"):
            html_parts.append(f'<div class="keep">{payload}</div>')
            bi += 1
            continue

        html_parts.append(str(payload))
        bi += 1

    cover_html = render_cover(doc_title, meta)
    toc_html = render_toc(toc_entries)
    body_html = "\n".join(html_parts)

    return f"""<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>{html.escape(doc_title)}</title>
<style>
{CSS}
</style>
</head>
<body>

{cover_html}

{toc_html}
{body_html}
</body>
</html>
"""


def find_browser() -> str | None:
    candidates = [
        r"C:\Program Files\Google\Chrome\Application\chrome.exe",
        r"C:\Program Files (x86)\Google\Chrome\Application\chrome.exe",
        r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
        r"C:\Program Files\Microsoft\Edge\Application\msedge.exe",
    ]
    for path in candidates:
        if os.path.isfile(path):
            return path
    for name in ("google-chrome", "chromium", "chromium-browser", "chrome", "msedge"):
        found = shutil.which(name)
        if found:
            return found
    return None


def export_pdf(html_path: Path, pdf_path: Path) -> None:
    browser = find_browser()
    if not browser:
        raise RuntimeError("Chrome / Edge が見つかりませんでした。HTML をブラウザーで開いて PDF 印刷してください。")
    cmd = [
        browser,
        "--headless=new",
        "--disable-gpu",
        "--no-pdf-header-footer",
        f"--print-to-pdf={pdf_path.resolve()}",
        html_path.resolve().as_uri(),
    ]
    subprocess.run(cmd, check=True)


def main() -> int:
    base_dir = Path(__file__).resolve().parent
    parser = argparse.ArgumentParser(description="メグルメ操作説明書の Markdown を印刷用 HTML（および PDF）に変換します。")
    parser.add_argument(
        "--input",
        type=Path,
        default=base_dir / "メグルメ_操作説明書.md",
        help="入力 Markdown ファイル（既定: 同フォルダーの メグルメ_操作説明書.md）",
    )
    parser.add_argument(
        "--output",
        type=Path,
        default=base_dir / "メグルメ_操作説明書.html",
        help="出力 HTML ファイル（既定: 同フォルダーの メグルメ_操作説明書.html）",
    )
    parser.add_argument(
        "--pdf",
        action="store_true",
        help="HTML 生成後に Chrome / Edge のヘッドレス印刷で PDF も再出力する",
    )
    parser.add_argument(
        "--pdf-output",
        type=Path,
        default=base_dir / "メグルメ_操作説明書.pdf",
        help="出力 PDF ファイル（--pdf 指定時、既定: 同フォルダーの メグルメ_操作説明書.pdf）",
    )
    args = parser.parse_args()

    md_text = args.input.read_text(encoding="utf-8")
    html_text = convert_markdown_to_html(md_text)
    args.output.write_text(html_text, encoding="utf-8", newline="\n")
    print(f"HTML を出力しました: {args.output}")

    if args.pdf:
        export_pdf(args.output, args.pdf_output)
        print(f"PDF を出力しました:  {args.pdf_output}")

    return 0


if __name__ == "__main__":
    sys.exit(main())
