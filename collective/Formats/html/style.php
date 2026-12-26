<?php
namespace Collective;

/** The looks of pages that are read without the network. */
return static function (): string {
    return ':root{color-scheme:light dark;--ink:#1c2422;--soft:#5b6764;--line:#d5dddb;--main:#1f6b52;--ground:#fff;--sunken:#f2f6f5}@media(prefers-color-scheme:dark){:root{--ink:#e8efed;--soft:#a3b1ad;--line:#36423f;--main:#7fd1b0;--ground:#141a18;--sunken:#1d2523}}'
        . 'body{font:1.06rem/1.65 system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans",sans-serif;max-width:46rem;margin:0 auto;padding:2rem 1.1rem 4rem;color:var(--ink);background:var(--ground);overflow-wrap:anywhere}a{color:var(--main)}h1{line-height:1.2;margin:.4em 0}h2{line-height:1.25;margin:0 0 .2em}h2 a{color:inherit;text-decoration:none}h2 a:hover{text-decoration:underline}'
        . 'header p,.when{color:var(--soft);margin:.2em 0 1em}article{border-top:1px solid var(--line);padding:1.6rem 0}article.answer{margin-left:1.4rem;padding:.8rem 0 .8rem 1rem;border-top:0;border-left:3px solid var(--line)}article.answer .when{margin-bottom:.3em}'
        . 'img,video,iframe,svg{max-width:100%;height:auto}iframe{aspect-ratio:16/9;width:100%;border:0}figure{margin:1rem 0}figcaption{color:var(--soft);font-size:.92em}pre{overflow:auto;background:var(--sunken);padding:.8rem 1rem;border-radius:.5rem}code{font-size:.92em}blockquote{margin:1rem 0;padding:.1rem 1rem;border-left:3px solid var(--line);color:var(--soft)}'
        . 'table{border-collapse:collapse;display:block;overflow:auto}td,th{border:1px solid var(--line);padding:.35rem .7rem;text-align:start}.tags{color:var(--soft)}nav{margin-bottom:1rem}.kinds{list-style:none;padding:0;display:grid;gap:.6rem;grid-template-columns:repeat(auto-fill,minmax(13rem,1fr))}.kinds a{display:flex;justify-content:space-between;padding:.8rem 1rem;border:1px solid var(--line);border-radius:.7rem;text-decoration:none;font-weight:600}.kinds small{color:var(--soft);font-weight:400}'
        . '@media print{body{max-width:none;padding:0}article{break-inside:avoid-page}nav{display:none}}';
};
