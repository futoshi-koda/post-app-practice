    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: -apple-system, BlinkMacSystemFont, "Hiragino Sans", "Noto Sans JP", sans-serif; background: #FFFFFF; color: #0F1419; font-feature-settings: "palt"; }
    a { text-decoration: none; color: inherit; }
    .col { max-width: 600px; margin: 0 auto; min-height: 100dvh; border-left: 1px solid #EFF1F4; border-right: 1px solid #EFF1F4; }
    .chrome { position: sticky; top: 0; z-index: 10; background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(12px); border-bottom: 1px solid #EFF1F4; }
    .chrome-row { display: flex; justify-content: space-between; align-items: center; gap: 0.8rem; padding: 0.6rem 1rem; }
    .brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 800; font-size: 1.05rem; letter-spacing: -0.02em; }
    .brand .mark { width: 28px; height: 28px; border-radius: 38%; background: linear-gradient(135deg, #FFB03A, #FF7A59); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 0.9rem; font-weight: 800; flex-shrink: 0; }
    .me { display: flex; align-items: center; gap: 0.7rem; min-width: 0; }
    .me .name { font-size: 0.8rem; color: #5B6570; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .logout-btn { background: #FFFFFF; color: #0F1419; border: 1px solid #D3D9DE; padding: 0.38rem 1rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; cursor: pointer; font-family: inherit; flex-shrink: 0; }
    .logout-btn:hover { background: #F7F8F9; }
    .logout-btn:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
    .page-title { padding: 0.55rem 1rem 0.7rem; font-weight: 800; font-size: 1.06rem; }
    /* 見出しの行の右端にボタンを置く（タイムライン）。折り返さず 1 行に収める */
    .page-title-bar { display: flex; justify-content: space-between; align-items: center; gap: 0.8rem; white-space: nowrap; }
    .new-post-btn { background: #0F1419; color: #fff; border: 1px solid #0F1419; padding: 0.38rem 1rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; flex-shrink: 0; }
    .new-post-btn:hover { background: #272C30; }
    .new-post-btn:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
    .title-actions { display: flex; align-items: center; gap: 0.6rem; }
    .draft-link { background: #FFFFFF; color: #0F1419; border: 1px solid #D3D9DE; padding: 0.38rem 1rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; flex-shrink: 0; }
    .draft-link:hover { background: #F7F8F9; }
    .draft-link:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
    .post-head .draft-badge { color: #8A5714; background: #FFF3DC; border-radius: 999px; padding: 0.05rem 0.55rem; font-size: 0.7rem; font-weight: 700; }
    .post { display: flex; gap: 0.75rem; padding: 0.9rem 1rem; border-bottom: 1px solid #EFF1F4; }
    .post:hover { background: #F7F8F9; }
    .avatar { width: 44px; height: 44px; border-radius: 999px; flex-shrink: 0; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; }
    .post-body { flex: 1; min-width: 0; }
    .post-head { display: flex; align-items: baseline; gap: 0.3rem; flex-wrap: wrap; }
    .post-head .name { font-weight: 700; font-size: 0.94rem; }
    .post-head .time { color: #5B6570; font-size: 0.82rem; font-variant-numeric: tabular-nums; }
    .post-head .time::before { content: "・"; margin-right: 0.05rem; color: #98A1A8; }
    .topic { margin-left: auto; border-radius: 999px; padding: 0.1rem 0.6rem; font-size: 0.7rem; font-weight: 700; }
    .post-title { font-weight: 700; font-size: 0.96rem; margin: 0.28rem 0 0.06rem; }
    .post-text { font-size: 0.94rem; line-height: 1.7; color: #0F1419; overflow-wrap: anywhere; }
    .post-head .edited { color: #5B6570; font-size: 0.78rem; }
    .post-head a.time:hover, .post-text-link:hover .post-text { text-decoration: underline; text-underline-offset: 3px; }
    .post-actions { display: flex; gap: 1.2rem; margin-top: 0.5rem; }
    .post-actions a, .post-actions button { background: none; border: none; padding: 0; color: #5B6570; font-size: 0.8rem; font-weight: 600; cursor: pointer; font-family: inherit; }
    .post-actions a:hover { color: #0F1419; text-decoration: underline; text-underline-offset: 3px; }
    .post-actions button:hover { color: #D6402C; text-decoration: underline; text-underline-offset: 3px; }
    .post-actions a:focus-visible, .post-actions button:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; border-radius: 4px; }
    .like-row { margin-top: 0.5rem; }
    .like-btn { display: inline-flex; align-items: center; gap: 0.3rem; background: none; border: none; padding: 0.1rem 0.2rem; color: #5B6570; font-size: 0.82rem; font-weight: 600; cursor: pointer; font-family: inherit; font-variant-numeric: tabular-nums; }
    .like-btn:hover { color: #D6402C; }
    .like-btn.liked { color: #D6402C; font-weight: 700; }
    .like-btn:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; border-radius: 4px; }
    .like-icon { font-size: 1rem; line-height: 1; }
    .tag-filter { display: flex; flex-wrap: wrap; gap: 0.4rem; padding: 0.7rem 1rem; border-bottom: 1px solid #EFF1F4; }
    .tag-chip { border: 1px solid #D3D9DE; border-radius: 999px; padding: 0.22rem 0.8rem; font-size: 0.8rem; font-weight: 700; color: #5B6570; background: #FFFFFF; }
    .tag-chip:hover { background: #F7F8F9; color: #0F1419; }
    .tag-chip.active { background: #0F1419; border-color: #0F1419; color: #FFFFFF; }
    .tag-chip:focus-visible, .post-tag:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
    .post-tags { display: flex; flex-wrap: wrap; gap: 0.2rem 0.7rem; margin-top: 0.4rem; }
    .post-tag { color: #1D6FD1; font-size: 0.85rem; font-weight: 600; }
    .post-tag:hover { text-decoration: underline; text-underline-offset: 3px; }
    .empty { color: #5B6570; text-align: center; padding: 3.5rem 1rem; }
    /* 検索フォーム（タイムライン上部。折りたたまず常に出す） */
    .search-form { display: flex; flex-direction: column; gap: 0.6rem; padding: 0.8rem 1rem; border-bottom: 1px solid #EFF1F4; background: #FBFBFC; }
    .search-row { display: flex; flex-wrap: wrap; gap: 0.6rem; }
    .search-row .search-field { flex: 1 1 8.5rem; }
    .search-field { display: flex; flex-direction: column; gap: 0.2rem; min-width: 0; }
    .search-label { font-size: 0.74rem; font-weight: 700; color: #5B6570; padding: 0; }
    .search-field input, .search-field select { width: 100%; border: 1px solid #D3D9DE; border-radius: 8px; padding: 0.42rem 0.6rem; font-size: 0.86rem; font-family: inherit; color: #0F1419; background: #FFFFFF; }
    .search-field input:focus-visible, .search-field select:focus-visible { outline: 2px solid #E8792B; outline-offset: 1px; }
    .search-tags { display: flex; flex-wrap: wrap; align-items: center; gap: 0.3rem 0.9rem; border: none; padding: 0; min-width: 0; }
    .search-tags .search-label { margin-right: 0.2rem; }
    .search-tag { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.84rem; font-weight: 600; color: #1D6FD1; cursor: pointer; }
    .search-tag input { accent-color: #0F1419; }
    .search-errors { list-style: none; border: 1px solid #F3C4BD; background: #FDEEEC; color: #B3261E; border-radius: 8px; padding: 0.5rem 0.8rem; font-size: 0.84rem; line-height: 1.6; }
    .search-actions { display: flex; justify-content: flex-end; }
    .search-btn { background: #0F1419; color: #fff; border: 1px solid #0F1419; padding: 0.38rem 1.3rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; cursor: pointer; font-family: inherit; }
    .search-btn:hover { background: #272C30; }
    .search-btn:focus-visible { outline: 2px solid #E8792B; outline-offset: 2px; }
    .search-count { padding: 0.55rem 1rem; font-size: 0.82rem; font-weight: 700; color: #5B6570; border-bottom: 1px solid #EFF1F4; }
